@extends('layouts.site')

@section('title', 'Payments and payouts')

@section('content')
    <section class="orders-page">
        <div class="orders-heading">
            <div><p class="eyebrow">Admin workspace</p><h1>Payments &amp; payouts</h1><p>Payment ledger, platform commission, publisher earnings, and payout decisions.</p></div>
            <a class="btn btn-outline-primary" href="{{ route('admin.payments.settings.edit') }}">Payment settings</a>
        </div>
        @if (session('payment-error'))
            <div class="alert alert-danger" role="alert">{{ session('payment-error') }}</div>
        @endif
        @if ($financialNotifications->isNotEmpty())
            <section class="publisher-dashboard-panel">
                <h2>Financial alerts</h2>
                @foreach ($financialNotifications as $notification)
                    <p>{{ $notification->data['message'] ?? 'Financial review required.' }} <small><time data-local-time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->format('M j, Y H:i') }} UTC</time></small></p>
                @endforeach
            </section>
        @endif

        <div class="payment-summary-grid">
            @forelse ($totals as $total)
                <article class="publisher-stat-card"><span>{{ $total->currency }} received</span><strong>{{ number_format($total->gross_cents / 100, 2) }}</strong><small>Successful buyer payments</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} escrow held</span><strong>{{ number_format(($escrowTotals[$total->currency]->amount_cents ?? 0) / 100, 2) }}</strong><small>Publisher share held before buyer approval</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} pending buyer approval</span><strong>{{ number_format(($pendingBuyerApprovalTotals[$total->currency]->amount_cents ?? 0) / 100, 2) }}</strong><small>Work submitted for buyer review</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} pending release</span><strong>{{ number_format(($pendingReleaseTotals[$total->currency]->amount_cents ?? 0) / 100, 2) }}</strong><small>Approved work in its holding period</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} disputed</span><strong>{{ number_format(($disputedTotals[$total->currency]->amount_cents ?? 0) / 100, 2) }}</strong><small>Publisher funds paused for disputes</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} paid to publishers</span><strong>{{ number_format(($payoutTotals[$total->currency]->amount_cents ?? 0) / 100, 2) }}</strong><small>Provider-confirmed transfers</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} commission</span><strong>{{ number_format($total->commission_cents / 100, 2) }}</strong><small>Platform revenue</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} publisher earnings</span><strong>{{ number_format($total->publisher_cents / 100, 2) }}</strong><small>Net payable to publishers</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} pending payouts</span><strong>{{ number_format(($pendingPayoutTotals[$total->currency]->amount_cents ?? 0) / 100, 2) }}</strong><small>Awaiting provider confirmation</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} refunded</span><strong>{{ number_format(($refundedTotals[$total->currency]->amount_cents ?? 0) / 100, 2) }}</strong><small>Buyer wallet refunds</small></article>
            @empty
                <p>No successful transactions have been recorded.</p>
            @endforelse
        </div>
        <p>Payment status: {{ $transactionCounts['successful'] ?? 0 }} successful · {{ $transactionCounts['pending'] ?? 0 }} pending · {{ $transactionCounts['failed'] ?? 0 }} failed · {{ $transactionCounts['canceled'] ?? 0 }} canceled. Payouts failed: {{ $failedPayoutCounts }}.</p>
        <p>Work awaiting buyer approval: {{ $pendingBuyerApprovalCount }}.</p>

        <section class="publisher-dashboard-panel">
            <h2>Manual UPI payment verification</h2>
            <p>Approve only after confirming the matching bank credit. Approval records the platform commission and publisher escrow allocation internally; it does not split bank funds.</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Buyer / order</th><th>Amount</th><th>UTR</th><th>Screenshot</th><th>Status</th><th>Review</th></tr></thead>
                    <tbody>
                    @forelse ($manualPaymentSubmissions as $submission)
                        <tr>
                            <td>{{ $submission->order->advertiser->name }}<small class="d-block">#{{ $submission->order_id }} · {{ $submission->order->website->domain }}</small></td>
                            <td>{{ $submission->order->currency }} {{ number_format($submission->order->amount_cents / 100, 2) }}</td>
                            <td>{{ $submission->utr }}</td>
                            <td><a href="{{ route('admin.payments.manual-upi.screenshot', $submission) }}" target="_blank" rel="noopener noreferrer">View screenshot</a></td>
                            <td>{{ str($submission->status)->headline() }}<small class="d-block"><time data-local-time datetime="{{ $submission->submitted_at->toIso8601String() }}">{{ $submission->submitted_at->format('M j, Y H:i') }} UTC</time></small>@if($submission->rejection_reason)<small class="d-block">{{ $submission->rejection_reason }}</small>@endif</td>
                            <td>
                                @if ($submission->status === 'pending')
                                    <form method="POST" action="{{ route('admin.payments.manual-upi.review', $submission) }}" class="mb-2">
                                        @csrf @method('PATCH')<input type="hidden" name="action" value="approve">
                                        <button class="btn btn-sm btn-primary" type="submit">Verify bank credit &amp; approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.payments.manual-upi.review', $submission) }}" class="form-stack">
                                        @csrf @method('PATCH')<input type="hidden" name="action" value="reject">
                                        <input class="form-control" name="reason" placeholder="Reason for rejection" maxlength="2000" required>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Reject proof</button>
                                    </form>
                                @else
                                    {{ $submission->reviewer?->name ?? 'Reviewed' }} · {{ $submission->reviewed_at?->format('M j, Y H:i') }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No Manual UPI submissions.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $manualPaymentSubmissions->links() }}
        </section>

        <section class="publisher-dashboard-panel">
            <h2>Payment transactions</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Order</th><th>Buyer / publisher</th><th>Gateway</th><th>Gross</th><th>Wallet applied</th><th>Gateway charged</th><th>Commission</th><th>Publisher net</th><th>Payment / payout</th><th>Payment reference</th><th>Admin action</th></tr></thead>
                    <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>#{{ $transaction->order_id }} · {{ $transaction->order->website->domain }}</td>
                            <td>{{ $transaction->order->advertiser->name }} / {{ $transaction->publisher->name }}</td>
                            <td>{{ strtoupper($transaction->gateway) }}</td>
                            <td>{{ $transaction->currency }} {{ number_format($transaction->amount_cents / 100, 2) }}</td>
                            <td>{{ $transaction->currency }} {{ number_format(($transaction->amount_cents - $transaction->gateway_amount_cents) / 100, 2) }}</td>
                            <td>{{ $transaction->currency }} {{ number_format($transaction->gateway_amount_cents / 100, 2) }}</td>
                            <td>{{ $transaction->currency }} {{ number_format($transaction->commission_cents / 100, 2) }} ({{ number_format($transaction->commission_percent, 2) }}%)</td>
                            <td>{{ $transaction->currency }} {{ number_format($transaction->publisher_earning_cents / 100, 2) }}</td>
                            <td>{{ str($transaction->status)->headline() }}<small class="d-block">Payment: {{ str($transaction->order->payment_status)->headline() }}</small><small class="d-block">Payout: {{ str($transaction->order->payout_status)->headline() }}</small>@if($transaction->order->refund_status !== 'none')<small class="d-block">Refund: {{ str($transaction->order->refund_status)->headline() }}</small>@endif</td>
                            <td>{{ $transaction->gateway_payment_id ?? $transaction->gateway_order_id ?? '—' }}<small class="d-block">LINKMETRICS {{ $transaction->order->transaction_id }}</small>@if($transaction->transfer_id)<small class="d-block">Transfer {{ $transaction->transfer_id }}</small>@endif</td>
                            <td>
                                @if ($transaction->status === 'successful' && $transaction->order->payout_status === 'pending' && $transaction->order->payoutHistories->isEmpty())
                                    <form method="POST" action="{{ route('admin.payments.orders.approve', $transaction->order) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-primary" type="submit">Approve &amp; initiate payout</button>
                                    </form>
                                @elseif ($transaction->order->payout_status === 'failed')
                                    <form method="POST" action="{{ route('admin.payments.orders.retry', $transaction->order) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Retry failed payout</button>
                                    </form>
                                    <small>{{ $transaction->order->payoutHistories->last()?->failure_reason }}</small>
                                @elseif ($transaction->order->payout_status === 'pending' && $transaction->order->payoutHistories->isNotEmpty())
                                    <small>Waiting for provider confirmation. Do not retry until confirmed failed.</small>
                                @else
                                    —
                                @endif
                                @if ($transaction->gateway === 'manual_upi' && $transaction->status === 'successful' && $transaction->order->payment_status === 'paid' && in_array($transaction->order->paymentTransaction?->earning?->status, ['held', 'pending_release'], true) && $transaction->order->refund_status === 'none')
                                    <form method="POST" action="{{ route('admin.payments.orders.refund', $transaction->order) }}" class="mt-2 form-stack">
                                        @csrf
                                        <input class="form-control" name="refund_utr" placeholder="Manual refund UTR" maxlength="64" required>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Record full refund paid</button>
                                    </form>
                                @elseif ($transaction->gateway !== 'manual_upi' && $transaction->status === 'successful' && $transaction->order->payment_status === 'paid' && ! in_array($transaction->order->refund_status, ['processing', 'pending'], true) && ! in_array($transaction->order->payout_status, ['paid', 'processing'], true) && ! $transaction->order->payoutHistories->contains(fn ($payout) => in_array($payout->status, ['processing', 'pending'], true)))
                                    <form method="POST" action="{{ route('admin.payments.orders.refund', $transaction->order) }}" class="mt-2" onsubmit="return confirm('Issue a full refund for this order?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger" type="submit">{{ $transaction->order->refund_status === 'failed' ? 'Retry refund' : 'Process refund' }}</button>
                                    </form>
                                @elseif ($transaction->order->refund_status === 'pending')
                                    <small class="d-block">Refund awaiting provider confirmation</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11">No payment transactions.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transactions->links() }}
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Open disputes</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Order / buyer / publisher</th><th>Escrow</th><th>Reason</th><th>Admin resolution</th></tr></thead>
                    <tbody>
                    @forelse ($openDisputes as $order)
                        <tr>
                            <td>#{{ $order->id }} · {{ $order->website->domain }}<small class="d-block">{{ $order->advertiser->name }} / {{ $order->publisher->name }}</small></td>
                            <td>{{ $order->currency }} {{ number_format($order->paymentTransaction->publisher_earning_cents / 100, 2) }}</td>
                            <td>{{ $order->dispute_reason }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.payments.orders.dispute', $order) }}" class="form-stack mb-2">
                                    @csrf @method('PATCH')<input type="hidden" name="resolution" value="release">
                                    <button class="btn btn-sm btn-outline-primary" type="submit">Resolve for publisher</button>
                                </form>
                                <form method="POST" action="{{ route('admin.payments.orders.dispute', $order) }}" class="form-stack">
                                    @csrf @method('PATCH')<input type="hidden" name="resolution" value="refund">
                                    <input class="form-control" name="refund_utr" placeholder="Refund UTR after manual payment" maxlength="64" required>
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Resolve with full refund</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4">No open disputes.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $openDisputes->links() }}
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Publisher payout account verification</h2>
            <p>Bank account numbers and Razorpay account IDs are masked. Verify account ownership and the provider-linked account before enabling transfers.</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Publisher</th><th>Bank account</th><th>IFSC</th><th>Razorpay Route account</th><th>Verification</th><th>Admin action</th></tr></thead>
                    <tbody>
                    @forelse ($publisherProfiles as $profile)
                        <tr>
                            <td>{{ $profile->user->name }}<small class="d-block">{{ $profile->user->email }}</small></td>
                            <td>@if($profile->payout_account_number){{ $profile->payout_account_holder_name }} · {{ $profile->payout_bank_name }}<small class="d-block">Ending {{ substr($profile->payout_account_number, -4) }}</small>@else Bank details missing @endif</td>
                            <td>{{ $profile->payout_ifsc_code ?? '—' }}</td>
                            <td>{{ $profile->razorpay_linked_account_id ? substr($profile->razorpay_linked_account_id, 0, 4).'…'.substr($profile->razorpay_linked_account_id, -4) : '—' }}</td>
                            <td>{{ $profile->payout_account_verified_at ? 'Verified '.$profile->payout_account_verified_at->format('M j, Y') : 'Not verified' }}</td>
                            <td>
                                @unless ($profile->payout_account_verified_at)
                                    <form method="POST" action="{{ route('admin.payments.publishers.verify', $profile) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Verify payout account</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No publisher payout accounts submitted.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $publisherProfiles->links() }}
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Order payout transaction history</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Date</th><th>Order / publisher</th><th>Amount</th><th>Commission</th><th>Provider transfer</th><th>Status / failure</th></tr></thead>
                    <tbody>
                    @forelse ($payoutHistories as $payout)
                        <tr>
                            <td><time data-local-time datetime="{{ $payout->created_at->toIso8601String() }}">{{ $payout->created_at->format('M j, Y H:i') }} UTC</time></td>
                            <td>#{{ $payout->order_id }} · {{ $payout->order->website->domain }}<small class="d-block">{{ $payout->publisher->name }}</small></td>
                            <td>{{ $payout->currency }} {{ number_format($payout->amount_cents / 100, 2) }}</td>
                            <td>{{ $payout->currency }} {{ number_format($payout->commission_cents / 100, 2) }}</td>
                            <td>{{ $payout->provider_transfer_id ?? 'Awaiting provider reference' }}</td>
                            <td>{{ str($payout->status)->headline() }}@if($payout->failure_reason)<small class="d-block">{{ $payout->failure_reason }}</small>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No order payout attempts.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $payoutHistories->links() }}
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Buyer wallet deposits and refunds</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Buyer</th><th>Transaction</th><th>Amount</th><th>Type</th><th>Status</th><th>Payment reference</th><th>Date</th></tr></thead>
                    <tbody>
                    @forelse ($walletDeposits as $walletTransaction)
                        <tr>
                            <td>{{ $walletTransaction->wallet->user->name }}<small class="d-block">{{ $walletTransaction->wallet->user->email }}</small></td>
                            <td>{{ $walletTransaction->transaction_id }}</td>
                            <td>{{ $walletTransaction->wallet->currency }} {{ number_format($walletTransaction->amount_paise / 100, 2) }}</td>
                            <td>{{ str($walletTransaction->type)->headline() }}</td>
                            <td>{{ str($walletTransaction->status)->headline() }}</td>
                            <td>{{ $walletTransaction->gateway_payment_id ?? $walletTransaction->gateway_order_id ?? '—' }}</td>
                            <td><time data-local-time datetime="{{ $walletTransaction->created_at->toIso8601String() }}">{{ $walletTransaction->created_at->format('M j, Y H:i') }} UTC</time></td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No wallet deposits or refunds.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $walletDeposits->links() }}
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Publisher earnings</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Publisher</th><th>Order</th><th>Gross</th><th>Commission</th><th>Net earnings</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($earnings as $earning)
                        <tr>
                            <td>{{ $earning->publisher->name }}</td>
                            <td>#{{ $earning->order_id }} · {{ $earning->order->website->domain }}</td>
                            <td>{{ $earning->currency }} {{ number_format($earning->gross_amount_cents / 100, 2) }}</td>
                            <td>{{ $earning->currency }} {{ number_format($earning->commission_cents / 100, 2) }}</td>
                            <td>{{ $earning->currency }} {{ number_format($earning->payable_cents / 100, 2) }}</td>
                            <td>
                                {{ str($earning->status)->replace('_', ' ')->headline() }}
                                @if (in_array($earning->status, ['pending', 'transferred'], true) && $earning->transaction->status === 'successful' && (! $earning->order->article || $earning->order->article->status === 'published') && $earning->order->status !== 'completed')
                                    <form method="POST" action="{{ route('admin.payments.earnings.complete', $earning) }}" class="mt-2">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Complete order &amp; release</button>
                                    </form>
                                @elseif ($earning->status === 'pending' && $earning->order->article)
                                    <small class="d-block">Awaiting publication approval</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No publisher earnings.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $earnings->links() }}
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Publisher payout requests</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Publisher</th><th>Available balance</th><th>Withdrawal amount</th><th>UPI ID</th><th>Transaction UTR / status</th><th>Review / payout actions</th></tr></thead>
                    <tbody>
                    @forelse ($payoutRequests as $payout)
                        @php($profile = $payout->publisher->publisherProfile)
                        <tr>
                            <td>{{ $payout->publisher->name }}<small class="d-block">{{ $payout->publisher->email }}</small></td>
                            <td>{{ $payout->currency }} {{ number_format(($payoutAvailableBalances[$payout->id] ?? 0) / 100, 2) }}</td>
                            <td>{{ $payout->currency }} {{ number_format($payout->amount_cents / 100, 2) }}</td>
                            <td>{{ $payout->upi_id ?? 'UPI ID not available' }}</td>
                            <td>{{ str($payout->status)->headline() }}@if($payout->payout_reference)<small class="d-block">UTR {{ $payout->payout_reference }}</small>@endif @if($payout->review_reason)<small class="d-block">{{ $payout->review_reason }}</small>@endif</td>
                            <td>
                                @if ($payout->status === 'pending')
                                    <form method="POST" action="{{ route('admin.payments.payouts.update', $payout) }}" class="d-inline">
                                        @csrf @method('PATCH')<input type="hidden" name="action" value="approve">
                                        <button class="btn btn-sm btn-outline-primary" type="submit">Approve</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.payments.payouts.update', $payout) }}" class="form-stack">
                                        @csrf @method('PATCH')<input type="hidden" name="action" value="reject">
                                        <input class="form-control" name="reason" placeholder="Rejection reason" maxlength="2000" required>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
                                    </form>
                                @elseif ($payout->status === 'approved')
                                    <form method="POST" action="{{ route('admin.payments.payouts.update', $payout) }}" class="form-stack">
                                        @csrf @method('PATCH')<input type="hidden" name="action" value="paid">
                                        <input class="form-control" name="payout_reference" placeholder="Actual UPI transaction UTR" maxlength="255" required>
                                        <button class="btn btn-sm btn-primary" type="submit">Mark paid</button>
                                    </form>
                                @elseif ($payout->payout_reference)
                                    Reference: {{ $payout->payout_reference }}
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No payout requests.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $payoutRequests->links() }}
        </section>
    </section>
@endsection
