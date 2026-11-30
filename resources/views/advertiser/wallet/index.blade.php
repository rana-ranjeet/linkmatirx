@extends('layouts.site')

@section('title', 'Buyer wallet')

@section('content')
    <section class="orders-page">
        <div class="orders-heading">
            <div><p class="eyebrow">Buyer workspace</p><h1>Wallet</h1><p>Add funds, review your balance, and track payments.</p></div>
            <a class="btn btn-outline-primary" href="{{ route('advertiser.dashboard') }}">Back to dashboard</a>
        </div>

        @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
        <div class="payment-summary-grid">
            <article class="publisher-stat-card"><span>Available balance</span><strong>INR {{ number_format($availableBalancePaise / 100, 2) }}</strong><small>Wallet funds ready to use</small></article>
            <article class="publisher-stat-card"><span>Total funds added</span><strong>INR {{ number_format($totalAddedPaise / 100, 2) }}</strong><small>Successful deposits</small></article>
            <article class="publisher-stat-card"><span>Total amount spent</span><strong>INR {{ number_format($totalSpentPaise / 100, 2) }}</strong><small>Successful wallet payments</small></article>
            <article class="publisher-stat-card"><span>Pending transactions</span><strong>{{ number_format($pendingTransactions) }}</strong><small>Awaiting payment confirmation</small></article>
        </div>

        <section class="publisher-dashboard-panel">
            <h2>Add funds</h2>
            <p>Choose an amount or enter a custom amount. Deposits are credited after server-side Razorpay confirmation.</p>
            <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Suggested amounts">
                @foreach ([500, 1000, 2000, 5000, 10000] as $suggestedAmount)
                    <button class="btn btn-outline-primary" type="button" data-wallet-amount="{{ $suggestedAmount }}">{{ '₹'.number_format($suggestedAmount) }}</button>
                @endforeach
            </div>
            <form method="POST" action="{{ route('advertiser.wallet.deposits.store') }}" class="form-stack">
                @csrf
                <input type="hidden" name="request_token" value="{{ $requestToken }}">
                <div>
                    <label class="form-label" for="wallet-amount">Custom amount (INR)</label>
                    <input class="form-control" id="wallet-amount" name="amount" type="number" min="{{ number_format($settings->minimum_wallet_topup_paise / 100, 2, '.', '') }}" max="{{ number_format($settings->maximum_wallet_topup_paise / 100, 2, '.', '') }}" step="0.01" value="{{ old('amount') }}" required>
                    <small class="form-hint">Minimum ₹{{ number_format($settings->minimum_wallet_topup_paise / 100, 2) }} · Maximum ₹{{ number_format($settings->maximum_wallet_topup_paise / 100, 2) }}</small>
                    @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-primary align-self-start" type="submit">Add funds with Razorpay</button>
            </form>
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Recent wallet transactions</h2>
            @if ($recentTransactions->isEmpty())
                <p>No wallet transactions yet.</p>
            @else
                <ul class="list-unstyled">
                    @foreach ($recentTransactions as $transaction)
                        <li class="py-2 border-bottom">
                            <strong>{{ str($transaction->type)->headline() }}</strong> · {{ $transaction->description }}
                            · {{ $transaction->type === 'debit' ? '−' : '+' }}₹{{ number_format($transaction->amount_paise / 100, 2) }}
                            · {{ str($transaction->status)->headline() }}
                            <small class="d-block">{{ $transaction->created_at->format('M j, Y H:i') }} · {{ $transaction->transaction_id }}</small>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Transaction history</h2>
            <form method="GET" action="{{ route('advertiser.wallet.index') }}" class="form-row align-items-end mb-3">
                <div><label class="form-label" for="wallet-from">From</label><input class="form-control" id="wallet-from" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}"></div>
                <div><label class="form-label" for="wallet-to">To</label><input class="form-control" id="wallet-to" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}"></div>
                <div><label class="form-label" for="wallet-type">Type</label><select class="form-select" id="wallet-type" name="type"><option value="">All types</option>@foreach (['credit', 'debit', 'refund'] as $type)<option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ str($type)->headline() }}</option>@endforeach</select></div>
                <div><label class="form-label" for="wallet-status">Status</label><select class="form-select" id="wallet-status" name="status"><option value="">All statuses</option>@foreach (['pending', 'successful', 'failed', 'canceled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ str($status)->headline() }}</option>@endforeach</select></div>
                <div><button class="btn btn-outline-primary" type="submit">Filter</button> <a class="btn btn-link" href="{{ route('advertiser.wallet.index') }}">Clear</a></div>
            </form>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Transaction ID</th><th>Date &amp; time</th><th>Type / description</th><th>Amount</th><th>Method</th><th>Status</th><th>Opening</th><th>Closing</th></tr></thead>
                    <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>{{ $transaction->transaction_id }}@if($transaction->gateway_payment_id)<small class="d-block">Razorpay {{ $transaction->gateway_payment_id }}</small>@endif</td>
                            <td>{{ $transaction->created_at->format('M j, Y H:i') }}</td>
                            <td>{{ str($transaction->type)->headline() }}<small class="d-block">{{ $transaction->description }}</small></td>
                            <td>{{ $transaction->type === 'debit' ? '−' : '+' }}₹{{ number_format($transaction->amount_paise / 100, 2) }}
                                @if ($transaction->type === 'credit' && $transaction->status === 'pending' && $transaction->gateway_order_id)
                                    <a class="d-block" href="{{ route('advertiser.wallet.deposits.checkout', $transaction) }}">Continue payment</a>
                                @endif
                            </td>
                            <td>{{ $transaction->payment_method ? str($transaction->payment_method)->headline() : '—' }}</td>
                            <td>{{ str($transaction->status)->headline() }}</td>
                            <td>{{ $transaction->opening_balance_paise === null ? '—' : '₹'.number_format($transaction->opening_balance_paise / 100, 2) }}</td>
                            <td>{{ $transaction->closing_balance_paise === null ? '—' : '₹'.number_format($transaction->closing_balance_paise / 100, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8">No wallet transactions match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $transactions->links() }}
        </section>
    </section>
    <script>
        document.querySelectorAll('[data-wallet-amount]').forEach((button) => {
            button.addEventListener('click', () => {
                document.getElementById('wallet-amount').value = button.dataset.walletAmount;
            });
        });
    </script>
@endsection
