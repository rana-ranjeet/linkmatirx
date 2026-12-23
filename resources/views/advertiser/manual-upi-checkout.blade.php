@extends('layouts.site')

@section('title', 'Manual UPI payment for order #'.$order->id)

@section('content')
    <section class="section-space">
        <div class="container form-page">
            <div class="form-panel form-stack">
                <p class="eyebrow">Order #{{ $order->id }} · {{ $order->website->domain }}</p>
                <h1 class="h2">Pay via Manual UPI</h1>
                <p>Pay the complete amount below. Your order remains pending until an administrator verifies the actual bank credit.</p>
                <dl>
                    <div><dt>Amount due</dt><dd><strong>{{ $order->currency }} {{ number_format($order->amount_cents / 100, 2) }}</strong></dd></div>
                    <div><dt>UPI ID</dt><dd><strong>{{ $order->paymentTransaction->manual_upi_id }}</strong></dd></div>
                    @if ($order->paymentTransaction->manual_upi_payee_name)
                        <div><dt>Payee name</dt><dd>{{ $order->paymentTransaction->manual_upi_payee_name }}</dd></div>
                    @endif
                </dl>
                <div class="alert alert-info">Transfer the exact order amount to the platform UPI ID, then submit the bank-generated UTR and a payment screenshot. The amount is not automatically split between bank accounts.</div>
                <form method="POST" action="{{ route('advertiser.checkout.manual-upi.store', $order) }}" enctype="multipart/form-data" class="form-stack">
                    @csrf
                    <div>
                        <label class="form-label" for="manual-upi-utr">UTR / transaction ID</label>
                        <input class="form-control" id="manual-upi-utr" name="utr" value="{{ old('utr') }}" maxlength="64" required>
                        @error('utr')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="manual-upi-screenshot">Payment screenshot</label>
                        <input class="form-control" id="manual-upi-screenshot" name="screenshot" type="file" accept="image/jpeg,image/png,image/webp" required>
                        @error('screenshot')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn btn-primary align-self-start" type="submit">Submit payment proof</button>
                </form>
            </div>
        </div>
    </section>
@endsection
