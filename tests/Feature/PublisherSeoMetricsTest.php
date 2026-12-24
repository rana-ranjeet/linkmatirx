<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Website;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PublisherSeoMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_a_website_fetches_and_persists_provider_metrics_and_history(): void
    {
        $this->configureSeoProviders();
        Http::fake(fn (Request $request) => $this->providerResponse($request));
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'example.com',
                'guest_post_price' => '100',
                'sample_post_urls' => ['https://example.com/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $website = Website::query()->where('publisher_id', $publisher->id)->firstOrFail();
        $this->assertSame('complete', $website->seo_analysis_status);
        $this->assertSame(62, (int) $website->domain_rating);
        $this->assertSame(71, (int) $website->domain_authority);
        $this->assertSame(9876, (int) $website->organic_traffic);
        $this->assertSame(55, (int) $website->page_authority);
        $this->assertSame(33, (int) $website->url_rating);
        $this->assertSame(2, (int) $website->spam_score);
        $this->assertSame(310, (int) $website->organic_keywords);
        $this->assertSame(200, (int) $website->referring_domains);
        $this->assertSame(1500, (int) $website->backlinks);
        $this->assertSame('US', $website->top_countries[0]['country']);
        $this->assertSame('api', $website->seo_metric_sources['domain_authority']);
        $this->assertSame('api', $website->seo_metric_sources['organic_traffic']);
        $this->assertSame(1500, (int) $website->seo_metrics['ahrefs']['metrics']['total_backlinks']);
        $this->assertSame(2, $website->seoMetricSnapshots()->count());
        $this->assertNotNull($website->seo_analyzed_at);

        $this->get(route('publisher.websites.edit', $website))
            ->assertOk()
            ->assertSee('SEO analysis')
            ->assertSee('Authority Score')
            ->assertSee('Monthly Visits')
            ->assertSee('Refresh SEO data')
            ->assertSee('Metric history')
            ->assertSee('Source: Moz');
    }

    public function test_missing_provider_credentials_show_unavailable_metrics_without_api_calls(): void
    {
        config([
            'services.seo.ahrefs.api_key' => null,
            'services.seo.moz.api_token' => null,
            'services.seo.moz.access_id' => null,
            'services.seo.moz.secret_key' => null,
        ]);
        Http::fake();
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'no-credentials.example',
                'guest_post_price' => '100',
                'sample_post_urls' => ['https://no-credentials.example/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/');

        $website = Website::query()->where('publisher_id', $publisher->id)->firstOrFail();

        $this->assertSame('unavailable', $website->seo_analysis_status);
        $this->assertArrayNotHasKey('moz', $website->seo_metrics);
        Http::assertNothingSent();

        $this->get(route('publisher.websites.edit', $website))
            ->assertOk()
            ->assertSee('N/A')
            ->assertSee('API credentials are not configured.');
    }

    public function test_ahrefs_metrics_complete_without_calling_unconfigured_moz(): void
    {
        config([
            'services.seo.ahrefs.api_key' => 'ahrefs-test-key',
            'services.seo.moz.api_token' => null,
            'services.seo.moz.access_id' => null,
            'services.seo.moz.secret_key' => null,
        ]);
        Http::fake(fn (Request $request) => $this->providerResponse($request));
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'ahrefs-only.example',
                'guest_post_price' => '100',
                'sample_post_urls' => ['https://ahrefs-only.example/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $website = Website::query()->where('domain', 'ahrefs-only.example')->firstOrFail();
        $this->assertSame('complete', $website->seo_analysis_status);
        $this->assertSame(62, (int) $website->domain_rating);
        $this->assertArrayNotHasKey('moz', $website->seo_metrics);
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'lsapi.seomoz.com'));
    }

    public function test_manual_seo_values_are_not_overwritten_by_provider_analysis(): void
    {
        $this->configureSeoProviders();
        Http::fake(fn (Request $request) => $this->providerResponse($request));
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->post(route('publisher.websites.store'), [
                'domain' => 'manual-metrics.example',
                'domain_rating' => '79',
                'domain_authority' => '88',
                'spam_score' => '7',
                'monthly_visitors' => '5500',
                'organic_traffic' => '4321',
                'guest_post_price' => '100',
                'sample_post_urls' => ['https://manual-metrics.example/sample'],
            ])
            ->assertRedirectContains('/publisher/websites/')
            ->assertSessionHasNoErrors();

        $website = Website::query()->where('domain', 'manual-metrics.example')->firstOrFail();
        $this->assertSame(79, (int) $website->domain_rating);
        $this->assertSame(88, (int) $website->domain_authority);
        $this->assertSame(7, (int) $website->spam_score);
        $this->assertSame(5500, (int) $website->monthly_visitors);
        $this->assertSame(4321, (int) $website->organic_traffic);
    }

    public function test_only_the_website_owner_can_refresh_seo_metrics(): void
    {
        Http::fake();
        $owner = User::factory()->create(['role' => UserRole::Publisher]);
        $otherPublisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $owner->id,
            'domain' => 'private.example',
            'guest_post_price_cents' => 10000,
        ]);

        $this->actingAs($otherPublisher)
            ->post(route('publisher.websites.seo.refresh', $website))
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame('pending', $website->fresh()->seo_analysis_status);
    }

    public function test_check_and_fetch_normalizes_domains_and_refuses_existing_listings(): void
    {
        Queue::fake();
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->postJson(route('publisher.websites.seo.check'), ['domain' => 'HTTP://New.Example/'])
            ->assertAccepted()
            ->assertJsonPath('domain', 'new.example')
            ->assertJsonPath('status', 'pending')
            ->assertJsonMissingPath('providers.ahrefs.api_key');
        $fetchId = \App\Models\SeoMetricFetch::query()->where('domain', 'new.example')->value('uuid');

        $this->postJson(route('publisher.websites.seo.check'), ['domain' => 'new.example'])
            ->assertAccepted()
            ->assertJsonPath('id', $fetchId);

        $this->postJson(route('publisher.websites.seo.check'), ['domain' => 'https://new.example/article'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('domain');

        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'registered.example',
            'guest_post_price_cents' => 10000,
        ]);

        $this->postJson(route('publisher.websites.seo.check'), ['domain' => 'https://registered.example/'])
            ->assertStatus(409)
            ->assertJsonPath('registered', true)
            ->assertJsonMissingPath('publisher_id');

        Queue::assertPushed(\App\Jobs\FetchSeoMetricsForDomain::class, 1);
        $this->assertSame('registered.example', $website->domain);
    }

    public function test_fetch_preserves_manual_zero_values_and_fills_empty_metric_fields(): void
    {
        Queue::fake();
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'manual-zero.example',
            'domain_authority' => 0,
            'organic_traffic' => 123,
            'guest_post_price_cents' => 10000,
        ]);
        $fetches = app(\App\Services\SeoMetricFetchService::class);
        $fetch = $fetches->request($website->domain, $publisher->id, $website);
        $fetches->markStarted($fetch->id, $fetch->uuid);
        $fetches->complete($fetch->id, $fetch->uuid, [
            'moz' => [
                'status' => 'available',
                'metrics' => ['domain_authority' => 76, 'page_authority' => 51, 'spam_score' => 3],
                'message' => null,
            ],
            'ahrefs' => [
                'status' => 'available',
                'metrics' => ['domain_rating' => 64, 'url_rating' => 28, 'organic_traffic' => 900],
                'message' => null,
            ],
        ]);

        $website->refresh();
        $this->assertSame(0, (int) $website->domain_authority);
        $this->assertSame(123, (int) $website->organic_traffic);
        $this->assertSame(51, (int) $website->page_authority);
        $this->assertSame(64, (int) $website->domain_rating);
        $this->assertSame('manual', $website->seo_metric_sources['domain_authority']);
        $this->assertSame('manual', $website->seo_metric_sources['organic_traffic']);
    }

    private function configureSeoProviders(): void
    {
        config([
            'services.seo.semrush.api_key' => 'test-key',
            'services.seo.ahrefs.api_key' => 'test-key',
            'services.seo.similarweb.api_key' => 'test-key',
            'services.seo.moz.access_id' => 'test-id',
            'services.seo.moz.secret_key' => 'test-secret',
            'services.seo.majestic.api_key' => 'test-key',
        ]);
    }

    private function providerResponse(Request $request): \Illuminate\Http\Client\Response
    {
        $url = $request->url();

        if (str_contains($url, 'api.semrush.com')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

            return $query['type'] === 'backlinks_overview'
                ? $this->fakeResponse("Authority Score;Backlinks\n42;1000")
                : $this->fakeResponse("Domain;Organic Keywords;Organic Traffic;Paid Keywords;Paid Traffic;Authority Score\nexample.com;310;9876;4;125;42");
        }

        if (str_contains($url, 'api.ahrefs.com')) {
            if (str_contains($url, 'backlinks-history')) {
                return $this->fakeResponse(['new_backlinks' => 23, 'lost_backlinks' => 8]);
            }

            if (str_contains($url, 'domain-rating')) {
                return $this->fakeResponse(['domain_rating' => 62]);
            }
            if (str_contains($url, 'backlinks-stats')) {
                return $this->fakeResponse(['live_refdomains' => 200, 'live' => 1500]);
            }
            if (str_contains($url, 'metrics-by-country')) {
                return $this->fakeResponse(['metrics' => [['country' => 'US', 'org_traffic' => 6000, 'org_keywords' => 120]]]);
            }
            if (str_contains($url, 'url-rating-history')) {
                return $this->fakeResponse(['url_ratings' => [['date' => '2026-10-01', 'url_rating' => 33]]]);
            }

            return $this->fakeResponse(['org_traffic' => 9876, 'org_keywords' => 310]);
        }

        if (str_contains($url, 'api.similarweb.com')) {
            if (str_contains($url, 'traffic-sources')) {
                return $this->fakeResponse(['data' => [['source' => 'Direct', 'visits' => 5000]]]);
            }
            if (str_contains($url, 'geo/traffic')) {
                return $this->fakeResponse(['countries' => [['country' => 'US', 'visits' => 6000]]]);
            }

            return $this->fakeResponse([
                'visits' => [['date' => '2026-10', 'visits' => 12345]],
                'bounce_rate' => 0.41,
                'pages_per_visit' => 2.8,
                'average_visit_duration' => 145,
            ]);
        }

        if (str_contains($url, 'lsapi.seomoz.com')) {
            return $this->fakeResponse([[
                'domain_authority' => 71,
                'page_authority' => 55,
                'spam_score' => 2,
                'root_domains_to_root_domains' => 450,
            ]]);
        }

        if (str_contains($url, 'api.majestic.com')) {
            return str_contains($url, 'GetTopics')
                ? $this->fakeResponse(['topics' => [['topic' => 'Business', 'value' => 20]]])
                : $this->fakeResponse(['DataTables' => ['Results' => ['Data' => [[
                    'TrustFlow' => 25,
                    'CitationFlow' => 31,
                    'ExtBackLinks' => 2300,
                    'RefDomains' => 310,
                ]]]]]);
        }

        return $this->fakeResponse([], 404);
    }

    private function fakeResponse(array|string $body, int $status = 200): \Illuminate\Http\Client\Response
    {
        $content = is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body;

        return new \Illuminate\Http\Client\Response(
            Create::promiseFor(new GuzzleResponse($status, [], $content)),
        );
    }
}
