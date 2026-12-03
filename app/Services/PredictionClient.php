<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PredictionClient
{
    private string $baseUrl;

    private array $timeouts;

    public function __construct(?string $baseUrl = null, ?array $timeouts = null)
    {
        $this->baseUrl = rtrim($baseUrl ?: (string) config('services.prediction.url', 'http://127.0.0.1:8001'), '/');
        $this->timeouts = $timeouts ?: (array) config('services.prediction.timeout', []);
    }

    private function timeout(string $key, int $fallback): int
    {
        $value = $this->timeouts[$key] ?? $fallback;

        return $value > 0 ? (int) $value : $fallback;
    }

    public function predictBatch(array $batchVectors, ?array $studentIds = null, ?array $studentNames = null): array
    {
        if (empty($batchVectors)) {
            return [];
        }

        try {
            $payload = [
                'batch' => array_values($batchVectors),
            ];

            if (! empty($studentIds) && count($studentIds) === count($batchVectors)) {
                $payload['student_ids'] = array_values($studentIds);
            }

            if (! empty($studentNames) && count($studentNames) === count($batchVectors)) {
                $payload['student_names'] = array_values($studentNames);
            }

            $response = Http::timeout($this->timeout('batch', 8))
                ->post($this->baseUrl.'/prediction_probability_batch', $payload);

            if ($response->successful()) {
                $data = $response->json();
                $predictions = $data['predictions'] ?? [];

                // Python returns [{prediction_confidence: 0..1, risk_label: ...}, ...]
                // The rest of the PHP app expects a 0..100 percentage per student.
                return array_map(function ($item) {
                    if (! is_array($item) || ! isset($item['prediction_confidence'])) {
                        return null;
                    }

                    return round(((float) $item['prediction_confidence']) * 100, 1);
                }, $predictions);
            }

            Log::warning('Prediction service batch request failed.', [
                'status' => $response->status(),
                'base_url' => $this->baseUrl,
                'batch_size' => count($batchVectors),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Prediction service batch request threw.', [
                'base_url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);
        }

        return [];
    }

    public function predictSingle(array $orderedFeatures): ?float
    {
        try {
            $response = Http::timeout($this->timeout('single', 5))
                ->post($this->baseUrl.'/prediction_probability', [
                    'values' => $orderedFeatures,
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return isset($data['prediction_confidence'])
                    ? round(((float) $data['prediction_confidence']) * 100, 1)
                    : null;
            }

            Log::warning('Prediction service single request failed.', [
                'status' => $response->status(),
                'base_url' => $this->baseUrl,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Prediction service single request threw.', [
                'base_url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * Fetch the feature tables (Table 1, 2, 3) from the Python API.
     */
    public function getFeatureTables(): ?array
    {
        try {
            $response = Http::timeout($this->timeout('tables', 15))->get($this->baseUrl.'/features/tables');

            if ($response->successful()) {
                $data = $response->json();
                if ($data['success'] ?? false) {
                    return $data;
                }

                Log::warning('Prediction service feature tables reported failure.', [
                    'base_url' => $this->baseUrl,
                    'payload' => is_array($data) ? array_keys($data) : null,
                ]);

                return null;
            }

            Log::warning('Prediction service feature tables request failed.', [
                'status' => $response->status(),
                'base_url' => $this->baseUrl,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Prediction service feature tables request threw.', [
                'base_url' => $this->baseUrl,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    public function isAnalyticsServiceRunning(): bool
    {
        try {
            $response = Http::timeout($this->timeout('health', 2))->get($this->baseUrl.'/health');
            if (! $response->successful()) {
                return false;
            }

            $payload = $response->json();

            return (bool) ($payload['success'] ?? true);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
