<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ManualPaymentSubmission;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\PublisherEarning;
use App\Models\User;
use App\Notifications\FinancialActionNotification;
use App\Notifications\OrderPaymentNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class OrderFinancialWorkflow
{
    public function submitWork(Order $order, User $publisher): Order
    {
        return DB::transaction(function () use ($order, $publisher): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $earning = $locked->paymentTransaction()->lockForUpdate()->firstOrFail()->earning()->lockForUpdate()->firstOrFail();
            abort_unless($locked->publisher_id === $publisher->id, 404);
            abort_unless($locked->paymentTransaction->gateway === 'manual_upi' && $locked->paymentTransaction->status === 'successful' && $locked->payment_status === 'paid', 409, 'Work can only be submitted after Manual UPI payment is verified.');
            abort_unless(in_array($earning->status, ['held'], true) && $locked->dispute_status === 'none', 409, 'This order is not eligible for work submission.');
            abort_unless(in_array($locked->work_status, ['pending', 'revision_requested'], true), 409, 'Work has already been submitted for this order.');

            $locked->update(['work_status' => 'submitted', 'work_submitted_at' => now()]);
            $locked->histories()->create([
                'actor_id' => $publisher->id,
                'event' => 'work_submitted',
                'details' => [],
            ]);
            $locked->advertiser->notify(new OrderPaymentNotification($locked, 'The publisher submitted work for order #'.$locked->id.'. Please review it and approve, request a revision, or raise a dispute.'));

            return $locked->fresh();
        });
    }

    public function approveWork(Order $order, User $buyer): Order
    {
        return DB::transaction(function () use ($order, $buyer): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $locked->paymentTransaction()->lockForUpdate()->firstOrFail();
            $earning = $payment->earning()->lockForUpdate()->firstOrFail();
            abort_unless($locked->advertiser_id === $buyer->id, 404);
            abort_unless($payment->gateway === 'manual_upi' && $payment->status === 'successful' && $locked->payment_status === 'paid', 409, 'This order is not a verified Manual UPI order.');
            abort_unless($locked->work_status === 'submitted' && $locked->dispute_status === 'none' && $locked->refund_status === 'none', 409, 'This work cannot be approved while the order is disputed or under refund review.');
            abort_unless($earning->status === 'held', 409, 'Publisher funds are no longer held for this order.');

            $approvedAt = now();
            $releaseAt = $approvedAt->copy()->addHours((int) $payment->release_delay_hours);
            $locked->update([
                'work_status' => 'buyer_approved',
                'buyer_approved_at' => $approvedAt,
                'release_at' => $releaseAt,
                'payout_status' => 'pending_release',
            ]);
            $earning->update(['status' => 'pending_release', 'available_at' => $releaseAt]);
            $locked->histories()->create([
                'actor_id' => $buyer->id,
                'event' => 'buyer_approved_work',
                'details' => ['release_at' => $releaseAt->toISOString()],
            ]);
            app(FinancialLedgerService::class)->record(
                'publisher_release_scheduled',
                'order-'.$locked->id.'-release-scheduled',
                $earning->payable_cents,
                $earning->currency,
                $locked,
                $buyer,
                0,
                $earning->payable_cents,
                ['release_at' => $releaseAt->toISOString()],
            );
            $locked->publisher->notify(new OrderPaymentNotification($locked, 'The buyer approved work for order #'.$locked->id.'. Publisher funds are scheduled to release after the '.$payment->release_delay_hours.'-hour holding period.'));

            return $locked->fresh();
        });
    }

    public function requestRevision(Order $order, User $buyer, string $reason): Order
    {
        return DB::transaction(function () use ($order, $buyer, $reason): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($locked->advertiser_id === $buyer->id, 404);
            abort_unless($locked->paymentTransaction?->gateway === 'manual_upi' && $locked->payment_status === 'paid' && $locked->work_status === 'submitted' && $locked->dispute_status === 'none', 409, 'A revision cannot be requested for this order.');
            $earning = $locked->paymentTransaction->earning()->lockForUpdate()->firstOrFail();
            abort_unless($earning->status === 'held', 409, 'Work can no longer be revised for this order.');
            $locked->update([
                'work_status' => 'revision_requested',
                'buyer_approved_at' => null,
                'release_at' => null,
            ]);
            $earning->update(['status' => 'held', 'available_at' => null]);
            $locked->histories()->create([
                'actor_id' => $buyer->id,
                'event' => 'buyer_requested_revision',
                'details' => ['reason' => $reason],
            ]);
            $locked->publisher->notify(new OrderPaymentNotification($locked, 'The buyer requested a revision for order #'.$locked->id.': '.$reason));

            return $locked->fresh();
        });
    }

    public function raiseDispute(Order $order, User $buyer, string $reason): Order
    {
        return DB::transaction(function () use ($order, $buyer, $reason): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($locked->advertiser_id === $buyer->id, 404);
            abort_unless(
                $locked->paymentTransaction?->gateway === 'manual_upi'
                    && $locked->payment_status === 'paid'
                    && $locked->paymentTransaction?->status === 'successful'
                    && in_array($locked->work_status, ['submitted', 'buyer_approved'], true)
                    && $locked->dispute_status === 'none'
                    && $locked->refund_status === 'none',
                409,
                'A dispute cannot be opened for this order.',
            );
            $earning = $locked->paymentTransaction->earning()->lockForUpdate()->firstOrFail();
            abort_unless(in_array($earning->status, ['held', 'pending_release'], true), 409, 'The publisher funds have already been released.');
            $locked->update([
                'dispute_status' => 'open',
                'dispute_reason' => $reason,
                'release_at' => null,
                'payout_status' => 'held',
            ]);
            $earning->update(['status' => 'held', 'available_at' => null]);
            $locked->histories()->create([
                'actor_id' => $buyer->id,
                'event' => 'dispute_opened',
                'details' => ['reason' => $reason],
            ]);
            app(FinancialLedgerService::class)->record(
                'dispute_opened',
                'order-'.$locked->id.'-dispute-opened',
                $earning->payable_cents,
                $earning->currency,
                $locked,
                $buyer,
                0,
                $earning->payable_cents,
                ['reason' => $reason],
            );

            $admins = User::query()->whereIn('role', [UserRole::Admin->value, UserRole::SuperAdmin->value])->get();
            Notification::send($admins, new FinancialActionNotification($locked, 'A buyer opened a dispute for order #'.$locked->id.'. Review it before any publisher release.'));

            return $locked->fresh();
        });
    }

    public function resolveDispute(Order $order, User $admin, string $resolution, ?string $refundUtr = null): Order
    {
        return DB::transaction(function () use ($order, $admin, $resolution, $refundUtr): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless(
                $locked->dispute_status === 'open'
                    && $locked->paymentTransaction?->gateway === 'manual_upi'
                    && $locked->payment_status === 'paid'
                    && $locked->refund_status === 'none',
                409,
                'This order has no open Manual UPI dispute.',
            );
            $payment = $locked->paymentTransaction()->lockForUpdate()->firstOrFail();
            $earning = $payment->earning()->lockForUpdate()->firstOrFail();
            abort_unless(in_array($earning->status, ['held', 'pending_release'], true), 409, 'Disputed funds are not eligible for resolution.');

            if ($resolution === 'refund') {
                abort_unless(filled($refundUtr), 422, 'Enter the UTR for the manually paid refund.');
                $this->recordManualRefund($locked, $payment, $earning, $admin, $refundUtr);
                $event = 'dispute_resolved_refund';
            } else {
                abort_unless($resolution === 'release', 422, 'Invalid dispute resolution.');
                $releaseAt = now()->addHours((int) $payment->release_delay_hours);
                $locked->update([
                    'dispute_status' => 'resolved',
                    'dispute_resolved_at' => now(),
                    'work_status' => 'buyer_approved',
                    'buyer_approved_at' => $locked->buyer_approved_at ?? now(),
                    'release_at' => $releaseAt,
                    'payout_status' => 'pending_release',
                ]);
                $earning->update(['status' => 'pending_release', 'available_at' => $releaseAt]);
                app(FinancialLedgerService::class)->record(
                    'dispute_resolved_release',
                    'order-'.$locked->id.'-dispute-release',
                    $earning->payable_cents,
                    $earning->currency,
                    $locked,
                    $admin,
                    0,
                    $earning->payable_cents,
                    ['release_at' => $releaseAt->toISOString()],
                );
                $event = 'dispute_resolved_release';
            }

            $locked->histories()->create([
                'actor_id' => $admin->id,
                'event' => $event,
                'details' => ['resolution' => $resolution, 'refund_utr' => $refundUtr],
            ]);
            $locked->advertiser->notify(new OrderPaymentNotification($locked, 'Admin resolved the dispute for order #'.$locked->id.'.'));
            $locked->publisher->notify(new OrderPaymentNotification($locked, 'Admin resolved the dispute for order #'.$locked->id.'.'));

            return $locked->fresh();
        });
    }

    public function refundManualPayment(Order $order, User $admin, string $refundUtr): Order
    {
        return DB::transaction(function () use ($order, $admin, $refundUtr): Order {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $locked->paymentTransaction()->lockForUpdate()->firstOrFail();
            $earning = $payment->earning()->lockForUpdate()->firstOrFail();
            abort_unless(
                $payment->gateway === 'manual_upi'
                    && $payment->status === 'successful'
                    && $locked->payment_status === 'paid'
                    && in_array($earning->status, ['held', 'pending_release'], true)
                    && $locked->payout_status !== 'available'
                    && $locked->refund_status === 'none',
                409,
                'Only a fully paid order with unreleased Manual UPI publisher funds can be refunded.',
            );
            $this->recordManualRefund($locked, $payment, $earning, $admin, $refundUtr);
            $locked->histories()->create([
                'actor_id' => $admin->id,
                'event' => 'manual_refund_paid',
                'details' => ['refund_utr' => $refundUtr, 'amount_cents' => $payment->amount_cents],
            ]);

            return $locked->fresh();
        });
    }

    private function recordManualRefund(Order $order, PaymentTransaction $payment, PublisherEarning $earning, User $admin, string $refundUtr): void
    {
        abort_if(
            Order::query()->where('refund_transaction_id', $refundUtr)->exists()
                || ManualPaymentSubmission::query()->where('utr', strtoupper($refundUtr))->exists(),
            409,
            'This refund UTR has already been recorded.',
        );
        $earning->update(['status' => 'void', 'available_at' => null, 'transferred_at' => null]);
        $order->update([
            'dispute_status' => $order->dispute_status === 'open' ? 'resolved' : $order->dispute_status,
            'dispute_resolved_at' => $order->dispute_status === 'open' ? now() : $order->dispute_resolved_at,
            'refund_status' => 'refunded',
            'refund_transaction_id' => $refundUtr,
            'payment_status' => 'refunded',
            'status' => 'refunded',
            'order_status' => 'refunded',
            'payout_status' => 'refunded',
            'release_at' => null,
        ]);
        app(FinancialLedgerService::class)->record(
            'manual_refund_paid',
            'order-'.$order->id.'-manual-refund',
            $payment->amount_cents,
            $payment->currency,
            $order,
            $admin,
            $payment->commission_cents,
            $payment->publisher_earning_cents,
            ['refund_utr' => $refundUtr, 'reverses_unreleased_allocation' => true],
        );
    }

    public function releaseDue(): int
    {
        $earningIds = PublisherEarning::query()
            ->where('status', 'pending_release')
            ->whereNotNull('available_at')
            ->where('available_at', '<=', now())
            ->orderBy('id')
            ->pluck('id');
        $released = 0;

        foreach ($earningIds as $earningId) {
            $publisherId = DB::transaction(function () use ($earningId): ?int {
                $candidate = PublisherEarning::query()->find($earningId);
                if (! $candidate) {
                    return null;
                }
                $order = Order::query()->lockForUpdate()->findOrFail($candidate->order_id);
                $payment = $order->paymentTransaction()->lockForUpdate()->firstOrFail();
                $earning = PublisherEarning::query()->lockForUpdate()->findOrFail($earningId);
                if ($earning->status !== 'pending_release' || ! $earning->available_at?->isPast()) {
                    return null;
                }
                if (
                    $payment->status !== 'successful'
                    || $order->payment_status !== 'paid'
                    || $order->status !== 'paid'
                    || $order->work_status !== 'buyer_approved'
                    || $order->dispute_status === 'open'
                    || $order->refund_status !== 'none'
                    || in_array($order->order_status, ['canceled', 'cancelled', 'refunded'], true)
                    || $order->payout_status !== 'pending_release'
                ) {
                    return null;
                }

                $earning->update(['status' => 'available', 'available_at' => now()]);
                $order->update(['payout_status' => 'available']);
                $order->histories()->create(['event' => 'publisher_escrow_released', 'details' => ['amount_cents' => $earning->payable_cents]]);
                app(FinancialLedgerService::class)->record(
                    'publisher_escrow_released',
                    'order-'.$order->id.'-released',
                    $earning->payable_cents,
                    $earning->currency,
                    $order,
                    null,
                    0,
                    $earning->payable_cents,
                );

                return $order->publisher_id;
            });

            if ($publisherId !== null) {
                $earning = PublisherEarning::with('order')->findOrFail($earningId);
                $earning->publisher->notify(new OrderPaymentNotification($earning->order, 'Publisher funds for order #'.$earning->order_id.' are now available in your wallet.'));
                $released++;
            }
        }

        return $released;
    }
}
