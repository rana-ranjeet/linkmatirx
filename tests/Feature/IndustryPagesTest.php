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

    public function test_finance_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $financeUrl = route('industries.finance');

        $this->get($financeUrl)
            ->assertOk()
            ->assertSee('Finance Guest Post Sites – High-Authority Backlinks for Finance')
            ->assertSee('Verified Finance Guest Post Site List')
            ->assertSee('Types of Finance Guest Posts Available')
            ->assertSee('In-depth editorial articles')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$financeUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'finance']), false);
    }

    public function test_art_and_photography_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $artPhotographyUrl = route('industries.art-photography');

        $this->get($artPhotographyUrl)
            ->assertOk()
            ->assertSee('Art & Photography Guest Post Sites – High DA PA Backlinks for Artists & Brands')
            ->assertSee('Art & Photography Guest Post Site List')
            ->assertSee('Types of Art & Photography Guest Posts Available')
            ->assertSee('Artist profiles and interviews')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$artPhotographyUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'art-photography']), false);
    }

    public function test_beauty_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $beautyUrl = route('industries.beauty');

        $this->get($beautyUrl)
            ->assertOk()
            ->assertSee('Beauty Guest Post Sites – High-Authority Backlinks for Beauty Brands')
            ->assertSee('Beauty Guest Post Sites and Publisher List')
            ->assertSee('Types of Beauty Guest Posts Available')
            ->assertSee('Skincare and beauty education')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$beautyUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'beauty']), false);
    }

    public function test_books_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $booksUrl = route('industries.books');

        $this->get($booksUrl)
            ->assertOk()
            ->assertSee('Books Guest Posting Sites – Relevant Publishers for Authors & Books')
            ->assertSee('Books Guest Posting Sites and Publisher List')
            ->assertSee('Types of Book & Literature Guest Posts Available')
            ->assertSee('Author interviews')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$booksUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'books']), false);
    }

    public function test_literature_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $literatureUrl = route('industries.literature');

        $this->get($literatureUrl)
            ->assertOk()
            ->assertSee('Literature Guest Posting Sites and Blogs for Authors & Writers')
            ->assertSee('Literature Guest Post Sites and Publisher List')
            ->assertSee('Types of Literature Guest Posts Available')
            ->assertSee('Literary analysis and criticism')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$literatureUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'literature']), false);
    }

    public function test_computers_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $computersUrl = route('industries.computers');

        $this->get($computersUrl)
            ->assertOk()
            ->assertSee('Computers Guest Post Sites – Relevant Publishers for Tech Websites')
            ->assertSee('Computers Guest Post Sites and Publisher List')
            ->assertSee('Types of Computers Guest Posts Available')
            ->assertSee('Practical how-to guides')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$computersUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'computers']), false);
    }

    public function test_culture_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $cultureUrl = route('industries.culture');

        $this->get($cultureUrl)
            ->assertOk()
            ->assertSee('Culture Guest Post Sites – High-Authority Backlinks for Culture & Society Blogs')
            ->assertSee('Culture & Society Guest Post Sites')
            ->assertSee('Types of Culture & Society Guest Posts Available')
            ->assertSee('Research-informed explainers')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$cultureUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'culture']), false);
    }

    public function test_entertainment_page_uses_existing_arts_and_entertainment_category(): void
    {
        $entertainmentUrl = route('industries.arts-entertainment');

        $this->get($entertainmentUrl)
            ->assertOk()
            ->assertSee('Entertainment Guest Post Sites – Entertainment Link Building Service')
            ->assertSee('Entertainment Guest Post Sites and Publisher List')
            ->assertSee('Types of Entertainment Guest Posts Available')
            ->assertSee('Film and television analysis')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$entertainmentUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'arts-entertainment']), false);
    }

    public function test_equipment_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $equipmentUrl = route('industries.equipment');

        $this->get($equipmentUrl)
            ->assertOk()
            ->assertSee('Equipment Guest Post Sites – Equipment Publishers for Industrial and Trade Brands')
            ->assertSee('Equipment Guest Post Sites and Publisher List')
            ->assertSee('Types of Equipment Guest Posts Available')
            ->assertSee('Product reviews and comparisons')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$equipmentUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'equipment']), false);
    }

    public function test_gadgets_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $gadgetsUrl = route('industries.gadgets');

        $this->get($gadgetsUrl)
            ->assertOk()
            ->assertSee('Gadgets Guest Post Sites – Publisher Options for Tech & Gadget Brands')
            ->assertSee('Gadgets Guest Post Sites and Publisher List')
            ->assertSee('Types of Gadget & Technology Guest Posts Available')
            ->assertSee('Product reviews and comparisons')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$gadgetsUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'gadgets']), false);
    }

    public function test_gaming_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $gamingUrl = route('industries.gaming');

        $this->get($gamingUrl)
            ->assertOk()
            ->assertSee('Gaming Guest Post Sites – Publisher Options for Tech & Gaming Brands')
            ->assertSee('Gaming Guest Post Sites and Publisher List')
            ->assertSee('Types of Gaming & Technology Guest Posts Available')
            ->assertSee('Esports and tournament coverage')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$gamingUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'gaming']), false);
    }

    public function test_hardware_development_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $hardwareUrl = route('industries.hardware-development');

        $this->get($hardwareUrl)
            ->assertOk()
            ->assertSee('Hardware Development Guest Post Sites – Publisher Options for Technology & Hardware Brands')
            ->assertSee('Hardware Development Guest Post Sites and Publisher List')
            ->assertSee('Types of Hardware Development & Technology Guest Posts')
            ->assertSee('Embedded systems, IoT, and firmware')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$hardwareUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'hardware-development']), false);
    }

    public function test_humor_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $humorUrl = route('industries.humor');

        $this->get($humorUrl)
            ->assertOk()
            ->assertSee('Best Humor Guest Post Sites for Comedy Blogs & Link Building')
            ->assertSee('Humor Guest Post Sites and Publisher List')
            ->assertSee('Types of Humor Guest Posts Available')
            ->assertSee('Satirical opinion pieces')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$humorUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'humor']), false);
    }

    public function test_animals_and_pets_page_is_available_from_industries_menu(): void
    {
        $animalsPetsUrl = route('industries.animals-pets');

        $this->get($animalsPetsUrl)
            ->assertOk()
            ->assertSee('Animals & Pets Guest Post Sites for Pet and Animal Brands')
            ->assertSee('Animals & Pets Guest Post Sites')
            ->assertSee('Types of Animals & Pets Guest Posts')
            ->assertSee('Pet care and owner guides')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$animalsPetsUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'animals-pets']), false);
    }

    public function test_lifestyle_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $lifestyleUrl = route('industries.lifestyle');

        $this->get($lifestyleUrl)
            ->assertOk()
            ->assertSee('Lifestyle Guest Post Sites – High-Authority Backlinks for Lifestyle Blogs & Brands')
            ->assertSee('Verified Lifestyle Guest Post Site List')
            ->assertSee('Types of Lifestyle Guest Posts Available')
            ->assertSee('In-depth editorial guides')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$lifestyleUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'lifestyle']), false);
    }

    public function test_kids_page_displays_guest_post_content_and_child_safety_guidance(): void
    {
        $kidsUrl = route('industries.kids');

        $this->get($kidsUrl)
            ->assertOk()
            ->assertSee('For Kids Guest Post Sites – Relevant Publishers for Children & Society')
            ->assertSee('Kids & Society Guest Post Sites')
            ->assertSee('Types of Kids & Society Guest Posts Available')
            ->assertSee('Education and learning resources')
            ->assertSee('children’s welfare')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$kidsUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'kids']), false);
    }

    public function test_men_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $menUrl = route('industries.men');

        $this->get($menUrl)
            ->assertOk()
            ->assertSee('Men Guest Post Sites – Relevant Publishers for Men’s Blogs & Brands')
            ->assertSee('Men Guest Posting Sites and Publisher List')
            ->assertSee('Types of Men Guest Posts Available')
            ->assertSee('Fitness and wellbeing')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$menUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'men']), false);
    }

    public function test_women_page_displays_guest_post_content_and_is_linked_from_industries_menu(): void
    {
        $womenUrl = route('industries.women');

        $this->get($womenUrl)
            ->assertOk()
            ->assertSee('Women Guest Post Sites – Relevant Publishers for Women’s Blogs & Brands')
            ->assertSee('Women Guest Posting Sites and Publisher List')
            ->assertSee('Types of Women Guest Posts Available')
            ->assertSee('Business, careers, and entrepreneurship')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
            ->assertSee('id="industries-menu"', false)
            ->assertSee('href="'.$womenUrl.'"', false)
            ->assertSee(route('marketplace.index', ['category' => 'women']), false);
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
            ->assertSee('Construction Guest Post Sites – Quality Backlinks for Construction & Repair Brands')
            ->assertSee('Construction project case studies')
            ->assertSee('Listicles, tools, and best practices')
            ->assertSee('Best Practices for Construction & Repairs Link Building')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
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
            ->assertSee('Law Guest Post Sites – High-Authority Backlinks for Law Firms & Legal Websites')
            ->assertSee('Verified Law Guest Post Site List')
            ->assertSee('Types of Law Guest Posts Available')
            ->assertSee('In-depth legal guides')
            ->assertSee('not be presented as advice for a reader’s specific situation')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('permanent publication should not be assumed')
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
            ->assertSee('Home & Family Guest Post Sites – High-Quality Backlinks for Parenting & Lifestyle Blogs')
            ->assertSee('Home & Family Guest Post Sites and Publisher List')
            ->assertSee('Types of Home, Family & Parenting Guest Posts')
            ->assertSee('Parenting and child development')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('children’s privacy')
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
