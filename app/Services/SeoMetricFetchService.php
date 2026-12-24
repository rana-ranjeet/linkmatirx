<?php

namespace App\Services;

use App\Jobs\FetchSeoMetricsForDomain;
use App\Models\SeoMetricFetch;
use App\Models\SeoProviderSetting;
use App\Models\Website;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SeoMetricFetchService
{
    public function __construct(private readonly SeoProviderCredentials $credentials) {}

    public function request(string $domain, int $userId, ?Website $website = null, bool $force = false): SeoMetricFetch
    {
        $shouldDispatch = false;
        $cached = false;
        $fetch = DB::transaction(function () use ($domain, $userId, $website, $force, &$shouldDispatch, &$cached) {
            $candidate = SeoMetricFetch::query()->firstOrCreate(
                ['domain' => $domain],
                [
                    'uuid' => (string) Str::uuid(),
                    'requested_by' => $userId,
                    'website_id' => $website?->id,
                    'status' => 'pending',
                    'requested_at' => now(),
                ],
            );
            $wasCreated = $candidate->wasRecentlyCreated;
            $fetch = SeoMetricFetch::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();

            if ($website !== null && $fetch->website_id !== $website->id) {
                $fetch->website_id = $website->id;
            }

            if (
                ! $wasCreated
                && in_array($fetch->status, ['pending', 'analyzing'], true)
                && $fetch->requested_at?->isAfter(now()->subMinutes(5))
            ) {
                $fetch->save();

                return $fetch;
            }

            if (
                ! $force
                && in_array($fetch->status, ['complete', 'partial'], true)
                && $fetch->expires_at?->isFuture()
                && $this->hasProviderCoverage($fetch)
            ) {
                $cached = true;
                $fetch->save();

                return $fetch;
            }

            $fetch->fill([
                'uuid' => (string) Str::uuid(),
                'requested_by' => $userId,
                'website_id' => $website?->id ?? $fetch->website_id,
                'status' => 'pending',
                'providers' => null,
                'metrics' => null,
                'errors' => null,
                'requested_at' => now(),
                'fetched_at' => null,
                'expires_at' => null,
            ])->save();
            $shouldDispatch = true;

            return $fetch;
        });

        if ($shouldDispatch) {
            FetchSeoMetricsForDomain::dispatch($fetch->id, $fetch->uuid)->afterCommit();
        } elseif ($cached && $website !== null) {
            $this->applyToWebsite($website, $fetch);
        }

        return $fetch->fresh();
    }

    public function markStarted(int $fetchId, string $uuid): ?SeoMetricFetch
    {
        $fetch = SeoMetricFetch::query()
            ->whereKey($fetchId)
            ->where('uuid', $uuid)
            ->where('status', 'pending')
            ->first();

        if ($fetch === null) {
            return null;
        }

        $fetch->update(['status' => 'analyzing']);

        return $fetch->fresh();
    }

    public function complete(int $fetchId, string $uuid, array $providers): void
    {
        $fetch = SeoMetricFetch::query()
            ->whereKey($fetchId)
            ->where('uuid', $uuid)
            ->where('status', 'analyzing')
            ->first();

        if ($fetch === null) {
            return;
        }

        $fetchedAt = now();
        $metrics = $this->flattenMetrics($providers);
        $hasData = collect($metrics)->except('sources')->contains(fn (mixed $value) => $value !== null);
        $statuses = collect($providers)->pluck('status');
        $hasFailure = $statuses->contains(fn (string $status) => in_array($status, ['failed', 'not_configured'], true));
        $status = match (true) {
            $hasData && ! $hasFailure && $statuses->every(fn (string $value) => $value === 'available') => 'complete',
            $hasData => 'partial',
            $statuses->contains('failed') => 'failed',
            default => 'unavailable',
        };
        $errors = [];
        foreach ($providers as $provider => $result) {
            if (in_array($result['status'] ?? null, ['partial', 'failed', 'not_configured', 'unavailable'], true)) {
                $errors[$provider] = $result['message'] ?? 'Some metrics could not be retrieved.';
            }
        }

        $fetch->update([
            'providers' => $providers,
            'metrics' => $metrics,
            'errors' => $errors,
            'status' => $status,
            'fetched_at' => $fetchedAt,
            'expires_at' => $fetchedAt->copy()->addMinutes(
                in_array($status, ['complete', 'partial'], true)
                    ? max(1, (int) config('services.seo.cache_minutes', 1440))
                    : 10,
            ),
        ]);
        $this->updateProviderSettings($providers, $fetchedAt);

        $website = $fetch->website_id
            ? Website::query()->find($fetch->website_id)
            : Website::query()->where('domain', $fetch->domain)->first();
        if ($website !== null) {
            $this->applyToWebsite($website, $fetch->fresh());
        }

        Log::log(
            in_array($status, ['failed', 'unavailable'], true) ? 'warning' : 'info',
            'SEO metric fetch completed.',
            ['domain' => $fetch->domain, 'status' => $status, 'provider_statuses' => $statuses->all()],
        );
    }

    public function fail(int $fetchId, string $uuid): void
    {
        $fetch = SeoMetricFetch::query()
            ->whereKey($fetchId)
            ->where('uuid', $uuid)
            ->first();

        if ($fetch === null) {
            return;
        }

        $fetchedAt = now();
        $fetch->update([
            'status' => 'failed',
            'errors' => ['system' => 'The metrics service could not complete this request.'],
            'fetched_at' => $fetchedAt,
            'expires_at' => $fetchedAt->copy()->addMinutes(10),
        ]);

        if ($fetch->website_id && ($website = Website::query()->find($fetch->website_id))) {
            $website->update([
                'seo_analysis_status' => 'failed',
                'seo_analyzed_at' => $fetchedAt,
            ]);
        }

        Log::error('SEO metric fetch job failed.', [
            'domain' => $fetch->domain,
            'exception' => 'Unexpected provider processing failure.',
        ]);
    }

    public function applyToWebsite(Website $website, SeoMetricFetch $fetch): void
    {
        $providers = $fetch->providers ?? [];
        $previousMetrics = $website->seo_metrics ?? [];
        $mergedMetrics = $previousMetrics;
        foreach ($providers as $provider => $result) {
            $mergedMetrics[$provider] = $result;
        }

        $attributes = [
            'seo_metrics' => $mergedMetrics,
            'seo_metric_sources' => $website->seo_metric_sources ?? [],
            'seo_analysis_status' => $fetch->status,
            'seo_analyzed_at' => $fetch->fetched_at,
            'metrics_updated_at' => $fetch->fetched_at,
        ];
        $availableProviders = collect($providers)
            ->filter(fn (array $result) => in_array($result['status'] ?? null, ['available', 'partial'], true))
            ->keys()
            ->map(fn (string $provider) => ucfirst($provider))
            ->all();
        if ($availableProviders !== []) {
            $attributes['metrics_provider'] = implode(' and ', $availableProviders).' API';
        }
        $fieldSources = [
            'domain_authority' => ['moz', 'domain_authority'],
            'page_authority' => ['moz', 'page_authority'],
            'spam_score' => ['moz', 'spam_score'],
            'domain_rating' => ['ahrefs', 'domain_rating'],
            'url_rating' => ['ahrefs', 'url_rating'],
            'organic_traffic' => ['ahrefs', 'organic_traffic'],
            'backlinks' => ['ahrefs', 'total_backlinks'],
            'referring_domains' => ['ahrefs', 'referring_domains'],
            'organic_keywords' => ['ahrefs', 'organic_keywords'],
        ];
        $metricSources = $attributes['seo_metric_sources'];

        foreach ($fieldSources as $field => [$provider, $metric]) {
            $value = data_get($fetch->metrics, $field);
            if ($website->{$field} !== null && ! isset($metricSources[$field])) {
                $metricSources[$field] = 'manual';
            }
            if (
                $value !== null
                && (
                    $website->{$field} === null
                    || ($metricSources[$field] ?? null) === 'api'
                )
            ) {
                $attributes[$field] = $value;
                $metricSources[$field] = 'api';
            }
        }

        $countries = data_get($fetch->metrics, 'top_countries');
        if (
            $countries !== null
            && (
                $website->top_countries === null
                || ($metricSources['top_countries'] ?? null) === 'api'
            )
        ) {
            $attributes['top_countries'] = $countries;
            $metricSources['top_countries'] = 'api';
        }

        $attributes['seo_metric_sources'] = $metricSources;
        $website->update($attributes);

        foreach ($providers as $provider => $result) {
            $hasSnapshot = $website->seoMetricSnapshots()
                ->where('provider', $provider)
                ->where('analyzed_at', $fetch->fetched_at)
                ->exists();
            if (! $hasSnapshot) {
                $website->seoMetricSnapshots()->create([
                    'domain' => $fetch->domain,
                    'provider' => $provider,
                    'status' => $result['status'],
                    'metrics' => $result['metrics'],
                    'message' => $result['message'],
                    'analyzed_at' => $fetch->fetched_at,
                ]);
            }
        }
    }

    private function flattenMetrics(array $providers): array
    {
        $moz = $providers['moz']['metrics'] ?? [];
        $ahrefs = $providers['ahrefs']['metrics'] ?? [];

        return [
            'domain_authority' => $moz['domain_authority'] ?? null,
            'page_authority' => $moz['page_authority'] ?? null,
            'spam_score' => $moz['spam_score'] ?? null,
            'domain_rating' => $ahrefs['domain_rating'] ?? null,
            'url_rating' => $ahrefs['url_rating'] ?? null,
            'organic_traffic' => $ahrefs['organic_traffic'] ?? null,
            'backlinks' => $ahrefs['total_backlinks'] ?? null,
            'referring_domains' => $ahrefs['referring_domains'] ?? null,
            'organic_keywords' => $ahrefs['organic_keywords'] ?? null,
            'top_countries' => $ahrefs['top_countries'] ?? null,
            'sources' => [
                'domain_authority' => 'Moz',
                'page_authority' => 'Moz',
                'spam_score' => 'Moz',
                'domain_rating' => 'Ahrefs',
                'url_rating' => 'Ahrefs',
                'organic_traffic' => 'Ahrefs',
                'backlinks' => 'Ahrefs',
                'referring_domains' => 'Ahrefs',
                'organic_keywords' => 'Ahrefs',
                'top_countries' => 'Ahrefs',
            ],
        ];
    }

    private function hasProviderCoverage(SeoMetricFetch $fetch): bool
    {
        $results = $fetch->providers ?? [];

        return isset($results['ahrefs'])
            && (! $this->credentials->isConfigured('moz') || isset($results['moz']));
    }

    private function updateProviderSettings(array $providers, \Illuminate\Support\Carbon $checkedAt): void
    {
        $settings = SeoProviderSetting::current();
        $attributes = [];

        foreach ($providers as $provider => $result) {
            if (! in_array($provider, ['moz', 'ahrefs'], true)) {
                continue;
            }

            $attributes["{$provider}_status"] = $result['status'];
            $attributes["{$provider}_last_checked_at"] = $checkedAt;
            if (in_array($result['status'], ['available', 'partial'], true)) {
                $attributes["{$provider}_last_success_at"] = $checkedAt;
                $attributes["{$provider}_last_error"] = null;
            } elseif ($result['status'] !== 'not_configured') {
                $attributes["{$provider}_last_error"] = $result['message'] ?? 'Provider returned no metrics.';
            }
        }

        $settings->update($attributes);
    }
}
