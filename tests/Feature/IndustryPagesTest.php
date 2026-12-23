<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndustryPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_industry_menu_entry_opens_its_own_landing_page(): void
    {
        foreach (config('industries') as $slug => $industry) {
            $this->get('http://localhost'.route('industries.'.$slug, [], false))
                ->assertOk()
                ->assertSee($industry['label'].' link building')
                ->assertSee(route('marketplace.index', ['category' => $slug]), false);
        }
    }

    public function test_real_estate_page_uses_requested_slug_and_content(): void
    {
        $response = $this->get('http://localhost'.route('industries.real-estate', [], false));
        $response
            ->assertOk()
            ->assertSee('Real Estate Link Building Sites')
            ->assertSee('Market and investment insights')
            ->assertSee('Frequently Asked Questions');
    }

    public function test_manufacturing_page_displays_industry_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.manufacturing', [], false))
            ->assertOk()
            ->assertSee('Manufacturing Guest Posting Websites and Blogs')
            ->assertSee('Smart manufacturing and automation')
            ->assertSee('Best Practices for Manufacturing Link Building')
            ->assertSee('Link attributes depend on the publisher.')
            ->assertSee(route('marketplace.index', ['category' => 'manufacturing']), false)
            ->assertSee('Manufacturing');
    }

    public function test_construction_page_displays_industry_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.construction', [], false))
            ->assertOk()
            ->assertSee('Construction Guest Post Sites for Construction & Repair Brands')
            ->assertSee('Construction project case studies')
            ->assertSee('Best Practices for Construction & Repairs Link Building')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee(route('marketplace.index', ['category' => 'construction']), false);
    }

    public function test_internet_page_displays_guest_post_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.internet', [], false))
            ->assertOk()
            ->assertSee('Best Internet Guest Post Sites and Blog List')
            ->assertSee('Types of Internet Guest Posts Available')
            ->assertSee('Digital marketing and SEO')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee(route('marketplace.index', ['category' => 'internet']), false);
    }

    public function test_crypto_page_displays_guest_post_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.crypto', [], false))
            ->assertOk()
            ->assertSee('Cryptocurrency Guest Posting Sites for Crypto, Blockchain & Web3')
            ->assertSee('Types of Crypto Guest Posts Available')
            ->assertSee('Blockchain development and protocols')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('not be treated as personalized financial advice')
            ->assertSee(route('marketplace.index', ['category' => 'crypto']), false);
    }

    public function test_law_page_displays_legal_guest_post_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.law', [], false))
            ->assertOk()
            ->assertSee('Law Guest Post Sites for Legal Publishers and Law Firms')
            ->assertSee('Types of Law Guest Posts Available')
            ->assertSee('Practice-area explainers')
            ->assertSee('not a substitute for advice from a qualified lawyer')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee(route('marketplace.index', ['category' => 'law']), false);
    }

    public function test_travel_page_displays_guest_post_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.travel', [], false))
            ->assertOk()
            ->assertSee('Travel Guest Post Sites for Travel Blogs & Brands')
            ->assertSee('Types of Travel Guest Posts Available')
            ->assertSee('Destination and local guides')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee(route('marketplace.index', ['category' => 'travel']), false);
    }

    public function test_ecommerce_page_displays_guest_post_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.ecommerce', [], false))
            ->assertOk()
            ->assertSee('E-commerce Guest Post Sites – Link Building for Online Stores')
            ->assertSee('E-commerce Guest Post Topics')
            ->assertSee('Buying guides and product comparisons')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee(route('marketplace.index', ['category' => 'ecommerce']), false);
    }

    public function test_home_family_page_displays_guest_post_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.home-family', [], false))
            ->assertOk()
            ->assertSee('Home & Family Guest Post Sites for Parenting & Lifestyle Blogs')
            ->assertSee('Types of Home, Family & Parenting Guest Posts')
            ->assertSee('Parenting and child development')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee(route('marketplace.index', ['category' => 'home-family']), false);
    }

    public function test_sports_page_displays_guest_post_content_and_marketplace_link(): void
    {
        $this->get('http://localhost'.route('industries.sports', [], false))
            ->assertOk()
            ->assertSee('Sports Guest Post Sites for Sports Blogs & Websites')
            ->assertSee('Types of Sports Guest Posts Available')
            ->assertSee('Match analysis and commentary')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee(route('marketplace.index', ['category' => 'sports']), false);
    }

    public function test_unknown_industry_page_returns_not_found(): void
    {
        $this->get('http://localhost/unknown-link-building-sites')->assertNotFound();
    }

    public function test_industry_listing_uses_locked_category_filters_and_limits_guest_results_to_five(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $category = WebsiteCategory::create(['name' => 'Finance', 'slug' => 'finance']);

        for ($index = 1; $index <= 6; $index++) {
            Website::create([
                'publisher_id' => $publisher->id,
                'category_id' => $category->id,
                'domain' => 'finance-site-'.$index.'.example',
                'status' => 'approved',
                'verification_status' => 'verified',
                'verified_at' => now(),
                'guest_post_price_cents' => 10000,
                'domain_rating' => 50,
                'currency' => 'USD',
            ]);
        }

        $this->get(route('industries.finance', ['min_dr' => 40]))
            ->assertOk()
            ->assertSee('Finance')
            ->assertSee('name="category" value="finance"', false)
            ->assertSee('Showing 5 of 6 matching websites')
            ->assertSee('finance-site-6.example')
            ->assertDontSee('finance-site-1.example')
            ->assertSee('Log in to see more');
    }
}
