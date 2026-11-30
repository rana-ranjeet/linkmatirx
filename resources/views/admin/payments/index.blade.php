@extends('layouts.site')

@section('title', 'Payments and payouts')

@section('content')
    <section class="orders-page">
        <div class="orders-heading">
            <div><p class="eyebrow">Admin workspace</p><h1>Payments &amp; payouts</h1><p>Payment ledger, platform commission, publisher earnings, and payout decisions.</p></div>
            <a class="btn btn-outline-primary" href="{{ route('admin.payments.settings.edit') }}">Payment settings</a>
        </div>

        <div class="payment-summary-grid">
            @forelse ($totals as $total)
                <article class="publisher-stat-card"><span>{{ $total->currency }} received</span><strong>{{ number_format($total->gross_cents / 100, 2) }}</strong><small>Successful buyer payments</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} commission</span><strong>{{ number_format($total->commission_cents / 100, 2) }}</strong><small>Platform revenue</small></article>
                <article class="publisher-stat-card"><span>{{ $total->currency }} publisher earnings</span><strong>{{ number_format($total->publisher_cents / 100, 2) }}</strong><small>Net payable to publishers</small></article>
            @empty
                <p>No successful transactions have been recorded.</p>
            @endforelse
        </div>
        <p>Payment status: {{ $transactionCounts['successful'] ?? 0 }} successful · {{ $transactionCounts['pending'] ?? 0 }} pending · {{ $transactionCounts['failed'] ?? 0 }} failed · {{ $transactionCounts['canceled'] ?? 0 }} canceled.</p>

        <section class="publisher-dashboard-panel">
            <h2>Payment transactions</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Order</th><th>Buyer / publisher</th><th>Gateway</th><th>Gross</th><th>Wallet applied</th><th>Gateway charged</th><th>Commission</th><th>Publisher net</th><th>Status</th><th>Payment reference</th></tr></thead>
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
                            <td>{{ str($transaction->status)->headline() }}</td>
                            <td>{{ $transaction->gateway_payment_id ?? $transaction->gateway_order_id ?? '—' }}@if($transaction->transfer_id)<small class="d-block">Transfer {{ $transaction->transfer_id }}</small>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="10">No payment transactions.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transactions->links() }}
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
                            <td>{{ $walletTransaction->created_at->format('M j, Y H:i') }}</td>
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
                                @if ($earning->status === 'pending' && $earning->transaction->status === 'successful' && (! $earning->order->article || $earning->order->article->status === 'published'))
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
                    <thead><tr><th>Publisher</th><th>Amount</th><th>Bank account</th><th>Status</th><th>Review / payout actions</th></tr></thead>
                    <tbody>
                    @forelse ($payoutRequests as $payout)
                        @php($profile = $payout->publisher->publisherProfile)
                        <tr>
                            <td>{{ $payout->publisher->name }}<small class="d-block">{{ $payout->publisher->email }}</small></td>
                            <td>{{ $payout->currency }} {{ number_format($payout->amount_cents / 100, 2) }}</td>
                            <td>
                                @if ($payout->account_number || $profile?->payout_account_number)
                                    {{ $payout->account_holder_name ?? $profile->payout_account_holder_name }} · {{ $payout->bank_name ?? $profile->payout_bank_name }}<br>
                                    Ending {{ substr($payout->account_number ?? $profile->payout_account_number, -4) }} · {{ $payout->ifsc_code ?? $profile->payout_ifsc_code }}
                                @else
                                    Bank details not available
                                @endif
                            </td>
                            <td>{{ str($payout->status)->headline() }}@if($payout->review_reason)<small class="d-block">{{ $payout->review_reason }}</small>@endif</td>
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
                                        <input class="form-control" name="payout_reference" placeholder="Bank transfer reference" maxlength="255" required>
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
                        <tr><td colspan="5">No payout requests.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $payoutRequests->links() }}
        </section>
    </section>
@endsection
