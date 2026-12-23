<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\Website;
use App\Models\WalletTransaction;
use App\Services\BuyerWalletLedgerService;
use App\Services\PaymentLedgerService;
use App\Services\OrderArticleWorkflow;
use App\Support\ArticleContentSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Stripe\Exception\ApiErrorException;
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

        $greyServices = array_map(fn (string $category) => 'grey_'.$category, ['gaming', 'cbd', 'forex', 'crypto', 'loan', 'dating']);
        $hasArticleChoice = $request->exists('article_option');
        $validated = $request->validate([
            'service' => ['required', Rule::in(['guest_post', 'link_insertion', ...$greyServices])],
            'payment_gateway' => ['required', Rule::in(['stripe', 'razorpay', 'manual_upi'])],
            'use_wallet' => ['nullable', 'boolean'],
            'brief' => ['nullable', 'string', 'max:5000'],
            'destination_url' => ['nullable', 'url:http,https', 'max:2048'],
            'article_option' => [$hasArticleChoice && $request->input('service') === 'guest_post' ? 'required' : 'nullable', Rule::in(['own_article', 'writing_required'])],
            'article_title' => ['required_if:article_option,own_article', 'string', 'max:255'],
            'article_content' => ['nullable', 'string', 'max:500000'],
            'article_document' => ['nullable', 'file', 'max:20480', 'mimes:doc,docx,pdf'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'target_url' => ['nullable', 'url:http,https', 'max:2048'],
            'anchor_text' => ['nullable', 'string', 'max:255'],
            'special_instructions' => ['nullable', 'string', 'max:5000'],
            'second_target_url' => ['nullable', 'url:http,https', 'max:2048'],
            'second_anchor_text' => ['nullable', 'string', 'max:255'],
            'keywords' => ['nullable', 'string', 'max:5000'],
            'content_guidelines' => ['nullable', 'string', 'max:10000'],
            'placement_rules_accepted' => [$request->input('service') === 'guest_post' ? 'accepted' : 'nullable'],
            'published_post_url' => [$request->input('service') === 'link_insertion' ? 'required' : 'nullable', 'url:http,https', 'max:2048'],
            'old_sentence' => [$request->input('service') === 'link_insertion' ? 'required' : 'nullable', 'string', 'max:5000'],
            'new_sentence' => [$request->input('service') === 'link_insertion' ? 'required' : 'nullable', 'string', 'max:5000'],
            'anchor_text' => ['nullable', 'string', 'max:255'],
            'project_name' => ['nullable', 'string', 'max:255'],
        ]);
        abort_if(
            ($validated['service'] === 'guest_post' && ! $website->guest_post_enabled)
            || ($validated['service'] === 'link_insertion' && ! $website->link_insertion_enabled),
            422,
            $validated['service'] === 'guest_post'
                ? 'Ye publisher abhi guest post accept nahi karta.'
                : 'Ye publisher abhi link insertion accept nahi karta.',
        );
        if ($hasArticleChoice && $validated['service'] === 'guest_post') {
            $request->validate([
                'article_title' => [Rule::requiredIf($validated['article_option'] === 'own_article'), 'string', 'max:255'],
                'article_content' => [
                    'nullable',
                    Rule::requiredIf($validated['article_option'] === 'own_article' && ! $request->hasFile('article_document')),
                    'string',
                    'max:500000',
                ],
                'article_document' => [
                    'nullable',
                    Rule::requiredIf($validated['article_option'] === 'own_article' && ! filled($request->input('article_content'))),
                    'file',
                    'max:20480',
                    'mimes:doc,docx,pdf',
                ],
            ]);
        }

        if (($validated['article_option'] ?? null) === 'writing_required') {
            abort_unless(
                $validated['service'] === 'guest_post'
                && ($website->writes_content || $website->article_writing_price_cents !== null),
                422,
                'Article writing is not offered for this website.',
            );
            abort_if(
                ! $website->writing_included_in_guest_post_price && $website->article_writing_price_cents === null,
                422,
                'Article writing pricing is incomplete for this website.',
            );
        }

        if (str_starts_with($validated['service'], 'grey_')) {
            $greyCategory = substr($validated['service'], strlen('grey_'));
            $greyPricing = $website->grey_niche_pricing[$greyCategory] ?? null;
            abort_unless(
                is_array($greyPricing) && ($greyPricing['enabled'] ?? false) && isset($greyPricing['price_cents']),
                422,
                'This category is not available for orders.',
            );
            $servicePrice = $greyPricing['price_cents'];
        } else {
            $priceColumn = $validated['service'] === 'guest_post'
                ? 'guest_post_price_cents'
                : 'link_insertion_price_cents';
            $servicePrice = $website->{$priceColumn};
        }
        $amountCents = $servicePrice === null
            ? null
            : $servicePrice + (
                $validated['service'] === 'guest_post'
                && ($validated['article_option'] ?? null) === 'writing_required'
                && ! $website->writing_included_in_guest_post_price
                    ? $website->article_writing_price_cents
                    : 0
            );

        abort_if($amountCents === null || $amountCents < 1, 422, 'This service is not available.');

        $requestedGateway = $validated['payment_gateway'];
        $useWallet = $request->boolean('use_wallet');
        abort_if($requestedGateway === 'manual_upi' && $useWallet, 422, 'Manual UPI orders must be paid in full without wallet balance.');
        abort_if($useWallet && strtoupper($website->currency) !== 'INR', 422, 'Wallet payments are available for INR orders only.');
        $walletLedger = app(BuyerWalletLedgerService::class);
        $walletAmountCents = $useWallet
            ? min($amountCents, $walletLedger->availableBalance($walletLedger->wallet($request->user(), strtoupper($website->currency))))
            : 0;
        $gatewayAmountCents = $amountCents - $walletAmountCents;
        $gateway = $gatewayAmountCents === 0 ? 'wallet' : $requestedGateway;
        if ($gateway === 'manual_upi') {
            abort_if(strtoupper($website->currency) !== 'INR', 422, 'Manual UPI payments are available for INR orders only.');
            abort_if(blank(PaymentSetting::current()->manual_upi_id), 503, 'Manual UPI payments are not configured yet.');
        } elseif ($gateway !== 'wallet') {
            $minimumAmount = $gateway === 'razorpay' ? 100 : 50;
            abort_if($gatewayAmountCents < $minimumAmount, 422, 'This service is below the payment minimum.');
            $secret = config("services.{$gateway}.secret");
            abort_if(blank($secret), 503, str($gateway)->headline().' checkout is not configured.');
        }
        abort_if($gateway === 'razorpay' && strtoupper($website->currency) !== 'INR', 422, 'Razorpay checkout is available only for INR orders.');

        $order = Order::create([
            'advertiser_id' => $request->user()->id,
            'publisher_id' => $website->publisher_id,
            'website_id' => $website->id,
            'service' => $validated['service'],
            'article_option' => $validated['service'] === 'guest_post' ? ($validated['article_option'] ?? null) : null,
            'amount_cents' => $amountCents,
            'currency' => strtoupper($website->currency),
            'status' => 'pending',
            'brief' => $validated['brief'] ?? null,
            'destination_url' => $validated['destination_url'] ?? null,
            'anchor_text' => $validated['anchor_text'] ?? null,
            'project_name' => $validated['project_name'] ?? null,
        ]);
        if ($order->article_option !== null) {
            $articleFile = $request->file('article_document');
            $imageFile = $request->file('featured_image');
            $articlePath = $articleFile?->storeAs(
                'guest-post-articles/'.$order->id,
                \Illuminate\Support\Str::uuid().'.'.strtolower($articleFile->extension()),
                'local',
            );
            $imagePath = $imageFile?->storeAs(
                'guest-post-articles/'.$order->id,
                \Illuminate\Support\Str::uuid().'.'.strtolower($imageFile->extension()),
                'local',
            );
            abort_if(($articleFile && $articlePath === false) || ($imageFile && $imagePath === false), 500, 'The article files could not be stored.');

            $article = $order->article()->create([
                'article_title' => $validated['article_title'] ?? null,
                'article_content' => isset($validated['article_content'])
                    ? app(ArticleContentSanitizer::class)->sanitize($validated['article_content'])
                    : null,
                'article_file_path' => $articlePath,
                'article_file_name' => $articleFile
                    ? \Illuminate\Support\Str::limit($articleFile->getClientOriginalName(), 255, '')
                    : null,
                'article_file_mime' => $articleFile?->getMimeType(),
                'featured_image_path' => $imagePath,
                'target_url' => $validated['target_url'] ?? $validated['destination_url'] ?? null,
                'anchor_text' => $validated['anchor_text'] ?? null,
                'special_instructions' => $validated['special_instructions'] ?? null,
                'second_target_url' => $validated['second_target_url'] ?? null,
                'second_anchor_text' => $validated['second_anchor_text'] ?? null,
                'keywords' => $validated['keywords'] ?? null,
                'content_guidelines' => $validated['content_guidelines'] ?? null,
                'placement_rules_accepted' => (bool) ($validated['placement_rules_accepted'] ?? false),
                'status' => 'pending_article',
                'submitted_at' => $validated['article_option'] === 'own_article' ? now() : null,
            ]);
            if ($article->target_url && ! $order->destination_url) {
                $order->update(['destination_url' => $article->target_url]);
            }
        }
        if ($order->service === 'link_insertion') {
            $order->article()->create([
                'target_url' => $validated['destination_url'] ?? null,
                'anchor_text' => $validated['anchor_text'] ?? null,
                'special_instructions' => $validated['brief'] ?? null,
                'published_post_url' => $validated['published_post_url'],
                'old_sentence' => $validated['old_sentence'],
                'new_sentence' => $validated['new_sentence'],
                'status' => 'pending_article',
                'submitted_at' => now(),
            ]);
        }
        app(PaymentLedgerService::class)->createPending($order, $gateway, $gatewayAmountCents);
        if ($walletAmountCents > 0) {
            $walletLedger->reserveOrderDebit($request->user(), $order, $walletAmountCents);
        }

        if ($gateway === 'wallet') {
            app(PaymentLedgerService::class)->settle($order, 'wallet', null);
            $this->announcePaidOrder($order);

            return redirect()->route('advertiser.dashboard')
                ->with('status', 'Payment successful! Your payment is secured. Waiting for admin approval.');
        }

        if ($gateway === 'manual_upi') {
            return response()->view('advertiser.manual-upi-checkout', [
                'order' => $order->load('website', 'paymentTransaction'),
            ]);
        }

        if ($gateway === 'razorpay') {
            try {
                return $this->createRazorpayCheckout($order, $website, $request);
            } catch (\Illuminate\Http\Client\ConnectionException|\Illuminate\Http\Client\RequestException $exception) {
                $reason = $exception instanceof \Illuminate\Http\Client\RequestException
                    ? (string) data_get($exception->response->json(), 'error.description', 'Razorpay checkout creation failed.')
                    : 'Razorpay is temporarily unreachable.';

                app(PaymentLedgerService::class)->fail($order, $reason);
                Log::warning('Razorpay checkout could not be created.', [
                    'order_id' => $order->id,
                    'reason' => $reason,
                ]);

                return redirect()->route('marketplace.show', $website)
                    ->with('payment-error', 'Payment gateway unavailable: '.$reason.' Please choose Stripe card payment or try again later.');
            }
        }

        Stripe::setApiKey($secret);

        try {
            $session = Session::create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'customer_email' => $request->user()->email,
            'client_reference_id' => (string) $order->id,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($order->currency),
                    'unit_amount' => $order->paymentTransaction->gateway_amount_cents,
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
        } catch (ApiErrorException $exception) {
            app(PaymentLedgerService::class)->fail($order, 'Stripe checkout creation failed.');
            Log::warning('Stripe checkout could not be created.', [
                'order_id' => $order->id,
                'reason' => $exception->getMessage(),
            ]);

            return redirect()->route('marketplace.show', $website)
                ->with('payment-error', 'Card payment could not be started. Please try again later.');
        }

        $order->update(['stripe_checkout_session_id' => $session->id]);
        $order->paymentTransaction()->update(['gateway_order_id' => $session->id]);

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
                    && (string) ($session->metadata['order_id'] ?? '') === (string) $order->id
                    && (int) $session->amount_total === $order->paymentTransaction?->gateway_amount_cents
                    && strtoupper((string) $session->currency) === $order->currency) {
                    $this->markPaid($order, $session->payment_intent);
                } elseif ($session->payment_status === 'paid') {
                    Log::warning('Stripe paid amount or currency did not match its LINKMETRICS order.', [
                        'order_id' => $order->id,
                        'stripe_session_id' => $session->id ?? null,
                    ]);
                }
            } catch (ApiErrorException $exception) {
                Log::warning('Stripe checkout session could not be verified; the webhook remains authoritative.', [
                    'order_id' => $order->id,
                    'stripe_session_id' => $sessionId,
                    'reason' => $exception->getMessage(),
                ]);
            }
        }

        return redirect()->route('advertiser.dashboard')
            ->with('status', $order->fresh()->status === 'paid'
                ? 'Payment successful! Your payment is secured. Waiting for admin approval.'
                : 'Payment is being confirmed. Please refresh in a moment.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->advertiser_id === $request->user()->id, 404);
        abort_if(
            $order->paymentTransaction?->gateway === 'razorpay' && $order->status === 'pending',
            409,
            'A Razorpay payment order cannot be canceled locally while the provider may still capture a payment.',
        );

        if ($order->status === 'pending') {
            $order->update(['status' => 'canceled']);
            app(PaymentLedgerService::class)->cancel($order);
        }

        return redirect()->route('marketplace.show', $order->website)
            ->with('status', 'Checkout canceled. No payment was completed.');
    }

    public function razorpayCheckout(Request $request, Order $order): Response
    {
        abort_unless($order->advertiser_id === $request->user()->id, 404);
        $transaction = $order->paymentTransaction;
        abort_unless(
            $order->status === 'pending'
                && $transaction?->gateway === 'razorpay'
                && $transaction->status === 'pending'
                && filled($order->razorpay_order_id),
            404,
        );

        return response()->view('advertiser.razorpay-checkout', [
            'order' => $order,
            'website' => $order->website,
            'paymentAmountCents' => $transaction->gateway_amount_cents,
            'razorpayOrderId' => $order->razorpay_order_id,
            'razorpayKey' => PaymentSetting::current()->razorpayKeyId(),
            'verifyUrl' => route('advertiser.checkout.razorpay.verify', $order),
        ]);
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

            if ($order
                && $session->payment_status === 'paid'
                && (int) $session->amount_total === (int) $order->paymentTransaction?->gateway_amount_cents
                && strtoupper((string) $session->currency) === $order->currency) {
                $this->markPaid($order, $session->payment_intent);
            } elseif ($order && $session->payment_status === 'paid') {
                Log::warning('Stripe paid amount or currency did not match its LINKMETRICS order.', [
                    'order_id' => $order->id,
                    'stripe_session_id' => $session->id ?? null,
                ]);
            }
        }

        if ($event->type === 'checkout.session.expired') {
            $session = $event->data->object;
            $orderId = $session->metadata->order_id ?? null;
            $order = $orderId ? Order::find($orderId) : null;
            if ($order && $order->status === 'pending') {
                $order->update(['status' => 'canceled']);
                app(PaymentLedgerService::class)->cancel($order);
            }
        }
        if ($event->type === 'refund.updated') {
            $refund = $event->data->object;
            $refundRequestId = $refund->metadata->linkmetrics_refund_request_id ?? null;
            if (($refund->status ?? null) === 'succeeded' && filled($refund->id ?? null)) {
                app(\App\Services\EscrowRefundService::class)->confirmProviderRefund((string) $refund->id, $refundRequestId);
            } elseif (($refund->status ?? null) === 'failed' && filled($refund->id ?? null)) {
                app(\App\Services\EscrowRefundService::class)->failProviderRefund(
                    (string) $refund->id,
                    'Stripe confirmed that the refund failed.',
                    $refundRequestId,
                );
            }
        }

        return response('OK');
    }

    public function verifyRazorpayPayment(Request $request, Order $order): RedirectResponse|Response|\Illuminate\Http\JsonResponse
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
            'Payment order does not match this LINKMETRICS order.',
        );
        abort_if(
            $order->status === 'paid' && $order->razorpay_payment_id !== $validated['razorpay_payment_id'],
            409,
            'This order has already been paid.',
        );

        abort_if(blank(config('services.razorpay.secret')), 503, 'Razorpay payment verification is not configured.');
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
                && (int) ($payment['amount'] ?? 0) === $order->paymentTransaction->gateway_amount_cents
                && strtoupper((string) ($payment['currency'] ?? '')) === $order->currency,
            422,
            'Razorpay payment details do not match this order.',
        );

        $this->markRazorpayPaid($order, $validated['razorpay_payment_id']);

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('advertiser.checkout.success', $order)]);
        }

        return redirect()->route('advertiser.dashboard')
            ->with('status', 'Payment successful! Your payment is secured. Waiting for admin approval.');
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
            $razorpayOrderId = (string) ($payment['order_id'] ?? '');
            if ($razorpayOrderId === '') {
                Log::warning('Razorpay captured payment webhook did not include an order ID.');

                return response('OK');
            }
            $walletDeposit = WalletTransaction::where('gateway_order_id', $razorpayOrderId)->first();
            if ($walletDeposit) {
                if (($payment['status'] ?? null) === 'captured'
                    && (int) ($payment['amount'] ?? 0) === $walletDeposit->amount_paise
                    && strtoupper((string) ($payment['currency'] ?? '')) === $walletDeposit->wallet->currency) {
                    app(BuyerWalletLedgerService::class)->creditDeposit(
                        $walletDeposit,
                        (string) ($payment['id'] ?? ''),
                        $payment['method'] ?? null,
                    );
                } else {
                    Log::warning('Razorpay wallet deposit did not match its LINKMETRICS transaction.', [
                        'wallet_transaction_id' => $walletDeposit->id,
                        'razorpay_payment_id' => $payment['id'] ?? null,
                    ]);
                }

                return response('OK');
            }
            $order = Order::where('razorpay_order_id', $razorpayOrderId)->first();

            if ($order
                && ($payment['status'] ?? null) === 'captured'
                && (int) ($payment['amount'] ?? 0) === (int) $order->paymentTransaction?->gateway_amount_cents
                && strtoupper((string) ($payment['currency'] ?? '')) === $order->currency) {
                $this->markRazorpayPaid($order, (string) ($payment['id'] ?? ''));
            } elseif ($order) {
                Log::warning('Razorpay captured payment did not match its LINKMETRICS order.', [
                    'order_id' => $order->id,
                    'razorpay_payment_id' => $payment['id'] ?? null,
                ]);
            }
        }
        if (($event['event'] ?? null) === 'payment.failed') {
            $payment = $event['payload']['payment']['entity'] ?? [];
            $razorpayOrderId = (string) ($payment['order_id'] ?? '');
            if ($razorpayOrderId === '') {
                Log::warning('Razorpay failed payment webhook did not include an order ID.');

                return response('OK');
            }
            $walletDeposit = WalletTransaction::where('gateway_order_id', $razorpayOrderId)->first();
            if ($walletDeposit) {
                app(BuyerWalletLedgerService::class)->noteDepositAttemptFailure(
                    $walletDeposit,
                    (string) ($payment['error_description'] ?? 'Razorpay payment failed.'),
                );

                return response('OK');
            }
            $order = Order::where('razorpay_order_id', $razorpayOrderId)->first();
            if ($order && $order->status !== 'paid') {
                $order->paymentTransaction?->update([
                    'failure_reason' => (string) ($payment['error_description'] ?? 'Razorpay payment attempt failed.'),
                ]);
                Log::info('Razorpay payment attempt failed; the buyer may retry or cancel the pending order.', [
                    'order_id' => $order->id,
                    'razorpay_payment_id' => $payment['id'] ?? null,
                ]);
            }
        }
        if (($event['event'] ?? null) === 'refund.processed') {
            $refund = $event['payload']['refund']['entity'] ?? [];
            if (blank($refund['id'] ?? null)) {
                Log::warning('Razorpay refund webhook did not include a refund or payment ID.');

                return response('OK');
            }
            $refundRequestId = $refund['notes']['linkmetrics_refund_request_id'] ?? null;
            $payment = filled($refund['payment_id'] ?? null)
                ? PaymentTransaction::where('gateway_payment_id', $refund['payment_id'])->first()
                : null;
            $order = $payment?->order;
            if ($refundRequestId) {
                app(\App\Services\EscrowRefundService::class)->confirmProviderRefund(
                    (string) $refund['id'],
                    (string) $refundRequestId,
                );
            } elseif ($payment && $order && isset($refund['amount'])) {
                if ($order->refund_status === 'pending' && $order->refund_transaction_id === (string) $refund['id']) {
                    app(\App\Services\EscrowRefundService::class)->confirmProviderRefund((string) $refund['id']);
                } else {
                    $credited = app(BuyerWalletLedgerService::class)->creditRefund(
                        $order,
                        $payment,
                        (string) $refund['id'],
                        (int) $refund['amount'],
                    );
                    if (! $credited) {
                        Log::warning('Razorpay refund did not match the remaining LINKMETRICS order amount.', [
                            'order_id' => $order->id,
                            'razorpay_refund_id' => $refund['id'],
                        ]);
                    }
                }
            }
        }
        if (($event['event'] ?? null) === 'refund.failed') {
            $refund = $event['payload']['refund']['entity'] ?? [];
            if (filled($refund['id'] ?? null)) {
                app(\App\Services\EscrowRefundService::class)->failProviderRefund(
                    (string) $refund['id'],
                    (string) ($refund['failure_reason'] ?? 'Razorpay confirmed that the refund failed.'),
                    $refund['notes']['linkmetrics_refund_request_id'] ?? null,
                );
            }
        }
        if (in_array(($event['event'] ?? null), ['transfer.processed', 'transfer.failed'], true)) {
            $transfer = $event['payload']['transfer']['entity'] ?? [];
            $transferId = (string) ($transfer['id'] ?? '');
            $payoutId = isset($transfer['notes']['linkmetrics_payout_id'])
                ? (int) $transfer['notes']['linkmetrics_payout_id']
                : null;
            if ($transferId !== '') {
                $transfers = app(\App\Services\EscrowPayoutService::class);
                if ($event['event'] === 'transfer.processed') {
                    $transfers->markProcessed($transferId, $payoutId);
                } else {
                    $transfers->markFailed($transferId, 'Razorpay confirmed that the publisher transfer failed.', $payoutId);
                }
            }
        }
        if (($event['event'] ?? null) === 'transfer.reversed') {
            $transfer = $event['payload']['transfer']['entity'] ?? [];
            $transferId = (string) ($transfer['id'] ?? '');
            $payoutId = isset($transfer['notes']['linkmetrics_payout_id'])
                ? (int) $transfer['notes']['linkmetrics_payout_id']
                : null;
            if ($transferId !== '') {
                app(\App\Services\EscrowPayoutService::class)->markReversed(
                    $transferId,
                    'Razorpay confirmed that the publisher transfer was reversed.',
                    $payoutId,
                );
            }
        }

        return response('OK');
    }

    private function createRazorpayCheckout(Order $order, Website $website, Request $request): Response
    {
        $razorpayOrder = $this->razorpayRequest('post', '/orders', [
            'amount' => $order->paymentTransaction->gateway_amount_cents,
            'currency' => $order->currency,
            'receipt' => 'linkmetrics-'.$order->id,
            'notes' => [
                'linkmetrics_order_id' => (string) $order->id,
                'website_id' => (string) $website->id,
                'advertiser_id' => (string) $request->user()->id,
            ],
        ]);

        abort_if(blank($razorpayOrder['id'] ?? null), 502, 'Razorpay did not return a payment order ID.');
        $order->update(['razorpay_order_id' => $razorpayOrder['id']]);
        $order->paymentTransaction()->update(['gateway_order_id' => $razorpayOrder['id']]);

        return response()->view('advertiser.razorpay-checkout', [
            'order' => $order,
            'website' => $website,
            'paymentAmountCents' => $order->paymentTransaction->gateway_amount_cents,
            'razorpayOrderId' => $razorpayOrder['id'],
            'razorpayKey' => PaymentSetting::current()->razorpayKeyId(),
            'verifyUrl' => route('advertiser.checkout.razorpay.verify', $order),
        ]);
    }

    private function razorpayRequest(string $method, string $path, array $payload = []): array
    {
        $response = Http::baseUrl(rtrim(config('services.razorpay.base_url'), '/'))
            ->withBasicAuth(
                (string) PaymentSetting::current()->razorpayKeyId(),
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

        $settled = app(PaymentLedgerService::class)->settle($order, 'razorpay', $paymentId);
        if ($settled && $order->article) {
            $message = $order->article_option === 'own_article'
                ? 'Payment confirmed. The buyer submitted a guest post article for review.'
                : 'Payment confirmed. The buyer ordered article writing for this guest post.';
            app(OrderArticleWorkflow::class)->announce($order->article, $order->advertiser, $message);
        }
    }

    private function markPaid(Order $order, string|object|null $paymentIntent): void
    {
        $paymentIntentId = is_object($paymentIntent) ? (string) $paymentIntent->id : ($paymentIntent ?: null);
        $settled = app(PaymentLedgerService::class)->settle($order, 'stripe', $paymentIntentId);
        if ($settled) {
            $this->announcePaidOrder($order);
        }
    }

    private function announcePaidOrder(Order $order): void
    {
        if ($order->article) {
            $message = $order->article_option === 'own_article'
                ? 'Payment confirmed. The buyer submitted a guest post article for review.'
                : 'Payment confirmed. The buyer ordered article writing for this guest post.';
            app(OrderArticleWorkflow::class)->announce($order->article, $order->advertiser, $message);
        }
    }
}
