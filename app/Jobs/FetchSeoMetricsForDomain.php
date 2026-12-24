<?php

namespace App\Jobs;

use App\Services\SeoMetricFetchService;
use App\Services\SeoMetricsAnalyzer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class FetchSeoMetricsForDomain implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public array $backoff = [10, 30];

    public int $timeout = 120;

    public function __construct(
        public readonly int $fetchId,
        public readonly string $fetchUuid,
    ) {}

    public function handle(SeoMetricsAnalyzer $analyzer, SeoMetricFetchService $fetches): void
    {
        $fetch = $fetches->markStarted($this->fetchId, $this->fetchUuid);
        if ($fetch === null) {
            return;
        }

        $providers = $analyzer->fetchPrimaryProviders($fetch->domain);
        $fetches->complete($this->fetchId, $this->fetchUuid, $providers);
    }

    public function failed(Throwable $exception): void
    {
        app(SeoMetricFetchService::class)->fail($this->fetchId, $this->fetchUuid);
    }
}
