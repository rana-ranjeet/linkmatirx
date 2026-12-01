<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Wallet deposit · LINKMETRICS</title>
</head>
<body>
    <main>
        <h1>Add funds to your wallet</h1>
        <p>Transaction {{ $transaction->transaction_id }}</p>
        <p>INR {{ number_format($transaction->amount_paise / 100, 2) }}</p>
        <button type="button" id="open-checkout">Pay securely with Razorpay</button>
        <p id="checkout-error" role="alert" hidden></p>
        <a href="{{ route('advertiser.wallet.index') }}">Return to wallet</a>
        <form method="POST" action="{{ route('advertiser.wallet.deposits.cancel', $transaction) }}">
            @csrf
            <button type="submit">Cancel this deposit</button>
        </form>
    </main>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        const checkoutButton = document.getElementById('open-checkout');
        const errorMessage = document.getElementById('checkout-error');
        checkoutButton.addEventListener('click', () => {
            errorMessage.hidden = true;
            const checkout = new Razorpay({
                key: @json($razorpayKey),
                amount: @json($transaction->amount_paise),
                currency: 'INR',
                name: 'LINKMETRICS',
                description: 'Wallet deposit',
                order_id: @json($transaction->gateway_order_id),
                prefill: {
                    name: @json(auth()->user()->name),
                    email: @json(auth()->user()->email),
                },
                theme: { color: '#087e79' },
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
