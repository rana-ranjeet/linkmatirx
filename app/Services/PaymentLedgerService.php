<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\PublisherEarning;
use Illuminate\Support\Facades\DB;

class PaymentLedgerService
{
    public function createPending(Order $order, string $gateway, ?int $gatewayAmountCents = null): PaymentTransaction
    {
        return DB::transaction(function () use ($order, $gateway, $gatewayAmountCents): PaymentTransaction {
            $settings = PaymentSetting::current();
            $commissionPercent = (float) $settings->commission_percent;
            $commissionCents = (int) round($order->amount_cents * $commissionPercent / 100);
            $transaction = $order->paymentTransaction()->create([
                'publisher_id' => $order->publisher_id,
                'gateway' => $gateway,
                'amount_cents' => $order->amount_cents,
                'gateway_amount_cents' => $gatewayAmountCents ?? $order->amount_cents,
                'commission_cents' => $commissionCents,
                'publisher_earning_cents' => $order->amount_cents - $commissionCents,
                'commission_percent' => $commissionPercent,
                'currency' => $order->currency,
                'status' => 'pending',
            ]);

            $transaction->earning()->create([
                'order_id' => $order->id,
                'publisher_id' => $order->publisher_id,
                'gross_amount_cents' => $order->amount_cents,
                'commission_cents' => $commissionCents,
                'payable_cents' => $order->amount_cents - $commissionCents,
                'currency' => $order->currency,
                'status' => 'awaiting_payment',
            ]);

            return $transaction;
        });
    }

    public function settle(Order $order, string $gateway, ?string $paymentId): bool
    {
        $transactionId = DB::transaction(function () use ($order, $gateway, $paymentId): ?int {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $transaction = $lockedOrder->paymentTransaction()->lockForUpdate()->first();

            if ($lockedOrder->status === 'paid') {
                if ($paymentId !== null && $lockedOrder->razorpay_payment_id !== $paymentId && $lockedOrder->stripe_payment_intent_id !== $paymentId) {
                    logger()->warning('A second payment was reported for an already paid LINKVIO order.', [
                        'order_id' => $lockedOrder->id,
                        'payment_id' => $paymentId,
                    ]);
                }

                return null;
            }

            if (! $transaction) {
                $transaction = $this->createPending($lockedOrder, $gateway);
            }
            if ($transaction->gateway !== $gateway) {
                logger()->warning('Payment gateway did not match the stored LINKVIO transaction.', [
                    'order_id' => $lockedOrder->id,
                    'transaction_gateway' => $transaction->gateway,
                    'reported_gateway' => $gateway,
                ]);

                return null;
            }
            if ($transaction->status !== 'pending') {
                logger()->warning('A payment was reported for a LINKVIO transaction that is no longer pending.', [
                    'order_id' => $lockedOrder->id,
                    'transaction_status' => $transaction->status,
                ]);

                return null;
            }
            if ($gateway !== 'wallet' && $paymentId !== null && PaymentTransaction::where('gateway_payment_id', $paymentId)
                ->whereKeyNot($transaction->id)
                ->exists()) {
                logger()->warning('A payment ID was already assigned to a different LINKVIO transaction.', [
                    'order_id' => $lockedOrder->id,
                    'payment_id' => $paymentId,
                ]);

                return null;
            }

            app(BuyerWalletLedgerService::class)->settleOrderDebit($lockedOrder, $transaction);
            $transaction->update([
                'status' => 'successful',
                'gateway_payment_id' => $paymentId,
                'paid_at' => $transaction->paid_at ?? now(),
                'failure_reason' => null,
            ]);
            $lockedOrder->update([
                'status' => 'paid',
                'paid_at' => $lockedOrder->paid_at ?? now(),
                ...($gateway === 'razorpay' ? ['razorpay_payment_id' => $paymentId] : []),
                ...($gateway === 'stripe' ? ['stripe_payment_intent_id' => $paymentId] : []),
            ]);
            $transaction->earning()->updateOrCreate([], [
                'order_id' => $lockedOrder->id,
                'publisher_id' => $lockedOrder->publisher_id,
                'gross_amount_cents' => $transaction->amount_cents,
                'commission_cents' => $transaction->commission_cents,
                'payable_cents' => $transaction->publisher_earning_cents,
                'currency' => $transaction->currency,
                'status' => 'pending',
                'available_at' => null,
            ]);

            return $transaction->id;
        });

        if ($transactionId === null) {
            return false;
        }

        return true;
    }

    public function fail(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status === 'paid') {
                return;
            }

            $transaction = $lockedOrder->paymentTransaction()->lockForUpdate()->first();
            if ($transaction && $transaction->status === 'pending') {
                $transaction->update(['status' => 'failed', 'failure_reason' => $reason]);
                $transaction->earning()->update(['status' => 'void']);
                $lockedOrder->update(['status' => 'payment_failed']);
            }
            app(BuyerWalletLedgerService::class)->releaseOrderDebit($lockedOrder);
        });
    }

    public function cancel(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $transaction = $lockedOrder->paymentTransaction()->lockForUpdate()->first();
            if ($transaction && $transaction->status === 'pending') {
                $transaction->update(['status' => 'canceled']);
                $transaction->earning()->update(['status' => 'void']);
            }
            app(BuyerWalletLedgerService::class)->releaseOrderDebit($lockedOrder);
        });
    }

    public function releaseEarning(Order $order): void
    {
        $transactionId = DB::transaction(function () use ($order): ?int {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== 'paid') {
                if ($lockedOrder->status !== 'completed') {
                    return null;
                }
            }
            $article = $lockedOrder->article()->first();
            if ($article && $article->status !== 'published') {
                return null;
            }
            if (! $article && $lockedOrder->status !== 'completed') {
                return null;
            }

            $transaction = $lockedOrder->paymentTransaction()->lockForUpdate()->first();
            $earning = $transaction?->earning()->lockForUpdate()->first();
            if (! $transaction || ! $earning || $transaction->status !== 'successful' || $earning->status !== 'pending') {
                return null;
            }

            $earning->update([
                'status' => 'available',
                'available_at' => now(),
            ]);

            return $transaction->id;
        });

        if ($transactionId !== null) {
            $transaction = PaymentTransaction::with(['earning', 'publisher.publisherProfile'])->findOrFail($transactionId);
            app(RazorpayRouteTransferService::class)->transferIfEligible($transaction);
        }
    }
}
