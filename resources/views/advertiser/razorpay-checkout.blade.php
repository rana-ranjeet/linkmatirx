<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Secure checkout · LINKMETRICS</title>
</head>
<body>
    <main>
        <h1>Secure checkout</h1>
        <p>Order #{{ $order->id }} · {{ $website->domain }}</p>
        <p>{{ $order->currency }} {{ number_format($order->amount_cents / 100, 2) }}</p>
        @if ($paymentAmountCents < $order->amount_cents)
            <p>Wallet applied: {{ $order->currency }} {{ number_format(($order->amount_cents - $paymentAmountCents) / 100, 2) }}</p>
        @endif
        <p>Pay now: {{ $order->currency }} {{ number_format($paymentAmountCents / 100, 2) }}</p>
        <button type="button" id="open-checkout">Pay with Razorpay</button>
        <p id="checkout-error" role="alert" hidden></p>
        <a href="{{ route('marketplace.show', $website) }}">Return to website</a>
        <p>You can return here from your order details if you need to retry this payment.</p>
    </main>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        const checkoutButton = document.getElementById('open-checkout');
        const errorMessage = document.getElementById('checkout-error');
        checkoutButton.addEventListener('click', () => {
            errorMessage.hidden = true;
            const checkout = new Razorpay({
                key: @json($razorpayKey),
                amount: @json($paymentAmountCents),
                currency: @json($order->currency),
                name: 'LINKMETRICS',
                description: @json(str($order->service)->replace('_', ' ')->headline().' · '.$website->domain),
                order_id: @json($razorpayOrderId),
                prefill: {
                    name: @json(auth()->user()->name),
                    email: @json(auth()->user()->email),
                },
                theme: { color: '#087e79' },
                method: {
                    card: true,
                    upi: true,
                    netbanking: true,
                    wallet: true,
                },
                handler: async (payment) => {
                    checkoutButton.disabled = true;
                    try {
                        const response = await fetch(@json($verifyUrl), {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify(payment),
                        });
                        const result = await response.json();
                        if (!response.ok) throw new Error(result.message || 'Payment verification failed.');
                        window.location.assign(result.redirect);
                    } catch (error) {
                        errorMessage.textContent = error.message;
                        errorMessage.hidden = false;
                        checkoutButton.disabled = false;
                    }
                },
                modal: {
                    ondismiss: () => { checkoutButton.disabled = false; },
                },
            });
            checkout.on('payment.failed', (event) => {
                errorMessage.textContent = event.error?.description || 'Payment could not be completed.';
                errorMessage.hidden = false;
                checkoutButton.disabled = false;
            });
            checkout.open();
        });
    </script>
</body>
</html>
