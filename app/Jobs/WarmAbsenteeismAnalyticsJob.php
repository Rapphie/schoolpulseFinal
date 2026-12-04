<?php

namespace App\Jobs;

use App\Services\Analytics\AbsenteeismAnalyticsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

/**
 * Builds the absenteeism analytics payload in the background.
 *
 * The payload is expensive: it calls the Python feature-tables endpoint and
 * fans that out across every tracked student. The page used to build it on
 * the cache-miss request; now the request renders a "preparing" state and
 * this job fills the cache for the next poll/reload.
 */
class WarmAbsenteeismAnalyticsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [5, 30];

    /**
     * @param  array<int, int>  $classIds
     */
    public function __construct(
        public string $cacheKey,
        public array $classIds,
        public int $schoolYearId,
    ) {}

    public function handle(AbsenteeismAnalyticsService $analytics): void
    {
        if (Cache::has($this->cacheKey)) {
            return;
        }

        $payload = $analytics->buildAbsenteeismPayload(collect($this->classIds), $this->schoolYearId);

        Cache::put(
            $this->cacheKey,
            $payload,
            now()->addSeconds(AbsenteeismAnalyticsService::ANALYTICS_CACHE_TTL_SECONDS)
        );
    }
}
