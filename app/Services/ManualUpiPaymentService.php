<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\ManualPaymentSubmission;
use App\Models\Order;
use App\Models\User;
use App\Notifications\FinancialActionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ManualUpiPaymentService
{
    public function submit(Order $order, User $buyer, string $utr, string $screenshotPath): ManualPaymentSubmission
    {
        return DB::transaction(function () use ($order, $buyer, $utr, $screenshotPath): ManualPaymentSubmission {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $lockedOrder->paymentTransaction()->lockForUpdate()->firstOrFail();
            abort_unless($lockedOrder->advertiser_id === $buyer->id, 404);
            abort_unless(
                $payment->gateway === 'manual_upi'
                    && $payment->status === 'pending'
                    && $lockedOrder->payment_status === 'pending'
                    && $lockedOrder->status === 'pending',
                409,
                'This order is not awaiting a Manual UPI payment submission.',
            );
            abort_if(
                $lockedOrder->manualPaymentSubmissions()->where('status', 'pending')->exists(),
                409,
                'A payment submission is already awaiting admin verification.',
            );

            $normalizedUtr = strtoupper(trim($utr));
            abort_if(
                ManualPaymentSubmission::query()->where('utr', $normalizedUtr)->exists(),
                409,
                'This UTR has already been submitted for another order.',
            );
            $submission = $lockedOrder->manualPaymentSubmissions()->create([
                'utr' => $normalizedUtr,
                'screenshot_path' => $screenshotPath,
                'status' => 'pending',
                'submitted_at' => now(),
            ]);
            $lockedOrder->histories()->create([
                'actor_id' => $buyer->id,
                'event' => 'manual_payment_submitted',
                'details' => ['submission_id' => $submission->id, 'utr' => $normalizedUtr],
            ]);
            $admins = User::query()->whereIn('role', [UserRole::Admin->value, UserRole::SuperAdmin->value])->get();
            Notification::send($admins, new FinancialActionNotification($lockedOrder, 'Manual UPI payment proof was submitted for order #'.$lockedOrder->id.'. Verify the bank credit before activating the order.'));

            return $submission;
        });
    }

    public function review(ManualPaymentSubmission $submission, User $admin, string $action, ?string $reason = null): ManualPaymentSubmission
    {
        return DB::transaction(function () use ($submission, $admin, $action, $reason): ManualPaymentSubmission {
            $lockedSubmission = ManualPaymentSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedSubmission->order_id);
            $payment = $order->paymentTransaction()->lockForUpdate()->firstOrFail();
            abort_unless($lockedSubmission->status === 'pending', 409, 'This payment submission has already been reviewed.');
            abort_unless($payment->gateway === 'manual_upi' && $payment->status === 'pending', 409, 'This order is no longer awaiting payment verification.');

            if ($action === 'approve') {
                abort_unless($payment->amount_cents === $order->amount_cents
                    && $payment->gateway_amount_cents === $order->amount_cents
                    && $payment->commission_cents + $payment->publisher_earning_cents === $payment->amount_cents,
                    409,
                    'The payment allocation does not match the complete order amount.',
                );
                $settled = app(PaymentLedgerService::class)->settle($order, 'manual_upi', $lockedSubmission->utr);
                abort_unless($settled, 409, 'The payment could not be recorded; verify that this UTR has not already been used.');
                $lockedSubmission->update([
                    'status' => 'approved',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ]);
                $order->histories()->create([
                    'actor_id' => $admin->id,
                    'event' => 'manual_payment_verified',
                    'details' => [
                        'submission_id' => $lockedSubmission->id,
                        'utr' => $lockedSubmission->utr,
                        'amount_cents' => $payment->amount_cents,
                    ],
                ]);
                app(FinancialLedgerService::class)->record(
                    'payment_verified',
                    'order-'.$order->id.'-payment-verified',
                    $payment->amount_cents,
                    $payment->currency,
                    $order,
                    $admin,
                    $payment->commission_cents,
                    $payment->publisher_earning_cents,
                    ['utr' => $lockedSubmission->utr],
                );
                app(FinancialLedgerService::class)->record(
                    'commission_allocated',
                    'order-'.$order->id.'-commission',
                    $payment->commission_cents,
                    $payment->currency,
                    $order,
                    $admin,
                    $payment->commission_cents,
                    0,
                );
                app(FinancialLedgerService::class)->record(
                    'publisher_escrow_held',
                    'order-'.$order->id.'-publisher-escrow',
                    $payment->publisher_earning_cents,
                    $payment->currency,
                    $order,
                    $admin,
                    0,
                    $payment->publisher_earning_cents,
                );

                return $lockedSubmission->fresh();
            }

            abort_unless($action === 'reject', 422, 'Invalid payment review action.');
            $lockedSubmission->update([
                'status' => 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ]);
            $order->histories()->create([
                'actor_id' => $admin->id,
                'event' => 'manual_payment_rejected',
                'details' => ['submission_id' => $lockedSubmission->id, 'reason' => $reason],
            ]);
            $order->advertiser->notify(new FinancialActionNotification($order, 'Your Manual UPI payment for order #'.$order->id.' was rejected. Please review the reason and submit a new payment proof.'));

            return $lockedSubmission->fresh();
        });
    }
}
