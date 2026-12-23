<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\BuyerWallet;
use App\Models\PaymentSetting;
use App\Models\PayoutHistory;
use App\Models\User;
use App\Models\Website;
use App\Services\PaymentLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EscrowWorkflowTest extends TestCase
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
            'services.stripe.secret' => 'sk_test_secret',
        ]);
        $this->app['url']->forceRootUrl('http://localhost');
    }

    public function test_admin_approval_transfers_net_amount_and_accepts_only_after_provider_confirmation(): void
    {
        Http::fake([
            'api.razorpay.com/v1/payments/pay_123/transfers' => Http::response([
                'items' => [['id' => 'tr_123', 'status' => 'processed']],
            ]),
        ]);
        [$admin, $order] = $this->paidOrderWithVerifiedAccount();

        $this->actingAs($admin)
            ->patch(route('admin.payments.orders.approve', $order, false))
            ->assertRedirect()
            ->assertSessionHas('status', 'Payout confirmed by Razorpay. The order is now accepted.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'paid',
            'order_status' => 'accepted',
            'payout_status' => 'paid',
            'payout_transaction_id' => 'tr_123',
            'publisher_amount_cents' => 11250,
            'platform_commission_cents' => 1250,
        ]);
        $this->assertSame('transferred', $order->paymentTransaction->earning->fresh()->status);
        $this->assertDatabaseHas('payout_histories', [
            'order_id' => $order->id,
            'provider_transfer_id' => 'tr_123',
            'amount_cents' => 11250,
            'commission_cents' => 1250,
            'status' => 'paid',
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/payments/pay_123/transfers'
            && $request['transfers'][0]['amount'] === 11250
            && $request['transfers'][0]['account'] === 'acc_verified_123');

        $this->actingAs($admin)
            ->patch(route('admin.payments.orders.approve', $order, false))
            ->assertStatus(409);
        Http::assertSentCount(1);
    }

    public function test_failed_payout_can_be_retried_but_is_never_marked_paid_before_confirmation(): void
    {
        Http::fake([
            'api.razorpay.com/v1/payments/pay_123/transfers' => Http::sequence()
                ->push(['error' => ['description' => 'Linked account is not eligible.']], 400)
                ->push(['items' => [['id' => 'tr_retry_1', 'status' => 'processed']]], 200),
        ]);
        [$admin, $order] = $this->paidOrderWithVerifiedAccount();

        $this->actingAs($admin)
            ->patch(route('admin.payments.orders.approve', $order, false))
            ->assertSessionHas('payment-error');
        $this->assertSame('failed', $order->fresh()->payout_status);
        $this->assertSame('pending', $order->fresh()->order_status);

        $this->actingAs($admin)
            ->patch(route('admin.payments.orders.retry', $order, false))
            ->assertSessionHas('status', 'Payout confirmed by Razorpay. The order is now accepted.');

        $this->assertSame('paid', $order->fresh()->payout_status);
        $this->assertSame(2, PayoutHistory::where('order_id', $order->id)->count());
        Http::assertSentCount(2);
    }

    public function test_pending_provider_payout_is_completed_only_by_a_signed_transfer_webhook(): void
    {
        Http::fake([
            'api.razorpay.com/v1/payments/pay_123/transfers' => Http::response([
                'items' => [['id' => 'tr_pending_1', 'status' => 'pending']],
            ]),
        ]);
        [$admin, $order] = $this->paidOrderWithVerifiedAccount();

        $this->actingAs($admin)
            ->patch(route('admin.payments.orders.approve', $order, false))
            ->assertSessionHas('status');
        $history = PayoutHistory::where('order_id', $order->id)->firstOrFail();
        $this->assertSame('pending', $order->fresh()->payout_status);
        $this->assertSame('pending', $history->status);

        $this->actingAs($admin)
            ->patch(route('admin.payments.orders.approve', $order, false))
            ->assertStatus(409);
        Http::assertSentCount(1);

        $payload = json_encode([
            'event' => 'transfer.processed',
            'payload' => [
                'transfer' => [
                    'entity' => [
                        'id' => 'tr_pending_1',
                        'notes' => ['linkmetrics_payout_id' => (string) $history->id],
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

        $this->assertSame('paid', $order->fresh()->payout_status);
        $this->assertSame('accepted', $order->fresh()->order_status);
        $this->assertSame('paid', $history->fresh()->status);
    }

    public function test_refund_uses_provider_confirmation_and_records_full_order_amount(): void
    {
        Http::fake([
            'api.razorpay.com/v1/payments/pay_123/refund' => Http::response([
                'id' => 'rfnd_123',
                'status' => 'processed',
            ]),
        ]);
        [$admin, $order] = $this->paidOrderWithVerifiedAccount();

        $this->actingAs($admin)
            ->post(route('admin.payments.orders.refund', $order, false))
            ->assertSessionHas('status', 'Refund confirmed and recorded.');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'refunded',
            'refund_status' => 'refunded',
            'refund_transaction_id' => 'rfnd_123',
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/payments/pay_123/refund'
            && $request['amount'] === 12500);
    }

    public function test_provider_failed_refund_can_be_retried_without_changing_payment_status_early(): void
    {
        Http::fake([
            'api.razorpay.com/v1/payments/pay_123/refund' => Http::sequence()
                ->push(['error' => ['description' => 'Refund temporarily rejected.']], 400)
                ->push(['id' => 'rfnd_retry_1', 'status' => 'processed'], 200),
        ]);
        [$admin, $order] = $this->paidOrderWithVerifiedAccount();

        $this->actingAs($admin)
            ->post(route('admin.payments.orders.refund', $order, false))
            ->assertSessionHas('payment-error');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('failed', $order->fresh()->refund_status);

        $this->actingAs($admin)
            ->post(route('admin.payments.orders.refund', $order, false))
            ->assertSessionHas('status', 'Refund confirmed and recorded.');

        $this->assertSame('refunded', $order->fresh()->payment_status);
        Http::assertSentCount(2);
    }

    public function test_refund_returns_wallet_funded_portion_to_the_buyer_wallet(): void
    {
        Http::fake([
            'api.razorpay.com/v1/payments/pay_123/refund' => Http::response([
                'id' => 'rfnd_split_1',
                'status' => 'processed',
            ]),
        ]);
        [$admin, $order] = $this->paidOrderWithVerifiedAccount();
        $order->paymentTransaction->update(['gateway_amount_cents' => 8000]);
        $wallet = BuyerWallet::create([
            'user_id' => $order->advertiser_id,
            'currency' => 'INR',
            'balance_paise' => 0,
            'credited_paise' => 4500,
            'spent_paise' => 4500,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.payments.orders.refund', $order, false))
            ->assertSessionHas('status');

        $this->assertSame(4500, $wallet->fresh()->balance_paise);
        $this->assertSame(1, $wallet->transactions()->where('type', 'refund')->where('status', 'successful')->count());
        Http::assertSent(fn ($request) => $request->url() === 'https://api.razorpay.com/v1/payments/pay_123/refund'
            && $request['amount'] === 8000);
    }

    public function test_admin_payment_dashboard_shows_escrow_and_masked_payout_details(): void
    {
        [$admin, $order, $profile] = $this->paidOrderWithVerifiedAccount(true);

        $this->actingAs($admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('escrow held')
            ->assertSee('payout account verification')
            ->assertSee('Ending 6789')
            ->assertDontSee('1234567890126789')
            ->assertSee($order->transaction_id);
    }

    private function paidOrderWithVerifiedAccount(bool $includeProfile = false): array
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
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
            'currency' => 'INR',
            'guest_post_enabled' => true,
        ]);
        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $publisher->id,
            'website_id' => $website->id,
            'service' => 'guest_post',
            'amount_cents' => 12500,
            'currency' => 'INR',
            'status' => 'pending',
        ]);
        PaymentSetting::current()->update([
            'commission_percent' => 10,
            'publisher_allocation_percent' => 90,
            'automatic_transfers_enabled' => true,
        ]);
        $transaction = app(PaymentLedgerService::class)->createPending($order, 'razorpay');
        $transaction->update(['gateway_payment_id' => 'pay_123']);
        app(PaymentLedgerService::class)->settle($order, 'razorpay', 'pay_123');
        $profile = $publisher->publisherProfile()->create([
            'payout_account_holder_name' => 'Publisher Name',
            'payout_bank_name' => 'Example Bank',
            'payout_account_number' => '1234567890126789',
            'payout_ifsc_code' => 'SBIN0001234',
            'razorpay_linked_account_id' => 'acc_verified_123',
            'payout_account_verified_at' => now(),
        ]);

        return $includeProfile ? [$admin, $order, $profile] : [$admin, $order];
    }
}
