<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SalesForecastService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesAiController extends Controller
{
    public function __construct(private readonly SalesForecastService $forecastService)
    {
    }

    /**
     * GET /api/v1/ai/sales/status
     * Check FactoMind microservice connectivity & model metadata.
     */
    public function status(Request $request)
    {
        $forceRefresh = $request->boolean('refresh', false);
        $health = $this->forecastService->health($forceRefresh);

        return response()->json([
            'service' => 'FactoMind Sales Intelligence AI',
            'default_store_id' => $this->forecastService->getDefaultStoreId(),
            'health' => $health,
        ]);
    }

    /**
     * GET /api/v1/ai/sales/products
     * List ERP products (finished goods first) with approved stock and sales history week counts.
     */
    public function products()
    {
        $items = DB::table('items')
            ->leftJoin('lots', function ($join) {
                $join->on('items.id', '=', 'lots.item_id')
                    ->where('lots.status', '=', 'Approved');
            })
            ->select(
                'items.id',
                'items.code',
                'items.name',
                'items.type',
                'items.unit',
                DB::raw('COALESCE(SUM(lots.quantity), 0) as approved_stock')
            )
            ->groupBy('items.id', 'items.code', 'items.name', 'items.type', 'items.unit')
            ->orderByRaw("CASE WHEN items.type = 'finished_good' THEN 0 ELSE 1 END")
            ->orderBy('items.name')
            ->get();

        $salesStats = DB::table('sales_orders')
            ->whereNotNull('item_id')
            ->where('status', '!=', 'Cancelled')
            ->select(
                'item_id',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('COALESCE(SUM(quantity), 0) as total_qty')
            )
            ->groupBy('item_id')
            ->get()
            ->keyBy('item_id');

        $result = $items->map(function ($item) use ($salesStats) {
            $stat = $salesStats->get($item->id);

            return [
                'id' => (int) $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'type' => $item->type,
                'unit' => $item->unit,
                'approved_stock' => round((float) $item->approved_stock, 3),
                'sales_orders_count' => $stat ? (int) $stat->order_count : 0,
                'total_sold_qty' => $stat ? round((float) $stat->total_qty, 3) : 0.0,
            ];
        })->values();

        return response()->json([
            'products' => $result,
            'default_store_id' => $this->forecastService->getDefaultStoreId(),
        ]);
    }

    /**
     * GET /api/v1/ai/sales/history/{itemId}
     * Preview consecutive weekly sales history built from ERP sales_orders for a product.
     */
    public function history(int $itemId, Request $request)
    {
        $item = DB::table('items')->where('id', $itemId)->first();
        if (!$item) {
            return response()->json(['message' => 'Item not found.'], 404);
        }

        $customerId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;
        $history = $this->forecastService->buildWeeklyHistoryForItem($itemId, $customerId);
        $approvedStock = $this->forecastService->getApprovedStockForItem($itemId);

        return response()->json([
            'item' => [
                'id' => (int) $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'unit' => $item->unit,
                'approved_stock' => round($approvedStock, 3),
            ],
            'weeks_count' => count($history),
            'weekly_history' => $history,
        ]);
    }

    /**
     * POST /api/v1/ai/sales/predict
     * Run a single-product sales forecast using ERP history or manually provided weekly_history.
     */
    public function predict(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'nullable|integer|exists:items,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'product_id' => 'nullable|string|max:100',
            'store_id' => 'nullable|string|max:100',
            'current_stock' => 'nullable|numeric|min:0|max:1000000000',
            'actual_sales' => 'nullable|integer|min:0|max:1000000000',
            'include_explanation' => 'nullable|boolean',
            'weekly_history' => 'nullable|array|min:1|max:2000',
            'weekly_history.*.week_start' => 'required_with:weekly_history|date',
            'weekly_history.*.sales' => 'required_with:weekly_history|numeric|min:0|max:1000000000',
        ]);

        $productId = $validated['product_id'] ?? null;
        $currentStock = $validated['current_stock'] ?? null;
        $weeklyHistory = $validated['weekly_history'] ?? null;
        $source = 'manual';

        if (!empty($validated['item_id'])) {
            $item = DB::table('items')->where('id', (int) $validated['item_id'])->first();
            if ($item) {
                $productId = $productId ?: ($item->code ?: ('ITEM_' . $item->id));
                if ($currentStock === null) {
                    $currentStock = $this->forecastService->getApprovedStockForItem((int) $item->id);
                }
                if (empty($weeklyHistory)) {
                    $weeklyHistory = $this->forecastService->buildWeeklyHistoryForItem(
                        (int) $item->id,
                        isset($validated['customer_id']) ? (int) $validated['customer_id'] : null
                    );
                    $source = 'erp_sales_orders';
                }
            }
        }

        if (!$productId) {
            return response()->json([
                'message' => 'Please select an ERP product or provide a product_id.',
            ], 422);
        }

        if (empty($weeklyHistory)) {
            return response()->json([
                'message' => 'No weekly sales history found for this product in sales_orders. Switch to Custom / Demo History to test with sample weeks.',
                'code' => 'NO_SALES_HISTORY',
            ], 422);
        }

        $result = $this->forecastService->predictSingle([
            'product_id' => $productId,
            'store_id' => $validated['store_id'] ?? $this->forecastService->getDefaultStoreId(),
            'weekly_history' => $weeklyHistory,
            'current_stock' => $currentStock,
            'actual_sales' => $validated['actual_sales'] ?? null,
            'include_explanation' => $validated['include_explanation'] ?? true,
        ]);

        if (!$result['ok']) {
            return response()->json([
                'message' => $result['error'],
                'ai_status' => $result['status'],
            ], $result['status'] >= 400 && $result['status'] < 600 ? $result['status'] : 502);
        }

        AuditLogger::log(
            $request,
            'AI_SALES_FORECAST',
            'items',
            $productId,
            'Ran FactoMind sales forecast',
            null,
            [
                'source' => $source,
                'weeks' => count($weeklyHistory),
                'predicted_sales' => $result['data']['prediction']['predicted_sales'] ?? null,
            ]
        );

        return response()->json([
            'source' => $source,
            'forecast' => $result['data'],
        ]);
    }

    /**
     * POST /api/v1/ai/sales/predict/batch
     * Run batch predictions for ERP products that have recorded sales history.
     */
    public function predictBatch(Request $request)
    {
        $validated = $request->validate([
            'item_ids' => 'nullable|array|max:100',
            'item_ids.*' => 'integer|exists:items,id',
            'store_id' => 'nullable|string|max:100',
            'include_explanation' => 'nullable|boolean',
        ]);

        $itemQuery = DB::table('items')->orderBy('name');
        if (!empty($validated['item_ids'])) {
            $itemQuery->whereIn('id', $validated['item_ids']);
        } else {
            $activeItemIds = DB::table('sales_orders')
                ->whereNotNull('item_id')
                ->where('status', '!=', 'Cancelled')
                ->distinct()
                ->pluck('item_id');
            $itemQuery->whereIn('id', $activeItemIds);
        }

        $items = $itemQuery->get();
        $itemIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Bulk aggregate queries (2 SQL queries total instead of 2*N)
        $historiesMap = $this->forecastService->buildWeeklyHistoriesBulk($itemIds);
        $stocksMap = $this->forecastService->getApprovedStocksBulk($itemIds);

        $productsPayload = [];
        $skipped = [];

        foreach ($items as $item) {
            $itemId = (int) $item->id;
            $history = $historiesMap[$itemId] ?? [];
            if (empty($history)) {
                $skipped[] = [
                    'item_id' => $itemId,
                    'code' => $item->code,
                    'name' => $item->name,
                    'reason' => 'No non-cancelled sales orders found.',
                ];
                continue;
            }

            $productsPayload[] = [
                'product_id' => $item->code ?: ('ITEM_' . $itemId),
                'store_id' => $validated['store_id'] ?? $this->forecastService->getDefaultStoreId(),
                'weekly_history' => $history,
                'current_stock' => $stocksMap[$itemId] ?? 0.0,
                'include_explanation' => (bool) ($validated['include_explanation'] ?? false),
            ];
        }

        if (empty($productsPayload)) {
            return response()->json([
                'message' => 'No ERP products currently have recorded sales history for batch forecasting.',
                'skipped' => $skipped,
            ], 422);
        }

        $result = $this->forecastService->predictBatch($productsPayload);

        if (!$result['ok']) {
            return response()->json([
                'message' => $result['error'],
                'ai_status' => $result['status'],
                'skipped' => $skipped,
            ], $result['status'] >= 400 && $result['status'] < 600 ? $result['status'] : 502);
        }

        return response()->json([
            'batch' => $result['data'],
            'skipped' => $skipped,
        ]);
    }
}
