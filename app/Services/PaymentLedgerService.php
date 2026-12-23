<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\PublisherEarning;
use App\Notifications\OrderPaymentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentLedgerService
{
    public function createPending(Order $order, string $gateway, ?int $gatewayAmountCents = null): PaymentTransaction
    {
        return DB::transaction(function () use ($order, $gateway, $gatewayAmountCents): PaymentTransaction {
            $settings = PaymentSetting::current();
            $commissionPercent = (float) $settings->commission_percent;
            $publisherAllocationPercent = (float) $settings->publisher_allocation_percent;
            abort_unless(
                $commissionPercent >= 0
                    && $commissionPercent <= 100
                    && abs($commissionPercent + $publisherAllocationPercent - 100) < 0.001
                    && $settings->release_delay_hours >= 1
                    && $settings->release_delay_hours <= 8760,
                409,
                'Payment allocation and release settings are invalid.',
            );
            $commissionCents = (int) round($order->amount_cents * $commissionPercent / 100);
            $releaseDelayHours = (int) $settings->release_delay_hours;
            $transaction = $order->paymentTransaction()->create([
                'publisher_id' => $order->publisher_id,
                'gateway' => $gateway,
                'amount_cents' => $order->amount_cents,
                'gateway_amount_cents' => $gatewayAmountCents ?? $order->amount_cents,
                'commission_cents' => $commissionCents,
                'publisher_earning_cents' => $order->amount_cents - $commissionCents,
                'commission_percent' => $commissionPercent,
                'publisher_allocation_percent' => $publisherAllocationPercent,
                'release_delay_hours' => $releaseDelayHours,
                'manual_upi_id' => $gateway === 'manual_upi' ? $settings->manual_upi_id : null,
                'manual_upi_payee_name' => $gateway === 'manual_upi' ? $settings->manual_upi_payee_name : null,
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
                    logger()->warning('A second payment was reported for an already paid LINKMETRICS order.', [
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
                logger()->warning('Payment gateway did not match the stored LINKMETRICS transaction.', [
                    'order_id' => $lockedOrder->id,
                    'transaction_gateway' => $transaction->gateway,
                    'reported_gateway' => $gateway,
                ]);

                return null;
            }
            if ($transaction->status !== 'pending') {
                logger()->warning('A payment was reported for a LINKMETRICS transaction that is no longer pending.', [
                    'order_id' => $lockedOrder->id,
                    'transaction_status' => $transaction->status,
                ]);

                return null;
            }
            if ($gateway !== 'wallet' && $paymentId !== null && PaymentTransaction::where('gateway_payment_id', $paymentId)
                ->whereKeyNot($transaction->id)
                ->exists()) {
                logger()->warning('A payment ID was already assigned to a different LINKMETRICS transaction.', [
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
                'payment_status' => 'paid',
                'order_status' => 'pending',
                'payout_status' => $gateway === 'manual_upi' ? 'held' : 'pending',
                'transaction_id' => $lockedOrder->transaction_id ?: (string) Str::uuid(),
                'publisher_amount_cents' => $transaction->publisher_earning_cents,
                'platform_commission_cents' => $transaction->commission_cents,
                ...($gateway === 'razorpay' ? ['razorpay_payment_id' => $paymentId] : []),
                ...($gateway === 'stripe' ? ['stripe_payment_intent_id' => $paymentId] : []),
            ]);
            $lockedOrder->histories()->create([
                'event' => 'payment_confirmed',
                'details' => [
                    'transaction_id' => $lockedOrder->transaction_id,
                    'amount_cents' => $transaction->amount_cents,
                    'currency' => $transaction->currency,
                ],
            ]);
            $transaction->earning()->updateOrCreate([], [
                'order_id' => $lockedOrder->id,
                'publisher_id' => $lockedOrder->publisher_id,
                'gross_amount_cents' => $transaction->amount_cents,
                'commission_cents' => $transaction->commission_cents,
                'payable_cents' => $transaction->publisher_earning_cents,
                'currency' => $transaction->currency,
                'status' => $gateway === 'manual_upi' ? 'held' : 'pending',
                'available_at' => null,
            ]);

            return $transaction->id;
        });

        if ($transactionId === null) {
            return false;
        }

        $paidOrder = Order::with(['advertiser', 'publisher'])->findOrFail($order->id);
        $paidOrder->advertiser->notify(new OrderPaymentNotification(
            $paidOrder,
            $gateway === 'manual_upi'
                ? 'Your Manual UPI payment for order #'.$paidOrder->id.' was verified and publisher funds are held in escrow.'
                : 'Payment successful! Your payment is secured. Waiting for admin approval.',
        ));
        $paidOrder->publisher->notify(new OrderPaymentNotification(
            $paidOrder,
            $gateway === 'manual_upi'
                ? 'Buyer payment for order #'.$paidOrder->id.' was verified. Your publisher allocation is held in escrow.'
                : 'Buyer payment for order #'.$paidOrder->id.' is secured in escrow and is waiting for admin approval.',
        ));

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
                $lockedOrder->update(['status' => 'payment_failed', 'payment_status' => 'failed']);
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
            if ($lockedOrder->payment_status === 'pending') {
                $lockedOrder->update(['payment_status' => 'canceled']);
            }
            app(BuyerWalletLedgerService::class)->releaseOrderDebit($lockedOrder);
        });
    }

    public function releaseEarning(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== 'paid') {
                if ($lockedOrder->status !== 'completed') {
                    return;
                }
            }
            $article = $lockedOrder->article()->first();
            if ($article && $article->status !== 'published') {
                return;
            }
            if (! $article && $lockedOrder->status !== 'completed') {
                return;
            }

            $transaction = $lockedOrder->paymentTransaction()->lockForUpdate()->first();
            $earning = $transaction?->earning()->lockForUpdate()->first();
            if (! $transaction || ! $earning || $transaction->status !== 'successful' || $earning->status !== 'pending') {
                return;
            }

            $earning->update([
                'status' => 'available',
                'available_at' => now(),
            ]);
        });
    }
}
