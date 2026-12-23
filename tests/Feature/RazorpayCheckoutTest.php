<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Models\Website;
use App\Services\PaymentLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'http://localhost',
            'services.razorpay.key' => 'rzp_test_key',
            'services.razorpay.secret' => 'test-secret',
            'services.razorpay.webhook_secret' => 'webhook-secret',
            'services.razorpay.base_url' => 'https://api.razorpay.com/v1',
        ]);
        $this->app['url']->forceRootUrl('http://localhost');
    }

    public function test_inr_checkout_creates_razorpay_order_and_returns_checkout_page(): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_razorpay_123'], 200),
        ]);
        [$buyer, $website] = $this->makeBuyerAndWebsite('INR');
        $this->assertTrue(Website::approved()->whereKey($website->id)->exists());

        $response = $this->actingAs($buyer)
            ->post(route('advertiser.checkout.store', $website, false), [
                'service' => 'guest_post',
                'payment_gateway' => 'razorpay',
                'placement_rules_accepted' => '1',
            ]);

        $response->assertOk()
            ->assertViewIs('advertiser.razorpay-checkout')
            ->assertSee('order_razorpay_123')
            ->assertSee('card: true');

        $order = Order::firstOrFail();
        $this->assertSame('order_razorpay_123', $order->razorpay_order_id);
        $this->assertSame('pending', $order->status);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/orders'
            && $request['amount'] === 12500
            && $request['currency'] === 'INR'
            && $request->hasHeader('Authorization'));
    }

    public function test_razorpay_access_denied_returns_payment_error_instead_of_internal_server_error(): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response([
                'error' => ['code' => 'BAD_REQUEST_ERROR', 'description' => 'Access Denied'],
            ], 400),
        ]);
        [$buyer, $website] = $this->makeBuyerAndWebsite('INR');

        $response = $this->actingAs($buyer)
            ->post(route('advertiser.checkout.store', $website, false), [
                'service' => 'guest_post',
                'payment_gateway' => 'razorpay',
                'placement_rules_accepted' => '1',
            ]);

        $response->assertRedirect(route('marketplace.show', $website))
            ->assertSessionHas('payment-error', fn (string $message) => str_contains($message, 'Access Denied'));

        $order = Order::firstOrFail();
        $this->assertSame('payment_failed', $order->status);
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame('failed', $order->paymentTransaction->status);
    }

    public function test_getting_checkout_url_redirects_to_listing_without_creating_an_order(): void
    {
        Http::fake();
        [$buyer, $website] = $this->makeBuyerAndWebsite('INR');

        $this->actingAs($buyer)
            ->get(route('advertiser.checkout.start', $website, false))
            ->assertRedirect(route('marketplace.show', $website));

        Http::assertNothingSent();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_payment_callback_checks_signature_and_captured_amount_before_marking_order_paid(): void
    {
        Http::fake([
            'api.razorpay.com/v1/payments/pay_123' => Http::response([
                'id' => 'pay_123',
                'order_id' => 'order_123',
                'status' => 'captured',
                'amount' => 12500,
                'currency' => 'INR',
            ], 200),
        ]);
        [$buyer, , $order] = $this->makeOrder();
        $order->update(['razorpay_order_id' => 'order_123']);
        $signature = hash_hmac('sha256', 'order_123|pay_123', 'test-secret');

        $this->actingAs($buyer)
            ->postJson(route('advertiser.checkout.razorpay.verify', $order, false), [
                'razorpay_order_id' => 'order_123',
                'razorpay_payment_id' => 'pay_123',
                'razorpay_signature' => $signature,
            ])
            ->assertOk()
            ->assertJsonPath('redirect', route('advertiser.checkout.success', $order));

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->fresh()->order_status);
        $this->assertSame('pending', $order->fresh()->payout_status);
        $this->assertNotNull($order->fresh()->transaction_id);
        $this->assertSame('pay_123', $order->fresh()->razorpay_payment_id);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_invalid_callback_signature_does_not_query_provider_or_mark_order_paid(): void
    {
        Http::fake();
        [$buyer, , $order] = $this->makeOrder();
        $order->update(['razorpay_order_id' => 'order_123']);

        $this->actingAs($buyer)
            ->postJson(route('advertiser.checkout.razorpay.verify', $order, false), [
                'razorpay_order_id' => 'order_123',
                'razorpay_payment_id' => 'pay_123',
                'razorpay_signature' => str_repeat('0', 64),
            ])
            ->assertStatus(422);

        Http::assertNothingSent();
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_razorpay_webhook_only_marks_matching_signed_captured_payments_paid(): void
    {
        [, , $order] = $this->makeOrder();
        $order->update(['razorpay_order_id' => 'order_123']);
        $payload = json_encode([
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_123',
                        'order_id' => 'order_123',
                        'status' => 'captured',
                        'amount' => 12500,
                        'currency' => 'INR',
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $this->call(
            'POST',
            route('razorpay.webhook', [], false),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X-RAZORPAY-SIGNATURE' => hash_hmac('sha256', $payload, 'webhook-secret')],
            $payload,
        )->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('pay_123', $order->fresh()->razorpay_payment_id);
    }

    public function test_razorpay_checkout_is_rejected_for_non_inr_websites(): void
    {
        Http::fake();
        [$buyer, $website] = $this->makeBuyerAndWebsite('USD');

        $this->actingAs($buyer)
            ->postJson(route('advertiser.checkout.store', $website, false), [
                'service' => 'guest_post',
                'payment_gateway' => 'razorpay',
            ])
            ->assertUnprocessable();

        Http::assertNothingSent();
        $this->assertDatabaseCount('orders', 0);
    }

    private function makeBuyerAndWebsite(string $currency): array
    {
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => fake()->unique()->domainName(),
            'status' => 'approved',
            'is_active' => true,
            'verification_status' => 'verified',
            'verified_at' => now(),
            'guest_post_price_cents' => 12500,
            'currency' => $currency,
            'guest_post_enabled' => true,
        ]);

        return [$buyer, $website];
    }

    private function makeOrder(): array
    {
        [$buyer, $website] = $this->makeBuyerAndWebsite('INR');
        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $website->publisher_id,
            'website_id' => $website->id,
            'service' => 'guest_post',
            'amount_cents' => 12500,
            'currency' => 'INR',
            'status' => 'pending',
        ]);
        $payment = app(PaymentLedgerService::class)->createPending($order, 'razorpay');
        $order->update(['razorpay_order_id' => 'order_123']);
        $payment->update(['gateway_order_id' => 'order_123']);

        return [$buyer, $website->publisher, $order];
    }
}
