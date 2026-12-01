<?php

namespace App\Services;

use App\Models\BuyerWallet;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\WalletTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Stripe\Refund;
use Stripe\Stripe;

class EscrowRefundService
{
    public function refund(Order $order, int $adminId): Order
    {
        $reservation = DB::transaction(function () use ($order, $adminId): array {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $lockedOrder->paymentTransaction()->lockForUpdate()->first();
            abort_unless(
                $payment && $payment->status === 'successful' && $lockedOrder->payment_status === 'paid',
                409,
                'Only a successful, non-refunded payment can be refunded.',
            );
            abort_unless(! in_array($lockedOrder->refund_status, ['processing', 'pending'], true), 409, 'A refund is already awaiting provider confirmation.');
            abort_unless($lockedOrder->payout_status !== 'paid', 409, 'A publisher payout has already completed; the order cannot be refunded automatically.');
            abort_unless(! in_array($lockedOrder->payout_status, ['processing'], true), 409, 'A payout is being processed; wait for its provider result before refunding.');
            abort_unless(
                ! $lockedOrder->payoutHistories()->whereIn('status', ['processing', 'pending'])->exists(),
                409,
                'A payout transfer is awaiting provider confirmation; wait before refunding.',
            );
            abort_unless(in_array($payment->gateway, ['razorpay', 'stripe', 'wallet'], true), 409, 'This payment gateway does not support automated refunds.');
            abort_unless($payment->gateway === 'wallet' || filled($payment->gateway_payment_id), 409, 'The provider payment reference is missing.');

            $requestId = (string) Str::uuid();
            $lockedOrder->update([
                'refund_status' => 'processing',
                'refund_request_id' => $requestId,
                'refund_transaction_id' => null,
            ]);
            $lockedOrder->histories()->create([
                'actor_id' => $adminId,
                'event' => 'refund_started',
                'details' => [
                    'refund_request_id' => $requestId,
                    'amount_cents' => $payment->amount_cents,
                    'gateway_amount_cents' => $payment->gateway_amount_cents,
                ],
            ]);

            return [
                'order_id' => $lockedOrder->id,
                'payment_id' => $payment->id,
                'gateway' => $payment->gateway,
                'gateway_payment_id' => $payment->gateway_payment_id,
                'gateway_amount_cents' => $payment->gateway_amount_cents,
                'amount_cents' => $payment->amount_cents,
                'request_id' => $requestId,
            ];
        });

        $payment = PaymentTransaction::findOrFail($reservation['payment_id']);
        if ($reservation['gateway'] === 'wallet') {
            return $this->completeRefund($reservation, $payment, $reservation['request_id']);
        }

        if ($reservation['gateway'] === 'razorpay') {
            return $this->refundRazorpay($reservation, $payment);
        }

        return $this->refundStripe($reservation, $payment);
    }

    public function confirmProviderRefund(string $refundId, ?string $requestId = null): void
    {
        $order = Order::query()
            ->where(function ($query) use ($refundId, $requestId): void {
                $query->where('refund_transaction_id', $refundId);
                if ($requestId) {
                    $query->orWhere('refund_request_id', $requestId);
                }
            })
            ->whereIn('refund_status', ['processing', 'pending'])
            ->first();
        if (! $order) {
            return;
        }

        $payment = $order->paymentTransaction;
        if ($payment) {
            $reservation = [
                'order_id' => $order->id,
                'gateway_amount_cents' => $payment->gateway_amount_cents,
                'amount_cents' => $payment->amount_cents,
                'request_id' => $order->refund_request_id,
            ];
            $this->completeRefund($reservation, $payment, $refundId);
        }
    }

    public function failProviderRefund(string $refundId, string $reason, ?string $requestId = null): void
    {
        DB::transaction(function () use ($refundId, $reason, $requestId): void {
            $order = Order::query()
                ->where(function ($query) use ($refundId, $requestId): void {
                    $query->where('refund_transaction_id', $refundId);
                    if ($requestId) {
                        $query->orWhere('refund_request_id', $requestId);
                    }
                })
                ->whereIn('refund_status', ['processing', 'pending'])
                ->lockForUpdate()
                ->first();
            if (! $order) {
                return;
            }

            $order->update([
                'refund_status' => 'failed',
                'refund_transaction_id' => $refundId ?: $order->refund_transaction_id,
            ]);
            $order->histories()->create([
                'event' => 'refund_failed',
                'details' => ['refund_transaction_id' => $refundId, 'reason' => Str::limit($reason, 500)],
            ]);
        });
    }

