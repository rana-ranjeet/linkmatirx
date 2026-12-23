<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\PublisherPayoutRequest;
use App\Models\PublisherEarning;
use App\Models\WalletTransaction;
use App\Models\Order;
use App\Models\PublisherProfile;
use App\Models\PayoutHistory;
use App\Models\ManualPaymentSubmission;
use App\Services\EscrowPayoutService;
use App\Services\EscrowRefundService;
use App\Services\ManualUpiPaymentService;
use App\Services\OrderFinancialWorkflow;
use App\Services\PublisherBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentManagementController extends Controller
{
    public function index(PublisherBalanceService $balances): View
    {
        $payoutRequests = PublisherPayoutRequest::with(['publisher.publisherProfile', 'reviewer'])
            ->latest()
            ->paginate(15, ['*'], 'payouts_page');
        $payoutAvailableBalances = $payoutRequests->getCollection()->mapWithKeys(
            fn (PublisherPayoutRequest $payout): array => [
                $payout->id => $balances->summaries($payout->publisher)->get($payout->currency)['available_cents'] ?? 0,
            ],
        );
        $totals = PaymentTransaction::query()
            ->join('orders', 'orders.id', '=', 'payment_transactions.order_id')
            ->where('payment_transactions.status', 'successful')
            ->selectRaw('payment_transactions.currency, SUM(payment_transactions.amount_cents) as gross_cents, SUM(CASE WHEN orders.payment_status != ? THEN payment_transactions.commission_cents ELSE 0 END) as commission_cents, SUM(CASE WHEN orders.payment_status != ? THEN payment_transactions.publisher_earning_cents ELSE 0 END) as publisher_cents', ['refunded', 'refunded'])
            ->groupBy('payment_transactions.currency')
            ->get()
            ->keyBy('currency');

        return view('admin.payments.index', [
            'totals' => $totals,
            'escrowTotals' => PaymentTransaction::query()
                ->join('publisher_earnings', 'publisher_earnings.payment_transaction_id', '=', 'payment_transactions.id')
                ->where('publisher_earnings.status', 'held')
                ->selectRaw('publisher_earnings.currency, SUM(publisher_earnings.payable_cents) as amount_cents')
                ->groupBy('publisher_earnings.currency')
                ->get()
                ->keyBy('currency'),
            'pendingReleaseTotals' => PublisherEarning::query()
                ->where('status', 'pending_release')
                ->selectRaw('currency, SUM(payable_cents) as amount_cents')
                ->groupBy('currency')
                ->get()
                ->keyBy('currency'),
            'pendingBuyerApprovalTotals' => PublisherEarning::query()
                ->join('orders', 'orders.id', '=', 'publisher_earnings.order_id')
                ->where('publisher_earnings.status', 'held')
                ->where('orders.work_status', 'submitted')
                ->selectRaw('publisher_earnings.currency, SUM(publisher_earnings.payable_cents) as amount_cents')
                ->groupBy('publisher_earnings.currency')
                ->get()
                ->keyBy('currency'),
            'disputedTotals' => PublisherEarning::query()
                ->join('orders', 'orders.id', '=', 'publisher_earnings.order_id')
                ->where('orders.dispute_status', 'open')
                ->whereIn('publisher_earnings.status', ['held', 'pending_release'])
                ->selectRaw('publisher_earnings.currency, SUM(publisher_earnings.payable_cents) as amount_cents')
                ->groupBy('publisher_earnings.currency')
                ->get()
                ->keyBy('currency'),
            'pendingBuyerApprovalCount' => Order::query()->where('work_status', 'submitted')->count(),
            'openDisputes' => Order::with(['advertiser', 'publisher', 'website', 'paymentTransaction'])
                ->where('dispute_status', 'open')
                ->latest()
                ->paginate(15, ['*'], 'disputes_page'),
            'financialNotifications' => request()->user()->notifications()
                ->where('type', \App\Notifications\FinancialActionNotification::class)
                ->latest()
                ->limit(10)
                ->get(),
            'payoutTotals' => PayoutHistory::query()
                ->where('status', 'paid')
                ->selectRaw('currency, SUM(amount_cents) as amount_cents')
                ->groupBy('currency')
                ->get()
                ->keyBy('currency'),
            'pendingPayoutTotals' => PayoutHistory::query()
                ->whereIn('status', ['processing', 'pending'])
                ->selectRaw('currency, SUM(amount_cents) as amount_cents')
                ->groupBy('currency')
                ->get()
                ->keyBy('currency'),
            'failedPayoutCounts' => PayoutHistory::query()
                ->where('status', 'failed')
                ->count(),
            'refundedTotals' => PaymentTransaction::query()
                ->join('orders', 'orders.id', '=', 'payment_transactions.order_id')
                ->where('orders.payment_status', 'refunded')
                ->selectRaw('payment_transactions.currency, SUM(payment_transactions.amount_cents) as amount_cents')
                ->groupBy('payment_transactions.currency')
                ->get()
                ->keyBy('currency'),
            'transactions' => PaymentTransaction::with(['order.website', 'order.advertiser', 'order.payoutHistories', 'order.histories', 'publisher'])
                ->latest()
                ->paginate(15, ['*'], 'transactions_page'),
            'publisherProfiles' => PublisherProfile::with('user')
                ->where(function ($query): void {
                    $query->whereNotNull('payout_account_number')
                        ->orWhereNotNull('razorpay_linked_account_id');
                })
                ->latest()
                ->paginate(15, ['*'], 'accounts_page'),
            'payoutHistories' => PayoutHistory::with(['order.website', 'publisher', 'reviewer'])
                ->latest()
                ->paginate(15, ['*'], 'history_page'),
            'payoutRequests' => $payoutRequests,
            'payoutAvailableBalances' => $payoutAvailableBalances,
            'walletDeposits' => WalletTransaction::with('wallet.user')
                ->whereIn('type', ['credit', 'refund'])
                ->latest()
                ->paginate(15, ['*'], 'wallet_page'),
            'earnings' => PublisherEarning::with(['publisher', 'order.website', 'order.article', 'transaction'])
                ->latest()
                ->paginate(15, ['*'], 'earnings_page'),
            'transactionCounts' => PaymentTransaction::query()
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status'),
            'manualPaymentSubmissions' => ManualPaymentSubmission::with(['order.website', 'order.advertiser', 'order.paymentTransaction', 'reviewer'])
                ->latest('submitted_at')
                ->paginate(15, ['*'], 'manual_upi_page'),
        ]);
    }

    public function manualPaymentScreenshot(ManualPaymentSubmission $submission)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($submission->screenshot_path), 404);

        return $disk->response($submission->screenshot_path, null, [
            'Content-Type' => $disk->mimeType($submission->screenshot_path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public function reviewManualPayment(Request $request, ManualPaymentSubmission $submission, ManualUpiPaymentService $payments): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['nullable', 'required_if:action,reject', 'string', 'max:2000'],
        ]);
        $reviewed = $payments->review($submission, $request->user(), $validated['action'], $validated['reason'] ?? null);

        return back()->with('status', $reviewed->status === 'approved'
            ? 'Bank credit verified. The 20/80 allocation is recorded in escrow and the order is active.'
            : 'Manual UPI payment rejected. The buyer can submit corrected proof.');
    }

    public function approveOrder(Request $request, Order $order, EscrowPayoutService $payouts): RedirectResponse
    {
        $payout = $payouts->initiate($order, $request->user());

        return $this->payoutResponse($payout);
    }

    public function retryOrderPayout(Request $request, Order $order, EscrowPayoutService $payouts): RedirectResponse
    {
        $payout = $payouts->initiate($order, $request->user(), retry: true);

        return $this->payoutResponse($payout);
    }

    public function verifyPublisherPayout(PublisherProfile $profile): RedirectResponse
    {
        DB::transaction(function () use ($profile): void {
            $locked = PublisherProfile::query()->lockForUpdate()->findOrFail($profile->id);
            abort_unless(
                filled($locked->payout_account_holder_name)
                    && filled($locked->payout_account_number)
                    && filled($locked->payout_ifsc_code)
                    && filled($locked->razorpay_linked_account_id),
                409,
                'Complete bank details and a Razorpay linked account ID before verification.',
            );
            $locked->update(['payout_account_verified_at' => now()]);
        });

        Log::info('Publisher payout account verified by admin.', [
            'publisher_id' => $profile->user_id,
            'profile_id' => $profile->id,
        ]);

        return back()->with('status', 'Publisher payout account verified.');
    }

    public function refundOrder(Order $order, Request $request, EscrowRefundService $refunds, OrderFinancialWorkflow $workflow): RedirectResponse
    {
        if ($order->paymentTransaction?->gateway === 'manual_upi') {
            $validated = $request->validate([
                'refund_utr' => ['required', 'string', 'max:64', Rule::unique('orders', 'refund_transaction_id')],
            ]);
            $workflow->refundManualPayment($order, $request->user(), $validated['refund_utr']);

            return back()->with('status', 'Manual refund UTR recorded. The unreleased publisher allocation was reversed.');
        }

        $refundedOrder = $refunds->refund($order, $request->user()->id);
        if ($refundedOrder->refund_status === 'failed') {
            $failure = $refundedOrder->histories()->where('event', 'refund_failed')->latest()->first();

            return back()->with('payment-error', $failure?->details['reason'] ?? 'The provider rejected the refund.');
        }
        if ($refundedOrder->refund_status !== 'refunded') {
            return back()->with('status', 'Refund submitted and awaiting provider confirmation. The order remains unpaid only after the provider confirms it.');
        }

        return back()->with('status', 'Refund confirmed and recorded.');
    }

    public function updatePayout(Request $request, PublisherPayoutRequest $payout): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject', 'paid'])],
            'reason' => ['nullable', 'required_if:action,reject', 'string', 'max:2000'],
            'payout_reference' => ['nullable', 'required_if:action,paid', 'string', 'max:255', Rule::unique('publisher_payout_requests', 'payout_reference')],
        ]);

        DB::transaction(function () use ($request, $payout, $validated): void {
            $locked = PublisherPayoutRequest::query()->lockForUpdate()->findOrFail($payout->id);

            if ($validated['action'] === 'approve' && $locked->status === 'pending') {
                $locked->update([
                    'status' => 'approved',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_reason' => null,
                ]);
                app(\App\Services\FinancialLedgerService::class)->record(
                    'publisher_withdrawal_approved',
                    'payout-'.$locked->id.'-approved',
                    $locked->amount_cents,
                    $locked->currency,
                    actor: $request->user(),
                    publisherCents: $locked->amount_cents,
                    details: ['payout_request_id' => $locked->id],
                    publisher: $locked->publisher,
                );
            } elseif ($validated['action'] === 'reject' && $locked->status === 'pending') {
                $locked->update([
                    'status' => 'rejected',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_reason' => $validated['reason'],
                ]);
                app(\App\Services\FinancialLedgerService::class)->record(
                    'publisher_withdrawal_rejected',
                    'payout-'.$locked->id.'-rejected',
                    $locked->amount_cents,
                    $locked->currency,
                    actor: $request->user(),
                    publisherCents: $locked->amount_cents,
                    details: ['payout_request_id' => $locked->id, 'reason' => $validated['reason']],
                    publisher: $locked->publisher,
                );
            } elseif ($validated['action'] === 'paid' && $locked->status === 'approved') {
                abort_if(blank($locked->upi_id), 409, 'This payout has no saved UPI ID.');
                $locked->update([
                    'status' => 'paid',
                    'payout_reference' => $validated['payout_reference'],
                    'paid_at' => now(),
                ]);
                app(\App\Services\FinancialLedgerService::class)->record(
                    'publisher_withdrawal_paid',
                    'payout-'.$locked->id.'-paid',
                    $locked->amount_cents,
                    $locked->currency,
                    actor: $request->user(),
                    publisherCents: $locked->amount_cents,
                    details: ['payout_request_id' => $locked->id, 'upi_id' => $locked->upi_id, 'utr' => $validated['payout_reference']],
                    publisher: $locked->publisher,
                );
            } else {
                abort(409, 'This payout request has already been processed or must be approved first.');
            }
        });

        return back()->with('status', 'Payout request updated.');
    }

    public function resolveDispute(Request $request, Order $order, OrderFinancialWorkflow $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'resolution' => ['required', Rule::in(['release', 'refund'])],
            'refund_utr' => ['nullable', 'required_if:resolution,refund', 'string', 'max:64', Rule::unique('orders', 'refund_transaction_id')],
        ]);
        $workflow->resolveDispute($order, $request->user(), $validated['resolution'], $validated['refund_utr'] ?? null);

        return back()->with('status', $validated['resolution'] === 'refund'
            ? 'Refund UTR recorded and unreleased publisher allocation reversed.'
            : 'Dispute resolved. Publisher release is scheduled after the configured holding period.');
    }

    public function completeOrder(PublisherEarning $earning): RedirectResponse
    {
        DB::transaction(function () use ($earning): void {
            $lockedEarning = PublisherEarning::query()->lockForUpdate()->findOrFail($earning->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedEarning->order_id);
            $article = $order->article()->lockForUpdate()->first();

            abort_unless(
                in_array($lockedEarning->status, ['pending', 'transferred'], true)
                    && $order->paymentTransaction()->where('status', 'successful')->exists()
                    && (! $article || $article->status === 'published'),
                409,
                'This order can only be completed after payment and publication are confirmed.',
            );

            $order->update(['status' => 'completed']);
        });

        if ($earning->status === 'pending') {
            app(\App\Services\PaymentLedgerService::class)->releaseEarning($earning->order);
        }

        return back()->with('status', 'The completed order earning is now available to its publisher.');
    }

    private function payoutResponse(PayoutHistory $payout): RedirectResponse
    {
        if ($payout->status === 'failed') {
            return back()->with('payment-error', 'Payout failed: '.$payout->failure_reason);
        }
        if ($payout->status !== 'paid') {
            return back()->with('status', 'Payout submitted to Razorpay and is awaiting provider confirmation. It is not marked paid yet.');
        }

        return back()->with('status', 'Payout confirmed by Razorpay. The order is now accepted.');
    }
}
