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
use App\Services\EscrowPayoutService;
use App\Services\EscrowRefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentManagementController extends Controller
{
    public function index(): View
    {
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
                ->join('orders', 'orders.id', '=', 'payment_transactions.order_id')
                ->where('payment_transactions.status', 'successful')
                ->whereIn('orders.payout_status', ['pending', 'processing', 'failed'])
                ->selectRaw('payment_transactions.currency, SUM(payment_transactions.amount_cents) as amount_cents')
                ->groupBy('payment_transactions.currency')
                ->get()
                ->keyBy('currency'),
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
            'payoutRequests' => PublisherPayoutRequest::with(['publisher.publisherProfile', 'reviewer'])
                ->latest()
                ->paginate(15, ['*'], 'payouts_page'),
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
        ]);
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

    public function refundOrder(Order $order, Request $request, EscrowRefundService $refunds): RedirectResponse
    {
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
            } elseif ($validated['action'] === 'reject' && $locked->status === 'pending') {
                $locked->update([
                    'status' => 'rejected',
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'review_reason' => $validated['reason'],
                ]);
            } elseif ($validated['action'] === 'paid' && $locked->status === 'approved') {
                $locked->update([
                    'status' => 'paid',
                    'payout_reference' => $validated['payout_reference'],
                    'paid_at' => now(),
                ]);
            } else {
                abort(409, 'This payout request has already been processed or must be approved first.');
            }
        });

        return back()->with('status', 'Payout request updated.');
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
