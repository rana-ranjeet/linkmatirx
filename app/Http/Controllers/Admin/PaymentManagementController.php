<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\PublisherPayoutRequest;
use App\Models\PublisherEarning;
use App\Models\WalletTransaction;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentManagementController extends Controller
{
    public function index(): View
    {
        $totals = PaymentTransaction::query()
            ->where('status', 'successful')
            ->selectRaw('currency, SUM(amount_cents) as gross_cents, SUM(commission_cents) as commission_cents, SUM(publisher_earning_cents) as publisher_cents')
            ->groupBy('currency')
            ->get()
            ->keyBy('currency');

        return view('admin.payments.index', [
            'totals' => $totals,
            'transactions' => PaymentTransaction::with(['order.website', 'order.advertiser', 'publisher'])
                ->latest()
                ->paginate(15, ['*'], 'transactions_page'),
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
                $lockedEarning->status === 'pending'
                    && $order->paymentTransaction()->where('status', 'successful')->exists()
                    && (! $article || $article->status === 'published'),
                409,
                'This earning can only be released after its paid order is complete and any article has been published.',
            );

            $order->update(['status' => 'completed']);
        });

        app(\App\Services\PaymentLedgerService::class)->releaseEarning($earning->order);

        return back()->with('status', 'The completed order earning is now available to its publisher.');
    }
}
