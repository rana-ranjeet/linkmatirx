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
        $this->assertSame(12345, (int) $website->monthly_visitors);
        $this->assertSame(9876, (int) $website->organic_traffic);
        $this->assertSame(42, (int) $website->seo_metrics['semrush']['metrics']['authority_score']);
        $this->assertSame(1500, (int) $website->seo_metrics['ahrefs']['metrics']['total_backlinks']);
        $this->assertSame('Direct', $website->seo_metrics['similarweb']['metrics']['traffic_sources'][0]['source']);
        $this->assertSame(25, (int) $website->seo_metrics['majestic']['metrics']['trust_flow']);
        $this->assertSame(5, $website->seoMetricSnapshots()->count());
        $this->assertNotNull($website->seo_analyzed_at);

        $this->get(route('publisher.websites.edit', $website))
            ->assertOk()
            ->assertSee('SEO analysis')
            ->assertSee('Authority Score')
            ->assertSee('Monthly Visits')
            ->assertSee('Refresh SEO data')
            ->assertSee('Metric history')
            ->assertSee('12,345', false);
    }

    public function test_missing_provider_credentials_show_unavailable_metrics_without_api_calls(): void
    {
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
        $this->assertSame('not_configured', $website->seo_metrics['moz']['status']);
        $this->assertNull($website->seo_metrics['moz']['metrics']['domain_authority']);
        Http::assertNothingSent();

        $this->get(route('publisher.websites.edit', $website))
            ->assertOk()
            ->assertSee('N/A')
            ->assertSee('API credentials are not configured.');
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

            return str_contains($url, 'mode=url')
                ? $this->fakeResponse(['url_rating' => 33])
                : $this->fakeResponse(['domain_rating' => 62, 'refdomains' => 200, 'backlinks' => 1500]);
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
