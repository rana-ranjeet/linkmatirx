<?php

namespace App\Services;

use App\Models\Website;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class SeoMetricsAnalyzer
{
    private const PROVIDERS = ['semrush', 'ahrefs', 'similarweb', 'moz', 'majestic'];

    public function __construct(private readonly SeoProviderCredentials $credentials) {}

    public function fetchPrimaryProviders(string $domain): array
    {
        $providers = ['ahrefs' => $this->ahrefs($domain)];
        if ($this->credentials->isConfigured('moz')) {
            $providers['moz'] = $this->moz($domain);
        }

        return $providers;
    }

    public function testConnection(string $provider): array
    {
        if ($provider === 'moz') {
            $credentials = $this->credentials->mozCredentials();
            if ($credentials['api_token'] !== null) {
                $request = Http::withHeaders(['x-moz-token' => $credentials['api_token']]);
            } elseif ($credentials['access_id'] !== null && $credentials['secret_key'] !== null) {
                $request = Http::withBasicAuth($credentials['access_id'], $credentials['secret_key']);
            } else {
                return ['success' => false, 'message' => 'Moz API credentials are not configured.'];
            }

            $result = $this->send(
                $request->acceptJson()->timeout($this->timeout())->connectTimeout(4),
                'POST',
                config('services.seo.moz.base_url'),
                [],
                ['targets' => ['moz.com']],
            );
        } elseif ($provider === 'ahrefs') {
            $apiKey = $this->credentials->ahrefsApiKey();
            if ($apiKey === null) {
                return ['success' => false, 'message' => 'Ahrefs API credentials are not configured.'];
            }

            $result = $this->send(
                Http::withToken($apiKey)->acceptJson()->timeout($this->timeout())->connectTimeout(4),
                'GET',
                rtrim(config('services.seo.ahrefs.base_url'), '/').'/site-explorer/domain-rating',
                ['target' => 'https://ahrefs.com', 'date' => now()->toDateString(), 'output' => 'json'],
            );
        } else {
            return ['success' => false, 'message' => 'Unsupported SEO provider.'];
        }

        return isset($result['error'])
            ? ['success' => false, 'message' => $result['error']]
            : ['success' => true, 'message' => ucfirst($provider).' API connection succeeded.'];
    }

    public function analyze(Website $website): void
    {
        $website->update(['seo_analysis_status' => 'analyzing']);

        $providers = [
            'semrush' => $this->semrush($website->domain),
            'ahrefs' => $this->ahrefs($website->domain),
            'similarweb' => $this->similarweb($website->domain),
            'moz' => $this->moz($website->domain),
            'majestic' => $this->majestic($website->domain),
        ];
        $analyzedAt = now();

        foreach ($providers as $provider => $result) {
            $website->seoMetricSnapshots()->create([
                'domain' => $website->domain,
                'provider' => $provider,
                'status' => $result['status'],
                'metrics' => $result['metrics'],
                'message' => $result['message'],
                'analyzed_at' => $analyzedAt,
            ]);
        }

        $statuses = collect($providers)->pluck('status');
        $hasData = $statuses->contains(fn (string $status) => in_array($status, ['available', 'partial'], true));
        $allConfigured = ! $statuses->contains('not_configured');
        $hasFailure = $statuses->contains('failed');

        $summaryStatus = match (true) {
            $hasData && $allConfigured && $statuses->every(fn (string $status) => $status === 'available') => 'complete',
            $hasData => 'partial',
            $hasFailure => 'failed',
            default => 'unavailable',
        };

        $attributes = [
            'seo_metrics' => $providers,
            'seo_analysis_status' => $summaryStatus,
            'seo_analyzed_at' => $analyzedAt,
        ];
        if ($website->domain_rating === null) {
            $this->addAvailableMetric($attributes, 'domain_rating', $providers['ahrefs']['metrics']['domain_rating']);
        }
        if ($website->domain_authority === null) {
            $this->addAvailableMetric($attributes, 'domain_authority', $providers['moz']['metrics']['domain_authority']);
        }
        if ($website->page_authority === null) {
            $this->addAvailableMetric($attributes, 'page_authority', $providers['moz']['metrics']['page_authority']);
        }
        if ($website->url_rating === null) {
            $this->addAvailableMetric($attributes, 'url_rating', $providers['ahrefs']['metrics']['url_rating']);
        }
        if ($website->spam_score === null) {
            $this->addAvailableMetric($attributes, 'spam_score', $providers['moz']['metrics']['spam_score']);
        }
        if ($website->monthly_visitors === null) {
            $this->addAvailableMetric($attributes, 'monthly_visitors', $providers['similarweb']['metrics']['monthly_visits']);
        }
        if ($website->organic_traffic === null) {
            $this->addAvailableMetric(
                $attributes,
                'organic_traffic',
                $providers['ahrefs']['metrics']['organic_traffic'] ?? $providers['semrush']['metrics']['organic_traffic'],
            );
        }
        if ($website->referring_domains === null) {
            $this->addAvailableMetric($attributes, 'referring_domains', $providers['ahrefs']['metrics']['referring_domains']);
        }
        if ($website->backlinks === null) {
            $this->addAvailableMetric($attributes, 'backlinks', $providers['ahrefs']['metrics']['total_backlinks']);
        }
        if ($website->organic_keywords === null) {
            $this->addAvailableMetric($attributes, 'organic_keywords', $providers['ahrefs']['metrics']['organic_keywords']);
        }
        if ($website->top_countries === null) {
            $this->addAvailableMetric($attributes, 'top_countries', $providers['ahrefs']['metrics']['top_countries']);
        }
        $attributes['metrics_provider'] = 'Moz, Ahrefs, and configured SEO providers';
        $attributes['metrics_updated_at'] = $analyzedAt;

        $website->update($attributes);
    }

    private function semrush(string $domain): array
    {
        $metrics = $this->emptyMetrics([
            'authority_score', 'organic_traffic', 'paid_traffic', 'organic_keywords', 'backlinks',
        ]);
        $apiKey = config('services.seo.semrush.api_key');

        if (! $apiKey) {
            return $this->notConfigured($metrics);
        }

        $baseUrl = config('services.seo.semrush.base_url');
        $database = config('services.seo.semrush.database');
        $errors = [];
        $rows = [];

        foreach ([
            ['type' => 'domain_ranks', 'export_columns' => 'Dn,Or,Ot,Ad,At,ascore'],
            ['type' => 'backlinks_overview', 'export_columns' => 'ascore,backlinks_num'],
        ] as $endpoint) {
            $result = $this->send(
                Http::timeout($this->timeout())->connectTimeout(4),
                'GET',
                $baseUrl,
                [
                    ...$endpoint,
                    'key' => $apiKey,
                    'domain' => $domain,
                    'target' => $domain,
                    'target_type' => 'root_domain',
                    'database' => $database,
                ],
            );

            if (isset($result['error'])) {
                $errors[] = $result['error'];
                continue;
            }

            $row = $this->parseSemrushCsv($result['response']->body());
            if ($row === null) {
                $errors[] = 'Provider returned an unrecognized response.';
                continue;
            }
            $rows[] = $row;
        }

        foreach ($rows as $row) {
            $metrics['authority_score'] ??= $this->number($this->find($row, ['authority_score', 'ascore']));
            $metrics['organic_traffic'] ??= $this->number($this->find($row, ['organic_traffic', 'organic traffic', 'ot']));
            $metrics['paid_traffic'] ??= $this->number($this->find($row, ['paid_traffic', 'paid traffic', 'at']));
            $metrics['organic_keywords'] ??= $this->number($this->find($row, ['organic_keywords', 'organic keywords', 'or']));
            $metrics['backlinks'] ??= $this->number($this->find($row, ['backlinks', 'backlinks_num', 'external backlinks']));
        }

        return $this->result($metrics, $errors);
    }

    private function ahrefs(string $domain): array
    {
        $metrics = $this->emptyMetrics([
            'domain_rating', 'url_rating', 'referring_domains', 'total_backlinks',
            'new_backlinks', 'lost_backlinks', 'organic_traffic', 'organic_keywords', 'top_countries',
        ]);
        $apiKey = $this->credentials->ahrefsApiKey();

        if (! $apiKey) {
            return $this->notConfigured($metrics);
        }

        $baseUrl = rtrim(config('services.seo.ahrefs.base_url'), '/').'/site-explorer/';
        $headers = Http::withToken($apiKey)->acceptJson()->timeout($this->timeout())->connectTimeout(4);
        $errors = [];
        $target = 'https://'.$domain;
        $today = now()->toDateString();

        foreach ([
            ['endpoint' => 'domain-rating', 'type' => 'domain_rating', 'query' => ['target' => $target, 'date' => $today]],
            ['endpoint' => 'backlinks-stats', 'type' => 'backlinks', 'query' => ['target' => $target, 'mode' => 'subdomains', 'date' => $today]],
            ['endpoint' => 'metrics', 'type' => 'organic', 'query' => ['target' => $target, 'mode' => 'subdomains', 'date' => $today]],
            ['endpoint' => 'metrics-by-country', 'type' => 'countries', 'query' => [
                'target' => $target, 'mode' => 'subdomains', 'date' => $today,
                'select' => 'country,org_traffic,org_keywords', 'limit' => 5,
            ]],
            ['endpoint' => 'url-rating-history', 'type' => 'url_rating', 'query' => [
                'target' => $target,
                'date_from' => now()->subDays(7)->toDateString(),
                'date_to' => $today,
                'history_grouping' => 'weekly',
            ]],
        ] as $request) {
            $query = $request['query'] + ['output' => 'json'];
            $result = $this->send(
                $headers,
                'GET',
                $baseUrl.$request['endpoint'],
                $query,
            );

            if (isset($result['error'])) {
                $errors[] = $result['error'];
                continue;
            }

            $data = $this->responseData($result['response']);
            if ($request['type'] === 'domain_rating') {
                $metrics['domain_rating'] = $this->boundedNumber($this->findScalar($data, ['domain_rating', 'dr']), 0, 100);
            } elseif ($request['type'] === 'backlinks') {
                $metrics['referring_domains'] = $this->countMetric($this->find($data, ['live_refdomains', 'all_time_refdomains', 'referring_domains', 'refdomains']));
                $metrics['total_backlinks'] = $this->countMetric($this->find($data, ['live', 'all_time', 'backlinks', 'total_backlinks']));
            } elseif ($request['type'] === 'organic') {
                $metrics['organic_traffic'] = $this->countMetric($this->find($data, ['org_traffic', 'organic_traffic']));
                $metrics['organic_keywords'] = $this->countMetric($this->find($data, ['org_keywords', 'organic_keywords']));
            } elseif ($request['type'] === 'countries') {
                $metrics['top_countries'] = $this->normalizeCountries($this->seriesRows($data, ['metrics', 'countries', 'data']));
            } elseif ($request['type'] === 'url_rating') {
                $metrics['url_rating'] = $this->latestDatedMetric($this->seriesRows($data, ['url_ratings', 'data']), 'url_rating');
            }
        }

        return $this->result($metrics, $errors);
    }

    private function similarweb(string $domain): array
    {
        $metrics = $this->emptyMetrics([
            'monthly_visits', 'total_website_traffic', 'bounce_rate', 'pages_per_visit',
            'average_visit_duration', 'traffic_sources', 'country_wise_traffic',
        ]);
        $apiKey = config('services.seo.similarweb.api_key');

        if (! $apiKey) {
            return $this->notConfigured($metrics);
        }

        $baseUrl = rtrim(config('services.seo.similarweb.base_url'), '/').'/website/'.$domain.'/';
        $query = [
            'api_key' => $apiKey,
            'start_date' => now()->subMonths(2)->startOfMonth()->format('Y-m'),
            'end_date' => now()->subMonth()->endOfMonth()->format('Y-m'),
            'granularity' => 'monthly',
            'main_domain_only' => 'true',
        ];
        $headers = Http::acceptJson()->timeout($this->timeout())->connectTimeout(4);
        $errors = [];

        foreach ([
            ['path' => 'traffic-and-engagement/visits', 'type' => 'visits'],
            ['path' => 'traffic-sources/overview', 'type' => 'sources'],
            ['path' => 'geo/traffic', 'type' => 'countries'],
        ] as $request) {
            $result = $this->send($headers, 'GET', $baseUrl.$request['path'], $query);

            if (isset($result['error'])) {
                $errors[] = $result['error'];
                continue;
            }

            $data = $this->responseData($result['response']);
            if ($request['type'] === 'visits') {
                $metrics['monthly_visits'] = $this->latestSeriesValue($data, ['visits', 'total_visits']);
                $metrics['total_website_traffic'] = $metrics['monthly_visits'];
                $metrics['bounce_rate'] = $this->latestSeriesValue($data, ['bounce_rate']);
                $metrics['pages_per_visit'] = $this->latestSeriesValue($data, ['pages_per_visit']);
                $metrics['average_visit_duration'] = $this->latestSeriesValue($data, ['average_visit_duration']);
            } elseif ($request['type'] === 'sources') {
                $metrics['traffic_sources'] = $this->seriesRows($data, ['traffic_sources', 'sources', 'data']);
            } else {
                $metrics['country_wise_traffic'] = $this->seriesRows($data, ['countries', 'data']);
            }
        }

        return $this->result($metrics, $errors);
    }

    private function moz(string $domain): array
    {
        $metrics = $this->emptyMetrics([
            'domain_authority', 'page_authority', 'spam_score', 'linking_root_domains',
        ]);
        $credentials = $this->credentials->mozCredentials();

        if (
            $credentials['api_token'] === null
            && ($credentials['access_id'] === null || $credentials['secret_key'] === null)
        ) {
            return $this->notConfigured($metrics);
        }

        $request = $credentials['api_token'] !== null
            ? Http::withHeaders(['x-moz-token' => $credentials['api_token']])
            : Http::withBasicAuth($credentials['access_id'], $credentials['secret_key']);
        $result = $this->send(
            $request->acceptJson()->timeout($this->timeout())->connectTimeout(4),
            'POST',
            config('services.seo.moz.base_url'),
            [],
            ['targets' => [$domain]],
        );

        if (isset($result['error'])) {
            return $this->result($metrics, [$result['error']]);
        }

        $data = $this->responseData($result['response']);
        $metrics['domain_authority'] = $this->boundedNumber($this->findScalar($data, ['domain_authority', 'da']), 0, 100);
        $metrics['page_authority'] = $this->boundedNumber($this->findScalar($data, ['page_authority', 'pa']), 0, 100);
        $metrics['spam_score'] = $this->boundedNumber($this->findScalar($data, ['spam_score']), 0, 100);
        $metrics['linking_root_domains'] = $this->countMetric($this->findScalar($data, ['root_domains_to_root_domains', 'linking_root_domains']));

        return $this->result($metrics);
    }

    private function majestic(string $domain): array
    {
        $metrics = $this->emptyMetrics([
            'trust_flow', 'citation_flow', 'topical_trust_flow', 'external_backlinks', 'referring_domains',
        ]);
        $apiKey = config('services.seo.majestic.api_key');

        if (! $apiKey) {
            return $this->notConfigured($metrics);
        }

        $baseUrl = config('services.seo.majestic.base_url');
        $headers = Http::acceptJson()->timeout($this->timeout())->connectTimeout(4);
        $errors = [];

        foreach ([
            ['command' => 'GetIndexItemInfo', 'type' => 'metrics'],
            ['command' => 'GetTopics', 'type' => 'topics'],
        ] as $request) {
            $result = $this->send(
                $headers,
                'GET',
                $baseUrl,
                [
                    'app_api_key' => $apiKey,
                    'cmd' => $request['command'],
                    'item0' => $domain,
                    'items' => 1,
                    'datasource' => 'fresh',
                ],
            );

            if (isset($result['error'])) {
                $errors[] = $result['error'];
                continue;
            }

            $data = $this->responseData($result['response']);
            if ($request['type'] === 'metrics') {
                $metrics['trust_flow'] = $this->number($this->find($data, ['trust_flow']));
                $metrics['citation_flow'] = $this->number($this->find($data, ['citation_flow']));
                $metrics['external_backlinks'] = $this->number($this->find($data, ['external_backlinks', 'ext_back_links']));
                $metrics['referring_domains'] = $this->number($this->find($data, ['referring_domains', 'ref_domains']));
            } else {
                $metrics['topical_trust_flow'] = $this->seriesRows($data, ['topics', 'data']);
            }
        }

        return $this->result($metrics, $errors);
    }

    private function send(
        PendingRequest $request,
        string $method,
        string $url,
        array $query,
        ?array $payload = null,
    ): array {
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = $method === 'POST'
                    ? $request->post($url, $payload ?? [])
                    : $request->get($url, $query);
            } catch (ConnectionException) {
                if ($attempt < 2) {
                    usleep(200_000);
                    continue;
                }

                return ['error' => 'Provider connection failed.'];
            }

            if ($response->successful()) {
                return ['response' => $response];
            }

            if ($attempt < 2 && in_array($response->status(), [500, 502, 503, 504], true)) {
                usleep(200_000);
                continue;
            }

            return ['error' => 'Provider request failed (HTTP '.$response->status().').'];
        }

        return ['error' => 'Provider request failed.'];
    }

    private function responseData(Response $response): array
    {
        $data = $response->json();

        return is_array($data) ? $data : [];
    }

    private function parseSemrushCsv(string $body): ?array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($body));

        if (! $lines || count($lines) < 2 || str_starts_with(strtoupper($lines[0]), 'ERROR')) {
            return null;
        }

        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $headers = str_getcsv($lines[0], $delimiter);
        $values = str_getcsv($lines[1], $delimiter);

        if (count($headers) !== count($values)) {
            return null;
        }

        return array_combine($headers, $values) ?: null;
    }

    private function latestSeriesValue(array $data, array $aliases): ?float
    {
        $value = $this->find($data, $aliases);

        if (is_array($value)) {
            $row = end($value);
            $value = is_array($row) ? $this->find($row, $aliases) : $row;
        }

        return $this->number($value);
    }

    private function seriesRows(array $data, array $aliases): ?array
    {
        $value = $this->find($data, $aliases);

        if (is_array($value)) {
            return array_values($value);
        }

        return null;
    }

    private function normalizeCountries(?array $rows): ?array
    {
        if ($rows === null) {
            return null;
        }

        $countries = [];
        foreach (array_slice($rows, 0, 5) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $country = $this->findScalar($row, ['country']);
            if (! is_string($country) || ! preg_match('/^[A-Z]{2}$/i', $country)) {
                continue;
            }

            $entry = ['country' => strtoupper($country)];
            $traffic = $this->countMetric($this->findScalar($row, ['org_traffic', 'organic_traffic']));
            $keywords = $this->countMetric($this->findScalar($row, ['org_keywords', 'organic_keywords']));
            if ($traffic !== null) {
                $entry['organic_traffic'] = $traffic;
            }
            if ($keywords !== null) {
                $entry['organic_keywords'] = $keywords;
            }
            $countries[] = $entry;
        }

        return $countries !== [] ? $countries : null;
    }

    private function latestDatedMetric(?array $rows, string $metric): ?float
    {
        if ($rows === null) {
            return null;
        }

        $rows = array_values(array_filter($rows, 'is_array'));
        usort($rows, fn (array $left, array $right) => strcmp(
            (string) ($left['date'] ?? ''),
            (string) ($right['date'] ?? ''),
        ));
        $latest = end($rows);

        return is_array($latest)
            ? $this->boundedNumber($this->findScalar($latest, [$metric]), 0, 100)
            : null;
    }

    private function findScalar(array $data, array $aliases): mixed
    {
        $value = $this->find($data, $aliases);

        return is_array($value) ? $this->findScalar($value, $aliases) : $value;
    }

    private function find(array $data, array $aliases): mixed
    {
        $normalizedAliases = array_map($this->normalizeKey(...), $aliases);

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array($this->normalizeKey($key), $normalizedAliases, true)) {
                return $value;
            }
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $found = $this->find($value, $aliases);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    private function normalizeKey(string $key): string
    {
        return strtolower((string) preg_replace('/[^a-z0-9]/i', '', $key));
    }

    private function number(mixed $value): ?float
    {
        if (is_string($value)) {
            $value = str_replace(',', '', trim($value));
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private function boundedNumber(mixed $value, float $minimum, float $maximum): ?float
    {
        $number = $this->number($value);

        return $number !== null && $number >= $minimum && $number <= $maximum
            ? $number
            : null;
    }

    private function countMetric(mixed $value): ?int
    {
        $number = $this->boundedNumber($value, 0, PHP_INT_MAX);

        return $number === null ? null : (int) floor($number);
    }

    private function emptyMetrics(array $keys): array
    {
        return array_fill_keys($keys, null);
    }

    private function notConfigured(array $metrics): array
    {
        return [
            'status' => 'not_configured',
            'metrics' => $metrics,
            'message' => 'API credentials are not configured.',
        ];
    }

    private function result(array $metrics, array $errors = []): array
    {
        $hasData = collect($metrics)->contains(fn (mixed $value) => $value !== null);
        $status = match (true) {
            $hasData && $errors !== [] => 'partial',
            $hasData => 'available',
            $errors !== [] => 'failed',
            default => 'unavailable',
        };

        return [
            'status' => $status,
            'metrics' => $metrics,
            'message' => $errors !== []
                ? implode(' ', array_unique($errors))
                : ($hasData ? null : 'Provider returned no metrics for this domain.'),
        ];
    }

    private function addAvailableMetric(array &$attributes, string $column, mixed $value): void
    {
        if ($value !== null) {
            $attributes[$column] = $value;
        }
    }

    private function timeout(): int
    {
        return (int) config('services.seo.timeout', 12);
    }
}
