<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_displays_live_marketplace_counts_and_approved_websites_only(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $this->createWebsite($publisher, 'approved.example', 'approved', 12500);
        $this->createWebsite($publisher, 'pending.example', 'pending', 8000);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('1</strong> approved websites', false)
            ->assertSee('Build Quality Backlinks That Drive Real SEO Growth')
            ->assertSee('Featured Websites')
            ->assertSee('How LinkMetrics Works - Simple, Fast & Easy')
            ->assertSee('What Makes Us Different?')
            ->assertSee('Browse by Niche')
            ->assertSee('Sample Customer Feedback')
            ->assertSee('5.0 / 5 · Sample')
            ->assertSee('aria-label="Sample rating: 5 out of 5 stars"', false)
            ->assertSee('Ready to Build Better Backlinks?')
            ->assertSee('Frequently Asked Questions')
            ->assertSee('10. Do you provide white-label link-building services?')
            ->assertSee('Aarav Sharma')
            ->assertSee('Priya Mehta')
            ->assertSee('Daniel Brooks')
            ->assertSee('fictional name, not a verified customer review.')
            ->assertSee(route('marketplace.index', ['category' => 'technology']), false)
            ->assertSee('href="#how-it-works"', false)
            ->assertSee('home-listing-table', false)
            ->assertSee('SEMRUSH')
            ->assertSee('Traffic By Country')
            ->assertSee('View Details')
            ->assertSee('Buy Now')
            ->assertSee('approved.example')
            ->assertDontSee('pending.example');
    }

    public function test_marketplace_hides_unapproved_websites_and_marks_missing_metrics(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $this->createWebsite($publisher, 'listed.example', 'approved', null);
        $this->createWebsite($publisher, 'not-listed.example', 'pending', 10000);

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('listed.example')
            ->assertSee('Not available')
            ->assertDontSee('not-listed.example');
    }

    public function test_approved_but_unverified_websites_are_not_published_directly_or_in_search(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'not-verified.example',
            'status' => 'approved',
            'guest_post_price_cents' => 12500,
        ]);

        $this->get(route('marketplace.index'))->assertDontSee('not-verified.example');
        $this->get(route('marketplace.show', $website))->assertNotFound();
    }

    public function test_marketplace_filters_by_service_and_zero_price(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $free = $this->createWebsite($publisher, 'free.example', 'approved', 0);
        $paid = $this->createWebsite($publisher, 'paid.example', 'approved', 10000);
        $this->createWebsite($publisher, 'no-service.example', 'approved', null);

        $this->get(route('marketplace.index', ['max_price' => 0, 'currency' => 'USD']))
            ->assertOk()
            ->assertSee('free.example')
            ->assertDontSee('paid.example')
            ->assertDontSee('no-service.example');

        $this->get(route('marketplace.index', ['service' => 'link_insertion']))
            ->assertOk()
            ->assertDontSee('free.example')
            ->assertDontSee('paid.example');

        $this->assertNotNull($free->fresh());
        $this->assertNotNull($paid->fresh());
    }

    public function test_empty_optional_numeric_filters_are_ignored(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $this->createWebsite($publisher, 'optional-filters.example', 'approved', 12500);

        $this->get(route('marketplace.index', [
            'min_dr' => '',
            'min_da' => '',
            'min_traffic' => '',
            'max_price' => '',
        ]))
            ->assertOk()
            ->assertSee('optional-filters.example');
    }

    public function test_marketplace_filters_by_niche_and_price_only_in_the_filter_panel(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $technology = WebsiteCategory::create(['name' => 'Technology', 'slug' => 'technology']);
        $finance = WebsiteCategory::create(['name' => 'Finance', 'slug' => 'finance']);
        Website::create([
            'publisher_id' => $publisher->id,
            'category_id' => $technology->id,
            'domain' => 'affordable-tech.example',
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'guest_post_price_cents' => 5000,
            'currency' => 'USD',
        ]);
        Website::create([
            'publisher_id' => $publisher->id,
            'category_id' => $technology->id,
            'domain' => 'expensive-tech.example',
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'guest_post_price_cents' => 25000,
            'currency' => 'USD',
        ]);
        Website::create([
            'publisher_id' => $publisher->id,
            'category_id' => $finance->id,
            'domain' => 'affordable-finance.example',
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'guest_post_price_cents' => 5000,
            'currency' => 'USD',
        ]);

        $this->get(route('marketplace.index', [
            'category' => 'technology',
            'max_price' => 100,
            'currency' => 'USD',
        ]))
            ->assertOk()
            ->assertSee('affordable-tech.example')
            ->assertDontSee('expensive-tech.example')
            ->assertDontSee('affordable-finance.example');

        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('Niche')
            ->assertSee('Maximum price')
            ->assertDontSee('Website or topic')
            ->assertDontSee('Minimum DR')
            ->assertDontSee('Country code')
            ->assertDontSee('filter-service');
    }

    private function createWebsite(User $publisher, string $domain, string $status, ?int $priceCents): Website
    {
        return Website::create([
            'publisher_id' => $publisher->id,
            'domain' => $domain,
            'status' => $status,
            'verification_status' => $status === 'approved' ? 'verified' : 'pending',
            'verified_at' => $status === 'approved' ? now() : null,
            'guest_post_price_cents' => $priceCents,
        ]);
    }
}
