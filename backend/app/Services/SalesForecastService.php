<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SalesForecastService
{
    public const HEALTH_CACHE_KEY = 'factomind_ai_health_status';

    public function isEnabled(): bool
    {
        return (bool) config('services.factomind.enabled', true);
    }

    public function getBaseUrl(): string
    {
        $url = rtrim(trim((string) config('services.factomind.base_url', '')), '/');
        if ($url === '') {
            return '';
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            Log::warning('FactoMind base URL rejected due to unsupported scheme', ['scheme' => $scheme]);

            return '';
        }

        return $url;
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled() && $this->getBaseUrl() !== '';
    }

    public function getDefaultStoreId(): string
    {
        return (string) config('services.factomind.default_store_id', 'BEAUTY_ITALY_MAIN');
    }

    private function client(?int $connectTimeout = null, ?int $timeout = null): PendingRequest
    {
        $request = Http::baseUrl($this->getBaseUrl())
            ->acceptJson()
            ->asJson()
            ->connectTimeout($connectTimeout ?? (int) config('services.factomind.connect_timeout', 5))
            ->timeout($timeout ?? (int) config('services.factomind.timeout', 25));

        $apiKey = config('services.factomind.api_key');
        if (is_string($apiKey) && $apiKey !== '') {
            $request = $request->withHeaders([
                'X-API-Key' => $apiKey,
            ]);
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
     * Check AI microservice health with 45s cache and short timeouts
     * so sleeping/slow external services cannot exhaust Hostinger PHP workers.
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
                'message' => 'FactoMind Sales AI is disabled via FACTOMIND_ENABLED=false.',
            ];
        }

        if ($this->getBaseUrl() === '') {
            return [
                'online' => false,
                'configured' => false,
                'enabled' => true,
                'status' => 'unconfigured',
                'host' => null,
                'message' => 'FACTOMIND_API_URL is not configured (or invalid URL scheme) in backend/.env.',
            ];
        }

        if ($forceRefresh) {
            Cache::forget(self::HEALTH_CACHE_KEY);
        }

        return Cache::remember(self::HEALTH_CACHE_KEY, 45, function () {
            $started = microtime(true);

            try {
                // Short timeout (3s connect / 5s total) to protect PHP-FPM workers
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
                        'message' => 'AI service responded with HTTP ' . $response->status(),
                    ];
                }

                $health = $response->json() ?? [];

                return [
                    'online' => true,
                    'configured' => true,
                    'enabled' => true,
                    'status' => $health['status'] ?? 'healthy',
                    'models_loaded' => (bool) ($health['models_loaded'] ?? false),
                    'model_version' => $health['model_version'] ?? null,
                    'feature_count' => $health['feature_count'] ?? null,
                    'latency_ms' => $latencyMs,
                    'host' => $this->safeHost(),
                    'message' => 'FactoMind Sales AI is online and ready.',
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
                    'message' => 'Could not reach the AI microservice (it may be offline or waking up from sleep).',
                ];
            } catch (Throwable $e) {
                Log::warning('FactoMind health check failed', ['error' => $e->getMessage()]);

                return [
                    'online' => false,
                    'configured' => true,
                    'enabled' => true,
                    'status' => 'error',
                    'host' => $this->safeHost(),
                    'message' => 'Unexpected error while checking AI service health.',
                ];
            }
        });
    }

    /**
     * Convert raw order rows into consecutive weekly history (oldest -> newest).
     * Excludes the incomplete current week when completed weeks exist.
     */
    private function compileConsecutiveWeeks(iterable $orders, bool $excludeIncompleteWeek = true): array
    {
        $weeklyTotals = [];
        $currentWeekStart = Carbon::now()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $hasCompletedWeek = false;

        foreach ($orders as $order) {
            if (empty($order->sold_at)) {
                continue;
            }
            $weekStart = Carbon::parse($order->sold_at)->startOfWeek(Carbon::MONDAY)->startOfDay();
            $key = $weekStart->format('Y-m-d');
            $weeklyTotals[$key] = ($weeklyTotals[$key] ?? 0) + (float) $order->quantity;

            if ($weekStart->lt($currentWeekStart)) {
                $hasCompletedWeek = true;
            }
        }

        if (empty($weeklyTotals)) {
            return [];
        }

        if ($excludeIncompleteWeek && $hasCompletedWeek) {
            unset($weeklyTotals[$currentWeekStart->format('Y-m-d')]);
        }

        if (empty($weeklyTotals)) {
            return [];
        }

        ksort($weeklyTotals);
        $keys = array_keys($weeklyTotals);
        $minWeek = Carbon::parse($keys[0])->startOfDay();
        $maxWeek = Carbon::parse($keys[count($keys) - 1])->startOfDay();

        // Hard safety cap: keep at most the most recent 260 weeks (~5 years) to prevent memory/CPU spikes
        $maxWeeks = 260;
        if ($minWeek->diffInWeeks($maxWeek) >= $maxWeeks) {
            $minWeek = $maxWeek->copy()->subWeeks($maxWeeks - 1);
        }

        $history = [];
        $cursor = $minWeek->copy();
        while ($cursor->lte($maxWeek)) {
            $key = $cursor->format('Y-m-d');
            $history[] = [
                'week_start' => $key,
                'sales' => (int) max(0, min(1_000_000_000, round($weeklyTotals[$key] ?? 0))),
            ];
            $cursor->addWeek();
        }

        return $history;
    }

    /**
     * Build consecutive weekly sales history for one item from ERP `sales_orders`.
     */
    public function buildWeeklyHistoryForItem(int $itemId, ?int $customerId = null, bool $excludeIncompleteWeek = true): array
    {
        $query = DB::table('sales_orders')
            ->where('item_id', $itemId)
            ->where('status', '!=', 'Cancelled');

        if ($customerId !== null) {
            $query->where('customer_id', $customerId);
        }

        $orders = $query
            ->selectRaw('COALESCE(dispatched_at, created_at) as sold_at, quantity')
            ->orderByRaw('COALESCE(dispatched_at, created_at) asc')
            ->get();

        return $this->compileConsecutiveWeeks($orders, $excludeIncompleteWeek);
    }

    /**
     * Bulk-load consecutive weekly sales histories for many items in ONE SQL query (zero N+1).
     */
    public function buildWeeklyHistoriesBulk(array $itemIds, bool $excludeIncompleteWeek = true): array
    {
        if (empty($itemIds)) {
            return [];
        }

        $rows = DB::table('sales_orders')
            ->whereIn('item_id', $itemIds)
            ->where('status', '!=', 'Cancelled')
            ->selectRaw('item_id, COALESCE(dispatched_at, created_at) as sold_at, quantity')
            ->orderByRaw('COALESCE(dispatched_at, created_at) asc')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row->item_id][] = $row;
        }

        $histories = [];
        foreach ($itemIds as $id) {
            $id = (int) $id;
            $histories[$id] = isset($grouped[$id])
                ? $this->compileConsecutiveWeeks($grouped[$id], $excludeIncompleteWeek)
                : [];
        }

        return $histories;
    }

    /**
     * Get approved on-hand stock for one ERP item.
     */
    public function getApprovedStockForItem(int $itemId): float
    {
        return (float) DB::table('lots')
            ->where('item_id', $itemId)
            ->where('status', 'Approved')
            ->sum('quantity');
    }

    /**
     * Bulk-load approved on-hand stocks for many items in ONE SQL query (zero N+1).
     */
    public function getApprovedStocksBulk(array $itemIds): array
    {
        if (empty($itemIds)) {
            return [];
        }

        $rows = DB::table('lots')
            ->whereIn('item_id', $itemIds)
            ->where('status', 'Approved')
            ->select('item_id', DB::raw('COALESCE(SUM(quantity), 0) as approved_stock'))
            ->groupBy('item_id')
            ->get();

        $stocks = array_fill_keys(array_map('intval', $itemIds), 0.0);
        foreach ($rows as $row) {
            $stocks[(int) $row->item_id] = (float) $row->approved_stock;
        }

        return $stocks;
    }

    /**
     * Normalize and validate weekly history records to satisfy Pydantic strict=True schema.
     */
    public function sanitizeWeeklyHistory(array $records): array
    {
        $normalized = [];

        foreach ($records as $record) {
            if (!is_array($record) || empty($record['week_start'])) {
                continue;
            }
            try {
                $weekStart = Carbon::parse($record['week_start'])->format('Y-m-d');
            } catch (Throwable) {
                continue;
            }
            $salesVal = $record['sales'] ?? 0;
            $normalized[$weekStart] = [
                'week_start' => $weekStart,
                'sales' => (int) max(0, min(1_000_000_000, round((float) $salesVal))),
            ];
        }

        ksort($normalized);

        return array_values($normalized);
    }

    /**
     * Call POST /predict on the FactoMind microservice.
     */
    public function predictSingle(array $payload): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'status' => 503,
                'error' => 'FACTOMIND_API_URL is not configured or disabled in backend/.env.',
            ];
        }

        $cleanPayload = [
            'product_id' => mb_substr(trim((string) $payload['product_id']), 0, 100),
            'store_id' => mb_substr(trim((string) ($payload['store_id'] ?? $this->getDefaultStoreId())), 0, 100),
            'weekly_history' => $this->sanitizeWeeklyHistory($payload['weekly_history'] ?? []),
            'include_explanation' => (bool) ($payload['include_explanation'] ?? true),
        ];

        if (isset($payload['current_stock']) && $payload['current_stock'] !== null && $payload['current_stock'] !== '') {
            $cleanPayload['current_stock'] = (float) max(0, min(1_000_000_000, (float) $payload['current_stock']));
        }
        if (isset($payload['actual_sales']) && $payload['actual_sales'] !== null && $payload['actual_sales'] !== '') {
            $cleanPayload['actual_sales'] = (int) max(0, min(1_000_000_000, round((float) $payload['actual_sales'])));
        }

        if (count($cleanPayload['weekly_history']) < 1) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'At least one weekly sales record is required for forecasting.',
            ];
        }

        try {
            $response = $this->client()->post('/predict', $cleanPayload);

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
                'error' => $detail ? (string) $detail : ('AI service returned HTTP ' . $response->status()),
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'status' => 504,
                'error' => 'Could not reach the FactoMind AI service. It may be offline or waking up (try again in 30s).',
            ];
        } catch (Throwable $e) {
            Log::error('FactoMind predict failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 500,
                'error' => 'Unexpected error while calling the FactoMind AI service.',
            ];
        }
    }

    /**
     * Call POST /predict/batch on the FactoMind microservice.
     */
    public function predictBatch(array $products): array
    {
        if (!$this->isConfigured()) {
            return [
                'ok' => false,
                'status' => 503,
                'error' => 'FACTOMIND_API_URL is not configured or disabled in backend/.env.',
            ];
        }

        if (count($products) < 1) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'No products with valid weekly sales history were provided for batch forecasting.',
            ];
        }

        $cleanProducts = [];
        foreach (array_slice($products, 0, 100) as $product) {
            $history = $this->sanitizeWeeklyHistory($product['weekly_history'] ?? []);
            if (count($history) < 1) {
                continue;
            }
            $item = [
                'product_id' => mb_substr(trim((string) $product['product_id']), 0, 100),
                'store_id' => mb_substr(trim((string) ($product['store_id'] ?? $this->getDefaultStoreId())), 0, 100),
                'weekly_history' => $history,
                'include_explanation' => (bool) ($product['include_explanation'] ?? false),
            ];
            if (isset($product['current_stock']) && $product['current_stock'] !== null && $product['current_stock'] !== '') {
                $item['current_stock'] = (float) max(0, min(1_000_000_000, (float) $product['current_stock']));
            }
            $cleanProducts[] = $item;
        }

        if (empty($cleanProducts)) {
            return [
                'ok' => false,
                'status' => 422,
                'error' => 'No valid product histories found for batch forecasting.',
            ];
        }

        try {
            $response = $this->client()->post('/predict/batch', [
                'products' => $cleanProducts,
            ]);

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
                'error' => $detail ? (string) $detail : ('AI batch service returned HTTP ' . $response->status()),
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'status' => 504,
                'error' => 'Could not reach the FactoMind AI service. It may be offline or waking up (try again in 30s).',
            ];
        } catch (Throwable $e) {
            Log::error('FactoMind batch predict failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'status' => 500,
                'error' => 'Unexpected error while calling the FactoMind batch AI service.',
            ];
        }
    }
}
