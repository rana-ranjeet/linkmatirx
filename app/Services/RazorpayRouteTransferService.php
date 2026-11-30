<?php

namespace App\Services;

use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RazorpayRouteTransferService
{
    public function transferIfEligible(PaymentTransaction $transaction): void
    {
        $settings = PaymentSetting::current();
        $linkedAccountId = $transaction->publisher->publisherProfile?->razorpay_linked_account_id;

        if (! $settings->automatic_transfers_enabled
            || $transaction->gateway !== 'razorpay'
            || blank($linkedAccountId)
            || blank($transaction->gateway_payment_id)
            || $transaction->publisher_earning_cents <= 0) {
            return;
        }

        $keyId = $settings->razorpayKeyId();
        $secret = config('services.razorpay.secret');
        if (blank($keyId) || blank($secret)) {
            Log::warning('Razorpay Route transfer skipped because credentials are not configured.', [
                'order_id' => $transaction->order_id,
            ]);

            return;
        }

        try {
            $response = Http::baseUrl(rtrim(config('services.razorpay.base_url'), '/'))
                ->withBasicAuth($keyId, $secret)
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post('/payments/'.$transaction->gateway_payment_id.'/transfers', [
                    'transfers' => [[
                        'account' => $linkedAccountId,
                        'amount' => $transaction->publisher_earning_cents,
                        'currency' => $transaction->currency,
                        'notes' => ['linkvio_order_id' => (string) $transaction->order_id],
                    ]],
                ]);
            $response->throw();
        } catch (ConnectionException|RequestException $exception) {
            Log::warning('Razorpay Route transfer was unavailable; publisher earnings remain available for manual payout.', [
                'order_id' => $transaction->order_id,
                'reason' => $exception->getMessage(),
            ]);

            return;
        }

        $transfer = $response->json('items.0') ?? $response->json();
        $transferId = $transfer['id'] ?? null;
        if (blank($transferId)) {
            Log::warning('Razorpay Route response did not contain a transfer ID; publisher earnings remain available.', [
                'order_id' => $transaction->order_id,
            ]);

            return;
        }

        $transaction->update(['transfer_id' => $transferId]);
        if (($transfer['status'] ?? null) === 'processed') {
            $transaction->earning()->update([
                'status' => 'transferred',
                'transferred_at' => now(),
            ]);
        } elseif (in_array($transfer['status'] ?? null, ['created', 'pending', 'queued'], true)) {
            $transaction->earning()->update(['status' => 'transfer_pending']);
        } else {
            Log::warning('Razorpay Route transfer did not complete; publisher earnings remain available for manual payout.', [
                'order_id' => $transaction->order_id,
                'transfer_id' => $transferId,
                'transfer_status' => $transfer['status'] ?? 'unknown',
            ]);
        }
    }

    public function markProcessed(string $transferId): void
    {
        $transaction = PaymentTransaction::where('transfer_id', $transferId)->first();
        if (! $transaction || ! $transaction->earning) {
            return;
        }

        $transaction->earning()->update([
            'status' => 'transferred',
            'transferred_at' => now(),
        ]);
    }

    public function markFailed(string $transferId): void
    {
        $transaction = PaymentTransaction::where('transfer_id', $transferId)->first();
        if (! $transaction || ! $transaction->earning) {
            return;
        }

        $transaction->earning()->update(['status' => 'available']);
        Log::warning('Razorpay Route transfer failed; publisher earnings are available for admin-approved payout.', [
            'order_id' => $transaction->order_id,
            'transfer_id' => $transferId,
        ]);
    }
}
