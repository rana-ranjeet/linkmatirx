<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\FinancialLedgerEntry;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PublisherPayoutRequest;
use App\Models\User;
use App\Models\Website;
use App\Services\OrderFinancialWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ManualUpiEscrowWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_upi_payment_stays_pending_until_admin_verifies_bank_credit_and_funds_release_after_buyer_approval(): void
    {
        Storage::fake('local');
        [$admin, $buyer, $publisher, $website] = $this->usersAndWebsite();

        $this->assertTrue(Website::approved()->whereKey($website->id)->exists());
        $checkout = $this->actingAs($buyer)->post(route('advertiser.checkout.store', $website, false), [
            'service' => 'guest_post',
            'payment_gateway' => 'manual_upi',
            'placement_rules_accepted' => '1',
        ]);
        $checkout->assertOk()->assertViewIs('advertiser.manual-upi-checkout')->assertSee('payments@linkmetrics.test');
        $order = Order::firstOrFail();
        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame('pending', $order->paymentTransaction->status);

        $this->actingAs($buyer)->post(route('advertiser.checkout.manual-upi.store', $order, false), [
            'utr' => 'UPI123456789',
            'screenshot' => UploadedFile::fake()->create('payment.png', 10, 'image/png'),
        ])->assertRedirect(route('advertiser.orders.show', $order));
        $submission = $order->manualPaymentSubmissions()->firstOrFail();
        $this->assertSame('pending', $submission->status);
        $this->assertSame('pending', $order->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.payments.manual-upi.review', $submission, false), [
            'action' => 'approve',
        ])->assertSessionHas('status');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame(20000, $order->paymentTransaction->fresh()->commission_cents);
        $this->assertSame(80000, $order->paymentTransaction->earning->fresh()->payable_cents);
        $this->assertSame('held', $order->paymentTransaction->earning->fresh()->status);
        $this->assertSame(3, FinancialLedgerEntry::where('order_id', $order->id)->count());

        $this->actingAs($publisher)->post(route('publisher.orders.work.submit', $order, false))
            ->assertSessionHas('status');
        $this->actingAs($buyer)->post(route('advertiser.orders.work.approve', $order, false))
            ->assertSessionHas('status');
        $this->assertSame('pending_release', $order->paymentTransaction->earning->fresh()->status);

        $this->travel(48)->hours();
        $this->assertSame(1, app(OrderFinancialWorkflow::class)->releaseDue());
        $this->assertSame('available', $order->paymentTransaction->earning->fresh()->status);

        $token = (string) Str::uuid();
        $this->actingAs($publisher)->post(route('publisher.payments.payouts.store', [], false), [
            'request_token' => $token,
            'currency' => 'INR',
            'amount' => '800',
            'upi_id' => 'publisher@bank',
        ])->assertSessionHas('status');
        $payout = PublisherPayoutRequest::firstOrFail();
        $this->assertSame('publisher@bank', $payout->upi_id);
        $this->actingAs($publisher)->post(route('publisher.payments.payouts.store', [], false), [
            'request_token' => (string) Str::uuid(),
            'currency' => 'INR',
            'amount' => '0.01',
            'upi_id' => 'publisher@bank',
        ])->assertSessionHasErrors('amount');
        $this->assertSame(1, PublisherPayoutRequest::count());

        $this->actingAs($admin)->patch(route('admin.payments.payouts.update', $payout, false), [
            'action' => 'approve',
        ])->assertSessionHas('status');
        $this->actingAs($admin)->patch(route('admin.payments.payouts.update', $payout, false), [
            'action' => 'paid',
            'payout_reference' => 'PAYOUT123456',
        ])->assertSessionHas('status');
        $this->assertSame('paid', $payout->fresh()->status);
        $this->assertSame('PAYOUT123456', $payout->fresh()->payout_reference);
        $this->assertDatabaseHas('financial_ledger_entries', [
            'idempotency_key' => 'payout-'.$payout->id.'-paid',
            'entry_type' => 'publisher_withdrawal_paid',
        ]);
    }

    public function test_open_dispute_keeps_publisher_allocation_held_and_admin_refund_reverses_it_once(): void
    {
        Storage::fake('local');
        [$admin, $buyer, $publisher, $website] = $this->usersAndWebsite();
        $order = $this->submitAndVerifyManualPayment($buyer, $admin, $website);
        $this->actingAs($publisher)->post(route('publisher.orders.work.submit', $order, false));
        $this->actingAs($buyer)->post(route('advertiser.orders.work.approve', $order, false));
        $this->actingAs($buyer)->post(route('advertiser.orders.dispute', $order, false), [
            'reason' => 'The delivered work does not match the brief.',
        ])->assertSessionHas('status');

        $this->travel(72)->hours();
        $this->assertSame(0, app(OrderFinancialWorkflow::class)->releaseDue());
        $this->assertSame('held', $order->paymentTransaction->earning->fresh()->status);

        $this->actingAs($admin)->patch(route('admin.payments.orders.dispute', $order, false), [
            'resolution' => 'refund',
            'refund_utr' => 'REFUND123456',
        ])->assertSessionHas('status');
        $this->assertSame('refunded', $order->fresh()->payment_status);
        $this->assertSame('void', $order->paymentTransaction->earning->fresh()->status);
        $this->assertDatabaseHas('financial_ledger_entries', [
            'idempotency_key' => 'order-'.$order->id.'-manual-refund',
            'entry_type' => 'manual_refund_paid',
            'amount_cents' => 100000,
        ]);

        $this->actingAs($admin)->patch(route('admin.payments.orders.dispute', $order, false), [
            'resolution' => 'refund',
            'refund_utr' => 'REFUND123456',
        ])->assertSessionHasErrors('refund_utr');
        $this->assertSame(1, FinancialLedgerEntry::where('idempotency_key', 'order-'.$order->id.'-manual-refund')->count());
    }

    public function test_admin_can_resolve_a_dispute_for_the_publisher_and_restart_the_holding_period(): void
    {
        Storage::fake('local');
        [$admin, $buyer, $publisher, $website] = $this->usersAndWebsite();
        $order = $this->submitAndVerifyManualPayment($buyer, $admin, $website);
        $this->actingAs($publisher)->post(route('publisher.orders.work.submit', $order, false));
        $this->actingAs($buyer)->post(route('advertiser.orders.work.approve', $order, false));
        $this->actingAs($buyer)->post(route('advertiser.orders.dispute', $order, false), [
            'reason' => 'Please review the delivered placement.',
        ]);

        $this->actingAs($admin)->patch(route('admin.payments.orders.dispute', $order, false), [
            'resolution' => 'release',
        ])->assertSessionHas('status');
        $this->assertSame('pending_release', $order->paymentTransaction->earning->fresh()->status);
        $this->assertSame('resolved', $order->fresh()->dispute_status);

        $this->travel(48)->hours();
        $this->assertSame(1, app(OrderFinancialWorkflow::class)->releaseDue());
        $this->assertSame('available', $order->paymentTransaction->earning->fresh()->status);
    }

    private function submitAndVerifyManualPayment(User $buyer, User $admin, Website $website): Order
    {
        $this->actingAs($buyer)->post(route('advertiser.checkout.store', $website, false), [
            'service' => 'guest_post',
            'payment_gateway' => 'manual_upi',
            'placement_rules_accepted' => '1',
        ])->assertOk();
        $order = Order::latest('id')->firstOrFail();
        $this->actingAs($buyer)->post(route('advertiser.checkout.manual-upi.store', $order, false), [
            'utr' => 'UPI987654321',
            'screenshot' => UploadedFile::fake()->create('payment.png', 10, 'image/png'),
        ])->assertRedirect();
        $submission = $order->manualPaymentSubmissions()->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.payments.manual-upi.review', $submission, false), [
            'action' => 'approve',
        ])->assertSessionHas('status');

        return $order;
    }

    private function usersAndWebsite(): array
    {
        PaymentSetting::current()->update([
            'manual_upi_id' => 'payments@linkmetrics.test',
            'manual_upi_payee_name' => 'LINKMETRICS',
            'commission_percent' => 20,
            'publisher_allocation_percent' => 80,
            'release_delay_hours' => 48,
        ]);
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
            'guest_post_enabled' => true,
            'guest_post_price_cents' => 100000,
            'currency' => 'INR',
        ]);

        return [$admin, $buyer, $publisher, $website];
    }
}
