<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderArticle;
use App\Models\User;
use App\Models\Website;
use App\Notifications\OrderArticleStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BuyerArticleSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.razorpay.key' => 'rzp_test_key',
            'services.razorpay.secret' => 'test-secret',
            'services.razorpay.webhook_secret' => 'webhook-secret',
            'services.razorpay.base_url' => 'https://api.razorpay.com/v1',
        ]);
        Storage::fake('local');
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_razorpay_123'])]);
    }

    public function test_buyer_can_submit_article_and_files_with_guest_post_checkout(): void
    {
        [$buyer, , $website] = $this->makeBuyerPublisherAndWebsite();

        $this->actingAs($buyer)
            ->post(route('advertiser.checkout.store', $website, false), [
                'service' => 'guest_post',
                'payment_gateway' => 'razorpay',
                'article_option' => 'own_article',
                'article_title' => 'A useful article',
                'article_content' => '<p>Article body</p><script>alert(1)</script>',
                'article_document' => UploadedFile::fake()->create('article.pdf', 20, 'application/pdf'),
                'featured_image' => UploadedFile::fake()->createWithContent(
                    'featured.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jPZ8AAAAASUVORK5CYII='),
                ),
                'target_url' => 'https://advertiser.example/page',
                'anchor_text' => 'Read the guide',
                'special_instructions' => 'Use the supplied image.',
            ])
            ->assertOk()
            ->assertViewIs('advertiser.razorpay-checkout');

        $order = Order::with('article')->firstOrFail();
        $article = $order->article;
        $this->assertSame('own_article', $order->article_option);
        $this->assertSame('pending_article', $article->status);
        $this->assertSame('A useful article', $article->article_title);
        $this->assertSame('https://advertiser.example/page', $article->target_url);
        $this->assertStringContainsString('Article body', $article->article_content);
        $this->assertStringNotContainsString('<script', $article->article_content);
        Storage::disk('local')->assertExists($article->article_file_path);
        Storage::disk('local')->assertExists($article->featured_image_path);
    }

    public function test_article_writing_is_only_offered_when_configured_and_fee_is_added_to_order(): void
    {
        [$buyer, , $website] = $this->makeBuyerPublisherAndWebsite();
        $website->update(['article_writing_price_cents' => 500]);

        $this->actingAs($buyer)
            ->post(route('advertiser.checkout.store', $website, false), [
                'service' => 'guest_post',
                'payment_gateway' => 'razorpay',
                'article_option' => 'writing_required',
            ])
            ->assertOk();

        $order = Order::with('article')->firstOrFail();
        $this->assertSame(13000, $order->amount_cents);
        $this->assertSame('writing_required', $order->article_option);
        $this->assertNull($order->article->article_title);

        $website->update(['article_writing_price_cents' => null]);
        $this->actingAs($buyer)
            ->postJson(route('advertiser.checkout.store', $website, false), [
                'service' => 'guest_post',
                'payment_gateway' => 'razorpay',
                'article_option' => 'writing_required',
            ])
            ->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_writing_included_in_the_guest_post_price_is_not_charged_twice(): void
    {
        [$buyer, , $website] = $this->makeBuyerPublisherAndWebsite();
        $website->update([
            'article_writing_price_cents' => 5000,
            'writes_content' => true,
            'writing_included_in_guest_post_price' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('advertiser.checkout.store', $website, false), [
                'service' => 'guest_post',
                'payment_gateway' => 'razorpay',
                'article_option' => 'writing_required',
            ])
            ->assertOk();

        $this->assertSame(12500, Order::firstOrFail()->amount_cents);
    }

    public function test_enabled_grey_niche_can_be_ordered_at_its_own_price(): void
    {
        [$buyer, , $website] = $this->makeBuyerPublisherAndWebsite();
        $website->update([
            'grey_niche_pricing' => [
                'casino' => ['enabled' => true, 'price_cents' => 18500],
            ],
        ]);

        $this->actingAs($buyer)
            ->post(route('advertiser.checkout.store', $website, false), [
                'service' => 'grey_casino',
                'payment_gateway' => 'razorpay',
            ])
            ->assertOk();

        $this->assertSame('grey_casino', Order::firstOrFail()->service);
        $this->assertSame(18500, Order::firstOrFail()->amount_cents);
    }

    public function test_disabled_grey_niche_cannot_be_ordered_even_if_its_saved_price_remains(): void
    {
        [$buyer, , $website] = $this->makeBuyerPublisherAndWebsite();
        $website->update([
            'grey_niche_pricing' => [
                'casino' => ['enabled' => false, 'price_cents' => 18500],
            ],
        ]);

        $this->actingAs($buyer)
            ->postJson(route('advertiser.checkout.store', $website, false), [
                'service' => 'grey_casino',
                'payment_gateway' => 'razorpay',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'This category is not available for orders.');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_publisher_can_review_and_buyer_can_revise_through_the_article_workflow(): void
    {
        Notification::fake();
        [$buyer, $publisher, $website] = $this->makeBuyerPublisherAndWebsite();
        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $publisher->id,
            'website_id' => $website->id,
            'service' => 'guest_post',
            'article_option' => 'own_article',
            'amount_cents' => 12500,
            'currency' => 'INR',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $article = $order->article()->create([
            'article_title' => 'First draft',
            'article_content' => '<p>First draft content</p>',
            'status' => 'pending_article',
            'submitted_at' => now(),
        ]);

        $this->actingAs($publisher)
            ->patch(route('publisher.orders.article.review', [$order, $article], false), ['action' => 'under_review'])
            ->assertRedirect();
        $this->patch(route('publisher.orders.article.review', [$order, $article], false), [
            'action' => 'revision_requested',
            'reason' => 'Please add more detail.',
        ])->assertRedirect();

        $this->assertSame('revision_requested', $article->fresh()->status);
        $this->assertSame('Please add more detail.', $article->fresh()->publisher_feedback);
        Notification::assertSentTo($buyer, OrderArticleStatusNotification::class);

        $this->actingAs($buyer)
            ->post(route('advertiser.orders.article.resubmit', $order, false), [
                'article_title' => 'Revised draft',
                'article_content' => '<p>Revised content.</p>',
                'target_url' => 'https://advertiser.example/revised',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('under_review', $article->fresh()->status);
        $this->assertSame(1, $article->fresh()->revision_count);
        $this->assertSame('Revised draft', $article->fresh()->article_title);
        $this->assertDatabaseCount('order_messages', 3);

        $this->actingAs($publisher)->patch(route('publisher.orders.article.review', [$order, $article], false), ['action' => 'approved'])->assertRedirect();
        $this->patch(route('publisher.orders.article.review', [$order, $article], false), ['action' => 'publishing'])->assertRedirect();
        $this->patch(route('publisher.orders.article.review', [$order, $article], false), ['action' => 'published'])->assertRedirect();
        $this->assertSame('published', $article->fresh()->status);
    }

    public function test_article_file_access_is_limited_to_order_participants(): void
    {
        [$buyer, $publisher, $website] = $this->makeBuyerPublisherAndWebsite();
        $outsider = User::factory()->create(['role' => UserRole::Advertiser]);
        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $publisher->id,
            'website_id' => $website->id,
            'service' => 'guest_post',
            'amount_cents' => 12500,
            'currency' => 'INR',
            'status' => 'paid',
        ]);
        $path = 'guest-post-articles/'.$order->id.'/article.pdf';
        Storage::disk('local')->put($path, 'PDF contents');
        $order->article()->create([
            'article_file_path' => $path,
            'article_file_name' => 'article.pdf',
            'article_file_mime' => 'application/pdf',
        ]);

        $this->actingAs($outsider)
            ->get(route('orders.article.document', $order, false))
            ->assertNotFound();
        $this->actingAs($publisher)
            ->get(route('orders.article.document', $order, false))
            ->assertOk();
    }

    private function makeBuyerPublisherAndWebsite(): array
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
            'currency' => 'INR',
        ]);

        return [$buyer, $publisher, $website];
    }
}
