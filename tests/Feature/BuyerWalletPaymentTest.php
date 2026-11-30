<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\BuyerWallet;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\Website;
use App\Services\PaymentLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class BuyerWalletPaymentTest extends TestCase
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

    public function test_deposit_is_credited_once_only_after_captured_payment_verification(): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_wallet_1'], 200),
            'api.razorpay.com/v1/payments/pay_wallet_1' => Http::response([
                'id' => 'pay_wallet_1',
                'order_id' => 'order_wallet_1',
                'status' => 'captured',
                'amount' => 50000,
                'currency' => 'INR',
                'method' => 'upi',
            ], 200),
        ]);
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);
        $token = (string) Str::uuid();

        $response = $this->actingAs($buyer)->post(route('advertiser.wallet.deposits.store', [], false), [
            'amount' => '500',
            'request_token' => $token,
        ]);

        $response->assertOk()
            ->assertViewIs('advertiser.wallet.checkout')
            ->assertSee('order_wallet_1')
            ->assertDontSee('test-secret');

        $transaction = WalletTransaction::firstOrFail();
        $this->assertSame('pending', $transaction->status);
        $this->assertSame(0, $transaction->wallet->balance_paise);

        $signature = hash_hmac('sha256', 'order_wallet_1|pay_wallet_1', 'test-secret');
        $verify = $this->postJson(route('advertiser.wallet.deposits.verify', $transaction, false), [
            'razorpay_order_id' => 'order_wallet_1',
            'razorpay_payment_id' => 'pay_wallet_1',
            'razorpay_signature' => $signature,
        ]);
        $verify->assertOk()->assertJsonPath('redirect', route('advertiser.wallet.index'));

        $this->assertSame(50000, $transaction->fresh()->wallet->balance_paise);
        $this->assertSame('upi', $transaction->fresh()->payment_method);
        $this->assertSame('successful', $transaction->fresh()->status);

        $this->postJson(route('advertiser.wallet.deposits.verify', $transaction, false), [
            'razorpay_order_id' => 'order_wallet_1',
            'razorpay_payment_id' => 'pay_wallet_1',
            'razorpay_signature' => $signature,
        ])->assertOk();

        $this->assertSame(50000, $transaction->fresh()->wallet->balance_paise);
        $this->assertSame(1, $transaction->fresh()->wallet->transactions()->where('status', 'successful')->count());
    }

    public function test_split_checkout_charges_only_the_wallet_shortfall_and_debits_wallet_after_verification(): void
    {
        Http::fake([
            'api.razorpay.com/v1/orders' => Http::response(['id' => 'order_split_1'], 200),
            'api.razorpay.com/v1/payments/pay_split_1' => Http::response([
                'id' => 'pay_split_1',
                'order_id' => 'order_split_1',
                'status' => 'captured',
                'amount' => 80000,
                'currency' => 'INR',
            ], 200),
        ]);
        [$buyer, $website] = $this->buyerAndWebsite(200000);
        $wallet = BuyerWallet::create([
            'user_id' => $buyer->id,
            'currency' => 'INR',
            'balance_paise' => 120000,
            'credited_paise' => 120000,
        ]);

        $response = $this->actingAs($buyer)->post(route('advertiser.checkout.store', $website, false), [
            'service' => 'guest_post',
            'payment_gateway' => 'razorpay',
            'use_wallet' => '1',
            'placement_rules_accepted' => '1',
        ]);
        $response->assertOk()->assertViewIs('advertiser.razorpay-checkout')->assertSee('Pay now');

        $order = Order::firstOrFail();
        $payment = $order->paymentTransaction;
        $this->assertSame(200000, $payment->amount_cents);
        $this->assertSame(80000, $payment->gateway_amount_cents);
        $this->assertSame(120000, $wallet->fresh()->balance_paise);
        $this->assertSame('pending', $order->walletTransactions()->firstOrFail()->status);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/orders'
            && $request['amount'] === 80000);

        $signature = hash_hmac('sha256', 'order_split_1|pay_split_1', 'test-secret');
        $this->actingAs($buyer)->postJson(route('advertiser.checkout.razorpay.verify', $order, false), [
            'razorpay_order_id' => 'order_split_1',
            'razorpay_payment_id' => 'pay_split_1',
            'razorpay_signature' => $signature,
        ])->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(0, $wallet->fresh()->balance_paise);
        $this->assertSame('successful', $order->walletTransactions()->firstOrFail()->status);
        $this->assertSame('pending', $payment->fresh()->earning->status);
    }

    public function test_wallet_only_order_needs_no_gateway_and_publisher_earnings_wait_for_order_publication(): void
    {
        [$buyer, $website] = $this->buyerAndWebsite(100000);
        $wallet = BuyerWallet::create([
            'user_id' => $buyer->id,
            'currency' => 'INR',
            'balance_paise' => 100000,
            'credited_paise' => 100000,
        ]);
        config(['services.razorpay.secret' => null]);

        $this->actingAs($buyer)->post(route('advertiser.checkout.store', $website, false), [
            'service' => 'guest_post',
            'payment_gateway' => 'razorpay',
            'use_wallet' => '1',
            'placement_rules_accepted' => '1',
        ])->assertRedirect(route('advertiser.dashboard'));

        $order = Order::firstOrFail();
        $payment = $order->paymentTransaction;
        $this->assertSame('wallet', $payment->gateway);
        $this->assertSame(0, $payment->gateway_amount_cents);
        $this->assertSame(0, $wallet->fresh()->balance_paise);
        $this->assertSame('pending', $payment->earning->status);

        $order->article()->create(['status' => 'published']);
        app(PaymentLedgerService::class)->releaseEarning($order);
        $this->assertSame('available', $payment->fresh()->earning->status);
    }

    public function test_wallet_topup_amount_is_limited_by_admin_configuration(): void
    {
        config(['services.razorpay.secret' => 'test-secret']);
        $settings = \App\Models\PaymentSetting::current();
        $settings->update(['maximum_wallet_topup_paise' => 100000]);
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);
        Http::fake();

        $this->actingAs($buyer)->postJson(route('advertiser.wallet.deposits.store', [], false), [
            'amount' => '1001',
            'request_token' => (string) Str::uuid(),
        ])->assertUnprocessable();

        Http::assertNothingSent();
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    private function buyerAndWebsite(int $pricePaise): array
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
            'guest_post_enabled' => true,
            'guest_post_price_cents' => $pricePaise,
            'currency' => 'INR',
        ]);

        return [$buyer, $website];
    }
}
