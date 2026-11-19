<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvertiserDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_dashboard_uses_publisher_workspace_layout_and_shows_buyer_order_summary(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'buyer-dashboard.example',
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);
        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $publisher->id,
            'website_id' => $website->id,
            'service' => 'guest_post',
            'amount_cents' => 10000,
            'currency' => 'USD',
            'status' => 'paid',
        ]);
        $order->messages()->create([
            'sender_id' => $publisher->id,
            'recipient_id' => $buyer->id,
            'body' => 'The publisher has an update.',
        ]);

        $this->actingAs($buyer)
            ->get('/advertiser/dashboard')
            ->assertOk()
            ->assertSee('publisher-workspace-page', false)
            ->assertSee('Buyer workspace')
            ->assertSee('Browse publishers')
            ->assertSee('Order a Guest Post')
            ->assertSee(route('marketplace.index', ['service' => 'guest_post'], absolute: false), false)
            ->assertSee('Unread messages')
            ->assertSee('buyer-dashboard.example')
            ->assertSee('1 new')
            ->assertSee(route('advertiser.orders.show', $order, absolute: false), false)
            ->assertSee(route('advertiser.favorites.index', absolute: false), false)
            ->assertDontSee(route('publisher.dashboard', absolute: false), false);
    }
}
