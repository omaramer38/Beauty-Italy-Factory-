<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PhaseOneApiController;
use App\Http\Controllers\Api\RagAssistantController;
use App\Http\Controllers\Api\SalesAiController;
use App\Http\Controllers\Api\VisionQcController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    // Public Authentication Endpoint (Rate Limited)
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

    // All Factory ERP Endpoints Require Valid Sanctum Token + Active User
    Route::middleware(['auth:sanctum', 'erp.role', 'throttle:erp-api'])->group(function () {
        // Session & Profile
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

        // Admin & QA Compliance Center
        Route::middleware('erp.role:Admin,QA Manager')->group(function () {
            Route::get('/admin/audit-logs', [AuthController::class, 'auditLogs']);
        });
        Route::middleware('erp.role:Admin')->group(function () {
            Route::get('/admin/users', [AuthController::class, 'listUsers']);
            Route::post('/admin/users', [AuthController::class, 'storeUser']);
            Route::put('/admin/users/{id}', [AuthController::class, 'updateUser']);
        });

        // Operations & Dashboard (Any Active Factory User)
        Route::get('/dashboard', [PhaseOneApiController::class, 'getDashboard']);
        Route::get('/search', [PhaseOneApiController::class, 'universalSearch']);
        Route::get('/qr/lookup', [PhaseOneApiController::class, 'qrLookup']);

        // Master Items & Inventory Read
        Route::get('/items', [PhaseOneApiController::class, 'getItems']);
        Route::get('/warehouse/stats', [PhaseOneApiController::class, 'getWarehouseStats']);
        Route::get('/lots', [PhaseOneApiController::class, 'getLots']);
        Route::get('/lots/{lot}/ledger', [PhaseOneApiController::class, 'getLotLedger']);

        // Master Items Write
        Route::middleware('erp.role:Admin,Warehouse Operator,R&D Chemist,Procurement Specialist')->group(function () {
            Route::post('/items', [PhaseOneApiController::class, 'storeItem']);
            Route::put('/items/{id}', [PhaseOneApiController::class, 'updateItem']);
        });
        Route::delete('/items/{id}', [PhaseOneApiController::class, 'deleteItem'])->middleware('erp.role:Admin');

        // Inventory Operations & QC Gate
        Route::post('/lots/receipt', [PhaseOneApiController::class, 'createGoodsReceipt'])
            ->middleware('erp.role:Admin,Warehouse Operator');
        Route::put('/lots/{id}/location', [PhaseOneApiController::class, 'updateLotLocation'])
            ->middleware('erp.role:Admin,Warehouse Operator');
        Route::put('/lots/{id}', [PhaseOneApiController::class, 'updateLot'])
            ->middleware('erp.role:Admin,QC Lab Analyst,QA Manager,Warehouse Operator');
        Route::delete('/lots/{id}', [PhaseOneApiController::class, 'deleteLot'])
            ->middleware('erp.role:Admin');

        // Procurement, Suppliers & Invoices
        Route::middleware('erp.role:Admin,Procurement Specialist,Warehouse Operator,QA Manager')->group(function () {
            Route::get('/suppliers', [PhaseOneApiController::class, 'getSuppliers']);
            Route::get('/invoices', [PhaseOneApiController::class, 'getInvoices']);
            Route::get('/procurement/valuation', [PhaseOneApiController::class, 'getProcurementValuation']);
        });
        Route::middleware('erp.role:Admin,Procurement Specialist')->group(function () {
            Route::post('/suppliers', [PhaseOneApiController::class, 'storeSupplier']);
            Route::put('/suppliers/{id}', [PhaseOneApiController::class, 'updateSupplier']);
            Route::delete('/suppliers/{id}', [PhaseOneApiController::class, 'deleteSupplier']);
            Route::post('/invoices', [PhaseOneApiController::class, 'storeInvoice']);
            Route::delete('/invoices/{id}', [PhaseOneApiController::class, 'deleteInvoice']);
        });
        Route::post('/invoices/{id}/receive', [PhaseOneApiController::class, 'receiveInvoice'])
            ->middleware('erp.role:Admin,Warehouse Operator,Procurement Specialist');

        // Formulation Studio (R&D / PLM)
        Route::get('/formulations/{code?}', [PhaseOneApiController::class, 'getFormulation']);
        Route::get('/formulations/{code}/availability', [PhaseOneApiController::class, 'checkFormulationAvailabilityApi']);
        Route::middleware('erp.role:Admin,R&D Chemist,QA Manager')->group(function () {
            Route::post('/formulations', [PhaseOneApiController::class, 'storeFormulation']);
            Route::put('/formulations/{code}', [PhaseOneApiController::class, 'updateFormulation']);
            Route::post('/formulations/{code}/lines', [PhaseOneApiController::class, 'addFormulationLine']);
        });
        Route::post('/formulations/{code}/approve', [PhaseOneApiController::class, 'approveFormulation'])
            ->middleware('erp.role:Admin,QA Manager');
        Route::post('/formulations/{code}/create-batch', [PhaseOneApiController::class, 'createBatchFromFormulation'])
            ->middleware('erp.role:Admin,R&D Chemist,Shopfloor Operator');

        // Dispensing & MES
        Route::get('/dispensing/{batch?}', [PhaseOneApiController::class, 'getDispensing']);
        Route::post('/dispensing/sign', [PhaseOneApiController::class, 'signDispenseStep'])
            ->middleware('erp.role:Admin,Shopfloor Operator');

        // Quality Control (LIMS & QA Release)
        Route::get('/quality/{sample?}', [PhaseOneApiController::class, 'getQualityReview']);
        Route::post('/quality/test/update', [PhaseOneApiController::class, 'updateTestResult'])
            ->middleware('erp.role:Admin,QC Lab Analyst,QA Manager');
        Route::middleware('erp.role:Admin,QA Manager')->group(function () {
            Route::post('/quality/release', [PhaseOneApiController::class, 'releaseBatch']);
            Route::post('/quality/reject', [PhaseOneApiController::class, 'rejectBatch']);
        });

        // Sales Orders, Customers / Brands & Traceability
        Route::get('/customers', [PhaseOneApiController::class, 'getCustomers']);
        Route::get('/sales-orders', [PhaseOneApiController::class, 'getSalesOrders']);
        Route::get('/traceability/{lot?}', [PhaseOneApiController::class, 'getTraceability']);
        Route::middleware('erp.role:Admin,Warehouse Operator')->group(function () {
            Route::post('/customers', [PhaseOneApiController::class, 'storeCustomer']);
            Route::put('/customers/{id}', [PhaseOneApiController::class, 'updateCustomer']);
            Route::post('/sales-orders', [PhaseOneApiController::class, 'storeSalesOrder']);
            Route::post('/sales-orders/{id}/dispatch', [PhaseOneApiController::class, 'dispatchSalesOrder']);
            Route::post('/sales-orders/{id}/collect', [PhaseOneApiController::class, 'collectSalesPayment']);
        });
        Route::post('/traceability/recall-hold', [PhaseOneApiController::class, 'triggerRecallHold'])
            ->middleware('erp.role:Admin,QA Manager');

        // FactoMind Sales Intelligence AI (External FastAPI Microservice Proxy)
        Route::middleware('erp.role:Admin,Warehouse Operator,Procurement Specialist,QA Manager,R&D Chemist')
            ->prefix('ai/sales')
            ->group(function () {
                Route::get('/status', [SalesAiController::class, 'status']);
                Route::get('/products', [SalesAiController::class, 'products']);
                Route::get('/history/{itemId}', [SalesAiController::class, 'history']);
                Route::post('/predict', [SalesAiController::class, 'predict'])->middleware('throttle:20,1');
                Route::post('/predict/batch', [SalesAiController::class, 'predictBatch'])->middleware('throttle:5,1');
            });

        // Cosmetics Vision QC AI (YOLO11 + AnomalyCLIP External FastAPI Microservice Proxy)
        Route::middleware('erp.role:Admin,QC Lab Analyst,QA Manager,Shopfloor Operator')
            ->prefix('ai/vision')
            ->group(function () {
                Route::get('/status', [VisionQcController::class, 'status']);
                Route::get('/samples', [VisionQcController::class, 'samples']);
                Route::post('/inspect', [VisionQcController::class, 'inspect'])->middleware('throttle:10,1');
            });

        // Cosmetics Factory RAG Technical Assistant (Local Ollama + Cloudflare Tunnel / VPS)
        Route::prefix('ai/assistant')->group(function () {
            Route::get('/status', [RagAssistantController::class, 'status']);
            Route::get('/machines', [RagAssistantController::class, 'machines']);
            Route::get('/documents', [RagAssistantController::class, 'documents']);
            Route::get('/documents/{docId}/view', [RagAssistantController::class, 'viewDocument']);
            Route::post('/chat', [RagAssistantController::class, 'chat'])->middleware('throttle:20,1');

            Route::middleware('erp.role:Admin,QA Manager,R&D Chemist')->group(function () {
                Route::post('/documents/upload', [RagAssistantController::class, 'uploadDocument'])->middleware('throttle:10,1');
                Route::delete('/documents/{docId}', [RagAssistantController::class, 'deleteDocument'])->middleware('throttle:10,1');
            });
        });
    });
});
