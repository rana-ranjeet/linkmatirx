@extends('layouts.site')

@section('title', 'Publisher payments')

@section('content')
    <section class="orders-page">
        <div class="orders-heading">
            <div><p class="eyebrow">Publisher workspace</p><h1>Earnings &amp; payouts</h1><p>View payment history, balances, and request a manual payout.</p></div>
            <a class="btn btn-outline-primary" href="{{ route('profile.edit') }}#payout-details">Manage bank details</a>
        </div>

        @if ($balances->isNotEmpty())
            <div class="payment-summary-grid">
                @foreach ($balances as $balance)
                    <article class="publisher-stat-card"><span>{{ $balance['currency'] }} total earnings</span><strong>{{ number_format($balance['total_earnings_cents'] / 100, 2) }}</strong><small>All successful guest post and link placement orders</small></article>
                    <article class="publisher-stat-card"><span>{{ $balance['currency'] }} pending</span><strong>{{ number_format($balance['pending_earnings_cents'] / 100, 2) }}</strong><small>Payment or transfer confirmation pending</small></article>
                    <article class="publisher-stat-card"><span>{{ $balance['currency'] }} processing</span><strong>{{ number_format($balance['processing_cents'] / 100, 2) }}</strong><small>Transfer or approved payout processing</small></article>
                    <article class="publisher-stat-card"><span>{{ $balance['currency'] }} available</span><strong>{{ number_format($balance['available_cents'] / 100, 2) }}</strong><small>Withdrawable · {{ number_format($balance['pending_payout_cents'] / 100, 2) }} payout requests in progress</small></article>
                    <article class="publisher-stat-card"><span>{{ $balance['currency'] }} withdrawn</span><strong>{{ number_format($balance['total_withdrawn_cents'] / 100, 2) }}</strong><small>Manual payouts paid and transfers completed</small></article>
                @endforeach
            </div>
        @else
            <div class="orders-empty"><h2>No earnings yet</h2><p>Publisher earnings will be recorded after a buyer payment succeeds.</p></div>
        @endif

        <section class="publisher-dashboard-panel">
            <h2>Request a payout</h2>
            @if ($profile?->payout_account_verified_at)
                <p class="text-success">Your payout account has been verified by an administrator.</p>
            @else
                <p class="text-warning">Your payout account must be verified before an order payout can be initiated. <a href="{{ route('profile.edit') }}#payout-details">Review payout details</a>.</p>
            @endif
            @if ($balances->filter(fn ($balance) => $balance['available_cents'] > 0)->isNotEmpty())
                <form method="POST" action="{{ route('publisher.payments.payouts.store') }}" class="form-stack">
                    @csrf
                    <input type="hidden" name="request_token" value="{{ $requestToken }}">
                    <div><label class="form-label" for="payout-currency">Currency</label><select class="form-select" id="payout-currency" name="currency" required>
                        @foreach ($balances as $currency => $balance)
                            @if ($balance['available_cents'] > 0)
                                <option value="{{ $currency }}" @selected(old('currency') === $currency)>{{ $currency }} · available {{ number_format($balance['available_cents'] / 100, 2) }}</option>
                            @endif
                        @endforeach
                    </select>@error('currency')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="payout-amount">Amount</label><input class="form-control" id="payout-amount" name="amount" type="number" min="0.01" step="0.01" required>@error('amount')<p class="field-error">{{ $message }}</p>@enderror</div>
                    @error('payout_details')<p class="field-error">{{ $message }} <a href="{{ route('profile.edit') }}#payout-details">Add bank details</a>.</p>@enderror
                    <button class="btn btn-primary align-self-start" type="submit">Submit payout request</button>
                </form>
            @else
                <p>There is no available balance to withdraw.</p>
                <p>Manual payouts require saved bank details. <a href="{{ route('profile.edit') }}#payout-details">Manage your bank details</a>.</p>
            @endif
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Payment history</h2>
            <p>Publisher earnings move from pending to available only after the order reaches the published state.</p>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Date</th><th>Order</th><th>Gross order</th><th>Commission</th><th>Your earnings</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($earnings as $earning)
                        <tr>
                            <td>{{ $earning->created_at->format('M j, Y') }}</td>
                            <td>#{{ $earning->order_id }} · {{ $earning->order->website->domain }}</td>
                            <td>{{ $earning->currency }} {{ number_format($earning->gross_amount_cents / 100, 2) }}</td>
                            <td>{{ $earning->currency }} {{ number_format($earning->commission_cents / 100, 2) }}</td>
                            <td>{{ $earning->currency }} {{ number_format($earning->payable_cents / 100, 2) }}</td>
                            <td>{{ str($earning->status)->replace('_', ' ')->headline() }} · {{ strtoupper($earning->transaction->gateway) }} {{ str($earning->transaction->status)->headline() }}@if($earning->transaction->failure_reason)<small class="d-block">{{ $earning->transaction->failure_reason }}</small>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No payment history.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $earnings->links() }}
        </section>

        <section class="publisher-dashboard-panel mt-4">
            <h2>Payout request history</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Requested</th><th>Amount</th><th>Status</th><th>Admin note / reference</th></tr></thead>
                    <tbody>
                    @forelse ($payouts as $payout)
                        <tr><td>{{ $payout->created_at->format('M j, Y') }}</td><td>{{ $payout->currency }} {{ number_format($payout->amount_cents / 100, 2) }}</td><td>{{ str($payout->status)->headline() }}</td><td>{{ $payout->review_reason ?? $payout->payout_reference ?? '—' }}</td></tr>
                    @empty
                        <tr><td colspan="4">No payout requests submitted.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $payouts->links() }}
        </section>
    </section>
@endsection
