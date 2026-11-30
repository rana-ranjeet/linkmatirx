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
        if ($website->spam_score === null) {
            $this->addAvailableMetric($attributes, 'spam_score', $providers['moz']['metrics']['spam_score']);
        }
        if ($website->monthly_visitors === null) {
            $this->addAvailableMetric($attributes, 'monthly_visitors', $providers['similarweb']['metrics']['monthly_visits']);
        }
        if ($website->organic_traffic === null) {
            $this->addAvailableMetric($attributes, 'organic_traffic', $providers['semrush']['metrics']['organic_traffic']);
        }
        $this->addAvailableMetric($attributes, 'referring_domains', $providers['ahrefs']['metrics']['referring_domains']);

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
            'domain_rating', 'url_rating', 'referring_domains', 'total_backlinks', 'new_backlinks', 'lost_backlinks',
        ]);
        $apiKey = config('services.seo.ahrefs.api_key');

        if (! $apiKey) {
            return $this->notConfigured($metrics);
        }

        $baseUrl = rtrim(config('services.seo.ahrefs.base_url'), '/').'/site-explorer/';
        $headers = Http::withToken($apiKey)->acceptJson()->timeout($this->timeout())->connectTimeout(4);
        $errors = [];

        foreach ([
            ['endpoint' => 'metrics', 'target' => $domain, 'mode' => 'domain'],
            ['endpoint' => 'metrics', 'target' => 'https://'.$domain.'/', 'mode' => 'url'],
            ['endpoint' => 'backlinks-history', 'target' => $domain, 'mode' => 'domain'],
        ] as $index => $request) {
            $result = $this->send(
                $headers,
                'GET',
                $baseUrl.$request['endpoint'],
                [
                    'target' => $request['target'],
                    'mode' => $request['mode'],
                    'date' => now()->toDateString(),
                    'date_from' => now()->subDay()->toDateString(),
                    'date_to' => now()->toDateString(),
                ],
            );

            if (isset($result['error'])) {
                $errors[] = $result['error'];
                continue;
            }

            $data = $this->responseData($result['response']);
            if ($index === 0) {
                $metrics['domain_rating'] = $this->number($this->find($data, ['domain_rating', 'dr']));
                $metrics['referring_domains'] = $this->number($this->find($data, ['referring_domains', 'refdomains']));
                $metrics['total_backlinks'] = $this->number($this->find($data, ['backlinks', 'total_backlinks']));
            } elseif ($index === 1) {
                $metrics['url_rating'] = $this->number($this->find($data, ['url_rating', 'ur']));
            } else {
                $metrics['new_backlinks'] = $this->number($this->find($data, ['new_backlinks', 'new']));
                $metrics['lost_backlinks'] = $this->number($this->find($data, ['lost_backlinks', 'lost']));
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
        $accessId = config('services.seo.moz.access_id');
        $secretKey = config('services.seo.moz.secret_key');

        if (! $accessId || ! $secretKey) {
            return $this->notConfigured($metrics);
        }

        $result = $this->send(
            Http::withBasicAuth($accessId, $secretKey)->acceptJson()->timeout($this->timeout())->connectTimeout(4),
            'POST',
            config('services.seo.moz.base_url'),
            [],
            ['targets' => [$domain]],
        );

        if (isset($result['error'])) {
            return $this->result($metrics, [$result['error']]);
        }

        $data = $this->responseData($result['response']);
        $metrics['domain_authority'] = $this->number($this->find($data, ['domain_authority', 'da']));
        $metrics['page_authority'] = $this->number($this->find($data, ['page_authority', 'pa']));
        $metrics['spam_score'] = $this->number($this->find($data, ['spam_score']));
        $metrics['linking_root_domains'] = $this->number($this->find($data, ['root_domains_to_root_domains', 'linking_root_domains']));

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
        try {
            $response = $method === 'POST'
                ? $request->post($url, $payload ?? [])
                : $request->get($url, $query);
        } catch (ConnectionException) {
            return ['error' => 'Provider connection failed.'];
        }

        if (! $response->successful()) {
            return ['error' => 'Provider request failed (HTTP '.$response->status().').'];
        }

        return ['response' => $response];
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
