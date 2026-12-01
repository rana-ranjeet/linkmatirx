@extends('layouts.site')

@section('title', 'Payment settings')

@section('content')
    <section class="page-hero">
        <div class="container">
            <a class="back-link" href="{{ route('admin.dashboard') }}">&larr; Admin dashboard</a>
            <p class="eyebrow mt-3">Payments</p>
            <h1>Payment settings</h1>
            <p>Configure platform commission, settlement details, and Razorpay Route transfers for admin-approved orders.</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container form-page">
            <form method="POST" action="{{ route('admin.payments.settings.update') }}" class="form-panel form-stack">
                @csrf
                @method('PUT')
                <h2 class="h4">Platform settlement details</h2>
                <p>Bank account details are encrypted before being stored. They are never sent to the buyer checkout.</p>
                @if ($settings->admin_bank_account_number)
                    <p>Saved account ending in {{ substr($settings->admin_bank_account_number, -4) }}.</p>
                @endif
                <div><label class="form-label" for="admin-bank-holder">Bank account holder name</label><input id="admin-bank-holder" class="form-control" name="admin_bank_account_holder_name" maxlength="255" autocomplete="off">@error('admin_bank_account_holder_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-row">
                    <div><label class="form-label" for="admin-bank-name">Bank name</label><input id="admin-bank-name" class="form-control" name="admin_bank_name" maxlength="255" autocomplete="off">@error('admin_bank_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="admin-ifsc">IFSC code</label><input id="admin-ifsc" class="form-control" name="admin_ifsc_code" maxlength="11" autocomplete="off">@error('admin_ifsc_code')<p class="field-error">{{ $message }}</p>@enderror</div>
                </div>
                <div><label class="form-label" for="admin-bank-account">Bank account number</label><input id="admin-bank-account" class="form-control" name="admin_bank_account_number" type="password" inputmode="numeric" autocomplete="new-password">@error('admin_bank_account_number')<p class="field-error">{{ $message }}</p>@enderror</div>

                <h2 class="h4 mt-3">Razorpay configuration</h2>
                <div><label class="form-label" for="razorpay-key-id">Razorpay Key ID</label><input id="razorpay-key-id" class="form-control" name="razorpay_key_id" value="{{ old('razorpay_key_id', $razorpayKeyId) }}" maxlength="255" autocomplete="off">@error('razorpay_key_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                <p>Key Secret: <strong>{{ $razorpaySecretConfigured ? 'Configured in server environment' : 'Not configured' }}</strong>. Webhook secret: <strong>{{ $razorpayWebhookSecretConfigured ? 'Configured' : 'Not configured' }}</strong>.</p>
                <div class="alert alert-info">Secrets are never stored in the database or rendered in this page. Set <code>RAZORPAY_KEY_SECRET</code> and <code>RAZORPAY_WEBHOOK_SECRET</code> in the server <code>.env</code> and refresh config cache after changing them.</div>
                <h2 class="h4 mt-3">Buyer wallet top-up limits (INR)</h2>
                <div class="form-row">
                    <div><label class="form-label" for="minimum-wallet-topup">Minimum top-up (₹)</label><input id="minimum-wallet-topup" class="form-control" name="minimum_wallet_topup" type="number" min="1" step="0.01" value="{{ old('minimum_wallet_topup', number_format($settings->minimum_wallet_topup_paise / 100, 2, '.', '')) }}" required>@error('minimum_wallet_topup')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="maximum-wallet-topup">Maximum top-up (₹)</label><input id="maximum-wallet-topup" class="form-control" name="maximum_wallet_topup" type="number" min="1" step="0.01" value="{{ old('maximum_wallet_topup', number_format($settings->maximum_wallet_topup_paise / 100, 2, '.', '')) }}" required>@error('maximum_wallet_topup')<p class="field-error">{{ $message }}</p>@enderror</div>
                </div>
                @error('automatic_transfers_enabled')<p class="field-error">{{ $message }}</p>@enderror
                <div><label class="form-label" for="commission-percent">Admin commission (%)</label><input id="commission-percent" class="form-control" name="commission_percent" type="number" min="0" max="100" step="0.01" value="{{ old('commission_percent', $settings->commission_percent) }}" required>@error('commission_percent')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="form-check"><input type="hidden" name="automatic_transfers_enabled" value="0"><input class="form-check-input" id="automatic-transfers" type="checkbox" name="automatic_transfers_enabled" value="1" @checked(old('automatic_transfers_enabled', $settings->automatic_transfers_enabled))><label class="form-check-label" for="automatic-transfers">Enable Razorpay Route transfers initiated by admin approval</label></div>
                <small class="form-hint">Payouts remain disabled until enabled. Only Razorpay-paid orders with an admin-verified linked account can use Route transfers; other gateways need a supported payout provider.</small>
                <button class="btn btn-primary align-self-start" type="submit">Save payment settings</button>
            </form>
        </div>
    </section>
@endsection
