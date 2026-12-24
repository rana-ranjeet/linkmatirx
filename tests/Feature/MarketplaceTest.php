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
            ->assertSee('Good partnerships.')
            ->assertSee('Clear perspectives.')
            ->assertSee('aria-label="5 out of 5 stars"', false)
            ->assertSee('Ready to Build Better Backlinks?')
            ->assertSee('Frequently Asked Questions')
            ->assertSee('10. Do you provide white-label link-building services?')
            ->assertSee('id="home-testimonials"', false)
            ->assertSee('Ankit Sharma')
            ->assertSee('Meera Pillai')
            ->assertSee('David Reed')
            ->assertSee('40+ guest posts in the first month')
            ->assertSee('pay only when the link is live')
            ->assertSee('per-article-type pricing')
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

    public function test_homepage_renders_accessible_testimonials_with_the_supplied_copy(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="home-testimonials"', false)
            ->assertSee('data-testimonial-card', false)
            ->assertSee('aria-label="5 out of 5 stars"', false)
            ->assertSee('Ankit Sharma')
            ->assertSee('Meera Pillai')
            ->assertSee('David Reed')
            ->assertSee('40+ guest posts in the first month')
            ->assertSee('pay only when the link is live')
            ->assertSee('per-article-type pricing')
            ->assertSee('results may vary');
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
            ->assertSee('Price range')
            ->assertSee('Minimum Traffic')
            ->assertSee('Minimum DR')
            ->assertSee('Minimum DA')
            ->assertSee('Minimum PA')
            ->assertSee('Minimum UR')
            ->assertDontSee('Website or topic')
            ->assertDontSee('Country code')
            ->assertDontSee('filter-service');
    }

    public function test_guests_see_only_five_filtered_websites_and_cannot_page_around_the_limit(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $category = WebsiteCategory::create(['name' => 'Technology', 'slug' => 'technology']);

        for ($index = 1; $index <= 7; $index++) {
            Website::create([
                'publisher_id' => $publisher->id,
                'category_id' => $category->id,
                'domain' => 'filtered-site-'.$index.'.example',
                'status' => 'approved',
                'verification_status' => 'verified',
                'verified_at' => now(),
                'guest_post_price_cents' => 10000,
                'domain_rating' => 50,
                'currency' => 'USD',
            ]);
        }

        $this->get(route('marketplace.index', ['category' => 'technology', 'max_price' => 100, 'currency' => 'USD']))
            ->assertOk()
            ->assertSee('Showing 5 of 7 matching websites')
            ->assertSee('filtered-site-7.example')
            ->assertSee('filtered-site-3.example')
            ->assertDontSee('filtered-site-2.example')
            ->assertSee('Log in to see more');

        $this->get(route('marketplace.index', ['category' => 'technology', 'max_price' => 100, 'currency' => 'USD', 'page' => 2]))
            ->assertOk()
            ->assertSee('filtered-site-7.example')
            ->assertDontSee('filtered-site-2.example');
    }

    public function test_logged_in_marketplace_user_can_view_more_than_five_results(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);

        for ($index = 1; $index <= 6; $index++) {
            $this->createWebsite($publisher, 'member-site-'.$index.'.example', 'approved', 10000);
        }

        $this->actingAs($buyer)
            ->get(route('marketplace.index'))
            ->assertOk()
            ->assertSee('member-site-1.example')
            ->assertSee('member-site-6.example')
            ->assertDontSee('Log in to see more');
    }

    public function test_marketplace_can_filter_by_seo_metrics_location_link_type_and_accepted_content(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'matches-all-filters.example',
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'country_code' => 'US',
            'language_code' => 'en',
            'link_type' => 'dofollow',
            'accepted_categories' => ['gaming'],
            'domain_rating' => 70,
            'domain_authority' => 65,
            'organic_traffic' => 3500,
            'seo_metrics' => [
                'moz' => ['metrics' => ['page_authority' => 56]],
                'ahrefs' => ['metrics' => ['url_rating' => 45]],
            ],
        ]);
        Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'does-not-match.example',
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'country_code' => 'CA',
            'language_code' => 'fr',
            'link_type' => 'nofollow',
            'accepted_categories' => ['general'],
            'domain_rating' => 20,
            'domain_authority' => 25,
            'organic_traffic' => 100,
            'seo_metrics' => [
                'moz' => ['metrics' => ['page_authority' => 10]],
                'ahrefs' => ['metrics' => ['url_rating' => 8]],
            ],
        ]);
        foreach ([
            ['country' => 'us'],
            ['language' => 'en'],
            ['link_type' => 'dofollow'],
            ['accepted_content' => 'gaming'],
            ['min_dr' => 60],
            ['min_da' => 60],
            ['min_pa' => 50],
            ['min_ur' => 40],
            ['min_traffic' => 1000],
        ] as $filter) {
            $this->get(route('marketplace.index', $filter))
                ->assertOk()
                ->assertSee('matches-all-filters.example');
        }

        $this->get(route('marketplace.index', [
            'country' => 'us',
            'language' => 'en',
            'link_type' => 'dofollow',
            'accepted_content' => 'gaming',
            'min_dr' => 60,
            'min_da' => 60,
            'min_pa' => 50,
            'min_ur' => 40,
            'min_traffic' => 1000,
        ]))
            ->assertOk()
            ->assertSee('matches-all-filters.example')
            ->assertDontSee('does-not-match.example');
    }

    public function test_marketplace_filter_panel_omits_country_link_type_and_accepted_content_controls(): void
    {
        $this->get(route('marketplace.index'))
            ->assertOk()
            ->assertDontSee('name="country"', false)
            ->assertDontSee('name="link_type"', false)
            ->assertDontSee('name="accepted_content"', false)
            ->assertDontSee('Country')
            ->assertDontSee('Link Type')
            ->assertDontSee('Accepted Content')
            ->assertDontSee('Do-follow')
            ->assertDontSee('No-follow')
            ->assertDontSee('Any content')
            ->assertSee('name="language"', false)
            ->assertSee('name="sort"', false);
    }

    public function test_homepage_uses_the_requested_hero_copy_without_the_marketplace_filter_panel(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('The Smarter Way to Build')
            ->assertSee('LinkMetrics – Your All-in-One Link Building Marketplace')
            ->assertSee('Explore Publishers')
            ->assertSee('Find Link Opportunities')
            ->assertSee('Verified Publishers')
            ->assertSee('Real SEO Insights')
            ->assertSee('Secure Transactions')
            ->assertSee('Find Better Links. Build More Authority. Rank Higher.')
            ->assertSee('href="https://asthatechnologies.org/"', false)
            ->assertSee('Powered by Astha AI Solutions')
            ->assertDontSee('Niche / Category')
            ->assertDontSee('Log in to see more');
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
