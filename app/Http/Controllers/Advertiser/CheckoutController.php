<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Website;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Webhook;
use Stripe\Stripe;

class CheckoutController extends Controller
{
    public function store(Request $request, Website $website): RedirectResponse|Response
    {
        abort_unless(Website::approved()->whereKey($website->getKey())->exists(), 404);

        $validated = $request->validate([
            'service' => ['required', Rule::in(['guest_post', 'link_insertion'])],
            'payment_gateway' => ['required', Rule::in(['stripe', 'razorpay'])],
            'brief' => ['nullable', 'string', 'max:5000'],
            'destination_url' => ['nullable', 'url:http,https', 'max:2048'],
        ]);

        $priceColumn = $validated['service'] === 'guest_post'
            ? 'guest_post_price_cents'
            : 'link_insertion_price_cents';
        $amountCents = $website->{$priceColumn};

        $minimumAmount = $validated['payment_gateway'] === 'razorpay' ? 100 : 50;
        abort_if($amountCents === null || $amountCents < $minimumAmount, 422, 'This service is not available or is below the payment minimum.');

        $gateway = $validated['payment_gateway'];
        $secret = config("services.{$gateway}.secret");
        abort_if(blank($secret), 503, str($gateway)->headline().' checkout is not configured.');
        abort_if($gateway === 'razorpay' && strtoupper($website->currency) !== 'INR', 422, 'Razorpay checkout is available only for INR orders.');

        $order = Order::create([
            'advertiser_id' => $request->user()->id,
            'publisher_id' => $website->publisher_id,
            'website_id' => $website->id,
            'service' => $validated['service'],
            'amount_cents' => $amountCents,
            'currency' => strtoupper($website->currency),
            'status' => 'pending',
            'brief' => $validated['brief'] ?? null,
            'destination_url' => $validated['destination_url'] ?? null,
        ]);

        if ($gateway === 'razorpay') {
            return $this->createRazorpayCheckout($order, $website, $request);
        }

        Stripe::setApiKey($secret);

        $session = Session::create([
            'mode' => 'payment',
            'customer_email' => $request->user()->email,
            'client_reference_id' => (string) $order->id,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($order->currency),
                    'unit_amount' => $order->amount_cents,
                    'product_data' => [
                        'name' => str($validated['service'])->replace('_', ' ')->headline().' — '.$website->domain,
                    ],
                ],
            ]],
            'metadata' => [
                'order_id' => (string) $order->id,
                'advertiser_id' => (string) $request->user()->id,
                'website_id' => (string) $website->id,
            ],
            'success_url' => route('advertiser.checkout.success', ['order' => $order->id]).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('advertiser.checkout.cancel', ['order' => $order->id]),
        ]);

        $order->update(['stripe_checkout_session_id' => $session->id]);

        return redirect()->away($session->url);
    }

    public function success(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->advertiser_id === $request->user()->id, 404);

        $sessionId = $request->string('session_id')->toString();
        $secret = config('services.stripe.secret');

        if ($sessionId !== '' && $secret) {
            Stripe::setApiKey($secret);
            try {
                $session = Session::retrieve($sessionId);
                if ($session->payment_status === 'paid'
                    && (string) ($session->metadata['order_id'] ?? '') === (string) $order->id) {
                    $this->markPaid($order, $session->payment_intent);
                }
            } catch (\Throwable) {
                // The webhook remains authoritative for payment completion.
            }
        }

        return redirect()->route('advertiser.dashboard')
            ->with('status', $order->fresh()->status === 'paid'
                ? 'Payment confirmed. Your publisher order is ready for fulfillment.'
                : 'Payment is being confirmed. Please refresh in a moment.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->advertiser_id === $request->user()->id, 404);

        if ($order->status === 'pending') {
            $order->update(['status' => 'canceled']);
        }

        return redirect()->route('marketplace.show', $order->website)
            ->with('status', 'Checkout canceled. No payment was completed.');
    }

    public function webhook(Request $request): Response
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        if (blank($secret) || blank($signature)) {
            return response('Webhook is not configured.', 503);
        }

        try {
            $event = Webhook::constructEvent($payload, $signature, $secret);
        } catch (SignatureVerificationException) {
            return response('Invalid signature.', 400);
        } catch (\UnexpectedValueException) {
            return response('Invalid payload.', 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;
            $orderId = $session->metadata->order_id ?? null;
            $order = $orderId ? Order::find($orderId) : null;

            if ($order && $session->payment_status === 'paid') {
                $this->markPaid($order, $session->payment_intent);
            }
        }

        if ($event->type === 'checkout.session.expired') {
            $session = $event->data->object;
            $orderId = $session->metadata->order_id ?? null;
            $order = $orderId ? Order::find($orderId) : null;
            if ($order && $order->status === 'pending') {
                $order->update(['status' => 'canceled']);
            }
        }

        return response('OK');
    }

    public function verifyRazorpayPayment(Request $request, Order $order): RedirectResponse|Response
    {
        abort_unless($order->advertiser_id === $request->user()->id, 404);

        $validated = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'size:64'],
        ]);

        abort_unless(
            hash_equals((string) $order->razorpay_order_id, $validated['razorpay_order_id']),
            422,
            'Payment order does not match this LINKVIO order.',
        );

        $expectedSignature = hash_hmac(
            'sha256',
            $validated['razorpay_order_id'].'|'.$validated['razorpay_payment_id'],
            (string) config('services.razorpay.secret'),
        );

        abort_unless(
            hash_equals($expectedSignature, $validated['razorpay_signature']),
            422,
            'Razorpay payment signature is invalid.',
        );

        $payment = $this->razorpayRequest('get', '/payments/'.$validated['razorpay_payment_id']);
        abort_unless(
            ($payment['order_id'] ?? null) === $order->razorpay_order_id
                && ($payment['status'] ?? null) === 'captured'
                && (int) ($payment['amount'] ?? 0) === $order->amount_cents
                && strtoupper((string) ($payment['currency'] ?? '')) === $order->currency,
            422,
            'Razorpay payment details do not match this order.',
        );

        $this->markRazorpayPaid($order, $validated['razorpay_payment_id']);

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('advertiser.dashboard')]);
        }

        return redirect()->route('advertiser.dashboard')
            ->with('status', 'Payment confirmed. Your publisher order is ready for fulfillment.');
    }

    public function razorpayWebhook(Request $request): Response
    {
        $secret = config('services.razorpay.webhook_secret');
        $signature = $request->header('X-Razorpay-Signature');

        if (blank($secret) || blank($signature)) {
            return response('Razorpay webhook is not configured.', 503);
        }

        $expectedSignature = hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expectedSignature, $signature)) {
            return response('Invalid Razorpay webhook signature.', 400);
        }

        try {
            $event = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return response('Invalid payload.', 400);
        }

        if (($event['event'] ?? null) === 'payment.captured') {
            $payment = $event['payload']['payment']['entity'] ?? [];
            $order = Order::where('razorpay_order_id', $payment['order_id'] ?? null)->first();

            if ($order
                && ($payment['status'] ?? null) === 'captured'
                && (int) ($payment['amount'] ?? 0) === $order->amount_cents
                && strtoupper((string) ($payment['currency'] ?? '')) === $order->currency) {
                $this->markRazorpayPaid($order, (string) ($payment['id'] ?? ''));
            } elseif ($order) {
                Log::warning('Razorpay captured payment did not match its LINKVIO order.', [
                    'order_id' => $order->id,
                    'razorpay_payment_id' => $payment['id'] ?? null,
                ]);
            }
        }

        return response('OK');
    }

    private function createRazorpayCheckout(Order $order, Website $website, Request $request): Response
    {
        $razorpayOrder = $this->razorpayRequest('post', '/orders', [
            'amount' => $order->amount_cents,
            'currency' => $order->currency,
            'receipt' => 'linkvio-'.$order->id,
            'notes' => [
                'linkvio_order_id' => (string) $order->id,
                'website_id' => (string) $website->id,
                'advertiser_id' => (string) $request->user()->id,
            ],
        ]);

        abort_if(blank($razorpayOrder['id'] ?? null), 502, 'Razorpay did not return a payment order ID.');
        $order->update(['razorpay_order_id' => $razorpayOrder['id']]);

        return response()->view('advertiser.razorpay-checkout', [
            'order' => $order,
            'website' => $website,
            'razorpayOrderId' => $razorpayOrder['id'],
            'razorpayKey' => config('services.razorpay.key'),
            'verifyUrl' => route('advertiser.checkout.razorpay.verify', $order),
        ]);
    }

    private function razorpayRequest(string $method, string $path, array $payload = []): array
    {
        $response = Http::baseUrl(rtrim(config('services.razorpay.base_url'), '/'))
            ->withBasicAuth(
                (string) config('services.razorpay.key'),
                (string) config('services.razorpay.secret'),
            )
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->send(strtoupper($method), $path, $method === 'get' ? [] : ['json' => $payload]);

        return $response->throw()->json();
    }

    private function markRazorpayPaid(Order $order, string $paymentId): void
    {
        if ($paymentId === '' || ($order->razorpay_payment_id && $order->razorpay_payment_id !== $paymentId)) {
            Log::warning('Razorpay payment ID did not match the existing payment for this order.', [
                'order_id' => $order->id,
                'razorpay_payment_id' => $paymentId,
            ]);

            return;
        }

        $order->update([
            'status' => 'paid',
            'razorpay_payment_id' => $paymentId,
            'paid_at' => $order->paid_at ?? now(),
        ]);
    }

    private function markPaid(Order $order, string|object|null $paymentIntent): void
    {
        $paymentIntentId = is_object($paymentIntent) ? (string) $paymentIntent->id : $paymentIntent;

        $order->update([
            'status' => 'paid',
            'stripe_payment_intent_id' => $paymentIntentId,
            'paid_at' => $order->paid_at ?? now(),
        ]);
    }
}