    private function refundRazorpay(array $reservation, PaymentTransaction $payment): Order
    {
        $settings = PaymentSetting::current();
        try {
            $response = Http::baseUrl(rtrim(config('services.razorpay.base_url'), '/'))
                ->withBasicAuth((string) $settings->razorpayKeyId(), (string) config('services.razorpay.secret'))
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post('/payments/'.$reservation['gateway_payment_id'].'/refund', [
                    'amount' => $reservation['gateway_amount_cents'],
                    'notes' => [
                        'linkmetrics_order_id' => (string) $reservation['order_id'],
                        'linkmetrics_refund_request_id' => $reservation['request_id'],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Razorpay refund outcome is unknown; refund retry is locked until provider confirmation.', [
                'order_id' => $reservation['order_id'],
                'reason' => $exception->getMessage(),
            ]);

            return $this->markRefundPending($reservation, null, 'Razorpay did not confirm the refund outcome. Check the provider dashboard or wait for its webhook before retrying.');
        }

        if ($response->failed()) {
            $reason = $response->json('error.description') ?? $response->json('error.reason') ?? 'Razorpay rejected the refund.';
            if ($response->serverError()) {
                return $this->markRefundPending($reservation, null, 'Razorpay returned an ambiguous server error. Confirm the refund in Razorpay before retrying.');
            }

            return $this->markRefundFailed($reservation, (string) $reason);
        }

        $refundId = $response->json('id');
        if (blank($refundId)) {
            return $this->markRefundPending($reservation, null, 'Razorpay response omitted the refund ID. Confirm the refund with Razorpay before retrying.');
        }
        if ($response->json('status') === 'processed') {
            return $this->completeRefund($reservation, $payment, $refundId);
        }
        if ($response->json('status') === 'pending') {
            return $this->markRefundPending($reservation, $refundId, 'Razorpay refund is awaiting provider confirmation.');
        }

        return $this->markRefundFailed($reservation, 'Razorpay refund was not processed (status: '.($response->json('status') ?? 'unknown').').', $refundId);
    }

    private function refundStripe(array $reservation, PaymentTransaction $payment): Order
    {
        if (blank(config('services.stripe.secret'))) {
            return $this->markRefundFailed($reservation, 'Stripe refund credentials are not configured.');
        }
        Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $refund = Refund::create([
                'payment_intent' => $reservation['gateway_payment_id'],
                'amount' => $reservation['gateway_amount_cents'],
                'metadata' => [
                    'linkmetrics_order_id' => (string) $reservation['order_id'],
                    'linkmetrics_refund_request_id' => $reservation['request_id'],
                ],
            ], ['idempotency_key' => $reservation['request_id']]);
        } catch (ApiErrorException $exception) {
            Log::warning('Stripe refund outcome needs provider reconciliation.', [
                'order_id' => $reservation['order_id'],
                'reason' => $exception->getMessage(),
            ]);

            return $this->markRefundPending($reservation, null, 'Stripe did not confirm the refund outcome. Retry is locked until provider confirmation.');
        }

        if (($refund->status ?? null) === 'succeeded') {
            return $this->completeRefund($reservation, $payment, (string) $refund->id);
        }
        if (in_array($refund->status ?? null, ['pending', 'requires_action'], true)) {
            return $this->markRefundPending($reservation, (string) $refund->id, 'Stripe refund is awaiting provider confirmation.');
        }

        return $this->markRefundFailed($reservation, 'Stripe refund failed (status: '.($refund->status ?? 'unknown').').', (string) $refund->id);
    }

