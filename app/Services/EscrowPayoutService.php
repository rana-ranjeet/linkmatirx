<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PayoutHistory;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Notifications\OrderPaymentNotification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EscrowPayoutService
{
    public function initiate(Order $order, User $admin, bool $retry = false): PayoutHistory
    {
        $payoutId = DB::transaction(function () use ($order, $admin, $retry): int {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $lockedOrder->paymentTransaction()->lockForUpdate()->first();
            $profile = PublisherProfile::query()
                ->where('user_id', $lockedOrder->publisher_id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $payment && $payment->status === 'successful' && $lockedOrder->payment_status === 'paid',
                409,
                'Only a provider-confirmed buyer payment can be paid out.',
            );
            abort_unless(PaymentSetting::current()->automatic_transfers_enabled, 409, 'Razorpay Route transfers are disabled in payment settings.');
            abort_unless($payment->gateway === 'razorpay' && filled($payment->gateway_payment_id), 409, 'Automatic payouts are available only for Razorpay-paid orders; this gateway does not support marketplace transfers.');
            abort_unless(
                $profile?->payout_account_verified_at
                    && filled($profile->razorpay_linked_account_id),
                409,
                'The publisher must have a verified Razorpay linked account before payout.',
            );
            abort_unless(
                $payment->publisher_earning_cents > 0
                    && $payment->publisher_earning_cents <= $payment->gateway_amount_cents,
                409,
                'Razorpay Route cannot transfer more than the amount captured by Razorpay. This order requires a payout provider that supports platform-funded transfers.',
            );
            abort_unless($lockedOrder->payout_status !== 'paid' && blank($lockedOrder->payout_transaction_id), 409, 'This order has already been paid out.');
            abort_unless(blank($payment->transfer_id), 409, 'A transfer is already recorded for this order.');

            $latest = $lockedOrder->payoutHistories()->latest('id')->first();
            if ($retry) {
                abort_unless($latest?->status === 'failed', 409, 'Only a provider-confirmed failed payout can be retried.');
                abort_unless($lockedOrder->payout_status === 'failed', 409, 'This payout is not in a retryable state.');
            } else {
                abort_unless($lockedOrder->payout_status === 'pending', 409, 'This order is not awaiting payout approval.');
                abort_unless($latest === null, 409, 'A payout has already been initiated for this order.');
            }

            $history = $lockedOrder->payoutHistories()->create([
                'publisher_id' => $lockedOrder->publisher_id,
                'reviewed_by' => $admin->id,
                'idempotency_key' => (string) Str::uuid(),
                'provider_account_id' => $profile->razorpay_linked_account_id,
                'amount_cents' => $payment->publisher_earning_cents,
                'commission_cents' => $payment->commission_cents,
                'currency' => $payment->currency,
                'status' => 'processing',
            ]);
            $lockedOrder->update(['payout_status' => 'processing']);
            $lockedOrder->histories()->create([
                'actor_id' => $admin->id,
                'event' => $retry ? 'payout_retry_started' : 'payout_started',
                'details' => ['payout_history_id' => $history->id, 'amount_cents' => $history->amount_cents],
            ]);

            return $history->id;
        });

        $history = PayoutHistory::with(['order.paymentTransaction', 'order.publisher.publisherProfile'])->findOrFail($payoutId);
        $settings = PaymentSetting::current();
        $keyId = $settings->razorpayKeyId();
        $secret = config('services.razorpay.secret');
        if (blank($keyId) || blank($secret)) {
            return $this->markUncertain($history, 'Razorpay payout credentials are not configured.');
        }

        try {
            $response = Http::baseUrl(rtrim(config('services.razorpay.base_url'), '/'))
                ->withBasicAuth($keyId, $secret)
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post('/payments/'.$history->order->paymentTransaction->gateway_payment_id.'/transfers', [
                    'transfers' => [[
                        'account' => $history->provider_account_id,
                        'amount' => $history->amount_cents,
                        'currency' => $history->currency,
                        'notes' => [
                            'linkmetrics_order_id' => (string) $history->order_id,
                            'linkmetrics_payout_id' => (string) $history->id,
                            'linkmetrics_idempotency_key' => $history->idempotency_key,
                        ],
                    ]],
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Razorpay payout outcome is unknown; retry is locked until provider confirmation.', [
                'order_id' => $history->order_id,
                'payout_history_id' => $history->id,
                'reason' => $exception->getMessage(),
            ]);

            return $this->markUncertain($history, 'Razorpay did not confirm the transfer outcome. Check the provider dashboard or wait for its webhook before retrying.');
        }

        if ($response->failed()) {
            $reason = $response->json('error.description') ?? $response->json('error.reason') ?? 'Razorpay rejected the transfer.';
            if ($response->serverError()) {
                Log::warning('Razorpay payout response was ambiguous; retry is locked until provider confirmation.', [
                    'order_id' => $history->order_id,
                    'payout_history_id' => $history->id,
                    'status' => $response->status(),
                ]);

                return $this->markUncertain($history, 'Razorpay returned an ambiguous server error. Confirm the transfer in Razorpay before retrying.');
            }

            return $this->failTransfer($history, (string) $reason);
        }

        $transfer = $response->json('items.0') ?? $response->json();
        $transferId = $transfer['id'] ?? null;
        if (blank($transferId)) {
            return $this->markUncertain($history, 'Razorpay response omitted the transfer ID. Confirm the transfer with Razorpay before retrying.');
        }

        $history->update(['provider_transfer_id' => $transferId]);
        $status = $transfer['status'] ?? null;
        if ($status === 'processed') {
            return $this->completeTransfer($history, $transferId);
        }
        if (in_array($status, ['created', 'pending', 'queued'], true)) {
            return $this->markUncertain($history, 'Razorpay transfer is awaiting provider confirmation.', $transferId);
        }

        return $this->failTransfer($history, 'Razorpay transfer was not processed (status: '.($status ?: 'unknown').').', $transferId);
    }

    public function markProcessed(string $transferId, ?int $payoutId = null): void
    {
        $history = PayoutHistory::where('provider_transfer_id', $transferId)->first()
            ?? ($payoutId ? PayoutHistory::find($payoutId) : null);
        if ($history) {
            $this->completeTransfer($history, $transferId);

            return;
        }

        $this->completeLegacyTransfer($transferId);
    }

    public function markFailed(string $transferId, string $reason, ?int $payoutId = null): void
    {
        $history = PayoutHistory::where('provider_transfer_id', $transferId)->first()
            ?? ($payoutId ? PayoutHistory::find($payoutId) : null);
        if ($history) {
            $this->failTransfer($history, $reason, $transferId);

            return;
        }

        $this->failLegacyTransfer($transferId, $reason);
    }

    public function markReversed(string $transferId, string $reason, ?int $payoutId = null): void
    {
        DB::transaction(function () use ($transferId, $reason, $payoutId): void {
            $history = PayoutHistory::query()
                ->where(function ($query) use ($transferId, $payoutId): void {
                    $query->where('provider_transfer_id', $transferId);
                    if ($payoutId) {
                        $query->orWhereKey($payoutId);
                    }
                })
                ->lockForUpdate()
                ->first();
            if (! $history) {
                $this->reverseLegacyTransfer($transferId, $reason);

                return;
            }
            if ($history->status === 'reversed') {
                return;
            }
            $history->update([
                'provider_transfer_id' => $transferId,
                'status' => 'failed',
                'failure_reason' => $reason,
            ]);
            $history->order()->update([
                'payout_status' => 'failed',
                'payout_transaction_id' => null,
                'payout_completed_at' => null,
                'order_status' => 'pending',
            ]);
            $history->order->paymentTransaction?->earning()->update([
                'status' => 'pending',
                'transferred_at' => null,
            ]);
            $history->order->histories()->create([
                'event' => 'payout_reversed',
                'details' => ['transfer_id' => $transferId, 'reason' => $reason],
            ]);
        });
    }

    private function completeTransfer(PayoutHistory $history, string $transferId): PayoutHistory
    {
        $publisherId = null;
        DB::transaction(function () use ($history, $transferId, &$publisherId): void {
            $lockedHistory = PayoutHistory::query()->lockForUpdate()->findOrFail($history->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedHistory->order_id);
            if ($lockedHistory->status === 'paid') {
                return;
            }
            abort_unless(in_array($lockedHistory->status, ['processing', 'pending'], true), 409, 'This payout is no longer awaiting provider confirmation.');
            $payment = $order->paymentTransaction()->lockForUpdate()->firstOrFail();
            $earning = $payment->earning()->lockForUpdate()->firstOrFail();
            $lockedHistory->update([
                'provider_transfer_id' => $transferId,
                'status' => 'paid',
                'failure_reason' => null,
                'completed_at' => now(),
            ]);
            $payment->update(['transfer_id' => $transferId]);
            $earning->update(['status' => 'transferred', 'transferred_at' => now()]);
            $order->update([
                'payout_status' => 'paid',
                'payout_transaction_id' => $transferId,
                'payout_completed_at' => now(),
                'order_status' => 'accepted',
            ]);
            $order->histories()->create([
                'event' => 'payout_confirmed',
                'details' => ['transfer_id' => $transferId, 'amount_cents' => $lockedHistory->amount_cents],
            ]);
            $publisherId = $order->publisher_id;
        });

        $order = $history->order()->with('publisher', 'advertiser')->firstOrFail();
        if ($publisherId !== null) {
            $amount = $history->currency.' '.number_format($history->amount_cents / 100, 2);
            $message = 'Payout of '.$amount.' for order #'.$order->id.' was confirmed.';
            $order->publisher->notify(new OrderPaymentNotification($order, $message));
            $order->advertiser->notify(new OrderPaymentNotification($order, 'Your order #'.$order->id.' was approved and the publisher payout was confirmed.'));
        }

        return $history->fresh();
    }

    private function failTransfer(PayoutHistory $history, string $reason, ?string $transferId = null): PayoutHistory
    {
        DB::transaction(function () use ($history, $reason, $transferId): void {
            $lockedHistory = PayoutHistory::query()->lockForUpdate()->findOrFail($history->id);
            if ($lockedHistory->status === 'paid') {
                return;
            }
            $lockedHistory->update([
                'provider_transfer_id' => $transferId ?? $lockedHistory->provider_transfer_id,
                'status' => 'failed',
                'failure_reason' => Str::limit($reason, 2000),
            ]);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedHistory->order_id);
            $order->update(['payout_status' => 'failed']);
            $order->histories()->create([
                'event' => 'payout_failed',
                'details' => ['payout_history_id' => $lockedHistory->id, 'reason' => Str::limit($reason, 500)],
            ]);
        });

        return $history->fresh();
    }

    private function markUncertain(PayoutHistory $history, string $reason, ?string $transferId = null): PayoutHistory
    {
        DB::transaction(function () use ($history, $reason, $transferId): void {
            $lockedHistory = PayoutHistory::query()->lockForUpdate()->findOrFail($history->id);
            if ($lockedHistory->status !== 'processing') {
                return;
            }
            $lockedHistory->update([
                'provider_transfer_id' => $transferId ?? $lockedHistory->provider_transfer_id,
                'status' => 'pending',
                'failure_reason' => $reason,
            ]);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedHistory->order_id);
            $order->update(['payout_status' => 'pending']);
            $order->histories()->create([
                'event' => 'payout_confirmation_pending',
                'details' => ['payout_history_id' => $history->id, 'reason' => $reason],
            ]);
        });

        return $history->fresh();
    }

    private function completeLegacyTransfer(string $transferId): void
    {
        DB::transaction(function () use ($transferId): void {
            $transaction = \App\Models\PaymentTransaction::query()
                ->where('transfer_id', $transferId)
                ->lockForUpdate()
                ->first();
            if (! $transaction || ! $transaction->earning) {
                return;
            }
            $order = Order::query()->lockForUpdate()->findOrFail($transaction->order_id);
            if ($order->payout_status === 'paid') {
                return;
            }
            $transaction->earning()->update(['status' => 'transferred', 'transferred_at' => now()]);
            $order->update([
                'payout_status' => 'paid',
                'payout_transaction_id' => $transferId,
                'payout_completed_at' => now(),
                'order_status' => 'accepted',
            ]);
            $order->histories()->create([
                'event' => 'legacy_payout_confirmed',
                'details' => ['transfer_id' => $transferId],
            ]);
        });
    }

    private function failLegacyTransfer(string $transferId, string $reason): void
    {
        DB::transaction(function () use ($transferId, $reason): void {
            $transaction = \App\Models\PaymentTransaction::query()
                ->where('transfer_id', $transferId)
                ->lockForUpdate()
                ->first();
            if (! $transaction || ! $transaction->earning) {
                return;
            }
            $order = Order::query()->lockForUpdate()->findOrFail($transaction->order_id);
            $transaction->earning()->update(['status' => 'pending', 'transferred_at' => null]);
            $transaction->update(['transfer_id' => null]);
            $order->update(['payout_status' => 'failed', 'order_status' => 'pending']);
            $order->histories()->create([
                'event' => 'legacy_payout_failed',
                'details' => ['transfer_id' => $transferId, 'reason' => Str::limit($reason, 500)],
            ]);
        });
    }

    private function reverseLegacyTransfer(string $transferId, string $reason): void
    {
        $this->failLegacyTransfer($transferId, $reason);
    }
}
