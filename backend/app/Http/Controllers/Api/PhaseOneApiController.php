<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PhaseOneApiController extends Controller
{
    private function actorName(Request $request, string $fallback = 'System Operator'): string
    {
        return $request->user()?->name ?? $fallback;
    }

    /**
     * Dashboard Overview Metrics, Live Lines, Real Alerts & Demand Ranking
     * Cached briefly (15s) and invalidated on every state mutation.
     */
    public function getDashboard()
    {
        $payload = Cache::remember('erp_dashboard_summary', 15, function () {
            $today = Carbon::today()->toDateString();
            $in30Days = Carbon::today()->addDays(30)->toDateString();
            $in60Days = Carbon::today()->addDays(60)->toDateString();

            // 1. Single aggregate query for all lot counts
            $lotStats = DB::table('lots')
                ->selectRaw("
                    COUNT(*) as total_lots,
                    SUM(CASE WHEN status = 'Quarantine' THEN 1 ELSE 0 END) as quarantine_lots,
                    SUM(CASE WHEN status = 'Approved' AND quantity > 0 THEN 1 ELSE 0 END) as approved_lots,
                    SUM(CASE WHEN status = 'Approved' AND quantity > 0 AND expiry_date IS NOT NULL AND expiry_date <= ? THEN 1 ELSE 0 END) as expiring_60,
                    SUM(CASE WHEN status = 'Approved' AND quantity > 0 AND expiry_date IS NOT NULL AND expiry_date <= ? AND expiry_date >= ? THEN 1 ELSE 0 END) as expiring_30
                ", [$in60Days, $in30Days, $today])
                ->first();

            // 2. Single aggregate query for valuation breakdown & finished goods kg/units
            $valRow = DB::table('lots')
                ->join('items', 'lots.item_id', '=', 'items.id')
                ->selectRaw("
                    COALESCE(SUM(lots.quantity * items.cost_per_unit), 0) as total_val,
                    COALESCE(SUM(CASE WHEN items.type = 'raw_material' THEN lots.quantity * items.cost_per_unit ELSE 0 END), 0) as raw_val,
                    COALESCE(SUM(CASE WHEN items.type = 'packaging' THEN lots.quantity * items.cost_per_unit ELSE 0 END), 0) as pkg_val,
                    COALESCE(SUM(CASE WHEN items.type = 'finished_good' THEN lots.quantity * items.cost_per_unit ELSE 0 END), 0) as fg_val,
                    COALESCE(SUM(CASE WHEN items.type = 'finished_good' AND lots.status = 'Approved' THEN lots.quantity ELSE 0 END), 0) as fg_approved_qty
                ")
                ->first();

            $activeBatches = DB::table('production_batches')
                ->whereIn('status', ['Scheduled', 'Running', 'QC Hold', 'Changeover'])
                ->count();
            $pendingQARelease = DB::table('qc_samples')->where('status', 'Pending QA release')->count();
            $activeSuppliers = DB::table('suppliers')->where('status', 'Active')->count();
            $openInvoices = DB::table('purchase_invoices')->whereIn('status', ['Approved', 'Draft'])->count();
            $itemsCount = DB::table('items')->count();

            // Production lines (active & recent)
            $batches = DB::table('production_batches')->orderByDesc('id')->limit(12)->get();
            $lines = $batches->map(function ($b) {
                $tone = 'approved';
                $stage = 'Final Release & Packaging';
                if ($b->status === 'Running') {
                    $tone = 'info';
                    $stage = 'Active Compounding & Dispensing';
                } elseif ($b->status === 'QC Hold') {
                    $tone = 'warning';
                    $stage = 'Analytical Viscosity & Assay Hold';
                } elseif ($b->status === 'Changeover') {
                    $tone = 'neutral';
                    $stage = 'CIP Sanitization & Line Changeover';
                } elseif ($b->status === 'Scheduled') {
                    $tone = 'info';
                    $stage = 'Staged for Weighing Station WS-02';
                }

                return [
                    'line' => $b->line_code,
                    'product' => $b->product_name,
                    'batch' => $b->batch_number,
                    'start' => $b->start_time,
                    'end' => $b->end_time,
                    'progress' => (int)$b->progress,
                    'status' => $b->status,
                    'stage' => $stage,
                    'tone' => $tone,
                ];
            });

            // Real DB-driven Attention Alerts (zero hardcoded fake alerts)
            $attention = [];

            $qLots = DB::table('lots')
                ->join('items', 'lots.item_id', '=', 'items.id')
                ->where('lots.status', 'Quarantine')
                ->select('lots.lot_number', 'items.name', 'lots.quantity', 'lots.unit')
                ->orderBy('lots.created_at')
                ->limit(3)
                ->get();
            foreach ($qLots as $ql) {
                $attention[] = [
                    'title' => 'Quarantine QC Gate',
                    'code' => "{$ql->lot_number} ({$ql->name})",
                    'due' => "{$ql->quantity} {$ql->unit} awaiting QC",
                    'tone' => 'warning',
                    'priority' => 'P1 QC GATE',
                    'target' => 'inventory',
                ];
            }

            $expLots = DB::table('lots')
                ->join('items', 'lots.item_id', '=', 'items.id')
                ->where('lots.status', 'Approved')
                ->where('lots.quantity', '>', 0)
                ->whereNotNull('lots.expiry_date')
                ->where('lots.expiry_date', '<=', $in60Days)
                ->select('lots.lot_number', 'items.name', 'lots.expiry_date')
                ->orderBy('lots.expiry_date')
                ->limit(3)
                ->get();
            foreach ($expLots as $el) {
                $isExpired = $el->expiry_date < $today;
                $attention[] = [
                    'title' => $isExpired ? 'Expired Stock Lock' : 'FEFO Expiry Alert',
                    'code' => "{$el->lot_number} ({$el->name})",
                    'due' => $isExpired ? "Expired {$el->expiry_date}" : "Expires {$el->expiry_date}",
                    'tone' => 'danger',
                    'priority' => $isExpired ? 'P0 EXPIRED' : 'P2 FEFO',
                    'target' => 'inventory',
                ];
            }

            $pendingSamples = DB::table('qc_samples')
                ->where('status', 'Pending QA release')
                ->orderBy('created_at')
                ->limit(2)
                ->get();
            foreach ($pendingSamples as $ps) {
                $attention[] = [
                    'title' => 'QA Batch Release Pending',
                    'code' => "{$ps->sample_number} · Batch {$ps->batch_number}",
                    'due' => $ps->product_name,
                    'tone' => 'info',
                    'priority' => 'P2 QA SIGN',
                    'target' => 'quality',
                ];
            }

            $openPos = DB::table('purchase_invoices')
                ->whereIn('status', ['Approved', 'Draft'])
                ->orderByDesc('created_at')
                ->limit(2)
                ->get();
            foreach ($openPos as $po) {
                $attention[] = [
                    'title' => 'Open Vendor Shipment',
                    'code' => "{$po->invoice_number} ({$po->supplier_name})",
                    'due' => 'Ready for Quarantine receipt',
                    'tone' => 'info',
                    'priority' => 'P3 LOGISTICS',
                    'target' => 'procurement',
                ];
            }

            // Sales & Demand Aggregation
            $pendingOrdersCount = DB::table('sales_orders')->where('status', 'Pending')->count();
            $demandRanking = DB::table('sales_orders')
                ->where('status', '!=', 'Cancelled')
                ->selectRaw('product_name, SUM(quantity) as total_demanded, COUNT(*) as order_count')
                ->groupBy('product_name')
                ->orderByDesc('total_demanded')
                ->get();

            $totalValuation = round((float)$valRow->total_val, 2);
            $rawValuation = round((float)$valRow->raw_val, 2);
            $pkgValuation = round((float)$valRow->pkg_val, 2);
            $fgValuation = round((float)$valRow->fg_val, 2);
            $finishedGoodsQty = round((float)$valRow->fg_approved_qty, 1);

            $quarantineLots = (int)$lotStats->quarantine_lots;
            $approvedLotsCount = (int)$lotStats->approved_lots;
            $expiringCount = (int)$lotStats->expiring_60;

            return [
                'lines' => $lines,
                'attention' => $attention,
                'valuationBreakdown' => [
                    'total' => $totalValuation,
                    'raw_materials' => $rawValuation,
                    'packaging' => $pkgValuation,
                    'finished_goods' => $fgValuation,
                ],
                'cycleStats' => [
                    'openInvoices' => $openInvoices,
                    'quarantineLots' => $quarantineLots,
                    'approvedLots' => $approvedLotsCount,
                    'activeBatches' => $activeBatches,
                    'pendingQA' => $pendingQARelease,
                    'finishedGoodsKg' => $finishedGoodsQty,
                    'pendingOrders' => $pendingOrdersCount,
                    'activeSuppliers' => $activeSuppliers,
                    'expiring60' => $expiringCount,
                    'itemsCount' => $itemsCount,
                ],
                'demandRanking' => $demandRanking,
            ];
        });

        return response()->json($payload);
    }

    /**
     * Get All Items Master Data (Single Aggregate Query - Zero N+1)
     */
    public function getItems()
    {
        $items = DB::table('items')
            ->leftJoin('lots', 'items.id', '=', 'lots.item_id')
            ->select(
                'items.id',
                'items.code',
                'items.name',
                'items.type',
                'items.inci_name',
                'items.technical_name',
                'items.function',
                'items.cas_number',
                'items.allergens',
                'items.unit',
                'items.cost_per_unit',
                DB::raw('COALESCE(SUM(lots.quantity), 0) as total_stock'),
                DB::raw("COALESCE(SUM(CASE WHEN lots.status = 'Approved' THEN lots.quantity ELSE 0 END), 0) as approved_stock"),
                DB::raw("COALESCE(SUM(CASE WHEN lots.status = 'Quarantine' THEN lots.quantity ELSE 0 END), 0) as quarantine_stock"),
                DB::raw('COUNT(lots.id) as lots_count')
            )
            ->groupBy(
                'items.id',
                'items.code',
                'items.name',
                'items.type',
                'items.inci_name',
                'items.technical_name',
                'items.function',
                'items.cas_number',
                'items.allergens',
                'items.unit',
                'items.cost_per_unit'
            )
            ->orderBy('items.name')
            ->get()
            ->map(function ($item) {
                $item->total_stock = (float)$item->total_stock;
                $item->approved_stock = (float)$item->approved_stock;
                $item->quarantine_stock = (float)$item->quarantine_stock;
                $item->lots_count = (int)$item->lots_count;
                return $item;
            });

        return response()->json($items);
    }

    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:64|unique:items,code',
            'name' => 'required|string|max:255',
            'type' => 'required|in:raw_material,packaging,bulk_semi_finished,finished_good',
            'unit' => 'required|string|max:32',
            'inci_name' => 'nullable|string|max:255',
            'technical_name' => 'nullable|string|max:255',
            'function' => 'nullable|string|max:120',
            'cas_number' => 'nullable|string|max:64',
            'allergens' => 'nullable|string|max:255',
            'cost_per_unit' => 'nullable|numeric|min:0',
        ]);

        $id = DB::table('items')->insertGetId([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'unit' => trim($validated['unit']),
            'inci_name' => $validated['inci_name'] ?? null,
            'technical_name' => $validated['technical_name'] ?? null,
            'function' => $validated['function'] ?? null,
            'cas_number' => $validated['cas_number'] ?? null,
            'allergens' => $validated['allergens'] ?? 'None',
            'cost_per_unit' => $validated['cost_per_unit'] ?? 0.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = DB::table('items')->where('id', $id)->first();
        AuditLogger::log($request, 'item.created', 'item', $item->code, "Created master item {$item->name}", null, (array)$item);
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Item '{$item->name}' ({$item->code}) created successfully.",
            'item' => $item,
        ], 201);
    }

    public function updateItem(Request $request, $id)
    {
        $item = DB::table('items')->where('id', $id)->first();
        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:64|unique:items,code,' . $id,
            'name' => 'required|string|max:255',
            'type' => 'required|in:raw_material,packaging,bulk_semi_finished,finished_good',
            'unit' => 'required|string|max:32',
            'inci_name' => 'nullable|string|max:255',
            'technical_name' => 'nullable|string|max:255',
            'function' => 'nullable|string|max:120',
            'cas_number' => 'nullable|string|max:64',
            'allergens' => 'nullable|string|max:255',
            'cost_per_unit' => 'nullable|numeric|min:0',
        ]);

        DB::table('items')->where('id', $id)->update([
            'code' => trim($validated['code']),
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'unit' => trim($validated['unit']),
            'inci_name' => $validated['inci_name'] ?? null,
            'technical_name' => $validated['technical_name'] ?? null,
            'function' => $validated['function'] ?? null,
            'cas_number' => $validated['cas_number'] ?? null,
            'allergens' => $validated['allergens'] ?? 'None',
            'cost_per_unit' => $validated['cost_per_unit'] ?? 0.00,
            'updated_at' => now(),
        ]);

        $updated = DB::table('items')->where('id', $id)->first();
        AuditLogger::log($request, 'item.updated', 'item', $updated->code, "Updated master item {$updated->name}", (array)$item, (array)$updated);
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Item '{$updated->name}' updated successfully.",
            'item' => $updated,
        ]);
    }

    public function deleteItem(Request $request, $id)
    {
        $item = DB::table('items')->where('id', $id)->first();
        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $hasRefs = DB::table('lots')->where('item_id', $id)->exists()
            || DB::table('formulation_lines')->where('item_id', $id)->exists()
            || DB::table('purchase_invoice_items')->where('item_id', $id)->exists();

        if ($hasRefs) {
            return response()->json([
                'error' => "GMP Integrity: Cannot delete item '{$item->name}' because it has inventory lots, formulation lines, or purchase history.",
                'error_ar' => "حماية البيانات (GMP): لا يمكن حذف الصنف '{$item->name}' لارتباطه بلوتات مخزون أو تركيبات أو فواتير شراء.",
            ], 422);
        }

        DB::table('items')->where('id', $id)->delete();
        AuditLogger::log($request, 'item.deleted', 'item', $item->code, "Deleted unused master item {$item->name}", (array)$item, null);
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Item '{$item->name}' ({$item->code}) deleted.",
        ]);
    }

    /**
     * Get All Suppliers (Single Aggregate Query - Zero N+1)
     */
    public function getSuppliers()
    {
        $suppliers = DB::table('suppliers')
            ->leftJoin('purchase_invoices', 'suppliers.id', '=', 'purchase_invoices.supplier_id')
            ->select(
                'suppliers.id',
                'suppliers.code',
                'suppliers.name',
                'suppliers.contact_person',
                'suppliers.phone',
                'suppliers.email',
                'suppliers.address',
                'suppliers.materials_supplied',
                'suppliers.payment_terms',
                'suppliers.tax_number',
                'suppliers.status',
                'suppliers.notes',
                'suppliers.created_at',
                DB::raw('COUNT(purchase_invoices.id) as invoices_count'),
                DB::raw('COALESCE(SUM(purchase_invoices.total_amount), 0) as total_billed')
            )
            ->groupBy(
                'suppliers.id',
                'suppliers.code',
                'suppliers.name',
                'suppliers.contact_person',
                'suppliers.phone',
                'suppliers.email',
                'suppliers.address',
                'suppliers.materials_supplied',
                'suppliers.payment_terms',
                'suppliers.tax_number',
                'suppliers.status',
                'suppliers.notes',
                'suppliers.created_at'
            )
            ->orderBy('suppliers.name')
            ->get()
            ->map(function ($sup) {
                $sup->invoices_count = (int)$sup->invoices_count;
                $sup->total_billed = round((float)$sup->total_billed, 2);
                return $sup;
            });

        return response()->json($suppliers);
    }

    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:64|unique:suppliers,code',
            'contact_person' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:64',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:255',
            'materials_supplied' => 'nullable|string|max:1000',
            'payment_terms' => 'nullable|string|max:80',
            'tax_number' => 'nullable|string|max:64',
            'status' => 'nullable|in:Active,Under Review,Suspended',
            'notes' => 'nullable|string|max:1000',
        ]);

        $baseCode = !empty($validated['code'])
            ? trim($validated['code'])
            : 'SUP-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $validated['name']) ?: 'VND', 0, 4)) . '-' . random_int(100, 999);
        $code = $baseCode;
        while (DB::table('suppliers')->where('code', $code)->exists()) {
            $code = $baseCode . '-' . random_int(10, 99);
        }

        $id = DB::table('suppliers')->insertGetId([
            'code' => $code,
            'name' => trim($validated['name']),
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'materials_supplied' => $validated['materials_supplied'] ?? $request->input('category', 'Raw Material'),
            'payment_terms' => $validated['payment_terms'] ?? 'Net 30 Days',
            'tax_number' => $validated['tax_number'] ?? null,
            'status' => $validated['status'] ?? 'Active',
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $supplier = DB::table('suppliers')->where('id', $id)->first();
        AuditLogger::log($request, 'supplier.created', 'supplier', $supplier->code, "Registered supplier {$supplier->name}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Supplier '{$supplier->name}' ({$supplier->code}) registered successfully.",
            'supplier' => $supplier,
        ], 201);
    }

    public function updateSupplier(Request $request, $id)
    {
        $supplier = DB::table('suppliers')->where('id', $id)->first();
        if (!$supplier) {
            return response()->json(['error' => 'Supplier not found'], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:64|unique:suppliers,code,' . $id,
            'contact_person' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:64',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:255',
            'materials_supplied' => 'nullable|string|max:1000',
            'payment_terms' => 'nullable|string|max:80',
            'tax_number' => 'nullable|string|max:64',
            'status' => 'nullable|in:Active,Under Review,Suspended',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::table('suppliers')->where('id', $id)->update([
            'name' => trim($validated['name']),
            'code' => trim($validated['code']),
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'materials_supplied' => $validated['materials_supplied'] ?? $supplier->materials_supplied,
            'payment_terms' => $validated['payment_terms'] ?? 'Net 30 Days',
            'tax_number' => $validated['tax_number'] ?? null,
            'status' => $validated['status'] ?? 'Active',
            'notes' => $validated['notes'] ?? null,
            'updated_at' => now(),
        ]);

        $updated = DB::table('suppliers')->where('id', $id)->first();
        AuditLogger::log($request, 'supplier.updated', 'supplier', $updated->code, "Updated supplier {$updated->name}", (array)$supplier, (array)$updated);
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Supplier '{$updated->name}' updated successfully.",
            'supplier' => $updated,
        ]);
    }

    public function deleteSupplier(Request $request, $id)
    {
        $supplier = DB::table('suppliers')->where('id', $id)->first();
        if (!$supplier) {
            return response()->json(['error' => 'Supplier not found'], 404);
        }

        if (DB::table('purchase_invoices')->where('supplier_id', $id)->exists()) {
            return response()->json([
                'error' => "Cannot delete supplier '{$supplier->name}' with existing purchase invoices. Set status to Suspended instead.",
                'error_ar' => "لا يمكن حذف المورد '{$supplier->name}' لوجود فواتير شراء مسجلة. يمكنك إيقاف حالته (Suspended).",
            ], 422);
        }

        DB::table('suppliers')->where('id', $id)->delete();
        AuditLogger::log($request, 'supplier.deleted', 'supplier', $supplier->code, "Deleted supplier {$supplier->name}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Supplier '{$supplier->name}' deleted permanently.",
        ]);
    }

    /**
     * Get All Purchase Invoices / Orders (Batch Eager Load + Supplier Meta - Zero N+1)
     */
    public function getInvoices()
    {
        $invoices = DB::table('purchase_invoices')
            ->leftJoin('suppliers', 'purchase_invoices.supplier_id', '=', 'suppliers.id')
            ->select(
                'purchase_invoices.*',
                'suppliers.code as supplier_code',
                'suppliers.contact_person as supplier_contact',
                'suppliers.phone as supplier_phone',
                'suppliers.email as supplier_email',
                'suppliers.address as supplier_address',
                'suppliers.tax_number as supplier_tax_number',
                'suppliers.payment_terms as supplier_payment_terms'
            )
            ->orderByDesc('purchase_invoices.created_at')
            ->orderByDesc('purchase_invoices.id')
            ->get();

        $invoiceIds = $invoices->pluck('id')->all();
        $itemsByInvoice = $invoiceIds
            ? DB::table('purchase_invoice_items')
                ->whereIn('purchase_invoice_id', $invoiceIds)
                ->get()
                ->groupBy('purchase_invoice_id')
            : collect();

        $result = $invoices->map(function ($inv) use ($itemsByInvoice) {
            $lines = $itemsByInvoice->get($inv->id, collect())->values();
            $inv->items = $lines;
            $inv->items_count = $lines->count();
            return $inv;
        });

        return response()->json($result);
    }

    public function storeInvoice(Request $request)
    {
        $validated = $request->validate([
            'invoice_number' => 'nullable|string|max:64|unique:purchase_invoices,invoice_number',
            'supplier_id' => 'required|exists:suppliers,id',
            'invoice_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'status' => 'nullable|in:Draft,Approved',
            'currency' => 'nullable|string|max:8',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $supplier = DB::table('suppliers')->where('id', $validated['supplier_id'])->first();
        if ($supplier->status === 'Suspended') {
            return response()->json([
                'error' => "Supplier '{$supplier->name}' is Suspended and cannot receive new Purchase Orders.",
                'error_ar' => "المورد '{$supplier->name}' موقوف حالياً ولا يمكن إصدار أمر شراء له.",
            ], 422);
        }

        $invoiceNum = !empty($validated['invoice_number'])
            ? trim($validated['invoice_number'])
            : 'INV-' . date('Y') . '-' . random_int(10000, 99999);
        while (DB::table('purchase_invoices')->where('invoice_number', $invoiceNum)->exists()) {
            $invoiceNum = 'INV-' . date('Y') . '-' . random_int(10000, 99999);
        }

        // Pre-fetch all master items in 1 query (Zero N+1)
        $itemIds = collect($validated['items'])->pluck('item_id')->unique()->all();
        $masterItems = DB::table('items')->whereIn('id', $itemIds)->get()->keyBy('id');

        $subtotal = 0;
        foreach ($validated['items'] as $it) {
            $subtotal += ((float)$it['quantity'] * (float)$it['unit_price']);
        }
        $taxPercent = isset($validated['tax_percent']) ? (float)$validated['tax_percent'] : 0.00;
        $taxAmount = round(($subtotal * $taxPercent) / 100, 2);
        $totalAmount = round($subtotal + $taxAmount, 2);
        $invoiceDate = !empty($validated['invoice_date']) ? $validated['invoice_date'] : now()->toDateString();

        $invId = DB::transaction(function () use ($validated, $supplier, $invoiceNum, $subtotal, $taxPercent, $taxAmount, $totalAmount, $invoiceDate, $masterItems) {
            $id = DB::table('purchase_invoices')->insertGetId([
                'invoice_number' => $invoiceNum,
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'invoice_date' => $invoiceDate,
                'due_date' => $validated['due_date'] ?? null,
                'status' => $validated['status'] ?? 'Approved',
                'subtotal' => round($subtotal, 2),
                'tax_percent' => $taxPercent,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'currency' => $validated['currency'] ?? '€',
                'notes' => $validated['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $lineRows = [];
            foreach ($validated['items'] as $itemData) {
                $masterItem = $masterItems->get($itemData['item_id']);
                $lineTotal = round((float)$itemData['quantity'] * (float)$itemData['unit_price'], 2);
                $lineRows[] = [
                    'purchase_invoice_id' => $id,
                    'item_id' => $masterItem->id,
                    'item_code' => $masterItem->code,
                    'item_name' => $masterItem->name,
                    'unit' => $masterItem->unit,
                    'quantity' => $itemData['quantity'],
                    'unit_price' => $itemData['unit_price'],
                    'total_price' => $lineTotal,
                    'received_status' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('purchase_invoice_items')->insert($lineRows);

            return $id;
        });

        $created = DB::table('purchase_invoices')->where('id', $invId)->first();
        $created->items = DB::table('purchase_invoice_items')->where('purchase_invoice_id', $invId)->get();

        AuditLogger::log($request, 'invoice.created', 'purchase_invoice', $invoiceNum, "Created PO/Invoice {$invoiceNum} for {$supplier->name} (€{$totalAmount})");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Invoice / PO '{$invoiceNum}' generated successfully for {$supplier->name}.",
            'invoice' => $created,
        ], 201);
    }

    public function deleteInvoice(Request $request, $id)
    {
        $inv = DB::table('purchase_invoices')->where('id', $id)->first();
        if (!$inv) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }
        if (in_array($inv->status, ['Received', 'Paid'], true)) {
            return response()->json([
                'error' => "Cannot delete {$inv->status} invoice '{$inv->invoice_number}' because inventory lots are linked to it.",
                'error_ar' => "لا يمكن حذف الفاتورة '{$inv->invoice_number}' بعد استلامها في المخزن.",
            ], 422);
        }

        DB::transaction(function () use ($id) {
            DB::table('purchase_invoice_items')->where('purchase_invoice_id', $id)->delete();
            DB::table('purchase_invoices')->where('id', $id)->delete();
        });

        AuditLogger::log($request, 'invoice.deleted', 'purchase_invoice', $inv->invoice_number, "Deleted draft/approved invoice {$inv->invoice_number}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Invoice '{$inv->invoice_number}' permanently deleted.",
        ]);
    }

    /**
     * Receive Invoice Items into Warehouse Quarantine Lots (Transactional + Idempotent)
     */
    public function receiveInvoice($id, Request $request)
    {
        $performedBy = $this->actorName($request, 'Warehouse Receiving Specialist');

        $result = DB::transaction(function () use ($id, $performedBy) {
            $inv = DB::table('purchase_invoices')->where('id', $id)->lockForUpdate()->first();
            if (!$inv) {
                return ['status' => 404, 'body' => ['error' => 'Invoice not found']];
            }

            if (in_array($inv->status, ['Received', 'Paid'], true)) {
                return [
                    'status' => 409,
                    'body' => [
                        'error' => "Invoice {$inv->invoice_number} has already been received into inventory.",
                        'error_ar' => "تم استلام الفاتورة {$inv->invoice_number} في المخزن مسبقاً ولا يمكن تكرار الاستلام.",
                    ],
                ];
            }

            $lines = DB::table('purchase_invoice_items')
                ->where('purchase_invoice_id', $id)
                ->where('received_status', false)
                ->get();

            if ($lines->isEmpty()) {
                return ['status' => 422, 'body' => ['error' => 'Invoice has no unreceived items.']];
            }

            // Pre-fetch master items in 1 query
            $itemIds = $lines->pluck('item_id')->filter()->unique()->all();
            $masterItems = $itemIds
                ? DB::table('items')->whereIn('id', $itemIds)->get()->keyBy('id')
                : collect();

            $createdLots = [];
            $expiryDate = Carbon::now()->addYears(2)->toDateString();

            foreach ($lines as $line) {
                $masterItem = $masterItems->get($line->item_id);
                if (!$masterItem) {
                    continue;
                }

                $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $masterItem->name ?? 'MAT'), 0, 3));
                if (strlen($prefix) < 3) {
                    $prefix = 'MAT';
                }

                do {
                    $lotNumber = $prefix . '-' . date('ymd') . '-' . random_int(100, 999);
                } while (DB::table('lots')->where('lot_number', $lotNumber)->exists());

                $location = match ($masterItem->type) {
                    'packaging' => 'WH-Q · Quarantine Pkg · Q02',
                    'finished_good' => 'WH-Q · Quarantine FG · Q03',
                    default => 'WH-Q · Quarantine Bay · Q01',
                };

                $lotId = DB::table('lots')->insertGetId([
                    'lot_number' => $lotNumber,
                    'item_id' => $line->item_id,
                    'status' => 'Quarantine',
                    'quantity' => $line->quantity,
                    'unit' => $line->unit,
                    'storage_location' => $location,
                    'expiry_date' => $masterItem->type === 'packaging' ? null : $expiryDate,
                    'supplier_name' => $inv->supplier_name,
                    'source_document' => $inv->invoice_number,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('inventory_ledger')->insert([
                    'lot_id' => $lotId,
                    'transaction_type' => 'receipt',
                    'quantity_change' => $line->quantity,
                    'running_balance' => $line->quantity,
                    'source_document' => $inv->invoice_number,
                    'user_name' => $performedBy,
                    'notes' => "Goods receipt from {$inv->invoice_number} ({$inv->supplier_name}) -> Quarantine",
                    'created_at' => now(),
                ]);

                DB::table('purchase_invoice_items')->where('id', $line->id)->update([
                    'received_status' => true,
                    'updated_at' => now(),
                ]);

                if ((float)$line->unit_price > 0) {
                    DB::table('items')->where('id', $line->item_id)->update([
                        'cost_per_unit' => $line->unit_price,
                        'updated_at' => now(),
                    ]);
                }

                $createdLots[] = [
                    'lot_id' => $lotId,
                    'lot_number' => $lotNumber,
                    'item_name' => $line->item_name,
                    'quantity' => $line->quantity,
                    'unit' => $line->unit,
                    'storage_location' => $location,
                ];
            }

            DB::table('purchase_invoices')->where('id', $id)->update([
                'status' => 'Received',
                'updated_at' => now(),
            ]);

            return [
                'status' => 200,
                'invoice' => $inv,
                'body' => [
                    'success' => true,
                    'message' => "Invoice {$inv->invoice_number} received into warehouse! " . count($createdLots) . " lot(s) placed in Quarantine.",
                    'created_lots' => $createdLots,
                    'invoice_status' => 'Received',
                ],
            ];
        });

        if ($result['status'] === 200) {
            AuditLogger::log(
                $request,
                'invoice.received',
                'purchase_invoice',
                $result['invoice']->invoice_number,
                "Received invoice {$result['invoice']->invoice_number} into Quarantine (" . count($result['body']['created_lots']) . " lots)",
                null,
                ['lots' => array_column($result['body']['created_lots'], 'lot_number')]
            );
            AuditLogger::clearDashboardCache();
        }

        return response()->json($result['body'], $result['status']);
    }

    /**
     * Procurement & Materials Financial Valuation (Single Aggregate Query - Zero N+1)
     */
    public function getProcurementValuation()
    {
        $items = DB::table('items')
            ->leftJoin('lots', 'items.id', '=', 'lots.item_id')
            ->select(
                'items.id',
                'items.code',
                'items.name',
                'items.type',
                'items.unit',
                'items.cost_per_unit',
                DB::raw('COALESCE(SUM(lots.quantity), 0) as stock_qty')
            )
            ->groupBy('items.id', 'items.code', 'items.name', 'items.type', 'items.unit', 'items.cost_per_unit')
            ->orderBy('items.name')
            ->get()
            ->map(function ($it) {
                $qty = (float)$it->stock_qty;
                $cost = (float)$it->cost_per_unit;
                $it->stock_qty = round($qty, 3);
                $it->cost = $cost;
                $it->valuation = round($qty * $cost, 2);
                return $it;
            });

        return response()->json([
            'total_valuation' => round((float)$items->sum('valuation'), 2),
            'raw_materials_valuation' => round((float)$items->where('type', 'raw_material')->sum('valuation'), 2),
            'packaging_valuation' => round((float)$items->where('type', 'packaging')->sum('valuation'), 2),
            'finished_goods_valuation' => round((float)$items->where('type', 'finished_good')->sum('valuation'), 2),
            'items' => $items,
        ]);
    }

    /**
     * Warehouse Analytics & Storage Zones (Single Aggregate Query)
     */
    public function getWarehouseStats()
    {
        $today = Carbon::today()->toDateString();
        $in30 = Carbon::today()->addDays(30)->toDateString();
        $in60 = Carbon::today()->addDays(60)->toDateString();

        $s = DB::table('lots')->selectRaw("
            COUNT(*) as totalLots,
            SUM(CASE WHEN status = 'Quarantine' THEN 1 ELSE 0 END) as quarantineLots,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approvedLots,
            SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejectedLots,
            SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date <= ? AND expiry_date >= ? THEN 1 ELSE 0 END) as expiring30,
            SUM(CASE WHEN expiry_date IS NOT NULL AND expiry_date <= ? THEN 1 ELSE 0 END) as expiring60,
            SUM(CASE WHEN storage_location LIKE '%WH-A%' OR storage_location LIKE '%WH-RAW%' THEN 1 ELSE 0 END) as zoneA,
            SUM(CASE WHEN storage_location LIKE '%WH-Q%' THEN 1 ELSE 0 END) as zoneQ,
            SUM(CASE WHEN storage_location LIKE '%WH-P%' OR storage_location LIKE '%WH-PKG%' THEN 1 ELSE 0 END) as zoneP,
            SUM(CASE WHEN storage_location LIKE '%WH-R%' THEN 1 ELSE 0 END) as zoneR
        ", [$in30, $today, $in60])->first();

        $zoneA = (int)$s->zoneA;
        $zoneQ = (int)$s->zoneQ;
        $zoneP = (int)$s->zoneP;
        $zoneR = (int)$s->zoneR;

        return response()->json([
            'totalLots' => (int)$s->totalLots,
            'quarantineLots' => (int)$s->quarantineLots,
            'approvedLots' => (int)$s->approvedLots,
            'rejectedLots' => (int)$s->rejectedLots,
            'expiring30' => (int)$s->expiring30,
            'expiring60' => (int)$s->expiring60,
            'zones' => [
                ['code' => 'WH-A', 'name' => 'Main Raw Materials Bay', 'count' => $zoneA, 'capacity' => 150, 'occupancy' => min(100, round(($zoneA / 150) * 100, 1)), 'status' => 'Active'],
                ['code' => 'WH-Q', 'name' => 'Quarantine Isolation Bay', 'count' => $zoneQ, 'capacity' => 20, 'occupancy' => min(100, round(($zoneQ / 20) * 100, 1)), 'status' => 'Priority QC'],
                ['code' => 'WH-P', 'name' => 'Primary Packaging Hall', 'count' => $zoneP, 'capacity' => 80, 'occupancy' => min(100, round(($zoneP / 80) * 100, 1)), 'status' => 'Normal'],
                ['code' => 'WH-R', 'name' => 'Rejected Material Cage', 'count' => $zoneR, 'capacity' => 15, 'occupancy' => min(100, round(($zoneR / 15) * 100, 1)), 'status' => 'Locked GMP'],
            ],
        ]);
    }

    public function createGoodsReceipt(Request $request)
    {
        $validated = $request->validate([
            'item_id' => 'required|exists:items,id',
            'lot_number' => 'nullable|string|max:64|unique:lots,lot_number',
            'quantity' => 'required|numeric|min:0.01',
            'supplier_name' => 'nullable|string|max:255',
            'source_document' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'storage_location' => 'nullable|string|max:120',
        ]);

        $item = DB::table('items')->where('id', $validated['item_id'])->first();
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $item->name), 0, 3));
        if (strlen($prefix) < 3) {
            $prefix = 'MAT';
        }

        $lotNumber = !empty($validated['lot_number']) ? trim($validated['lot_number']) : null;
        if (!$lotNumber) {
            do {
                $lotNumber = $prefix . '-' . date('ymd') . '-' . random_int(100, 999);
            } while (DB::table('lots')->where('lot_number', $lotNumber)->exists());
        }

        $supplierName = !empty($validated['supplier_name']) ? trim($validated['supplier_name']) : 'Direct Warehouse Receipt';
        $sourceDoc = !empty($validated['source_document']) ? trim($validated['source_document']) : ('DIR-' . date('ymd') . '-' . random_int(100, 999));
        $storageLoc = !empty($validated['storage_location']) ? trim($validated['storage_location']) : 'WH-Q · Quarantine Bay · Q01';
        $actor = $this->actorName($request, 'Warehouse Operator');

        DB::transaction(function () use ($validated, $item, $lotNumber, $supplierName, $sourceDoc, $storageLoc, $actor) {
            $lotId = DB::table('lots')->insertGetId([
                'lot_number' => $lotNumber,
                'item_id' => $validated['item_id'],
                'status' => 'Quarantine',
                'quantity' => $validated['quantity'],
                'unit' => $item->unit,
                'storage_location' => $storageLoc,
                'expiry_date' => $validated['expiry_date'] ?? null,
                'supplier_name' => $supplierName,
                'source_document' => $sourceDoc,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('inventory_ledger')->insert([
                'lot_id' => $lotId,
                'transaction_type' => 'receipt',
                'quantity_change' => $validated['quantity'],
                'running_balance' => $validated['quantity'],
                'source_document' => $sourceDoc,
                'user_name' => $actor,
                'notes' => "Physical Goods Received under ISO 22716. Mandatory QUARANTINE hold. Supplier: {$supplierName}",
                'created_at' => now(),
            ]);
        });

        AuditLogger::log($request, 'lot.receipt', 'lot', $lotNumber, "Direct receipt of {$validated['quantity']} {$item->unit} into Quarantine");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Goods receipt processed. Lot {$lotNumber} placed in Quarantine.",
            'lot_number' => $lotNumber,
        ], 201);
    }

    public function updateLotLocation(Request $request, $id)
    {
        $validated = $request->validate([
            'storage_location' => 'required|string|max:120',
        ]);

        $newLocation = trim($validated['storage_location']);
        $actor = $this->actorName($request, 'Warehouse Operator');

        $lot = DB::transaction(function () use ($id, $newLocation, $actor) {
            $row = DB::table('lots')->where('id', $id)->lockForUpdate()->first();
            if (!$row) {
                return null;
            }
            $oldLocation = $row->storage_location;
            DB::table('lots')->where('id', $id)->update([
                'storage_location' => $newLocation,
                'updated_at' => now(),
            ]);
            DB::table('inventory_ledger')->insert([
                'lot_id' => $row->id,
                'transaction_type' => 'internal_transfer',
                'quantity_change' => 0,
                'running_balance' => $row->quantity,
                'source_document' => 'LOC-MOVE-' . date('ymd'),
                'user_name' => $actor,
                'notes' => "Location moved from [{$oldLocation}] to [{$newLocation}]",
                'created_at' => now(),
            ]);
            return $row;
        });

        if (!$lot) {
            return response()->json(['error' => 'Lot not found'], 404);
        }

        AuditLogger::log($request, 'lot.moved', 'lot', $lot->lot_number, "Moved {$lot->lot_number} to {$newLocation}", ['location' => $lot->storage_location], ['location' => $newLocation]);

        return response()->json([
            'success' => true,
            'message' => "Lot {$lot->lot_number} successfully moved to {$newLocation}",
        ]);
    }

    /**
     * Update Lot Quantity / Status (Enforces QC/QA Segregation for Status Changes + Immutable Ledger)
     */
    public function updateLot(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => 'required|numeric|min:0',
            'storage_location' => 'nullable|string|max:120',
            'expiry_date' => 'nullable|date',
            'status' => 'nullable|in:Quarantine,Approved,Rejected',
            'supplier_name' => 'nullable|string|max:255',
            'source_document' => 'nullable|string|max:100',
            'reason' => 'nullable|string|max:500',
        ]);

        $actor = $this->actorName($request);
        $user = $request->user();

        $res = DB::transaction(function () use ($id, $validated, $actor, $user) {
            $lot = DB::table('lots')->where('id', $id)->lockForUpdate()->first();
            if (!$lot) {
                return ['status' => 404, 'body' => ['error' => 'Lot not found']];
            }

            $newStatus = $validated['status'] ?? $lot->status;
            $statusChanged = $newStatus !== $lot->status;

            // GMP Segregation of Duties: Only QC Lab Analyst, QA Manager, or Admin can change quality status
            if ($statusChanged && $user && !$user->hasAnyRole(['Admin', 'QC Lab Analyst', 'QA Manager'])) {
                return [
                    'status' => 403,
                    'body' => [
                        'error' => "Only QC Lab Analyst, QA Manager, or Admin can change lot disposition ({$lot->status} -> {$newStatus}).",
                        'error_ar' => "غير مصرح: اعتماد أو رفض اللوتات يتم فقط عبر مختبر الجودة (QC) أو ضمان الجودة (QA).",
                    ],
                ];
            }

            // Prevent silently reversing a Rejected lot back to Approved unless QA Manager / Admin with explicit reason
            if ($lot->status === 'Rejected' && $newStatus === 'Approved' && $user && !$user->hasAnyRole(['Admin', 'QA Manager'])) {
                return [
                    'status' => 403,
                    'body' => [
                        'error' => 'Re-releasing a Rejected lot requires QA Manager authority.',
                        'error_ar' => 'إعادة اعتماد لوت مرفوض تتطلب صلاحية مدير ضمان الجودة (QA Manager).',
                    ],
                ];
            }

            $oldQty = (float)$lot->quantity;
            $newQty = (float)$validated['quantity'];
            $qtyDiff = round($newQty - $oldQty, 3);
            $reason = !empty($validated['reason']) ? trim($validated['reason']) : 'Controlled inventory update';

            $updateData = [
                'quantity' => $newQty,
                'status' => $newStatus,
                'updated_at' => now(),
            ];
            if (isset($validated['storage_location'])) {
                $updateData['storage_location'] = trim($validated['storage_location']);
            } elseif ($statusChanged && $newStatus === 'Approved' && str_contains($lot->storage_location, 'WH-Q')) {
                $updateData['storage_location'] = 'WH-A · Released Bay';
            } elseif ($statusChanged && $newStatus === 'Rejected') {
                $updateData['storage_location'] = 'WH-R · Isolation Cage';
            }

            if (array_key_exists('expiry_date', $validated)) {
                $updateData['expiry_date'] = $validated['expiry_date'];
            }
            if (isset($validated['supplier_name'])) {
                $updateData['supplier_name'] = $validated['supplier_name'];
            }
            if (isset($validated['source_document'])) {
                $updateData['source_document'] = $validated['source_document'];
            }

            DB::table('lots')->where('id', $id)->update($updateData);

            if ($statusChanged) {
                $txType = $newStatus === 'Approved' ? 'qc_release' : ($newStatus === 'Rejected' ? 'qc_reject' : 'status_change');
                DB::table('inventory_ledger')->insert([
                    'lot_id' => $lot->id,
                    'transaction_type' => $txType,
                    'quantity_change' => 0,
                    'running_balance' => $newQty,
                    'source_document' => 'QC-GATE-' . date('ymd'),
                    'user_name' => $actor,
                    'notes' => "Disposition changed: {$lot->status} -> {$newStatus}. Reason: {$reason}",
                    'created_at' => now(),
                ]);
            }

            if (abs($qtyDiff) > 0.0001) {
                $sign = $qtyDiff >= 0 ? '+' : '';
                DB::table('inventory_ledger')->insert([
                    'lot_id' => $lot->id,
                    'transaction_type' => 'stock_adjustment',
                    'quantity_change' => $qtyDiff,
                    'running_balance' => $newQty,
                    'source_document' => 'ADJ-' . date('ymd') . '-' . random_int(100, 999),
                    'user_name' => $actor,
                    'notes' => "Stock adjustment ({$sign}{$qtyDiff} {$lot->unit}). Reason: {$reason}",
                    'created_at' => now(),
                ]);
            }

            return [
                'status' => 200,
                'lot' => $lot,
                'newStatus' => $newStatus,
                'newQty' => $newQty,
                'body' => [
                    'success' => true,
                    'message' => "Lot {$lot->lot_number} updated ({$newStatus}, {$newQty} {$lot->unit}).",
                ],
            ];
        });

        if ($res['status'] === 200) {
            AuditLogger::log(
                $request,
                'lot.updated',
                'lot',
                $res['lot']->lot_number,
                "Updated lot {$res['lot']->lot_number}: status {$res['lot']->status} -> {$res['newStatus']}, qty {$res['lot']->quantity} -> {$res['newQty']}",
                ['status' => $res['lot']->status, 'quantity' => $res['lot']->quantity],
                ['status' => $res['newStatus'], 'quantity' => $res['newQty']]
            );
            AuditLogger::clearDashboardCache();
        }

        return response()->json($res['body'], $res['status']);
    }

    /**
     * GMP Immutable Ledger Protection: Lots with transaction history cannot be hard deleted
     */
    public function deleteLot(Request $request, $id)
    {
        $lot = DB::table('lots')->where('id', $id)->first();
        if (!$lot) {
            return response()->json(['error' => 'Lot not found'], 404);
        }

        $hasHistory = DB::table('inventory_ledger')->where('lot_id', $id)->exists()
            || DB::table('batch_dispense_steps')->where('scanned_lot_number', $lot->lot_number)->exists()
            || DB::table('sales_orders')->where('lot_number', 'like', "%{$lot->lot_number}%")->exists();

        if ($hasHistory) {
            return response()->json([
                'error' => "ISO 22716 GMP Compliance: Lot {$lot->lot_number} has an immutable ledger/batch history and cannot be deleted. Set status to Rejected or adjust balance to 0 instead.",
                'error_ar' => "امتثال GMP (ISO 22716): لا يمكن حذف اللوت {$lot->lot_number} لوجود سجل حركات موثق. استخدم حالة (مرفوض) أو تسوية الرصيد.",
            ], 422);
        }

        DB::table('lots')->where('id', $id)->delete();
        AuditLogger::log($request, 'lot.deleted', 'lot', $lot->lot_number, "Deleted unused lot {$lot->lot_number}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Lot {$lot->lot_number} deleted.",
        ]);
    }

    public function getLots(Request $request)
    {
        $status = $request->query('status');
        $query = DB::table('lots')
            ->join('items', 'lots.item_id', '=', 'items.id')
            ->select(
                'lots.id',
                'lots.item_id',
                'items.code',
                'items.name',
                'items.type',
                'lots.lot_number as lot',
                'lots.expiry_date',
                'lots.storage_location as location',
                'lots.status',
                'lots.quantity as qty',
                'lots.unit',
                'lots.supplier_name as supplier',
                'lots.source_document as sourceDocument'
            )
            ->orderByDesc('lots.created_at')
            ->orderByDesc('lots.id');

        if ($status && in_array($status, ['Quarantine', 'Approved', 'Rejected'], true)) {
            $query->where('lots.status', $status);
        }

        $today = Carbon::today();
        $lots = $query->get()->map(function ($lot) use ($today) {
            $fefo = '';
            $isExpired = false;
            if ($lot->expiry_date) {
                $expiry = Carbon::parse($lot->expiry_date)->startOfDay();
                $days = $today->diffInDays($expiry, false);
                if ($days <= 0) {
                    $fefo = 'EXPIRED';
                    $isExpired = true;
                } elseif ($days <= 90) {
                    $fefo = "{$days}d";
                }
            }

            return [
                'id' => $lot->id,
                'item_id' => $lot->item_id,
                'code' => $lot->code,
                'name' => $lot->name,
                'type' => $lot->type,
                'lot' => $lot->lot,
                'expiry' => $lot->expiry_date ? Carbon::parse($lot->expiry_date)->format('d M Y') : 'N/A',
                'raw_expiry' => $lot->expiry_date,
                'location' => $lot->location,
                'status' => $lot->status,
                'qty' => number_format((float)$lot->qty, 2),
                'raw_qty' => (float)$lot->qty,
                'unit' => $lot->unit,
                'supplier' => $lot->supplier,
                'sourceDocument' => $lot->sourceDocument,
                'fefo' => $fefo,
                'is_expired' => $isExpired,
            ];
        });

        return response()->json($lots);
    }

    public function getLotLedger($lotNumber)
    {
        $lot = DB::table('lots')->where('lot_number', $lotNumber)->first();
        if (!$lot) {
            return response()->json(['error' => 'Lot not found'], 404);
        }

        $ledger = DB::table('inventory_ledger')
            ->where('lot_id', $lot->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($entry) {
                return [
                    'date' => Carbon::parse($entry->created_at)->format('d M · H:i'),
                    'action' => ucwords(str_replace('_', ' ', $entry->transaction_type)),
                    'transaction_type' => $entry->transaction_type,
                    'quantity_change' => (float)$entry->quantity_change,
                    'running_balance' => (float)$entry->running_balance,
                    'detail' => $entry->notes,
                    'user' => $entry->user_name,
                    'document' => $entry->source_document,
                ];
            });

        return response()->json([
            'lot' => $lot->lot_number,
            'ledger' => $ledger,
        ]);
    }

    /**
     * Batch Pre-fetch Lot Stock & FEFO Map for a set of Item IDs (Zero N+1 helper)
     */
    private function fetchStockMapsForItems(array $itemIds, array $itemCodes = []): array
    {
        if (empty($itemIds)) {
            return ['approved' => [], 'quarantine' => [], 'bestLots' => [], 'reserved' => []];
        }

        $today = Carbon::today()->toDateString();

        // 1. Approved (non-expired) & Quarantine sums grouped by item_id
        $sums = DB::table('lots')
            ->whereIn('item_id', $itemIds)
            ->selectRaw("
                item_id,
                COALESCE(SUM(CASE WHEN status = 'Approved' AND (expiry_date IS NULL OR expiry_date >= ?) THEN quantity ELSE 0 END), 0) as approved_qty,
                COALESCE(SUM(CASE WHEN status = 'Quarantine' THEN quantity ELSE 0 END), 0) as quarantine_qty
            ", [$today])
            ->groupBy('item_id')
            ->get()
            ->keyBy('item_id');

        $approved = [];
        $quarantine = [];
        foreach ($sums as $itemId => $row) {
            $approved[$itemId] = (float)$row->approved_qty;
            $quarantine[$itemId] = (float)$row->quarantine_qty;
        }

        // 2. FEFO non-expired Approved lots ordered by expiry_date ASC (NULLs last)
        $fefoLots = DB::table('lots')
            ->whereIn('item_id', $itemIds)
            ->where('status', 'Approved')
            ->where('quantity', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', $today);
            })
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expiry_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $bestLots = [];
        foreach ($fefoLots as $lot) {
            if (!isset($bestLots[$lot->item_id])) {
                $bestLots[$lot->item_id] = $lot;
            }
        }

        // 3. Reserved unsigned weights across Scheduled/Running batches
        $reserved = [];
        if (!empty($itemCodes)) {
            $resRows = DB::table('batch_dispense_steps')
                ->join('production_batches', 'batch_dispense_steps.batch_id', '=', 'production_batches.id')
                ->whereIn('production_batches.status', ['Scheduled', 'Running'])
                ->whereIn('batch_dispense_steps.item_code', $itemCodes)
                ->where('batch_dispense_steps.is_signed', false)
                ->selectRaw('batch_dispense_steps.item_code, COALESCE(SUM(batch_dispense_steps.target_weight), 0) as reserved_qty')
                ->groupBy('batch_dispense_steps.item_code')
                ->get();

            foreach ($resRows as $r) {
                $reserved[$r->item_code] = (float)$r->reserved_qty;
            }
        }

        return [
            'approved' => $approved,
            'quarantine' => $quarantine,
            'bestLots' => $bestLots,
            'reserved' => $reserved,
        ];
    }

    /**
     * Formulation Studio (Zero N+1)
     */
    public function getFormulation($code = null)
    {
        if (!$code || $code === 'default') {
            $code = 'FRM-SC-0042';
        }

        $formulation = DB::table('formulations')->where('code', $code)->first()
            ?? DB::table('formulations')->orderBy('id')->first();

        if (!$formulation) {
            return response()->json(['error' => 'No formulations found'], 404);
        }

        $allFormulations = DB::table('formulations')
            ->select('id', 'code', 'product_name', 'category', 'version', 'status', 'target_batch_size', 'standard_units', 'unit_weight_grams', 'author_name')
            ->orderBy('code')
            ->get();

        $rawLines = DB::table('formulation_lines')
            ->join('items', 'formulation_lines.item_id', '=', 'items.id')
            ->where('formulation_id', $formulation->id)
            ->select(
                'formulation_lines.id as line_id',
                'formulation_lines.phase',
                'items.id as item_id',
                'items.code as item_code',
                'items.name as item_name',
                'items.inci_name as inci',
                'items.technical_name as tech',
                'items.cas_number',
                'items.allergens',
                'items.cost_per_unit',
                'items.unit',
                'formulation_lines.function',
                'formulation_lines.percentage',
                'formulation_lines.scale_qty',
                'formulation_lines.target_temp',
                'formulation_lines.notes'
            )
            ->orderBy('formulation_lines.phase')
            ->orderBy('formulation_lines.id')
            ->get();

        $itemIds = $rawLines->pluck('item_id')->unique()->all();
        $stockMaps = $this->fetchStockMapsForItems($itemIds);

        $lines = $rawLines->map(function ($line) use ($stockMaps) {
            $approvedStock = $stockMaps['approved'][$line->item_id] ?? 0.0;
            $quarantineStock = $stockMaps['quarantine'][$line->item_id] ?? 0.0;
            $bestLot = $stockMaps['bestLots'][$line->item_id] ?? null;

            $scaleQty = (float)$line->scale_qty;
            $costPerKg = (float)$line->cost_per_unit;
            $lineCost = round($scaleQty * $costPerKg, 2);

            $stockStatus = 'Sufficient';
            if ($approvedStock < $scaleQty) {
                $stockStatus = $approvedStock > 0 ? 'Low Stock' : 'Out of Stock';
            }

            return [
                'line_id' => $line->line_id,
                'phase' => $line->phase,
                'item_id' => $line->item_id,
                'item_code' => $line->item_code,
                'item_name' => $line->item_name,
                'inci' => $line->inci ?: $line->item_name,
                'tech' => $line->tech ?: $line->item_name,
                'cas_number' => $line->cas_number ?: 'N/A',
                'allergens' => $line->allergens ?: 'None',
                'function' => $line->function,
                'percentage' => (float)$line->percentage,
                'scale_qty' => $scaleQty,
                'target_temp' => $line->target_temp ?: ($line->phase === 'A' || $line->phase === 'B' ? '75°C' : '< 38°C'),
                'notes' => $line->notes ?: '',
                'cost_per_unit' => $costPerKg,
                'line_cost' => $lineCost,
                'unit' => $line->unit,
                'stock' => [
                    'approved' => round($approvedStock, 2),
                    'quarantine' => round($quarantineStock, 2),
                    'status' => $stockStatus,
                    'lot_number' => $bestLot ? $bestLot->lot_number : 'None Approved',
                    'location' => $bestLot ? $bestLot->storage_location : 'N/A',
                    'expiry' => $bestLot && $bestLot->expiry_date ? Carbon::parse($bestLot->expiry_date)->format('d M Y') : 'N/A',
                ],
            ];
        });

        $totalBatchCost = $lines->sum('line_cost');
        $totalPercentage = $lines->sum('percentage');
        $targetBatchSize = (float)$formulation->target_batch_size;
        $costPerKg = $targetBatchSize > 0 ? round($totalBatchCost / $targetBatchSize, 2) : 0;
        $unitCost50ml = round(($costPerKg * 0.05) + 0.65, 2);

        $rawInstructions = json_decode($formulation->method_instructions, true) ?? [];
        $instructions = array_values(array_map(function ($item) {
            if (is_array($item)) {
                $phase = $item['phase'] ?? '';
                $temp = $item['temp'] ?? '';
                $text = $item['text'] ?? '';
                $prefix = $phase !== '' ? "[{$phase}]" : '';
                $tempPart = $temp !== '' ? " ({$temp})" : '';
                return trim("{$prefix}{$tempPart} {$text}");
            }
            return (string)$item;
        }, is_array($rawInstructions) ? $rawInstructions : []));
        $approvals = DB::table('formulation_approvals')
            ->where('formulation_id', $formulation->id)
            ->get()
            ->map(fn($app) => [
                'role' => $app->role_title,
                'name' => $app->approver_name,
                'initials' => $app->initials,
                'signedAt' => Carbon::parse($app->signed_at)->format('d M · H:i'),
            ]);

        return response()->json([
            'id' => $formulation->id,
            'code' => $formulation->code,
            'productName' => $formulation->product_name,
            'category' => $formulation->category ?? 'Cosmetics',
            'version' => $formulation->version,
            'status' => $formulation->status,
            'targetBatchSize' => $targetBatchSize,
            'standardUnits' => $formulation->standard_units ? (int)$formulation->standard_units : null,
            'unitWeightGrams' => $formulation->unit_weight_grams ? (float)$formulation->unit_weight_grams : null,
            'author' => $formulation->author_name,
            'effectiveDate' => $formulation->effective_date ? Carbon::parse($formulation->effective_date)->format('d M Y') : 'N/A',
            'phSpec' => $formulation->ph_spec ?? '5.50 - 6.50',
            'viscositySpec' => $formulation->viscosity_spec ?? '18,000 - 24,000 cP',
            'densitySpec' => $formulation->density_spec ?? '0.98 - 1.02 g/ml',
            'qcSpecs' => !empty($formulation->qc_specs) ? (json_decode($formulation->qc_specs, true) ?? []) : [],
            'instructions' => $instructions,
            'lines' => $lines,
            'totalPercentage' => round($totalPercentage, 3),
            'totalBatchCost' => round($totalBatchCost, 2),
            'costPerKg' => $costPerKg,
            'unitCostEstimate' => $unitCost50ml,
            'approvals' => $approvals,
            'allFormulations' => $allFormulations,
        ]);
    }

    public function storeFormulation(Request $request)
    {
        $validated = $request->validate([
            'code' => 'nullable|string|max:64|unique:formulations,code',
            'product_name' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'version' => 'nullable|string|max:32',
            'target_batch_size' => 'required|numeric|min:0.1',
            'standard_units' => 'nullable|integer|min:1',
            'unit_weight_grams' => 'nullable|numeric|min:0.1',
            'ph_spec' => 'nullable|string|max:64',
            'viscosity_spec' => 'nullable|string|max:64',
            'density_spec' => 'nullable|string|max:64',
            'qc_specs' => 'nullable|array',
            'lines' => 'required|array|min:1',
            'lines.*.item_id' => 'required|exists:items,id',
            'lines.*.phase' => 'required|string|max:64',
            'lines.*.percentage' => 'required|numeric|min:0.001|max:100',
            'lines.*.function' => 'nullable|string|max:100',
            'lines.*.target_temp' => 'nullable|string|max:64',
            'lines.*.notes' => 'nullable|string|max:255',
        ]);

        $totalPct = collect($validated['lines'])->sum(fn($l) => (float)$l['percentage']);
        if (abs($totalPct - 100.0) > 0.05) {
            return response()->json([
                'error' => "Formula total percentage must equal 100.00% (currently " . round($totalPct, 3) . "%).",
                'error_ar' => "يجب أن يكون إجمالي نسب التركيبة 100% بالضبط (الحالي: " . round($totalPct, 3) . "%).",
            ], 422);
        }

        $code = !empty($validated['code']) ? trim($validated['code']) : ('FRM-SK-' . random_int(1000, 9999));
        while (DB::table('formulations')->where('code', $code)->exists()) {
            $code = 'FRM-SK-' . random_int(1000, 9999);
        }

        $user = $request->user();
        $author = $this->actorName($request);
        $isAutoApproved = $user && $user->hasAnyRole(['Admin', 'QA Manager']);
        $status = $isAutoApproved ? 'Approved' : 'Under Review';

        $rawInstructions = $request->input('instructions');
        if (is_string($rawInstructions) && trim($rawInstructions) !== '') {
            $instructions = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawInstructions))));
        } elseif (is_array($rawInstructions) && count($rawInstructions) > 0) {
            $instructions = array_values(array_filter(array_map('trim', $rawInstructions)));
        } else {
            $instructions = ['1. Follow phased compounding order under GMP hygiene protocol.'];
        }

        $targetBatchSize = (float)$validated['target_batch_size'];
        $standardUnits = !empty($validated['standard_units']) ? (int)$validated['standard_units'] : null;
        $unitWeightGrams = !empty($validated['unit_weight_grams'])
            ? (float)$validated['unit_weight_grams']
            : ($standardUnits ? round(($targetBatchSize * 1000) / $standardUnits, 2) : null);
        $qcSpecs = $validated['qc_specs'] ?? [];

        $formulationId = DB::transaction(function () use ($code, $validated, $status, $targetBatchSize, $standardUnits, $unitWeightGrams, $author, $instructions, $qcSpecs, $user, $isAutoApproved) {
            $fId = DB::table('formulations')->insertGetId([
                'code' => $code,
                'product_name' => trim($validated['product_name']),
                'category' => $validated['category'] ?? 'Skincare',
                'version' => $validated['version'] ?? 'v1.0',
                'status' => $status,
                'target_batch_size' => $targetBatchSize,
                'standard_units' => $standardUnits,
                'unit_weight_grams' => $unitWeightGrams,
                'author_name' => $author,
                'effective_date' => now()->toDateString(),
                'ph_spec' => $validated['ph_spec'] ?? '5.50 - 6.50',
                'viscosity_spec' => $validated['viscosity_spec'] ?? '18,000 - 24,000 cP',
                'density_spec' => $validated['density_spec'] ?? '0.98 - 1.02 g/ml',
                'method_instructions' => json_encode($instructions),
                'qc_specs' => count($qcSpecs) > 0 ? json_encode($qcSpecs) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $lineRows = [];
            foreach ($validated['lines'] as $line) {
                $pct = (float)$line['percentage'];
                $lineRows[] = [
                    'formulation_id' => $fId,
                    'phase' => trim($line['phase']),
                    'item_id' => $line['item_id'],
                    'percentage' => $pct,
                    'scale_qty' => round(($pct / 100.0) * $targetBatchSize, 3),
                    'function' => $line['function'] ?? 'Ingredient',
                    'target_temp' => !empty($line['target_temp']) ? $line['target_temp'] : null,
                    'notes' => $line['notes'] ?? '',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('formulation_lines')->insert($lineRows);

            $approvals = [[
                'formulation_id' => $fId,
                'role_title' => 'Formulator (R&D)',
                'approver_name' => $author,
                'initials' => $user?->initials ?? 'RD',
                'signed_at' => now(),
            ]];
            if ($isAutoApproved) {
                $approvals[] = [
                    'formulation_id' => $fId,
                    'role_title' => 'QA Head',
                    'approver_name' => $author,
                    'initials' => $user?->initials ?? 'QA',
                    'signed_at' => now(),
                ];
            }
            DB::table('formulation_approvals')->insert($approvals);

            return $fId;
        });

        AuditLogger::log($request, 'formulation.created', 'formulation', $code, "Created formulation {$validated['product_name']} ({$status})");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Formulation '{$validated['product_name']}' ({$code}) saved ({$status}).",
            'code' => $code,
            'status' => $status,
            'id' => $formulationId,
        ], 201);
    }

    public function updateFormulation(Request $request, $code)
    {
        $formulation = DB::table('formulations')->where('code', $code)->first();
        if (!$formulation) {
            return response()->json(['error' => 'Formulation not found'], 404);
        }

        $validated = $request->validate([
            'product_name' => 'sometimes|required|string|max:255',
            'category' => 'nullable|string|max:100',
            'target_batch_size' => 'sometimes|required|numeric|min:0.1',
            'standard_units' => 'nullable|integer|min:1',
            'unit_weight_grams' => 'nullable|numeric|min:0.1',
            'qc_specs' => 'nullable|array',
            'lines' => 'nullable|array|min:1',
            'lines.*.item_id' => 'required_with:lines|exists:items,id',
            'lines.*.phase' => 'required_with:lines|string|max:64',
            'lines.*.percentage' => 'required_with:lines|numeric|min:0.001|max:100',
            'lines.*.function' => 'nullable|string|max:100',
            'lines.*.target_temp' => 'nullable|string|max:64',
            'lines.*.notes' => 'nullable|string|max:255',
        ]);

        $lines = $validated['lines'] ?? [];
        if (count($lines) > 0) {
            $totalPct = collect($lines)->sum(fn($l) => (float)$l['percentage']);
            if (abs($totalPct - 100.0) > 0.05) {
                return response()->json([
                    'error' => "Formula total percentage must equal 100.00% (currently " . round($totalPct, 3) . "%).",
                    'error_ar' => "يجب أن يكون إجمالي نسب التركيبة 100% بالضبط (الحالي: " . round($totalPct, 3) . "%).",
                ], 422);
            }
        }

        $productName = $validated['product_name'] ?? $formulation->product_name;
        $category = $validated['category'] ?? ($formulation->category ?? 'Skincare');
        $targetBatchSize = (float)($validated['target_batch_size'] ?? $formulation->target_batch_size);
        $standardUnits = array_key_exists('standard_units', $validated)
            ? ($validated['standard_units'] ? (int)$validated['standard_units'] : null)
            : ($formulation->standard_units ? (int)$formulation->standard_units : null);
        $unitWeightGrams = array_key_exists('unit_weight_grams', $validated)
            ? ($validated['unit_weight_grams'] ? (float)$validated['unit_weight_grams'] : null)
            : ($standardUnits ? round(($targetBatchSize * 1000) / $standardUnits, 2) : ($formulation->unit_weight_grams ? (float)$formulation->unit_weight_grams : null));

        $rawInstructions = $request->input('instructions');
        if (is_array($rawInstructions)) {
            $instructions = array_values(array_filter(array_map('trim', $rawInstructions)));
        } elseif (is_string($rawInstructions) && trim($rawInstructions) !== '') {
            $instructions = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawInstructions))));
        } else {
            $rawInstructions = json_decode($formulation->method_instructions, true) ?? [];
        $instructions = array_values(array_map(function ($item) {
            if (is_array($item)) {
                $phase = $item['phase'] ?? '';
                $temp = $item['temp'] ?? '';
                $text = $item['text'] ?? '';
                $prefix = $phase !== '' ? "[{$phase}]" : '';
                $tempPart = $temp !== '' ? " ({$temp})" : '';
                return trim("{$prefix}{$tempPart} {$text}");
            }
            return (string)$item;
        }, is_array($rawInstructions) ? $rawInstructions : []));
        }

        $qcSpecs = $validated['qc_specs'] ?? [];

        DB::transaction(function () use ($formulation, $productName, $category, $targetBatchSize, $standardUnits, $unitWeightGrams, $instructions, $qcSpecs, $lines) {
            DB::table('formulations')->where('id', $formulation->id)->update([
                'product_name' => $productName,
                'category' => $category,
                'target_batch_size' => $targetBatchSize,
                'standard_units' => $standardUnits,
                'unit_weight_grams' => $unitWeightGrams,
                'method_instructions' => json_encode($instructions),
                'qc_specs' => json_encode(is_array($qcSpecs) ? $qcSpecs : []),
                'updated_at' => now(),
            ]);

            if (count($lines) > 0) {
                DB::table('formulation_lines')->where('formulation_id', $formulation->id)->delete();
                $rows = [];
                foreach ($lines as $line) {
                    $pct = (float)$line['percentage'];
                    $rows[] = [
                        'formulation_id' => $formulation->id,
                        'phase' => $line['phase'] ?? 'Phase 1',
                        'item_id' => $line['item_id'],
                        'percentage' => $pct,
                        'scale_qty' => round(($pct / 100.0) * $targetBatchSize, 3),
                        'function' => $line['function'] ?? 'Ingredient',
                        'target_temp' => !empty($line['target_temp']) ? $line['target_temp'] : null,
                        'notes' => $line['notes'] ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                DB::table('formulation_lines')->insert($rows);
            }

            if (count($qcSpecs) > 0) {
                $pendingSampleIds = DB::table('qc_samples')
                    ->join('production_batches', 'qc_samples.batch_number', '=', 'production_batches.batch_number')
                    ->where('production_batches.formulation_id', $formulation->id)
                    ->where('qc_samples.status', 'Pending QA release')
                    ->pluck('qc_samples.id')
                    ->all();

                if (!empty($pendingSampleIds)) {
                    DB::table('qc_test_results')->whereIn('qc_sample_id', $pendingSampleIds)->delete();
                    $testRows = [];
                    foreach ($pendingSampleIds as $sampleId) {
                        foreach ($qcSpecs as $sp) {
                            if (empty($sp['parameter_name'])) {
                                continue;
                            }
                            $testRows[] = [
                                'qc_sample_id' => $sampleId,
                                'parameter_name' => $sp['parameter_name'],
                                'min_spec' => $sp['min_spec'] ?? '',
                                'max_spec' => !empty($sp['max_spec']) ? $sp['max_spec'] : null,
                                'actual_result' => '',
                                'status' => 'Pass',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                    if (!empty($testRows)) {
                        DB::table('qc_test_results')->insert($testRows);
                    }
                }
            }
        });

        AuditLogger::log($request, 'formulation.updated', 'formulation', $code, "Updated formulation {$productName}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Formulation '{$productName}' ({$code}) updated successfully.",
            'code' => $code,
        ]);
    }

    public function addFormulationLine(Request $request, $code)
    {
        $formulation = DB::table('formulations')->where('code', $code)->first();
        if (!$formulation) {
            return response()->json(['error' => 'Formulation not found'], 404);
        }

        $validated = $request->validate([
            'item_id' => 'required|exists:items,id',
            'phase' => 'required|string|max:64',
            'percentage' => 'required|numeric|min:0.001|max:100',
            'function' => 'nullable|string|max:100',
            'target_temp' => 'nullable|string|max:64',
            'notes' => 'nullable|string|max:255',
        ]);

        $pct = (float)$validated['percentage'];
        $scaleQty = round(($pct / 100.0) * (float)$formulation->target_batch_size, 3);

        DB::table('formulation_lines')->insert([
            'formulation_id' => $formulation->id,
            'phase' => trim($validated['phase']),
            'item_id' => $validated['item_id'],
            'percentage' => $pct,
            'scale_qty' => $scaleQty,
            'function' => $validated['function'] ?? 'Ingredient',
            'target_temp' => $validated['target_temp'] ?? null,
            'notes' => $validated['notes'] ?? '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogger::log($request, 'formulation.line_added', 'formulation', $code, "Added ingredient to {$code} ({$pct}%)");

        return response()->json([
            'success' => true,
            'message' => "Ingredient added to {$code} successfully.",
        ]);
    }

    /**
     * QA Approval Gate for Formulations (Under Review / Draft -> Approved)
     */
    public function approveFormulation(Request $request, $code)
    {
        $formulation = DB::table('formulations')->where('code', $code)->first();
        if (!$formulation) {
            return response()->json(['error' => 'Formulation not found'], 404);
        }

        $totalPct = (float)DB::table('formulation_lines')->where('formulation_id', $formulation->id)->sum('percentage');
        if (abs($totalPct - 100.0) > 0.05) {
            return response()->json([
                'error' => "Cannot approve formulation {$code}: total composition is " . round($totalPct, 3) . "% (must be 100.00%).",
                'error_ar' => "لا يمكن اعتماد التركيبة {$code} لأن إجمالي النسب " . round($totalPct, 3) . "% وليس 100%.",
            ], 422);
        }

        $user = $request->user();
        $actor = $this->actorName($request);

        DB::transaction(function () use ($formulation, $user, $actor) {
            DB::table('formulations')->where('id', $formulation->id)->update([
                'status' => 'Approved',
                'effective_date' => now()->toDateString(),
                'updated_at' => now(),
            ]);

            DB::table('formulation_approvals')->insert([
                'formulation_id' => $formulation->id,
                'role_title' => 'QA Head',
                'approver_name' => $actor,
                'initials' => $user?->initials ?? 'QA',
                'signed_at' => now(),
            ]);
        });

        AuditLogger::log($request, 'formulation.approved', 'formulation', $code, "QA approved formulation {$code}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Formulation {$code} approved for manufacturing.",
        ]);
    }

    /**
     * Check Pre-Production Material Availability (Zero N+1)
     */
    private function computeFormulationAvailability($formulation, float $targetSize): array
    {
        $lines = DB::table('formulation_lines')
            ->join('items', 'formulation_lines.item_id', '=', 'items.id')
            ->where('formulation_id', $formulation->id)
            ->select('formulation_lines.*', 'items.code as item_code', 'items.name as item_name', 'items.unit as item_unit')
            ->orderBy('formulation_lines.phase')
            ->orderBy('formulation_lines.id')
            ->get();

        $itemIds = $lines->pluck('item_id')->unique()->all();
        $itemCodes = $lines->pluck('item_code')->unique()->all();
        $stockMaps = $this->fetchStockMapsForItems($itemIds, $itemCodes);

        $materials = [];
        $shortages = [];
        $stepNum = 1;

        $baseSize = (float)($formulation->target_batch_size ?: 100);
        $scaleFactor = $baseSize > 0 ? round($targetSize / $baseSize, 4) : 1.0;

        foreach ($lines as $line) {
            $baseQty = round(((float)$line->percentage / 100.0) * $baseSize, 3);
            $requiredQty = round(((float)$line->percentage / 100.0) * $targetSize, 3);
            $approvedQty = $stockMaps['approved'][$line->item_id] ?? 0.0;
            $quarantineQty = $stockMaps['quarantine'][$line->item_id] ?? 0.0;
            $reservedQty = $stockMaps['reserved'][$line->item_code] ?? 0.0;
            $bestLot = $stockMaps['bestLots'][$line->item_id] ?? null;

            $netAvailable = max(0, round($approvedQty - $reservedQty, 3));
            $shortage = max(0, round($requiredQty - $netAvailable, 3));

            $entry = [
                'step' => $stepNum++,
                'phase' => $line->phase,
                'item_id' => $line->item_id,
                'item_code' => $line->item_code,
                'item_name' => $line->item_name,
                'unit' => $line->item_unit ?? 'kg',
                'percentage' => (float)$line->percentage,
                'base_qty' => $baseQty,
                'required_qty' => $requiredQty,
                'approved_qty' => round($approvedQty, 3),
                'reserved_qty' => round($reservedQty, 3),
                'net_available' => $netAvailable,
                'quarantine_qty' => round($quarantineQty, 3),
                'shortage_qty' => $shortage,
                'is_available' => $shortage <= 0,
                'best_lot' => $bestLot ? $bestLot->lot_number : null,
            ];

            $materials[] = $entry;
            if ($shortage > 0) {
                $shortages[] = $entry;
            }
        }

        return [
            'can_produce' => count($shortages) === 0 && count($materials) > 0,
            'base_batch_size' => $baseSize,
            'standard_units' => $formulation->standard_units ? (int)$formulation->standard_units : null,
            'unit_weight_grams' => $formulation->unit_weight_grams ? (float)$formulation->unit_weight_grams : null,
            'scale_factor' => $scaleFactor,
            'target_size' => $targetSize,
            'materials' => $materials,
            'shortages' => $shortages,
        ];
    }

    public function checkFormulationAvailabilityApi(Request $request, $code)
    {
        $formulation = DB::table('formulations')->where('code', $code)->first();
        if (!$formulation) {
            return response()->json(['error' => 'Formulation not found'], 404);
        }

        $targetSize = (float)$request->query('target_size', $formulation->target_batch_size);
        if ($targetSize <= 0) {
            $targetSize = (float)$formulation->target_batch_size;
        }

        $result = $this->computeFormulationAvailability($formulation, $targetSize);
        $result['formulation_code'] = $formulation->code;
        $result['product_name'] = $formulation->product_name;
        $result['status'] = $formulation->status;

        return response()->json($result);
    }

    /**
     * Launch Production Batch from Approved Formulation (Locked + Shortage Gate + Zero N+1)
     */
    public function createBatchFromFormulation(Request $request, $code)
    {
        $validated = $request->validate([
            'target_size' => 'nullable|numeric|min:0.1',
            'target_units' => 'nullable|integer|min:1',
            'line_code' => 'nullable|string|max:16',
        ]);

        $formulation = DB::table('formulations')->where('code', $code)->first();
        if (!$formulation) {
            return response()->json(['error' => 'Formulation not found'], 404);
        }

        if ($formulation->status !== 'Approved') {
            return response()->json([
                'error' => "Formulation {$code} is '{$formulation->status}'. Only Approved formulations can launch production batches.",
                'error_ar' => "التركيبة {$code} حالتها '{$formulation->status}'. يجب اعتمادها من ضمان الجودة أولاً قبل التصنيع.",
            ], 422);
        }

        $targetSize = (float)($validated['target_size'] ?? $formulation->target_batch_size);
        $targetUnits = !empty($validated['target_units'])
            ? (int)$validated['target_units']
            : ($formulation->standard_units && (float)$formulation->target_batch_size > 0
                ? (int)round(((float)$formulation->standard_units / (float)$formulation->target_batch_size) * $targetSize)
                : null);
        $lineCode = $validated['line_code'] ?? 'L01';

        $res = DB::transaction(function () use ($formulation, $targetSize, $targetUnits, $lineCode) {
            $lines = DB::table('formulation_lines')
                ->join('items', 'formulation_lines.item_id', '=', 'items.id')
                ->where('formulation_id', $formulation->id)
                ->select('formulation_lines.*', 'items.code as item_code', 'items.name as item_name')
                ->orderBy('formulation_lines.phase')
                ->orderBy('formulation_lines.id')
                ->get();

            $itemIds = $lines->pluck('item_id')->unique()->all();
            if (!empty($itemIds)) {
                // Lock candidate lots to prevent concurrent double-allocation race conditions
                DB::table('lots')->whereIn('item_id', $itemIds)->lockForUpdate()->get();
            }

            $availability = $this->computeFormulationAvailability($formulation, $targetSize);
            if (!$availability['can_produce']) {
                $first = $availability['shortages'][0] ?? null;
                $firstDesc = $first
                    ? "Material #{$first['step']} ({$first['item_name']} - {$first['item_code']}): need {$first['required_qty']} {$first['unit']}, net available {$first['net_available']} {$first['unit']} (short {$first['shortage_qty']} {$first['unit']})"
                    : 'No formulation ingredients defined.';

                return [
                    'status' => 422,
                    'body' => [
                        'error' => "Production blocked due to raw material shortage. {$firstDesc}",
                        'shortage_count' => count($availability['shortages']),
                        'shortages' => $availability['shortages'],
                        'materials' => $availability['materials'],
                    ],
                ];
            }

            do {
                $batchNumber = 'B-' . date('y') . '-' . random_int(1000, 9999);
            } while (DB::table('production_batches')->where('batch_number', $batchNumber)->exists());

            $bId = DB::table('production_batches')->insertGetId([
                'batch_number' => $batchNumber,
                'formulation_id' => $formulation->id,
                'product_name' => $formulation->product_name,
                'target_size' => $targetSize,
                'target_units' => $targetUnits,
                'line_code' => $lineCode,
                'start_time' => date('H:i'),
                'end_time' => date('H:i', strtotime('+8 hours')),
                'progress' => 0,
                'status' => 'Scheduled',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $bestLotByItem = collect($availability['materials'])->pluck('best_lot', 'item_id');
            $stepRows = [];
            $stepNumber = 1;
            foreach ($lines as $line) {
                $stepRows[] = [
                    'batch_id' => $bId,
                    'step_number' => $stepNumber++,
                    'phase' => $line->phase,
                    'material_name' => $line->item_name,
                    'item_code' => $line->item_code,
                    'scanned_lot_number' => $bestLotByItem->get($line->item_id),
                    'target_weight' => round(((float)$line->percentage / 100.0) * $targetSize, 3),
                    'actual_weight' => null,
                    'tolerance_percent' => 0.50,
                    'scale_id' => 'WS-02',
                    'operator_name' => null,
                    'is_signed' => false,
                    'signed_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('batch_dispense_steps')->insert($stepRows);

            return [
                'status' => 201,
                'body' => [
                    'success' => true,
                    'message' => "Production Batch {$batchNumber} launched with {$lines->count()} electronic dispensing steps.",
                    'batch_number' => $batchNumber,
                    'batch_id' => $bId,
                ],
            ];
        });

        if ($res['status'] === 201) {
            AuditLogger::log($request, 'batch.launched', 'production_batch', $res['body']['batch_number'], "Launched batch {$res['body']['batch_number']} ({$formulation->product_name}, {$targetSize} kg)");
            AuditLogger::clearDashboardCache();
        }

        return response()->json($res['body'], $res['status']);
    }

    /**
     * Shopfloor Dispensing Station (Zero N+1)
     */
    public function getDispensing($batchNumber = null)
    {
        if (!$batchNumber || $batchNumber === 'default') {
            $batch = DB::table('production_batches')
                ->where('progress', '<', 100)
                ->whereExists(function ($q) {
                    $q->select(DB::raw(1))->from('batch_dispense_steps')->whereColumn('batch_dispense_steps.batch_id', 'production_batches.id');
                })
                ->orderByDesc('id')
                ->first()
                ?? DB::table('production_batches')->orderByDesc('id')->first();
        } else {
            $batch = DB::table('production_batches')->where('batch_number', $batchNumber)->first();
        }

        if (!$batch) {
            return response()->json(['error' => 'Batch not found'], 404);
        }

        $steps = DB::table('batch_dispense_steps')
            ->where('batch_id', $batch->id)
            ->orderBy('step_number')
            ->get();

        $allBatches = DB::table('production_batches')
            ->where('progress', '<', 100)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('batch_dispense_steps')
                    ->whereColumn('batch_dispense_steps.batch_id', 'production_batches.id');
            })
            ->select('batch_number', 'product_name', 'status', 'line_code', 'progress', 'target_size', 'target_units')
            ->orderByDesc('id')
            ->get();

        // Single aggregate query for all saved formulations so operators can launch & scale any product right from Stage 4 (Zero N+1!)
        $savedFormulations = DB::table('formulations')
            ->leftJoin('formulation_lines', 'formulations.id', '=', 'formulation_lines.formulation_id')
            ->select(
                'formulations.id',
                'formulations.code',
                'formulations.product_name',
                'formulations.category',
                'formulations.version',
                'formulations.status',
                'formulations.target_batch_size',
                'formulations.standard_units',
                'formulations.unit_weight_grams',
                DB::raw('COUNT(formulation_lines.id) as lines_count')
            )
            ->groupBy(
                'formulations.id',
                'formulations.code',
                'formulations.product_name',
                'formulations.category',
                'formulations.version',
                'formulations.status',
                'formulations.target_batch_size',
                'formulations.standard_units',
                'formulations.unit_weight_grams'
            )
            ->orderBy('formulations.product_name')
            ->get();

        // Single aggregate query for all finished goods stock by item name (Zero N+1!)
        $stockByProduct = DB::table('lots')
            ->join('items', 'lots.item_id', '=', 'items.id')
            ->where('items.type', 'finished_good')
            ->where('lots.status', 'Approved')
            ->selectRaw('items.name as product_name, COALESCE(SUM(lots.quantity), 0) as qty')
            ->groupBy('items.name')
            ->pluck('qty', 'product_name');

        $totalFinishedStock = (float)$stockByProduct->sum();
        $todayStr = now()->toDateString();

        $completedBatches = DB::table('production_batches')
            ->where('progress', '>=', 100)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('batch_dispense_steps')
                    ->whereColumn('batch_dispense_steps.batch_id', 'production_batches.id');
            })
            ->orderByDesc('updated_at')
            ->get()
            ->map(function ($b) use ($todayStr, $stockByProduct) {
                $dateVal = $b->updated_at
                    ? Carbon::parse($b->updated_at)->toDateString()
                    : ($b->created_at ? Carbon::parse($b->created_at)->toDateString() : $todayStr);
                return [
                    'batch_number' => $b->batch_number,
                    'product_name' => $b->product_name,
                    'line_code' => $b->line_code,
                    'status' => $b->status,
                    'progress' => $b->progress,
                    'added_qty' => (float)($b->target_size ?? 0),
                    'product_stock_qty' => round((float)($stockByProduct->get($b->product_name) ?? 0), 2),
                    'date' => $dateVal,
                    'is_today' => $dateVal === $todayStr,
                ];
            });

        return response()->json([
            'batch' => [
                'id' => $batch->id,
                'batchNumber' => $batch->batch_number,
                'productName' => $batch->product_name,
                'targetSize' => number_format((float)($batch->target_size ?? 1000), 2) . ' kg',
                'targetUnits' => $batch->target_units ? (int)$batch->target_units : null,
                'line' => $batch->line_code,
                'status' => $batch->status,
                'progress' => $batch->progress,
                'station' => 'WS-02',
                'scaleModel' => 'METTLER TOLEDO ICS685',
                'scaleStatus' => 'Calibrated & Connected',
            ],
            'steps' => $steps,
            'allBatches' => $allBatches,
            'savedFormulations' => $savedFormulations,
            'completedBatches' => $completedBatches,
            'totalFinishedStock' => round($totalFinishedStock, 2),
        ]);
    }

    /**
     * Confirm & Electronically Sign Dispense Step (Locked + Idempotent + Tolerance + Expiry + Ledger)
     */
    public function signDispenseStep(Request $request)
    {
        $validated = $request->validate([
            'stepId' => 'required|integer|exists:batch_dispense_steps,id',
            'actualWeight' => 'nullable|numeric|min:0.001',
            'scannedLotNumber' => 'nullable|string|max:64',
            'isManual' => 'nullable|boolean',
            'manualReason' => 'nullable|string|max:255',
            'tareWeight' => 'nullable|numeric|min:0',
        ]);

        $user = $request->user();
        $operator = $this->actorName($request, 'Shopfloor Operator');
        $isManual = (bool)($validated['isManual'] ?? false);
        $manualReason = trim((string)($validated['manualReason'] ?? ''));
        $tareWeight = (float)($validated['tareWeight'] ?? 0.0);

        $res = DB::transaction(function () use ($validated, $user, $operator, $isManual, $manualReason, $tareWeight) {
            $step = DB::table('batch_dispense_steps')->where('id', $validated['stepId'])->lockForUpdate()->first();
            if (!$step) {
                return ['status' => 404, 'body' => ['error' => 'Dispense step not found']];
            }

            if ($step->is_signed) {
                return [
                    'status' => 409,
                    'body' => [
                        'error' => "Dispense Step #{$step->step_number} ({$step->material_name}) is already signed and locked.",
                        'error_ar' => "تم توقيع وخصم الخطوة #{$step->step_number} بالفعل.",
                    ],
                ];
            }

            $deduct = round((float)($validated['actualWeight'] ?? $step->target_weight), 3);
            $target = (float)$step->target_weight;
            $tolPct = (float)($step->tolerance_percent ?? 0.50);
            $diffPct = $target > 0 ? (abs($deduct - $target) / $target) * 100.0 : 0.0;

            if ($diffPct > $tolPct && !$isManual) {
                return [
                    'status' => 422,
                    'body' => [
                        'error' => "Weight {$deduct} kg deviates by " . round($diffPct, 2) . "% (allowed ±{$tolPct}%). Enable Manual Override with deviation reason if authorized.",
                        'error_ar' => "الوزن {$deduct} كجم خارج نطاق التسامح (±{$tolPct}%). فعّل التجاوز اليدوي مع ذكر السبب أو أعد الوزن.",
                    ],
                ];
            }
            if ($isManual && $manualReason === '') {
                return [
                    'status' => 422,
                    'body' => [
                        'error' => 'A deviation reason is mandatory for manual weight overrides under 21 CFR Part 11.',
                        'error_ar' => 'يجب كتابة سبب التعديل اليدوي للالتزام بمعايير الجودة.',
                    ],
                ];
            }

            $lotNumber = !empty($validated['scannedLotNumber'])
                ? trim($validated['scannedLotNumber'])
                : $step->scanned_lot_number;

            $lot = null;
            if ($lotNumber) {
                $lot = DB::table('lots')
                    ->join('items', 'lots.item_id', '=', 'items.id')
                    ->where('lots.lot_number', $lotNumber)
                    ->select('lots.*', 'items.code as item_code')
                    ->lockForUpdate()
                    ->first();

                if (!$lot) {
                    return ['status' => 422, 'body' => ['error' => "Scanned lot {$lotNumber} not found."]];
                }
                if ($lot->item_code !== $step->item_code) {
                    return [
                        'status' => 422,
                        'body' => [
                            'error' => "Wrong material scanned! Lot {$lotNumber} belongs to {$lot->item_code}, expected {$step->item_code}.",
                            'error_ar' => "خطأ في الخامة! اللوت {$lotNumber} لا يطابق كود المادة المطلوبة ({$step->item_code}).",
                        ],
                    ];
                }
                if ($lot->status !== 'Approved') {
                    return [
                        'status' => 422,
                        'body' => [
                            'error' => "Lot {$lot->lot_number} is {$lot->status}, not Approved. Cannot dispense.",
                            'error_ar' => "اللوت {$lot->lot_number} حالته {$lot->status} وغير معتمد للصرف.",
                        ],
                    ];
                }
                if ($lot->expiry_date && $lot->expiry_date < Carbon::today()->toDateString()) {
                    return [
                        'status' => 422,
                        'body' => [
                            'error' => "Lot {$lot->lot_number} expired on {$lot->expiry_date} and is blocked from dispensing.",
                            'error_ar' => "اللوت {$lot->lot_number} منتهي الصلاحية ({$lot->expiry_date}) وممنوع صرفه.",
                        ],
                    ];
                }
                if ((float)$lot->quantity + 0.001 < $deduct) {
                    return [
                        'status' => 422,
                        'body' => [
                            'error' => "Insufficient stock in lot {$lot->lot_number}: need {$deduct} kg, available {$lot->quantity} kg.",
                            'error_ar' => "رصيد اللوت {$lot->lot_number} لا يكفي: المطلوب {$deduct} كجم والمتاح {$lot->quantity} كجم.",
                        ],
                    ];
                }
            }

            $batch = DB::table('production_batches')->where('id', $step->batch_id)->lockForUpdate()->first();

            DB::table('batch_dispense_steps')->where('id', $step->id)->update([
                'scanned_lot_number' => $lotNumber,
                'actual_weight' => $deduct,
                'operator_id' => $user?->id,
                'operator_name' => $operator,
                'is_signed' => true,
                'is_manual_override' => $isManual,
                'manual_reason' => $isManual ? $manualReason : null,
                'tare_weight' => $tareWeight,
                'signed_at' => now(),
                'updated_at' => now(),
            ]);

            if ($lot) {
                $newQty = max(0, round((float)$lot->quantity - $deduct, 3));
                DB::table('lots')->where('id', $lot->id)->update([
                    'quantity' => $newQty,
                    'updated_at' => now(),
                ]);

                $logNote = "Dispensed for batch " . ($batch->batch_number ?? $step->batch_id) . " on scale {$step->scale_id}";
                if ($isManual) {
                    $logNote .= " [MANUAL OVERRIDE: {$manualReason}]";
                }
                if ($tareWeight > 0) {
                    $logNote .= " (Tare: {$tareWeight} kg)";
                }

                DB::table('inventory_ledger')->insert([
                    'lot_id' => $lot->id,
                    'transaction_type' => 'dispensing_consume',
                    'quantity_change' => -$deduct,
                    'running_balance' => $newQty,
                    'source_document' => ($batch->batch_number ?? 'BATCH') . '-S' . $step->step_number,
                    'user_name' => $operator,
                    'notes' => $logNote,
                    'created_at' => now(),
                ]);
            }

            $totalSteps = DB::table('batch_dispense_steps')->where('batch_id', $step->batch_id)->count();
            $signedSteps = DB::table('batch_dispense_steps')->where('batch_id', $step->batch_id)->where('is_signed', true)->count();
            $progress = $totalSteps > 0 ? (int)round(($signedSteps / $totalSteps) * 100) : 0;

            DB::table('production_batches')->where('id', $step->batch_id)->update([
                'progress' => $progress,
                'status' => $progress >= 100 ? 'Completed' : 'Running',
                'updated_at' => now(),
            ]);

            $qcSampleNumber = null;
            if ($progress >= 100 && $batch && !DB::table('qc_samples')->where('batch_number', $batch->batch_number)->exists()) {
                do {
                    $qcSampleNumber = 'QC-S-' . random_int(100000, 999999);
                } while (DB::table('qc_samples')->where('sample_number', $qcSampleNumber)->exists());

                $sampleId = DB::table('qc_samples')->insertGetId([
                    'sample_number' => $qcSampleNumber,
                    'batch_number' => $batch->batch_number,
                    'product_name' => $batch->product_name,
                    'status' => 'Pending QA release',
                    'analyst_name' => 'Awaiting QC Analyst',
                    'coa_filename' => "COA-{$qcSampleNumber}.pdf",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $formula = $batch->formulation_id ? DB::table('formulations')->where('id', $batch->formulation_id)->first() : null;
                $customSpecs = ($formula && !empty($formula->qc_specs)) ? json_decode($formula->qc_specs, true) : [];
                $qcRows = [];
                if (is_array($customSpecs) && count($customSpecs) > 0) {
                    foreach ($customSpecs as $sp) {
                        if (empty($sp['parameter_name'])) {
                            continue;
                        }
                        $qcRows[] = [
                            'qc_sample_id' => $sampleId,
                            'parameter_name' => $sp['parameter_name'],
                            'min_spec' => $sp['min_spec'] ?? '',
                            'max_spec' => !empty($sp['max_spec']) ? $sp['max_spec'] : null,
                            'actual_result' => '',
                            'status' => 'Pass',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
                if (count($qcRows) === 0) {
                    $qcRows[] = ['qc_sample_id' => $sampleId, 'parameter_name' => 'Appearance & Homogeneity', 'min_spec' => 'Conforms to standard', 'max_spec' => null, 'actual_result' => 'Conforms', 'status' => 'Pass', 'created_at' => now(), 'updated_at' => now()];
                    if ($formula && !empty($formula->ph_spec)) {
                        $qcRows[] = ['qc_sample_id' => $sampleId, 'parameter_name' => 'pH @ 25°C', 'min_spec' => $formula->ph_spec, 'max_spec' => null, 'actual_result' => '', 'status' => 'Pass', 'created_at' => now(), 'updated_at' => now()];
                    }
                    if ($formula && !empty($formula->viscosity_spec)) {
                        $qcRows[] = ['qc_sample_id' => $sampleId, 'parameter_name' => 'Viscosity @ 25°C', 'min_spec' => $formula->viscosity_spec, 'max_spec' => null, 'actual_result' => '', 'status' => 'Pass', 'created_at' => now(), 'updated_at' => now()];
                    }
                    if ($formula && !empty($formula->density_spec)) {
                        $qcRows[] = ['qc_sample_id' => $sampleId, 'parameter_name' => 'Density @ 20°C', 'min_spec' => $formula->density_spec, 'max_spec' => null, 'actual_result' => '', 'status' => 'Pass', 'created_at' => now(), 'updated_at' => now()];
                    }
                }
                DB::table('qc_test_results')->insert($qcRows);
            }

            return [
                'status' => 200,
                'batchNumber' => $batch?->batch_number ?? (string)$step->batch_id,
                'step' => $step,
                'deduct' => $deduct,
                'body' => [
                    'success' => true,
                    'message' => "Dispense Step #{$step->step_number} ({$step->material_name}) signed.",
                    'isManual' => $isManual,
                    'batchProgress' => $progress,
                    'qcSampleCreated' => $qcSampleNumber,
                    'signedAt' => now()->format('d M Y · H:i:s'),
                ],
            ];
        });

        if ($res['status'] === 200) {
            AuditLogger::log(
                $request,
                'dispensing.signed',
                'production_batch',
                $res['batchNumber'],
                "Signed step #{$res['step']->step_number} ({$res['step']->material_name}: {$res['deduct']} kg)"
            );
            AuditLogger::clearDashboardCache();
        }

        return response()->json($res['body'], $res['status']);
    }

    /**
     * QC Laboratory Testing & Specs (Pure Read - Zero Mutations on GET)
     */
    public function getQualityReview($sampleNumber = 'default')
    {
        if (!$sampleNumber || $sampleNumber === 'default') {
            $sample = DB::table('qc_samples')->where('status', 'Pending QA release')->orderByDesc('id')->first()
                ?? DB::table('qc_samples')->orderByDesc('id')->first();
        } else {
            $sample = DB::table('qc_samples')->where('sample_number', $sampleNumber)->first()
                ?? DB::table('qc_samples')->where('batch_number', $sampleNumber)->first()
                ?? DB::table('qc_samples')->orderByDesc('id')->first();
        }

        if (!$sample) {
            return response()->json(['error' => 'No QC samples found'], 404);
        }

        $tests = DB::table('qc_test_results')->where('qc_sample_id', $sample->id)->get();
        $allSamples = DB::table('qc_samples')
            ->leftJoin('production_batches', 'qc_samples.batch_number', '=', 'production_batches.batch_number')
            ->select(
                'qc_samples.sample_number',
                'qc_samples.batch_number',
                'qc_samples.product_name',
                'qc_samples.status',
                'qc_samples.created_at',
                'production_batches.target_size'
            )
            ->orderByDesc('qc_samples.id')
            ->get();

        $passCount = $tests->where('status', 'Pass')->count();
        $failCount = $tests->where('status', 'Fail')->count();
        $totalTests = $tests->count();
        $conformanceRate = $totalTests > 0 ? round(($passCount / $totalTests) * 100, 1) : 100;

        return response()->json([
            'sample' => [
                'id' => $sample->id,
                'sampleNumber' => $sample->sample_number,
                'batchNumber' => $sample->batch_number,
                'productName' => $sample->product_name,
                'status' => $sample->status,
                'analyst' => $sample->analyst_name,
                'coaFilename' => $sample->coa_filename,
                'testDate' => $sample->created_at ? Carbon::parse($sample->created_at)->format('d M Y') : now()->format('d M Y'),
            ],
            'tests' => $tests,
            'stats' => [
                'total' => $totalTests,
                'passed' => $passCount,
                'failed' => $failCount,
                'conformanceRate' => $conformanceRate,
            ],
            'allSamples' => $allSamples,
        ]);
    }

    public function updateTestResult(Request $request)
    {
        $validated = $request->validate([
            'testId' => 'required|integer|exists:qc_test_results,id',
            'actualResult' => 'nullable|string|max:255',
            'status' => 'required|in:Pass,Fail',
        ]);

        $test = DB::table('qc_test_results')->where('id', $validated['testId'])->first();
        $sample = DB::table('qc_samples')->where('id', $test->qc_sample_id)->first();
        if ($sample && $sample->status !== 'Pending QA release') {
            return response()->json([
                'error' => "Sample {$sample->sample_number} is locked ({$sample->status}). Cannot modify test results after QA disposition.",
                'error_ar' => "العينة {$sample->sample_number} مقفولة بعد قرار ضمان الجودة ولا يمكن تعديل نتائجها.",
            ], 422);
        }

        $actor = $this->actorName($request);
        DB::transaction(function () use ($test, $sample, $validated, $actor) {
            DB::table('qc_test_results')->where('id', $test->id)->update([
                'actual_result' => $validated['actualResult'] ?? '',
                'status' => $validated['status'],
                'updated_at' => now(),
            ]);
            if ($sample) {
                DB::table('qc_samples')->where('id', $sample->id)->update([
                    'analyst_name' => $actor,
                    'updated_at' => now(),
                ]);
            }
        });

        AuditLogger::log($request, 'qc.test_updated', 'qc_sample', $sample->sample_number ?? (string)$test->qc_sample_id, "Updated QC test '{$test->parameter_name}' to {$validated['status']}");

        return response()->json([
            'success' => true,
            'message' => "Test '{$test->parameter_name}' updated ({$validated['status']})",
        ]);
    }

    public function rejectBatch(Request $request)
    {
        $validated = $request->validate([
            'batchNumber' => 'required|string|max:64',
            'disposition' => 'nullable|in:Rejected,Conditional Hold',
            'reason' => 'nullable|string|max:500',
        ]);

        $batchNumber = trim($validated['batchNumber']);
        $disposition = $validated['disposition'] ?? 'Rejected';
        $reason = trim((string)($validated['reason'] ?? 'Out-of-Specification (OOS) laboratory parameter'));
        $user = $request->user();
        $qaManager = $this->actorName($request, 'QA Manager');

        $batch = DB::table('production_batches')->where('batch_number', $batchNumber)->first();
        if (!$batch) {
            return response()->json(['error' => "Batch {$batchNumber} not found"], 404);
        }

        DB::transaction(function () use ($batchNumber, $disposition, $reason, $qaManager, $user) {
            DB::table('qa_releases')->insert([
                'batch_number' => $batchNumber,
                'user_id' => $user?->id,
                'disposition' => $disposition,
                'qa_manager_name' => $qaManager,
                'approval_reason' => $reason,
                'signature_statement' => "Batch {$batchNumber} disposition set to {$disposition}: {$reason}",
                'released_at' => now(),
            ]);

            DB::table('qc_samples')->where('batch_number', $batchNumber)->update([
                'status' => $disposition === 'Rejected' ? 'Rejected' : 'Pending QA release',
                'updated_at' => now(),
            ]);

            DB::table('production_batches')->where('batch_number', $batchNumber)->update([
                'status' => 'QC Hold',
                'updated_at' => now(),
            ]);
        });

        AuditLogger::log($request, 'qa.batch_rejected', 'production_batch', $batchNumber, "QA set batch {$batchNumber} to {$disposition}: {$reason}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Batch {$batchNumber} disposition set to {$disposition} by {$qaManager}",
        ]);
    }

    /**
     * QA 21 CFR Part 11 Electronic Signature Batch Release
     * Enforces: Completed batch, Zero failed QC tests, Segregation of Duties, Optional password re-auth, Traceability sync
     */
    public function releaseBatch(Request $request)
    {
        $validated = $request->validate([
            'batchNumber' => 'required|string|max:64',
            'reason' => 'nullable|string|max:500',
            'password' => 'nullable|string',
            'output_qty' => 'nullable|numeric|min:0.01',
            'output_unit' => 'nullable|string|max:32',
        ]);

        $user = $request->user();
        if (!empty($validated['password']) && $user && !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'error' => 'Electronic signature re-authentication failed: invalid password.',
                'error_ar' => 'فشل التحقق من التوقيع الإلكتروني (21 CFR Part 11): كلمة المرور غير صحيحة.',
            ], 403);
        }

        $batchNumber = trim($validated['batchNumber']);
        $reason = trim((string)($validated['reason'] ?? 'Authorized for Commercial Distribution under ISO 22716'));
        $qaManager = $this->actorName($request, 'QA Manager');

        $res = DB::transaction(function () use ($validated, $batchNumber, $reason, $qaManager, $user) {
            $batch = DB::table('production_batches')->where('batch_number', $batchNumber)->lockForUpdate()->first();
            if (!$batch) {
                return ['status' => 404, 'body' => ['error' => "Batch {$batchNumber} not found"]];
            }
            if ($batch->status === 'Released') {
                return [
                    'status' => 409,
                    'body' => [
                        'error' => "Batch {$batchNumber} has already been released.",
                        'error_ar' => "تم الإفراج عن التشغيلة {$batchNumber} مسبقاً.",
                    ],
                ];
            }
            if ((int)$batch->progress < 100) {
                return [
                    'status' => 422,
                    'body' => [
                        'error' => "Cannot release batch {$batchNumber}: dispensing progress is {$batch->progress}% (must be 100%).",
                        'error_ar' => "لا يمكن الإفراج عن التشغيلة {$batchNumber} قبل اكتمال الصرف والوزن 100%.",
                    ],
                ];
            }

            // Segregation of Duties: Dispenser cannot release the same batch (unless Admin)
            if ($user && $user->role !== 'Admin') {
                $dispensedBySameUser = DB::table('batch_dispense_steps')
                    ->where('batch_id', $batch->id)
                    ->where(function ($q) use ($user) {
                        $q->where('operator_id', $user->id)->orWhere('operator_name', $user->name);
                    })
                    ->exists();
                if ($dispensedBySameUser) {
                    return [
                        'status' => 403,
                        'body' => [
                            'error' => '21 CFR Part 11 Segregation of Duties: You dispensed steps in this batch and cannot perform final QA release.',
                            'error_ar' => 'فصل المهام (GMP): لا يمكن لنفس الشخص الذي قام بالوزن والتصنيع أن يوقع على الإفراج النهائي للجودة.',
                        ],
                    ];
                }
            }

            // Block release if any QC test result failed
            $sample = DB::table('qc_samples')->where('batch_number', $batchNumber)->lockForUpdate()->first();
            if ($sample) {
                $failedTests = DB::table('qc_test_results')
                    ->where('qc_sample_id', $sample->id)
                    ->where('status', 'Fail')
                    ->count();
                if ($failedTests > 0) {
                    return [
                        'status' => 422,
                        'body' => [
                            'error' => "Release blocked: {$failedTests} laboratory QC test(s) are marked as Fail.",
                            'error_ar' => "ممنوع الإفراج: يوجد {$failedTests} اختبار جودة غير مطابق (Fail).",
                        ],
                    ];
                }
            }

            DB::table('qa_releases')->insert([
                'batch_number' => $batchNumber,
                'user_id' => $user?->id,
                'disposition' => 'Released',
                'qa_manager_name' => $qaManager,
                'approval_reason' => $reason,
                'signature_statement' => 'I certify under 21 CFR Part 11 and ISO 22716 that all analytical tests conform to specification.',
                'released_at' => now(),
            ]);

            DB::table('qc_samples')->where('batch_number', $batchNumber)->update([
                'status' => 'Approved',
                'updated_at' => now(),
            ]);

            DB::table('production_batches')->where('id', $batch->id)->update([
                'status' => 'Released',
                'progress' => 100,
                'updated_at' => now(),
            ]);

            $fgLotNumber = null;
            if (!DB::table('lots')->where('source_document', $batchNumber)->exists()) {
                $fgItem = DB::table('items')
                    ->where('type', 'finished_good')
                    ->where('name', $batch->product_name)
                    ->first();

                $reqQty = $validated['output_qty'] ?? null;
                $reqUnit = $validated['output_unit'] ?? null;
                $fgUnit = !empty($reqUnit) ? trim($reqUnit) : ($fgItem->unit ?? 'kg');
                $fgQty = ($reqQty !== null && (float)$reqQty > 0) ? (float)$reqQty : (float)($batch->target_size ?? 1000);

                if (!$fgItem) {
                    $fgCode = 'FG-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $batch->product_name), 0, 5)) . '-' . random_int(10, 99);
                    $fgItemId = DB::table('items')->insertGetId([
                        'code' => $fgCode,
                        'name' => $batch->product_name,
                        'type' => 'finished_good',
                        'unit' => $fgUnit,
                        'cost_per_unit' => 45.00,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    $fgItemId = $fgItem->id;
                    if (!empty($reqUnit) && $fgItem->unit !== $fgUnit) {
                        DB::table('items')->where('id', $fgItemId)->update(['unit' => $fgUnit, 'updated_at' => now()]);
                    }
                }

                $fgLotNumber = 'FG-' . ltrim($batchNumber, 'B-');
                while (DB::table('lots')->where('lot_number', $fgLotNumber)->exists()) {
                    $fgLotNumber = 'FG-' . ltrim($batchNumber, 'B-') . '-' . random_int(10, 99);
                }

                $fgLotId = DB::table('lots')->insertGetId([
                    'lot_number' => $fgLotNumber,
                    'item_id' => $fgItemId,
                    'status' => 'Approved',
                    'quantity' => $fgQty,
                    'unit' => $fgUnit,
                    'storage_location' => 'WH-FG-D01',
                    'expiry_date' => Carbon::now()->addYears(2)->toDateString(),
                    'supplier_name' => 'Beauty Italy Factory (In-House)',
                    'source_document' => $batchNumber,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('inventory_ledger')->insert([
                    'lot_id' => $fgLotId,
                    'transaction_type' => 'finished_output',
                    'quantity_change' => $fgQty,
                    'running_balance' => $fgQty,
                    'source_document' => $batchNumber,
                    'user_name' => $qaManager,
                    'notes' => "QA Released finished goods batch {$batchNumber} added to WH-FG-D01",
                    'created_at' => now(),
                ]);

                // Automatically create live Traceability Genealogy link for this batch
                $steps = DB::table('batch_dispense_steps')->where('batch_id', $batch->id)->orderBy('step_number')->get();
                $lotNums = $steps->pluck('scanned_lot_number')->filter()->unique()->all();
                $rawLotsMap = $lotNums
                    ? DB::table('lots')->whereIn('lot_number', $lotNums)->get()->keyBy('lot_number')
                    : collect();

                $rawMaterialsJson = [];
                $suppliers = [];
                $pos = [];
                foreach ($steps as $st) {
                    $rl = $st->scanned_lot_number ? $rawLotsMap->get($st->scanned_lot_number) : null;
                    $sup = $rl->supplier_name ?? 'In-House';
                    $po = $rl->source_document ?? '-';
                    if ($sup && !in_array($sup, $suppliers, true)) {
                        $suppliers[] = $sup;
                    }
                    if ($po && $po !== '-' && !in_array($po, $pos, true)) {
                        $pos[] = $po;
                    }
                    $rawMaterialsJson[] = [
                        'lot' => $st->scanned_lot_number ?: '-',
                        'name' => $st->material_name,
                        'qty' => ($st->actual_weight ?? $st->target_weight) . ' kg',
                        'status' => 'Dispensed',
                        'bin' => $rl->storage_location ?? 'WH-A',
                        'supplier' => $sup,
                        'po' => $po,
                    ];
                }

                DB::table('traceability_records')->updateOrInsert(
                    ['finished_lot' => $fgLotNumber],
                    [
                        'supplier_po' => count($pos) ? implode(', ', $pos) : $batchNumber,
                        'supplier_name' => count($suppliers) ? implode(' · ', $suppliers) : 'Beauty Italy Approved Vendors',
                        'raw_materials' => json_encode($rawMaterialsJson),
                        'production_order' => $batchNumber,
                        'bulk_batch' => 'BULK-' . ltrim($batchNumber, 'B-'),
                        'customer_deliveries' => json_encode([]),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            return [
                'status' => 200,
                'body' => [
                    'success' => true,
                    'message' => "Batch {$batchNumber} officially RELEASED for distribution by {$qaManager}",
                    'finishedGoodLot' => $fgLotNumber,
                    'releasedAt' => now()->format('d M Y · H:i:s T'),
                ],
            ];
        });

        if ($res['status'] === 200) {
            AuditLogger::log($request, 'qa.batch_released', 'production_batch', $batchNumber, "21 CFR Part 11 QA Release for {$batchNumber} -> Lot {$res['body']['finishedGoodLot']}");
            AuditLogger::clearDashboardCache();
        }

        return response()->json($res['body'], $res['status']);
    }

    /**
     * Traceability Genealogy & Recall Management (Pure Read + Zero N+1)
     */
    public function getTraceability(Request $request, $lotNumber = null)
    {
        $query = trim((string)$request->query('query', $request->query('q', $lotNumber ?? 'FG-250415-A')));
        if ($query === '') {
            $query = 'FG-250415-A';
        }

        // 1. Live Database Lot Resolution
        $liveLot = DB::table('lots')
            ->join('items', 'lots.item_id', '=', 'items.id')
            ->where(function ($q) use ($query) {
                $q->where('lots.lot_number', $query)
                    ->orWhere('lots.source_document', $query)
                    ->orWhere('items.code', $query);
            })
            ->select('lots.*', 'items.name as item_name', 'items.code as item_code', 'items.type as item_type')
            ->orderByDesc('lots.id')
            ->first();

        if ($liveLot && ($liveLot->item_type === 'finished_good' || DB::table('production_batches')->where('batch_number', $liveLot->source_document)->exists())) {
            $batch = DB::table('production_batches')->where('batch_number', $liveLot->source_document)->first()
                ?? DB::table('production_batches')->where('batch_number', $query)->first();

            $liveRawMaterials = [];
            $suppliersList = [];
            $poList = [];

            if ($batch) {
                $steps = DB::table('batch_dispense_steps')->where('batch_id', $batch->id)->orderBy('step_number')->get();
                $scannedLotNums = $steps->pluck('scanned_lot_number')->filter()->unique()->all();
                // Pre-fetch all raw lots in 1 query (Zero N+1!)
                $rawLotsMap = $scannedLotNums
                    ? DB::table('lots')->whereIn('lot_number', $scannedLotNums)->get()->keyBy('lot_number')
                    : collect();

                foreach ($steps as $st) {
                    $rawLot = $st->scanned_lot_number ? $rawLotsMap->get($st->scanned_lot_number) : null;
                    $supName = $rawLot->supplier_name ?? 'In-House / Warehouse';
                    $poDoc = $rawLot->source_document ?? '-';
                    if ($supName && !in_array($supName, $suppliersList, true)) {
                        $suppliersList[] = $supName;
                    }
                    if ($poDoc && $poDoc !== '-' && !in_array($poDoc, $poList, true)) {
                        $poList[] = $poDoc;
                    }
                    $liveRawMaterials[] = [
                        'lot' => $st->scanned_lot_number ?: '-',
                        'name' => $st->material_name,
                        'qty' => ($st->actual_weight ?? $st->target_weight) . ' kg',
                        'status' => $st->is_signed ? 'Dispensed' : 'Pending',
                        'bin' => $rawLot->storage_location ?? 'WH-RAW',
                        'supplier' => $supName,
                        'po' => $poDoc,
                    ];
                }
            }

            $liveDeliveries = DB::table('sales_orders')
                ->where('lot_number', 'like', "%{$liveLot->lot_number}%")
                ->get()
                ->map(fn($o) => [
                    'doc' => $o->order_number,
                    'customer' => $o->customer_name,
                    'qty' => "{$o->quantity} {$o->unit}",
                    'status' => $o->status,
                    'date' => $o->dispatched_at ? Carbon::parse($o->dispatched_at)->format('Y-m-d') : '-',
                ])->values()->all();

            return response()->json([
                'finishedLot' => $liveLot->lot_number,
                'productName' => $liveLot->item_name,
                'lotStatus' => $liveLot->status,
                'availableQty' => "{$liveLot->quantity} {$liveLot->unit}",
                'supplier' => [
                    'name' => count($suppliersList) ? implode(' · ', $suppliersList) : ($liveLot->supplier_name ?: 'In-House'),
                    'po' => count($poList) ? implode(', ', $poList) : ($liveLot->source_document ?: '-'),
                ],
                'rawMaterials' => $liveRawMaterials,
                'production' => [
                    'batch' => $batch ? $batch->batch_number : ($liveLot->source_document ?: $liveLot->lot_number),
                    'line' => $batch ? $batch->line_code : '-',
                ],
                'deliveries' => $liveDeliveries,
            ]);
        }

        // 2. Fallback to persisted traceability_records table
        $allRecords = DB::table('traceability_records')->orderByDesc('id')->get();
        if ($allRecords->isEmpty()) {
            return response()->json([
                'finishedLot' => $query,
                'supplier' => ['name' => 'No record found', 'po' => '-'],
                'rawMaterials' => [],
                'production' => ['batch' => '-'],
                'deliveries' => [],
            ]);
        }

        $primaryRecord = $allRecords->first(fn($r) => strcasecmp($r->finished_lot, $query) === 0)
            ?? $allRecords->first(function ($r) use ($query) {
                $raws = json_decode($r->raw_materials, true) ?: [];
                foreach ($raws as $rm) {
                    if (strcasecmp($rm['lot'] ?? '', $query) === 0 || stripos($rm['name'] ?? '', $query) !== false) {
                        return true;
                    }
                }
                return stripos($r->supplier_po, $query) !== false
                    || stripos($r->production_order, $query) !== false
                    || stripos($r->bulk_batch, $query) !== false;
            })
            ?? $allRecords->first();

        $rawMaterials = json_decode($primaryRecord->raw_materials, true) ?: [];
        $deliveries = json_decode($primaryRecord->customer_deliveries, true) ?: [];

        return response()->json([
            'finishedLot' => $primaryRecord->finished_lot,
            'productName' => $primaryRecord->production_order,
            'supplier' => [
                'name' => $primaryRecord->supplier_name,
                'po' => $primaryRecord->supplier_po,
            ],
            'rawMaterials' => $rawMaterials,
            'production' => [
                'batch' => $primaryRecord->bulk_batch,
                'mo' => $primaryRecord->production_order,
            ],
            'deliveries' => $deliveries,
            'allRecords' => $allRecords->map(fn($r) => [
                'finished_lot' => $r->finished_lot,
                'production_order' => $r->production_order,
                'supplier_po' => $r->supplier_po,
            ]),
        ]);
    }

    /**
     * Emergency Recall Quarantine Hold Trigger (Transactional + Real Audit + No Silent Catch)
     */
    public function triggerRecallHold(Request $request)
    {
        $validated = $request->validate([
            'lotNumber' => 'required|string|max:64',
            'reason' => 'nullable|string|max:500',
        ]);

        $lotNumber = trim($validated['lotNumber']);
        $reason = trim((string)($validated['reason'] ?? 'Critical Contamination / Out-of-Specification Recall'));
        $user = $request->user();
        $authorizedBy = $this->actorName($request, 'QA Manager');

        $lot = DB::table('lots')->where('lot_number', $lotNumber)->first();
        if (!$lot) {
            return response()->json([
                'error' => "Lot '{$lotNumber}' not found in inventory.",
                'error_ar' => "اللوت '{$lotNumber}' غير موجود في المخزون.",
            ], 404);
        }

        DB::transaction(function () use ($lot, $lotNumber, $reason, $authorizedBy, $user) {
            DB::table('lots')->where('id', $lot->id)->update([
                'status' => 'Quarantine',
                'storage_location' => 'WH-Q · RECALL LOCK',
                'updated_at' => now(),
            ]);

            DB::table('inventory_ledger')->insert([
                'lot_id' => $lot->id,
                'transaction_type' => 'recall_hold',
                'quantity_change' => 0,
                'running_balance' => $lot->quantity,
                'source_document' => 'RECALL-' . date('ymd'),
                'user_name' => $authorizedBy,
                'notes' => "EMERGENCY RECALL QUARANTINE HOLD: {$reason}",
                'created_at' => now(),
            ]);

            DB::table('qa_releases')->insert([
                'batch_number' => $lotNumber,
                'user_id' => $user?->id,
                'qa_manager_name' => $authorizedBy,
                'disposition' => 'Quarantine Recall',
                'approval_reason' => "EMERGENCY RECALL TRIGGERED: {$reason}",
                'signature_statement' => "Recall Hold activated on lot {$lotNumber}",
                'released_at' => now(),
            ]);
        });

        AuditLogger::log($request, 'qa.recall_hold', 'lot', $lotNumber, "Emergency Recall Hold placed on {$lotNumber}: {$reason}");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "EMERGENCY RECALL REGISTERED: Lot {$lotNumber} locked in Quarantine. Commercial shipments halted.",
            'timestamp' => now()->format('d M Y · H:i:s T'),
            'authorizedBy' => $authorizedBy,
        ]);
    }

    /**
     * Universal Search Across Lots, Formulas, Batches, Items, QC, Suppliers & Invoices
     */
    public function universalSearch(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        if (strlen($q) < 1) {
            return response()->json(['results' => []]);
        }

        $results = [];

        $formulations = DB::table('formulations')
            ->where(function ($qb) use ($q) {
                $qb->where('code', 'like', "%{$q}%")
                    ->orWhere('product_name', 'like', "%{$q}%")
                    ->orWhere('category', 'like', "%{$q}%");
            })
            ->limit(5)->get();

        foreach ($formulations as $f) {
            $results[] = [
                'type' => 'formulation',
                'title' => "{$f->code} · {$f->product_name}",
                'subtitle' => "Category: {$f->category} · Version: {$f->version} · Author: {$f->author_name}",
                'badge' => $f->status,
                'badgeTone' => $f->status === 'Approved' ? 'approved' : 'warning',
                'target' => 'formulation',
                'payload' => $f->code,
            ];
        }

        $lots = DB::table('lots')
            ->join('items', 'lots.item_id', '=', 'items.id')
            ->where(function ($qb) use ($q) {
                $qb->where('lots.lot_number', 'like', "%{$q}%")
                    ->orWhere('items.name', 'like', "%{$q}%")
                    ->orWhere('lots.storage_location', 'like', "%{$q}%");
            })
            ->select('lots.*', 'items.name as item_name')
            ->limit(6)->get();

        foreach ($lots as $l) {
            $results[] = [
                'type' => 'lot',
                'title' => "Lot {$l->lot_number} ({$l->item_name})",
                'subtitle' => "Qty: {$l->quantity} {$l->unit} · Loc: {$l->storage_location} · Exp: {$l->expiry_date}",
                'badge' => $l->status,
                'badgeTone' => $l->status === 'Approved' ? 'approved' : ($l->status === 'Quarantine' ? 'warning' : 'danger'),
                'target' => 'inventory',
                'payload' => $l->lot_number,
            ];
        }

        $batches = DB::table('production_batches')
            ->where(function ($qb) use ($q) {
                $qb->where('batch_number', 'like', "%{$q}%")
                    ->orWhere('product_name', 'like', "%{$q}%")
                    ->orWhere('line_code', 'like', "%{$q}%");
            })
            ->limit(5)->get();

        foreach ($batches as $b) {
            $results[] = [
                'type' => 'batch',
                'title' => "Batch {$b->batch_number} · {$b->product_name}",
                'subtitle' => "Line: {$b->line_code} · Progress: {$b->progress}%",
                'badge' => $b->status,
                'badgeTone' => $b->status === 'Released' ? 'approved' : ($b->status === 'Running' ? 'info' : 'warning'),
                'target' => 'dispensing',
                'payload' => $b->batch_number,
            ];
        }

        $items = DB::table('items')
            ->where(function ($qb) use ($q) {
                $qb->where('code', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('inci_name', 'like', "%{$q}%");
            })
            ->limit(5)->get();

        foreach ($items as $it) {
            $results[] = [
                'type' => 'item',
                'title' => "{$it->code} · {$it->name}",
                'subtitle' => "INCI: {$it->inci_name} · €{$it->cost_per_unit}/{$it->unit}",
                'badge' => strtoupper($it->type),
                'badgeTone' => 'info',
                'target' => 'inventory',
                'payload' => $it->code,
            ];
        }

        $samples = DB::table('qc_samples')
            ->where(function ($qb) use ($q) {
                $qb->where('sample_number', 'like', "%{$q}%")
                    ->orWhere('batch_number', 'like', "%{$q}%")
                    ->orWhere('product_name', 'like', "%{$q}%");
            })
            ->limit(4)->get();

        foreach ($samples as $s) {
            $results[] = [
                'type' => 'qc',
                'title' => "QC Sample {$s->sample_number} ({$s->batch_number})",
                'subtitle' => "Product: {$s->product_name} · Analyst: {$s->analyst_name}",
                'badge' => $s->status,
                'badgeTone' => $s->status === 'Approved' ? 'approved' : 'warning',
                'target' => 'quality',
                'payload' => $s->sample_number,
            ];
        }

        $suppliers = DB::table('suppliers')
            ->where(function ($qb) use ($q) {
                $qb->where('name', 'like', "%{$q}%")
                    ->orWhere('code', 'like', "%{$q}%");
            })
            ->limit(4)->get();

        foreach ($suppliers as $sup) {
            $results[] = [
                'type' => 'supplier',
                'title' => "Vendor: {$sup->name} ({$sup->code})",
                'subtitle' => "Contact: {$sup->contact_person} · Terms: {$sup->payment_terms}",
                'badge' => $sup->status,
                'badgeTone' => $sup->status === 'Active' ? 'approved' : 'warning',
                'target' => 'procurement',
                'payload' => $sup->name,
            ];
        }

        $invoices = DB::table('purchase_invoices')
            ->where(function ($qb) use ($q) {
                $qb->where('invoice_number', 'like', "%{$q}%")
                    ->orWhere('supplier_name', 'like', "%{$q}%");
            })
            ->limit(4)->get();

        foreach ($invoices as $inv) {
            $results[] = [
                'type' => 'invoice',
                'title' => "PO/Invoice {$inv->invoice_number} · {$inv->supplier_name}",
                'subtitle' => "Date: {$inv->invoice_date} · Total: €" . number_format((float)$inv->total_amount, 2),
                'badge' => $inv->status,
                'badgeTone' => $inv->status === 'Received' ? 'approved' : 'warning',
                'target' => 'procurement',
                'payload' => $inv->invoice_number,
            ];
        }

        return response()->json([
            'query' => $q,
            'total' => count($results),
            'results' => $results,
        ]);
    }

    public function qrLookup(Request $request)
    {
        $raw = trim((string)$request->query('code', ''));
        if ($raw === '') {
            return response()->json(['error' => 'No QR / Barcode data provided'], 400);
        }

        $cleaned = trim($raw, " '\"\t\n\r\0\x0B");
        $candidates = [$cleaned];

        foreach (['/LOT[:=]([A-Za-z0-9\-_]+)/i', '/(?:FORMULA|FRM)[:=]([A-Za-z0-9\-_]+)/i', '/(?:BATCH|MO)[:=]([A-Za-z0-9\-_]+)/i', '/(?:ITEM|CODE)[:=]([A-Za-z0-9\-_]+)/i', '/(?:SAMPLE|QC)[:=]([A-Za-z0-9\-_]+)/i'] as $rx) {
            if (preg_match($rx, $cleaned, $m)) {
                $candidates[] = trim($m[1]);
            }
        }

        foreach (preg_split('/[|,;\/\s]+/', $cleaned) as $t) {
            $t = trim($t);
            if ($t !== '' && strlen($t) >= 3) {
                $candidates[] = str_contains($t, ':') ? trim(explode(':', $t, 2)[1]) : $t;
            }
        }
        $candidates = array_values(array_unique(array_filter($candidates)));

        foreach ($candidates as $cand) {
            $lot = DB::table('lots')
                ->join('items', 'lots.item_id', '=', 'items.id')
                ->where('lots.lot_number', $cand)
                ->select('lots.*', 'items.name as item_name', 'items.code as item_code', 'items.inci_name')
                ->first();

            if ($lot) {
                return response()->json([
                    'found' => true,
                    'entityType' => 'Inventory Lot',
                    'targetPage' => 'inventory',
                    'targetId' => $lot->lot_number,
                    'header' => "Lot {$lot->lot_number}",
                    'title' => $lot->item_name,
                    'details' => [
                        ['label' => 'Item Code', 'value' => $lot->item_code],
                        ['label' => 'INCI Name', 'value' => $lot->inci_name ?: 'N/A'],
                        ['label' => 'Current Stock', 'value' => "{$lot->quantity} {$lot->unit}"],
                        ['label' => 'Storage Location', 'value' => $lot->storage_location],
                        ['label' => 'Expiry Date', 'value' => $lot->expiry_date ?: 'N/A'],
                    ],
                    'status' => $lot->status,
                    'statusTone' => $lot->status === 'Approved' ? 'approved' : ($lot->status === 'Quarantine' ? 'warning' : 'danger'),
                    'actionText' => 'Open in Inventory & Lots',
                    'scannedCode' => $cand,
                ]);
            }

            $form = DB::table('formulations')->where('code', $cand)->first();
            if ($form) {
                return response()->json([
                    'found' => true,
                    'entityType' => 'Formulation Master',
                    'targetPage' => 'formulation',
                    'targetId' => $form->code,
                    'header' => "Formula {$form->code}",
                    'title' => $form->product_name,
                    'details' => [
                        ['label' => 'Version', 'value' => $form->version],
                        ['label' => 'Category', 'value' => $form->category],
                        ['label' => 'Batch Scale Size', 'value' => "{$form->target_batch_size} kg"],
                    ],
                    'status' => $form->status,
                    'statusTone' => $form->status === 'Approved' ? 'approved' : 'warning',
                    'actionText' => 'Open in Formulation Studio',
                    'scannedCode' => $cand,
                ]);
            }

            $batch = DB::table('production_batches')->where('batch_number', $cand)->first();
            if ($batch) {
                return response()->json([
                    'found' => true,
                    'entityType' => 'Production Batch (eBMR)',
                    'targetPage' => 'dispensing',
                    'targetId' => $batch->batch_number,
                    'header' => "Batch {$batch->batch_number}",
                    'title' => $batch->product_name,
                    'details' => [
                        ['label' => 'Line Code', 'value' => $batch->line_code],
                        ['label' => 'Progress', 'value' => "{$batch->progress}%"],
                        ['label' => 'Target Size', 'value' => "{$batch->target_size} kg"],
                    ],
                    'status' => $batch->status,
                    'statusTone' => $batch->status === 'Released' ? 'approved' : 'info',
                    'actionText' => 'Open Batch eBMR & Dispensing',
                    'scannedCode' => $cand,
                ]);
            }

            $sample = DB::table('qc_samples')->where('sample_number', $cand)->first();
            if ($sample) {
                return response()->json([
                    'found' => true,
                    'entityType' => 'Laboratory QC Sample',
                    'targetPage' => 'quality',
                    'targetId' => $sample->sample_number,
                    'header' => "Sample {$sample->sample_number}",
                    'title' => $sample->product_name,
                    'details' => [
                        ['label' => 'Batch Reference', 'value' => $sample->batch_number],
                        ['label' => 'Analyst', 'value' => $sample->analyst_name],
                    ],
                    'status' => $sample->status,
                    'statusTone' => $sample->status === 'Approved' ? 'approved' : 'warning',
                    'actionText' => 'Open Quality Review',
                    'scannedCode' => $cand,
                ]);
            }
        }

        return response()->json([
            'found' => false,
            'code' => $raw,
            'parsedCandidates' => $candidates,
            'message' => "Unrecognized barcode/QR: '{$raw}'. Not registered in Beauty Italy Factory database.",
        ]);
    }

    /**
     * Get All Customers / Private-Label Brands with Aggregated Order & Delivery Metrics (Zero N+1)
     */
    public function getCustomers()
    {
        $customers = DB::table('customers')
            ->leftJoin('sales_orders', function ($join) {
                $join->on('customers.id', '=', 'sales_orders.customer_id')
                    ->where('sales_orders.status', '!=', 'Cancelled');
            })
            ->select(
                'customers.id',
                'customers.code',
                'customers.name',
                'customers.brand_name',
                'customers.customer_type',
                'customers.contact_person',
                'customers.phone',
                'customers.email',
                'customers.address',
                'customers.tax_number',
                'customers.payment_terms',
                'customers.status',
                'customers.notes',
                DB::raw('COUNT(sales_orders.id) as orders_count'),
                DB::raw('COALESCE(SUM(sales_orders.quantity), 0) as total_ordered_qty'),
                DB::raw('COALESCE(SUM(sales_orders.dispatched_qty), 0) as total_dispatched_qty'),
                DB::raw('COALESCE(SUM(sales_orders.total_amount), 0) as total_billed'),
                DB::raw('COALESCE(SUM(sales_orders.paid_amount), 0) as total_paid')
            )
            ->groupBy(
                'customers.id',
                'customers.code',
                'customers.name',
                'customers.brand_name',
                'customers.customer_type',
                'customers.contact_person',
                'customers.phone',
                'customers.email',
                'customers.address',
                'customers.tax_number',
                'customers.payment_terms',
                'customers.status',
                'customers.notes'
            )
            ->orderBy('customers.name')
            ->get()
            ->map(function ($c) {
                $ordered = round((float)$c->total_ordered_qty, 3);
                $dispatched = round((float)$c->total_dispatched_qty, 3);
                $billed = round((float)$c->total_billed, 2);
                $paid = round((float)$c->total_paid, 2);
                $c->orders_count = (int)$c->orders_count;
                $c->total_ordered_qty = $ordered;
                $c->total_dispatched_qty = $dispatched;
                $c->remaining_qty = max(0, round($ordered - $dispatched, 3));
                $c->total_billed = $billed;
                $c->total_paid = $paid;
                $c->balance_due = max(0, round($billed - $paid, 2));
                return $c;
            });

        return response()->json($customers);
    }

    public function storeCustomer(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'code' => 'nullable|string|max:64|unique:customers,code',
            'customer_type' => 'nullable|string|max:64',
            'contact_person' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:64',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:255',
            'tax_number' => 'nullable|string|max:64',
            'payment_terms' => 'nullable|string|max:80',
            'status' => 'nullable|in:Active,On Hold,Suspended',
            'notes' => 'nullable|string|max:1000',
        ]);

        $baseCode = !empty($validated['code'])
            ? trim($validated['code'])
            : 'CUST-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $validated['name']) ?: 'CLI', 0, 4)) . '-' . random_int(100, 999);
        $code = $baseCode;
        while (DB::table('customers')->where('code', $code)->exists()) {
            $code = $baseCode . '-' . random_int(10, 99);
        }

        $id = DB::table('customers')->insertGetId([
            'code' => $code,
            'name' => trim($validated['name']),
            'brand_name' => !empty($validated['brand_name']) ? trim($validated['brand_name']) : trim($validated['name']),
            'customer_type' => $validated['customer_type'] ?? 'Private Label Brand',
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'tax_number' => $validated['tax_number'] ?? null,
            'payment_terms' => $validated['payment_terms'] ?? 'Net 30 Days',
            'status' => $validated['status'] ?? 'Active',
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $customer = DB::table('customers')->where('id', $id)->first();
        AuditLogger::log($request, 'customer.created', 'customer', $customer->code, "Registered client/brand {$customer->name}");

        return response()->json([
            'success' => true,
            'message' => "Customer / Brand '{$customer->name}' created successfully.",
            'customer' => $customer,
        ], 201);
    }

    public function updateCustomer(Request $request, $id)
    {
        $customer = DB::table('customers')->where('id', $id)->first();
        if (!$customer) {
            return response()->json(['error' => 'Customer not found'], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'customer_type' => 'nullable|string|max:64',
            'contact_person' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:64',
            'email' => 'nullable|email|max:120',
            'address' => 'nullable|string|max:255',
            'tax_number' => 'nullable|string|max:64',
            'payment_terms' => 'nullable|string|max:80',
            'status' => 'nullable|in:Active,On Hold,Suspended',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::table('customers')->where('id', $id)->update([
            'name' => trim($validated['name']),
            'brand_name' => !empty($validated['brand_name']) ? trim($validated['brand_name']) : trim($validated['name']),
            'customer_type' => $validated['customer_type'] ?? $customer->customer_type,
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'tax_number' => $validated['tax_number'] ?? null,
            'payment_terms' => $validated['payment_terms'] ?? $customer->payment_terms,
            'status' => $validated['status'] ?? $customer->status,
            'notes' => $validated['notes'] ?? null,
            'updated_at' => now(),
        ]);

        $updated = DB::table('customers')->where('id', $id)->first();
        AuditLogger::log($request, 'customer.updated', 'customer', $updated->code, "Updated client/brand {$updated->name}");

        return response()->json([
            'success' => true,
            'message' => "Customer '{$updated->name}' updated.",
            'customer' => $updated,
        ]);
    }

    /**
     * Get Sales Orders, Dispatches, Customers, Finished Goods Stock & Demand Ranking (Zero N+1)
     */
    public function getSalesOrders()
    {
        $orders = DB::table('sales_orders')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->select(
                'sales_orders.*',
                'customers.code as customer_code',
                'customers.contact_person as customer_contact',
                'customers.phone as customer_phone',
                'customers.email as customer_email',
                'customers.address as customer_address',
                'customers.tax_number as customer_tax_number',
                'customers.payment_terms as customer_payment_terms',
                'customers.customer_type'
            )
            ->orderByDesc('sales_orders.id')
            ->get();

        $orderIds = $orders->pluck('id')->all();
        $dispatchesByOrder = $orderIds
            ? DB::table('sales_dispatches')
                ->whereIn('sales_order_id', $orderIds)
                ->orderByDesc('dispatched_at')
                ->get()
                ->groupBy('sales_order_id')
            : collect();

        $orders = $orders->map(function ($o) use ($dispatchesByOrder) {
            $o->dispatches = $dispatchesByOrder->get($o->id, collect())->values();
            $o->dispatched_qty = round((float)($o->dispatched_qty ?? 0), 3);
            $o->remaining_qty = max(0, round((float)$o->quantity - $o->dispatched_qty, 3));
            return $o;
        });

        $today = Carbon::today()->toDateString();

        $finishedStock = DB::table('lots')
            ->join('items', 'lots.item_id', '=', 'items.id')
            ->where('items.type', 'finished_good')
            ->where('lots.status', 'Approved')
            ->where('lots.quantity', '>', 0)
            ->where(function ($q) use ($today) {
                $q->whereNull('lots.expiry_date')->orWhere('lots.expiry_date', '>=', $today);
            })
            ->select(
                'items.name as product_name',
                'items.code as item_code',
                'items.unit',
                DB::raw('SUM(lots.quantity) as available_qty'),
                DB::raw('COUNT(lots.id) as lot_count')
            )
            ->groupBy('items.name', 'items.code', 'items.unit')
            ->get();

        $finishedLots = DB::table('lots')
            ->join('items', 'lots.item_id', '=', 'items.id')
            ->where('items.type', 'finished_good')
            ->where('lots.status', 'Approved')
            ->where('lots.quantity', '>', 0)
            ->select('lots.lot_number', 'items.name as product_name', 'lots.quantity', 'lots.unit')
            ->orderByDesc('lots.id')
            ->get();

        $demandRanking = DB::table('sales_orders')
            ->where('status', '!=', 'Cancelled')
            ->selectRaw('product_name, SUM(quantity) as total_demanded, SUM(dispatched_qty) as total_dispatched, COUNT(*) as order_count')
            ->groupBy('product_name')
            ->orderByDesc('total_demanded')
            ->get();

        $products = DB::table('formulations')
            ->select('code', 'product_name')
            ->orderBy('product_name')
            ->get();

        $customers = $this->getCustomers()->getData(true);

        return response()->json([
            'orders' => $orders,
            'customers' => $customers,
            'finishedStock' => $finishedStock,
            'finishedLots' => $finishedLots,
            'demandRanking' => $demandRanking,
            'products' => $products,
        ]);
    }

    public function storeSalesOrder(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'customer_name' => 'required_without:customer_id|string|max:255',
            'brand_name' => 'nullable|string|max:255',
            'product_name' => 'required|string|max:255',
            'quantity' => 'required|numeric|min:0.1',
            'unit_price' => 'nullable|numeric|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'paid_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $customer = !empty($validated['customer_id'])
            ? DB::table('customers')->where('id', $validated['customer_id'])->first()
            : null;

        if ($customer && $customer->status === 'Suspended') {
            return response()->json([
                'error' => "Client '{$customer->name}' is Suspended and cannot place new orders.",
                'error_ar' => "العميل '{$customer->name}' موقوف حالياً ولا يمكن تسجيل طلبات جديدة له.",
            ], 422);
        }

        $customerName = $customer ? $customer->name : trim((string)$validated['customer_name']);
        $brandName = !empty($validated['brand_name']) ? trim($validated['brand_name']) : ($customer?->brand_name ?? $customerName);

        do {
            $orderNumber = 'SO-' . date('y') . '-' . random_int(1000, 9999);
        } while (DB::table('sales_orders')->where('order_number', $orderNumber)->exists());

        $fgItem = DB::table('items')
            ->where('type', 'finished_good')
            ->where('name', $validated['product_name'])
            ->first();

        $unitPrice = (float)($validated['unit_price'] ?? 0);
        $taxPercent = (float)($validated['tax_percent'] ?? 0);
        $subtotal = round((float)$validated['quantity'] * $unitPrice, 2);
        $taxAmount = round(($subtotal * $taxPercent) / 100, 2);
        $totalAmount = round($subtotal + $taxAmount, 2);
        $paidAmount = min($totalAmount, max(0, (float)($validated['paid_amount'] ?? 0)));

        $id = DB::table('sales_orders')->insertGetId([
            'order_number' => $orderNumber,
            'customer_id' => $customer?->id,
            'customer_name' => $customerName,
            'brand_name' => $brandName,
            'product_name' => trim($validated['product_name']),
            'item_id' => $fgItem ? $fgItem->id : null,
            'quantity' => $validated['quantity'],
            'dispatched_qty' => 0,
            'unit' => $fgItem ? $fgItem->unit : 'pcs',
            'unit_price' => $unitPrice,
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'paid_amount' => $paidAmount,
            'status' => 'Pending',
            'due_date' => $validated['due_date'] ?? now()->addDays(14)->toDateString(),
            'notes' => $validated['notes'] ?? null,
            'created_by' => $request->user()?->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditLogger::log($request, 'sales.created', 'sales_order', $orderNumber, "Created order {$orderNumber} for {$customerName} ({$brandName}: {$validated['quantity']} x {$validated['product_name']})");
        AuditLogger::clearDashboardCache();

        return response()->json([
            'success' => true,
            'message' => "Sales Order {$orderNumber} created for {$customerName}.",
            'order_number' => $orderNumber,
            'id' => $id,
        ], 201);
    }

    /**
     * Dispatch Sales Order (Supports Full & Partial FEFO Multi-Lot Delivery + Delivery Notes + Traceability Sync)
     */
    public function dispatchSalesOrder($id, Request $request)
    {
        $validated = $request->validate([
            'dispatch_qty' => 'nullable|numeric|min:0.01',
            'collect_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $actor = $this->actorName($request, 'Warehouse Dispatch');
        $collectAmt = (float)($validated['collect_amount'] ?? 0);

        $res = DB::transaction(function () use ($id, $validated, $actor, $collectAmt) {
            $order = DB::table('sales_orders')->where('id', $id)->lockForUpdate()->first();
            if (!$order) {
                return ['status' => 404, 'body' => ['error' => 'Sales order not found']];
            }
            if ($order->status === 'Dispatched') {
                return ['status' => 409, 'body' => ['error' => 'Order already fully dispatched']];
            }
            if ($order->status === 'Cancelled') {
                return ['status' => 422, 'body' => ['error' => 'Cannot dispatch a cancelled order']];
            }

            $alreadyDispatched = (float)($order->dispatched_qty ?? 0);
            $remainingOrderQty = max(0, round((float)$order->quantity - $alreadyDispatched, 3));
            if ($remainingOrderQty <= 0.0001) {
                return ['status' => 409, 'body' => ['error' => 'Order has no remaining quantity to dispatch']];
            }

            $needed = isset($validated['dispatch_qty'])
                ? round((float)$validated['dispatch_qty'], 3)
                : $remainingOrderQty;

            if ($needed > $remainingOrderQty + 0.0001) {
                return [
                    'status' => 422,
                    'body' => [
                        'error' => "Requested dispatch ({$needed}) exceeds remaining order quantity ({$remainingOrderQty}).",
                        'error_ar' => "الكمية المطلوب تسليمها ({$needed}) أكبر من المتبقي في الطلب ({$remainingOrderQty}).",
                    ],
                ];
            }

            $today = Carbon::today()->toDateString();
            $candidateLots = DB::table('lots')
                ->join('items', 'lots.item_id', '=', 'items.id')
                ->where('items.type', 'finished_good')
                ->where('items.name', $order->product_name)
                ->where('lots.status', 'Approved')
                ->where('lots.quantity', '>', 0)
                ->where(function ($q) use ($today) {
                    $q->whereNull('lots.expiry_date')->orWhere('lots.expiry_date', '>=', $today);
                })
                ->orderByRaw('CASE WHEN lots.expiry_date IS NULL THEN 1 ELSE 0 END ASC')
                ->orderBy('lots.expiry_date', 'asc')
                ->orderBy('lots.id', 'asc')
                ->select('lots.*')
                ->lockForUpdate()
                ->get();

            $availTotal = round((float)$candidateLots->sum('quantity'), 3);
            if ($availTotal + 0.0001 < $needed) {
                return [
                    'status' => 422,
                    'body' => [
                        'error' => "Insufficient Approved stock for '{$order->product_name}' (need {$needed} {$order->unit}, available {$availTotal} {$order->unit}).",
                        'error_ar' => "الرصيد المتاح غير كافي لـ '{$order->product_name}' — المطلوب {$needed} {$order->unit} والمتاح {$availTotal} {$order->unit}.",
                    ],
                ];
            }

            $remainingToPick = $needed;
            $allocatedLots = [];

            foreach ($candidateLots as $lot) {
                if ($remainingToPick <= 0.0001) {
                    break;
                }
                $take = min((float)$lot->quantity, $remainingToPick);
                $newQty = max(0, round((float)$lot->quantity - $take, 3));

                DB::table('lots')->where('id', $lot->id)->update([
                    'quantity' => $newQty,
                    'updated_at' => now(),
                ]);

                do {
                    $dnNumber = 'DN-' . date('y') . '-' . random_int(10000, 99999);
                } while (DB::table('sales_dispatches')->where('dispatch_number', $dnNumber)->exists());

                DB::table('sales_dispatches')->insert([
                    'dispatch_number' => $dnNumber,
                    'sales_order_id' => $order->id,
                    'lot_number' => $lot->lot_number,
                    'quantity' => $take,
                    'unit' => $order->unit,
                    'dispatched_by' => $actor,
                    'notes' => $validated['notes'] ?? "FEFO shipment for {$order->order_number}",
                    'dispatched_at' => now(),
                ]);

                DB::table('inventory_ledger')->insert([
                    'lot_id' => $lot->id,
                    'transaction_type' => 'sales_dispatch',
                    'quantity_change' => -$take,
                    'running_balance' => $newQty,
                    'source_document' => "{$order->order_number} ({$dnNumber})",
                    'user_name' => $actor,
                    'notes' => "Dispatched {$take} {$order->unit} to {$order->customer_name}",
                    'created_at' => now(),
                ]);

                $allocatedLots[] = ['dispatch_number' => $dnNumber, 'lot_number' => $lot->lot_number, 'qty' => $take];
                $remainingToPick = round($remainingToPick - $take, 3);

                $tr = DB::table('traceability_records')->where('finished_lot', $lot->lot_number)->first();
                if ($tr) {
                    $deliv = json_decode($tr->customer_deliveries, true) ?: [];
                    $deliv[] = [
                        'doc' => "{$order->order_number} / {$dnNumber}",
                        'customer' => $order->customer_name,
                        'qty' => "{$take} {$order->unit}",
                        'status' => 'Dispatched',
                        'date' => now()->toDateString(),
                    ];
                    DB::table('traceability_records')->where('id', $tr->id)->update([
                        'customer_deliveries' => json_encode($deliv),
                        'updated_at' => now(),
                    ]);
                }
            }

            $newDispatchedTotal = round($alreadyDispatched + $needed, 3);
            $isFullyDispatched = $newDispatchedTotal >= ((float)$order->quantity - 0.0001);

            $existingLots = $order->lot_number ? array_map('trim', explode(',', $order->lot_number)) : [];
            $mergedLots = array_values(array_unique(array_filter(array_merge($existingLots, array_column($allocatedLots, 'lot_number')))));
            $lotListStr = implode(', ', $mergedLots);

            $updateOrder = [
                'dispatched_qty' => $newDispatchedTotal,
                'status' => $isFullyDispatched ? 'Dispatched' : 'Partially Dispatched',
                'lot_number' => $lotListStr,
                'dispatched_at' => now(),
                'updated_at' => now(),
            ];
            if ($collectAmt > 0) {
                $totalAmt = (float)($order->total_amount ?? 0);
                $newPaid = $totalAmt > 0
                    ? min($totalAmt, (float)($order->paid_amount ?? 0) + $collectAmt)
                    : ((float)($order->paid_amount ?? 0) + $collectAmt);
                $updateOrder['paid_amount'] = round($newPaid, 2);
            }

            DB::table('sales_orders')->where('id', $id)->update($updateOrder);

            return [
                'status' => 200,
                'orderNumber' => $order->order_number,
                'dispatchedNow' => $needed,
                'body' => [
                    'success' => true,
                    'message' => "Dispatched {$needed} {$order->unit} for {$order->order_number} from lot(s) {$lotListStr}.",
                    'lot_number' => $lotListStr,
                    'dispatched_qty' => $newDispatchedTotal,
                    'remaining_qty' => max(0, round((float)$order->quantity - $newDispatchedTotal, 3)),
                    'order_status' => $updateOrder['status'],
                    'allocated_lots' => $allocatedLots,
                ],
            ];
        });

        if ($res['status'] === 200) {
            AuditLogger::log($request, 'sales.dispatched', 'sales_order', $res['orderNumber'], "Dispatched {$res['dispatchedNow']} for {$res['orderNumber']} (Lots: {$res['body']['lot_number']})");
            AuditLogger::clearDashboardCache();
        }

        return response()->json($res['body'], $res['status']);
    }

    public function collectSalesPayment($id, Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
        ]);
        $amount = round((float)$validated['amount'], 2);

        $res = DB::transaction(function () use ($id, $amount) {
            $order = DB::table('sales_orders')->where('id', $id)->lockForUpdate()->first();
            if (!$order) {
                return ['status' => 404, 'body' => ['error' => 'Sales order not found']];
            }

            $totalAmt = (float)($order->total_amount ?? 0);
            $currentPaid = (float)($order->paid_amount ?? 0);
            if ($totalAmt > 0 && $currentPaid >= $totalAmt) {
                return ['status' => 422, 'body' => ['error' => "Order {$order->order_number} is already fully paid."]];
            }

            $newPaid = $totalAmt > 0 ? min($totalAmt, $currentPaid + $amount) : ($currentPaid + $amount);
            DB::table('sales_orders')->where('id', $id)->update([
                'paid_amount' => round($newPaid, 2),
                'updated_at' => now(),
            ]);

            return [
                'status' => 200,
                'orderNumber' => $order->order_number,
                'body' => [
                    'success' => true,
                    'message' => "Collected €{$amount} for order {$order->order_number}.",
                    'paid_amount' => round($newPaid, 2),
                ],
            ];
        });

        if ($res['status'] === 200) {
            AuditLogger::log($request, 'sales.payment_collected', 'sales_order', $res['orderNumber'], "Collected €{$amount} on {$res['orderNumber']}");
        }

        return response()->json($res['body'], $res['status']);
    }
}