    private function completeRefund(array $reservation, PaymentTransaction $payment, string $refundId): Order
    {
        return DB::transaction(function () use ($reservation, $payment, $refundId): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($reservation['order_id']);
            if ($order->payment_status === 'refunded') {
                return $order;
            }
            abort_unless($order->refund_request_id === $reservation['request_id'], 409, 'Refund request does not match this order.');
            $payment->earning()->update(['status' => 'void', 'transferred_at' => null]);

            $walletRefundCents = $reservation['amount_cents'] - $reservation['gateway_amount_cents'];
            if ($walletRefundCents > 0) {
                $this->creditWalletPortion($order, $payment, $walletRefundCents, $refundId);
            }

            $order->update([
                'status' => 'refunded',
                'payment_status' => 'refunded',
                'order_status' => 'refunded',
                'payout_status' => 'refunded',
                'refund_status' => 'refunded',
                'refund_transaction_id' => $refundId,
            ]);
            $order->histories()->create([
                'event' => 'refund_confirmed',
                'details' => [
                    'refund_transaction_id' => $refundId,
                    'amount_cents' => $reservation['amount_cents'],
                    'wallet_refund_cents' => $walletRefundCents,
                ],
            ]);

            return $order;
        });
    }

    private function creditWalletPortion(Order $order, PaymentTransaction $payment, int $amountCents, string $refundId): void
    {
        $wallet = BuyerWallet::query()->firstOrCreate(
            ['user_id' => $order->advertiser_id, 'currency' => $order->currency],
            ['balance_paise' => 0, 'credited_paise' => 0, 'spent_paise' => 0],
        );
        $wallet = BuyerWallet::query()->lockForUpdate()->findOrFail($wallet->id);
        $idempotencyKey = 'order-refund-'.$order->id;
        $existing = WalletTransaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            abort_unless($existing->payment_transaction_id === $payment->id && $existing->amount_paise === $amountCents, 409, 'A different refund is already recorded for this order.');

            return;
        }

        $openingBalance = $wallet->balance_paise;
        $closingBalance = $openingBalance + $amountCents;
        $wallet->update([
            'balance_paise' => $closingBalance,
            'credited_paise' => $wallet->credited_paise + $amountCents,
        ]);
        $wallet->transactions()->create([
            'user_id' => $order->advertiser_id,
            'payment_transaction_id' => $payment->id,
            'order_id' => $order->id,
            'transaction_id' => (string) Str::uuid(),
            'idempotency_key' => $idempotencyKey,
            'type' => 'refund',
            'status' => 'successful',
            'amount_paise' => $amountCents,
            'opening_balance_paise' => $openingBalance,
            'closing_balance_paise' => $closingBalance,
            'gateway_refund_id' => $refundId,
            'description' => 'Wallet portion of refund for order #'.$order->id,
            'metadata' => ['provider_refund_id' => $refundId],
            'paid_at' => now(),
        ]);
    }

    private function markRefundPending(array $reservation, ?string $refundId, string $reason): Order
    {
        DB::transaction(function () use ($reservation, $refundId, $reason): void {
            $order = Order::query()->lockForUpdate()->findOrFail($reservation['order_id']);
            if ($order->refund_status !== 'processing') {
                return;
            }
            $order->update([
                'refund_status' => 'pending',
                'refund_transaction_id' => $refundId,
            ]);
            $order->histories()->create([
                'event' => 'refund_confirmation_pending',
                'details' => ['refund_transaction_id' => $refundId, 'reason' => $reason],
            ]);
        });

        return Order::findOrFail($reservation['order_id']);
    }

    private function markRefundFailed(array $reservation, string $reason, ?string $refundId = null): Order
    {
        DB::transaction(function () use ($reservation, $reason, $refundId): void {
            $order = Order::query()->lockForUpdate()->findOrFail($reservation['order_id']);
            if ($order->refund_status !== 'processing') {
                return;
            }
            $order->update([
                'refund_status' => 'failed',
                'refund_transaction_id' => $refundId,
            ]);
            $order->histories()->create([
                'event' => 'refund_failed',
                'details' => ['refund_transaction_id' => $refundId, 'reason' => Str::limit($reason, 500)],
            ]);
        });

        return Order::findOrFail($reservation['order_id']);
    }
}
