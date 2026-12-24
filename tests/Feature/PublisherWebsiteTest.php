<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Website;
use App\Models\WebsiteCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublisherWebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_publisher_can_open_website_management_pages(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->get(route('publisher.websites.index'))
            ->assertOk()
            ->assertSee('Your first website listing starts here');

        $this->get(route('publisher.websites.create'))
            ->assertOk()
            ->assertDontSee('Audience country')
            ->assertSee('Website Category')
            ->assertSee('Article Language')
            ->assertDontSee('name="custom_category"')
            ->assertDontSee('name="custom_language"')
            ->assertDontSee('name="accepted_categories[]"')
            ->assertSee('Submit for Approval');
    }

    public function test_publisher_can_submit_a_website_with_minor_unit_prices(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'Example.com',
                'description' => 'A publication for business readers.',
                'country_code' => 'us',
                'language_code' => 'en',
                'monthly_visitors' => '12000',
                'organic_traffic' => '8500',
                'guest_post_price' => '120.05',
                'link_insertion_price' => '50',
                'sample_post_urls' => ['https://example.com/sample-article'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $website = Website::query()->where('domain', 'example.com')->firstOrFail();
        $this->assertDatabaseHas('websites', [
            'publisher_id' => $publisher->id,
            'domain' => 'example.com',
            'country_code' => 'US',
            'monthly_visitors' => 12000,
            'organic_traffic' => 8500,
            'guest_post_price_cents' => 12005,
            'link_insertion_price_cents' => 5000,
            'currency' => 'USD',
            'status' => 'pending',
        ]);
        $this->get(route('publisher.websites.edit', $website))
            ->assertOk()
            ->assertSee('Monthly visitors')
            ->assertSee('Organic Traffic')
            ->assertSee('value="12000"', false)
            ->assertSee('value="8500"', false)
            ->assertSee('Ownership verification')
            ->assertSee('Pending')
            ->assertSee('HTML Meta Tag')
            ->assertSee($website->verification_token)
            ->assertSee('value="&lt;meta name=&quot;yourmarketplace-verification&quot; content=&quot;'.$website->verification_token.'&quot;&gt;"', false)
            ->assertSee('Copy token')
            ->assertSee('Copy meta tag')
            ->assertSee('Verify website');
        $this->get(route('publisher.websites.index'))
            ->assertOk()
            ->assertSee('Ownership verification')
            ->assertSee('Verify website');
    }

    public function test_publisher_traffic_metrics_must_be_non_negative_integers(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->from(route('publisher.websites.create'))
            ->post(route('publisher.websites.store'), [
                'domain' => 'example.com',
                'monthly_visitors' => '-1',
                'organic_traffic' => '12.5',
                'guest_post_price' => '100',
            ])
            ->assertRedirect(route('publisher.websites.create'))
            ->assertSessionHasErrors(['monthly_visitors', 'organic_traffic']);
    }

    public function test_publisher_must_set_at_least_one_positive_service_price(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->from(route('publisher.websites.create'))
            ->post(route('publisher.websites.store'), [
                'domain' => 'example.com',
                'guest_post_price' => '',
                'link_insertion_price' => '',
            ])
            ->assertRedirect(route('publisher.websites.create'))
            ->assertSessionHasErrors(['guest_post_price', 'link_insertion_price']);
    }

    public function test_publishers_cannot_edit_another_publishers_website(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Publisher]);
        $otherPublisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $owner->id,
            'domain' => 'owned.example',
            'guest_post_price_cents' => 10000,
            'status' => 'pending',
        ]);

        $this->actingAs($otherPublisher)
            ->get(route('publisher.websites.edit', $website))
            ->assertForbidden();
    }

    public function test_website_changes_return_an_approved_listing_to_review(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'approved.example',
            'guest_post_price_cents' => 10000,
            'status' => 'approved',
        ]);

        $this->actingAs($publisher)
            ->put(route('publisher.websites.update', $website), [
                'domain' => 'approved.example',
                'guest_post_price' => '125.00',
                'sample_post_urls' => ['https://approved.example/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('websites', [
            'id' => $website->id,
            'status' => 'pending',
            'guest_post_price_cents' => 12500,
            'reviewed_at' => null,
        ]);
    }

    public function test_changing_a_verified_website_domain_rotates_its_token_and_resets_verification(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'old-domain.example',
            'guest_post_price_cents' => 10000,
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);
        $oldToken = $website->verification_token;

        $this->actingAs($publisher)
            ->put(route('publisher.websites.update', $website), [
                'domain' => 'new-domain.example',
                'guest_post_price' => '125',
                'sample_post_urls' => ['https://new-domain.example/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('websites', [
            'id' => $website->id,
            'domain' => 'new-domain.example',
            'status' => 'pending',
            'verification_status' => 'pending',
            'verified_at' => null,
        ]);
        $this->assertNotSame($oldToken, $website->fresh()->verification_token);
    }

    public function test_publisher_can_save_manual_metrics_and_independent_grey_prices(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'https://manual.example/',
                'domain_authority' => '83',
                'domain_rating' => '76',
                'spam_score' => '4',
                'organic_traffic' => '15000',
                'link_type' => 'dofollow',
                'max_links' => '3',
                'min_word_count' => '900',
                'delivery_days' => '5',
                'is_sponsored' => '1',
                'writes_content' => '1',
                'writing_included_in_guest_post_price' => '1',
                'article_writing_price' => '80.00',
                'guest_post_price' => '200.00',
                'grey_niches' => [
                    'gaming' => ['enabled' => '1', 'price' => '450.00'],
                    'cbd' => ['enabled' => '0', 'price' => '325.00'],
                ],
                'sample_post_urls' => ['https://manual.example/one', 'https://manual.example/two'],
                'special_requirements' => 'No medical claims. Include featured images.',
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $website = Website::query()->where('domain', 'manual.example')->firstOrFail();
        $this->assertSame(83, $website->domain_authority);
        $this->assertSame(76, $website->domain_rating);
        $this->assertSame(4, $website->spam_score);
        $this->assertSame(15000, $website->organic_traffic);
        $this->assertSame(8000, $website->article_writing_price_cents);
        $this->assertTrue($website->writing_included_in_guest_post_price);
        $this->assertSame(45000, $website->grey_niche_pricing['gaming']['price_cents']);
        $this->assertTrue($website->grey_niche_pricing['gaming']['enabled']);
        $this->assertSame(32500, $website->grey_niche_pricing['cbd']['price_cents']);
        $this->assertFalse($website->grey_niche_pricing['cbd']['enabled']);
        $this->assertSame(['https://manual.example/one', 'https://manual.example/two'], $website->sample_post_urls);
        $this->assertSame('No medical claims. Include featured images.', $website->special_requirements);

        $this->get(route('publisher.websites.edit', $website))
            ->assertOk()
            ->assertSee('Website Category')
            ->assertSee('Article Language')
            ->assertDontSee('name="custom_category"')
            ->assertDontSee('name="custom_language"')
            ->assertDontSee('name="accepted_categories[]"')
            ->assertDontSee('Custom categories, comma-separated')
            ->assertSee('Writing Included in Guest Post Price')
            ->assertSee('325.00');
    }

    public function test_removed_listing_fields_are_ignored_and_existing_values_are_preserved(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $category = WebsiteCategory::create(['name' => 'Technology', 'slug' => 'technology']);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'legacy-fields.example',
            'category_id' => $category->id,
            'custom_category' => 'Legacy custom category',
            'custom_language' => 'Swahili',
            'accepted_categories' => ['Technology'],
        ]);

        $this->actingAs($publisher)
            ->put(route('publisher.websites.update', $website), [
                'domain' => 'legacy-fields.example',
                'category_id' => $category->id,
                'language_code' => 'en',
                'custom_category' => 'Injected custom category',
                'custom_language' => 'Injected language',
                'accepted_categories' => ['Injected category'],
                'custom_accepted_categories' => 'Injected custom category',
                'guest_post_price' => '125',
                'sample_post_urls' => ['https://legacy-fields.example/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $this->assertSame('Legacy custom category', $website->fresh()->custom_category);
        $this->assertSame('Swahili', $website->fresh()->custom_language);
        $this->assertSame(['Technology'], $website->fresh()->accepted_categories);
        $this->assertSame('en', $website->fresh()->language_code);

        $this->get(route('publisher.websites.edit', $website))
            ->assertOk()
            ->assertDontSee('Legacy custom category')
            ->assertDontSee('Swahili');
    }

    public function test_a_publisher_can_save_an_incomplete_listing_as_a_draft(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'draft.example',
                'action' => 'draft',
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('websites', [
            'publisher_id' => $publisher->id,
            'domain' => 'draft.example',
            'status' => 'draft',
        ]);
    }

    public function test_publisher_can_preview_existing_listing_changes_without_saving_them(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'preview.example',
            'guest_post_price_cents' => 10000,
        ]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.preview'), [
                'existing_website_id' => $website->id,
                'domain' => 'preview.example',
                'guest_post_price' => '150',
                'sample_post_urls' => ['https://preview.example/example'],
            ])
            ->assertOk()
            ->assertViewIs('marketplace.preview')
            ->assertSee('Private preview')
            ->assertSee('USD 150.00');

        $this->assertSame(10000, $website->fresh()->guest_post_price_cents);
    }

    public function test_admin_can_manage_any_publisher_listing(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'admin-managed.example',
            'guest_post_price_cents' => 10000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.websites.edit', $website))
            ->assertOk()
            ->assertSee('admin-managed.example');

        $this->put(route('admin.websites.update', $website), [
            'domain' => 'admin-managed.example',
            'guest_post_price' => '125',
            'sample_post_urls' => ['https://admin-managed.example/sample'],
        ])->assertRedirect(route('admin.websites.edit', $website))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('websites', [
            'id' => $website->id,
            'guest_post_price_cents' => 12500,
            'status' => 'pending',
        ]);
    }

    public function test_no_content_writing_clears_the_writing_price_and_saves_it_as_unavailable(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'no-writing.example',
                'writes_content' => '0',
                'article_writing_price' => '75',
                'guest_post_price' => '100',
                'sample_post_urls' => ['https://no-writing.example/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $website = Website::query()->where('domain', 'no-writing.example')->firstOrFail();
        $this->assertFalse($website->writes_content);
        $this->assertNull($website->article_writing_price_cents);
        $this->assertFalse($website->writing_included_in_guest_post_price);
    }

    public function test_customer_listing_displays_enabled_grey_categories_and_hides_disabled_ones(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'customer-details.example',
            'status' => 'approved',
            'is_active' => true,
            'verification_status' => 'verified',
            'guest_post_price_cents' => 12500,
            'domain_authority' => 70,
            'domain_rating' => 65,
            'spam_score' => 3,
            'custom_category' => 'Publishing',
            'accepted_categories' => ['Books', 'Culture'],
            'link_type' => 'dofollow',
            'max_links' => 2,
            'min_word_count' => 700,
            'delivery_days' => 4,
            'sample_post_urls' => ['https://customer-details.example/article'],
            'grey_niche_pricing' => [
                'gaming' => ['enabled' => true, 'price_cents' => 77700],
                'cbd' => ['enabled' => false, 'price_cents' => 88800],
            ],
        ]);

        $this->get(route('marketplace.show', $website))
            ->assertOk()
            ->assertDontSee('Publishing')
            ->assertDontSee('Books, Culture')
            ->assertDontSee('Accepted categories')
            ->assertSee('gaming / Betting')
            ->assertSee('777.00')
            ->assertDontSee('888.00')
            ->assertSee('https://customer-details.example/article');
    }
}
