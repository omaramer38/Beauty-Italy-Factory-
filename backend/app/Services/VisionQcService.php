<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class VisionQcService
{
    public const HEALTH_CACHE_KEY = 'vision_qc_ai_health_status';

    public function isEnabled(): bool
    {
        return (bool) config('services.vision_qc.enabled', true);
    }

    public function getBaseUrl(): string
    {
        $url = rtrim(trim((string) config('services.vision_qc.base_url', '')), '/');
        if ($url === '') {
            return '';
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            Log::warning('Vision QC base URL rejected due to unsupported scheme', ['scheme' => $scheme]);

            return '';
        }

        return $url;
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled() && $this->getBaseUrl() !== '';
    }

    public function maxUploadKb(): int
    {
        return max(512, min(20480, (int) config('services.vision_qc.max_upload_kb', 8192)));
    }

    private function client(?int $connectTimeout = null, ?int $timeout = null): PendingRequest
    {
        $request = Http::baseUrl($this->getBaseUrl())
            ->acceptJson()
            ->connectTimeout($connectTimeout ?? (int) config('services.vision_qc.connect_timeout', 5))
            ->timeout($timeout ?? (int) config('services.vision_qc.timeout', 45));

        $apiKey = config('services.vision_qc.api_key');
        if (is_string($apiKey) && $apiKey !== '') {
            $request = $request->withHeaders([
                'X-API-Key' => $apiKey,
            ]);
        }

        $hfToken = config('services.vision_qc.hf_token');
        if (is_string($hfToken) && trim($hfToken) !== '') {
            $request = $request->withToken(trim($hfToken));
        }

        return $request;
    }

    private function safeHost(): ?string
    {
        $url = $this->getBaseUrl();
        if ($url === '') {
            return null;
        }
        $parsed = parse_url($url);

        return $parsed['host'] ?? null;
    }

    /**
     * Cached (45s) short-timeout health check to avoid exhausting Hostinger PHP workers.
     */
    public function health(bool $forceRefresh = false): array
    {
        if (!$this->isEnabled()) {
            return [
                'online' => false,
                'configured' => $this->getBaseUrl() !== '',
                'enabled' => false,
                'status' => 'disabled',
                'host' => $this->safeHost(),
                'message' => 'Vision QC AI is disabled via VISION_QC_ENABLED=false.',
            ];
        }

        if ($this->getBaseUrl() === '') {
            return [
                'online' => false,
                'configured' => false,
                'enabled' => true,
                'status' => 'unconfigured',
                'host' => null,
                'message' => 'VISION_QC_API_URL is not configured (or invalid URL scheme) in backend/.env.',
            ];
        }

        if ($forceRefresh) {
            Cache::forget(self::HEALTH_CACHE_KEY);
        }

        return Cache::remember(self::HEALTH_CACHE_KEY, 45, function () {
            $started = microtime(true);

            try {
                $response = $this->client(3, 5)->get('/health');
                $latencyMs = (int) round((microtime(true) - $started) * 1000);

                if (!$response->successful()) {
                    return [
                        'online' => false,
                        'configured' => true,
                        'enabled' => true,
                        'status' => 'error',
                        'http_status' => $response->status(),
                        'latency_ms' => $latencyMs,
                        'host' => $this->safeHost(),
                        'message' => 'Vision QC service responded with HTTP ' . $response->status(),
                    ];
                }

                $body = $response->json() ?? [];
                $modelsLoaded = (bool) ($body['models_loaded'] ?? false);

                return [
                    'online' => $modelsLoaded,
                    'configured' => true,
                    'enabled' => true,
                    'status' => $modelsLoaded ? ($body['status'] ?? 'ok') : 'loading',
                    'models_loaded' => $modelsLoaded,
                    'latency_ms' => $latencyMs,
                    'host' => $this->safeHost(),
                    'message' => $modelsLoaded
                        ? 'Vision QC AI (YOLO11 + AnomalyCLIP) is online and ready.'
                        : 'Service is reachable, but models are still loading into memory.',
                    'cached_at' => now()->toIso8601String(),
                ];
            } catch (ConnectionException) {
                return [
                    'online' => false,
                    'configured' => true,
                    'enabled' => true,
                    'status' => 'unreachable',
                    'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                    'host' => $this->safeHost(),
                    'message' => 'Could not reach the Vision QC AI service (it may be offline or waking up).',
                ];
            } catch (Throwable $e) {
                Log::warning('Vision QC health check failed', ['error' => $e->getMessage()]);

                return [
                    'online' => false,
                    'configured' => true,
                    'enabled' => true,
                    'status' => 'error',
                    'host' => $this->safeHost(),
                    'message' => 'Unexpected error while checking Vision QC service health.',
                ];
            }
        });
    }

    /**
     * Send uploaded image as multipart/form-data to POST /inspect.
     */
    public function inspectImage(UploadedFile $image): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'status' => 503,
                'error' => 'VISION_QC_API_URL is not configured or disabled in backend/.env.',
            ];
        }

        try {
            $stream = fopen($image->getRealPath(), 'rb');
            if ($stream === false) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'error' => 'Could not read the uploaded image file.',
                ];
            }

            try {
                $safeExt = preg_replace('/[^a-z0-9]/i', '', $image->extension() ?: 'jpg') ?: 'jpg';
                $response = $this->client()
                    ->attach('file', $stream, "inspect.{$safeExt}", [
                        'Content-Type' => $image->getMimeType() ?: 'image/jpeg',
                    ])
                    ->post('/inspect');
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'status' => 200,
                    'data' => $response->json(),
                ];
            }

            $body = $response->json();
            $detail = is_array($body) ? ($body['detail'] ?? null) : null;
            if (is_array($detail)) {
                $detail = json_encode($detail);
            }

            return [
                'ok' => false,
                'status' => $response->status(),
                'error' => $detail ? (string) $detail : ('Vision QC service returned HTTP ' . $response->status()),
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'status' => 504,
                'error' => 'Could not reach the Vision QC AI service or inference timed out (first CPU run can take 10-30s).',
            ];
        } catch (Throwable $e) {
            Log::error('Vision QC inspect failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 500,
                'error' => 'Unexpected error while calling the Vision QC AI service.',
            ];
        }
    }
}
