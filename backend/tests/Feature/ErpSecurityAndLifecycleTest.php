<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ErpSecurityAndLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unauthenticated_requests_are_blocked(): void
    {
        $this->getJson('/api/v1/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/lots')->assertStatus(401);
        $this->postJson('/api/v1/quality/release', ['batchNumber' => 'B-25-0416'])->assertStatus(401);
        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }

    public function test_login_logout_and_failed_attempt_auditing(): void
    {
        $bad = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@beautyitaly.it',
            'password' => 'wrong-pass',
        ]);
        $bad->assertStatus(401);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login_failed',
            'entity_id' => 'admin@beautyitaly.it',
        ]);

        $good = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@beautyitaly.it',
            'password' => 'Password123!',
        ]);
        $good->assertStatus(200)->assertJsonStructure(['token', 'user' => ['id', 'email', 'role', 'capabilities']]);
        $token = $good->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('user.role', 'Admin');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);
    }

    public function test_rbac_and_quarantine_segregation_of_duties(): void
    {
        $warehouse = User::where('email', 'warehouse@beautyitaly.it')->firstOrFail();
        $operator = User::where('email', 'operator@beautyitaly.it')->firstOrFail();
        $qc = User::where('email', 'qc@beautyitaly.it')->firstOrFail();

        // Operator cannot create invoices or view admin users
        Sanctum::actingAs($operator);
        $this->getJson('/api/v1/admin/users')->assertStatus(403);
        $this->postJson('/api/v1/suppliers', ['name' => 'Fake Vendor'])->assertStatus(403);
        $this->postJson('/api/v1/quality/release', ['batchNumber' => 'B-25-0416'])->assertStatus(403);

        // Warehouse Operator CANNOT approve a Quarantine lot (Segregation of Duties)
        $qLot = DB::table('lots')->where('status', 'Quarantine')->first();
        $this->assertNotNull($qLot);
        Sanctum::actingAs($warehouse);
        $this->putJson("/api/v1/lots/{$qLot->id}", [
            'quantity' => $qLot->quantity,
            'status' => 'Approved',
        ])->assertStatus(403);

        // QC Lab Analyst CAN approve a Quarantine lot
        Sanctum::actingAs($qc);
        $this->putJson("/api/v1/lots/{$qLot->id}", [
            'quantity' => $qLot->quantity,
            'status' => 'Approved',
            'reason' => 'Passed inbound assay',
        ])->assertStatus(200);

        $this->assertDatabaseHas('lots', ['id' => $qLot->id, 'status' => 'Approved']);
        $this->assertDatabaseHas('inventory_ledger', ['lot_id' => $qLot->id, 'transaction_type' => 'qc_release']);
    }

    public function test_gmp_immutability_blocks_deleting_lots_with_ledger(): void
    {
        $admin = User::where('email', 'admin@beautyitaly.it')->firstOrFail();
        Sanctum::actingAs($admin);

        $lot = DB::table('lots')->where('lot_number', 'GLY-8821-IT')->first();
        $this->deleteJson("/api/v1/lots/{$lot->id}")->assertStatus(422);
        $this->assertDatabaseHas('lots', ['id' => $lot->id]);
    }

    public function test_full_end_to_end_factory_cycle_and_recall(): void
    {
        $proc = User::where('email', 'procurement@beautyitaly.it')->firstOrFail();
        $wh = User::where('email', 'warehouse@beautyitaly.it')->firstOrFail();
        $qc = User::where('email', 'qc@beautyitaly.it')->firstOrFail();
        $rnd = User::where('email', 'rnd@beautyitaly.it')->firstOrFail();
        $op = User::where('email', 'operator@beautyitaly.it')->firstOrFail();
        $qa = User::where('email', 'qa@beautyitaly.it')->firstOrFail();

        // Stage 1: Procurement creates invoice & Warehouse receives into Quarantine (idempotent!)
        $supplier = DB::table('suppliers')->first();
        $item = DB::table('items')->where('code', 'RM-00142')->first();
        Sanctum::actingAs($proc);
        $invRes = $this->postJson('/api/v1/invoices', [
            'supplier_id' => $supplier->id,
            'tax_percent' => 14,
            'items' => [['item_id' => $item->id, 'quantity' => 200, 'unit_price' => 3.5]],
        ]);
        $invRes->assertStatus(201);
        $invId = $invRes->json('invoice.id');

        Sanctum::actingAs($wh);
        $recRes = $this->postJson("/api/v1/invoices/{$invId}/receive");
        $recRes->assertStatus(200);
        $createdLotNo = $recRes->json('created_lots.0.lot_number');
        $this->assertDatabaseHas('lots', ['lot_number' => $createdLotNo, 'status' => 'Quarantine']);

        // Second receive MUST be blocked with 409
        $this->postJson("/api/v1/invoices/{$invId}/receive")->assertStatus(409);

        // Stage 2: QC approves new lot
        $newLot = DB::table('lots')->where('lot_number', $createdLotNo)->first();
        Sanctum::actingAs($qc);
        $this->putJson("/api/v1/lots/{$newLot->id}", [
            'quantity' => 200,
            'status' => 'Approved',
            'reason' => 'CoA Verified',
        ])->assertStatus(200);

        // Stage 3: R&D formula 100% validation & Under Review gate
        Sanctum::actingAs($rnd);
        $this->postJson('/api/v1/formulations', [
            'product_name' => 'Invalid Formula',
            'target_batch_size' => 100,
            'lines' => [['item_id' => $item->id, 'phase' => 'A', 'percentage' => 45]],
        ])->assertStatus(422);

        // Under Review formula cannot launch until QA approves
        $this->postJson('/api/v1/formulations/FRM-BM-0015/create-batch', [
            'target_size' => 100,
            'line_code' => 'L02',
        ])->assertStatus(422);

        Sanctum::actingAs($qa);
        $this->postJson('/api/v1/formulations/FRM-BM-0015/approve')->assertStatus(200);

        Sanctum::actingAs($rnd);
        $batchRes = $this->postJson('/api/v1/formulations/FRM-BM-0015/create-batch', [
            'target_size' => 100,
            'line_code' => 'L02',
        ]);
        $batchRes->assertStatus(201);
        $batchNo = $batchRes->json('batch_number');
        $batchId = $batchRes->json('batch_id');

        // Stage 4: Shopfloor signs steps (tolerance guard + double-sign guard + auto QC handoff)
        $steps = DB::table('batch_dispense_steps')->where('batch_id', $batchId)->orderBy('step_number')->get();
        Sanctum::actingAs($op);

        // Out of tolerance without override fails (422)
        $this->postJson('/api/v1/dispensing/sign', [
            'stepId' => $steps[0]->id,
            'actualWeight' => (float)$steps[0]->target_weight * 1.20,
            'isManual' => false,
        ])->assertStatus(422);

        foreach ($steps as $st) {
            $signRes = $this->postJson('/api/v1/dispensing/sign', [
                'stepId' => $st->id,
                'actualWeight' => (float)$st->target_weight,
            ]);
            $signRes->assertStatus(200);
        }

        // Double signing first step blocked (409)
        $this->postJson('/api/v1/dispensing/sign', [
            'stepId' => $steps[0]->id,
            'actualWeight' => (float)$steps[0]->target_weight,
        ])->assertStatus(409);

        $this->assertDatabaseHas('qc_samples', ['batch_number' => $batchNo, 'status' => 'Pending QA release']);

        // Stage 5: QC Fail blocks release, then Pass + QA Release creates Finished Good lot
        $sample = DB::table('qc_samples')->where('batch_number', $batchNo)->first();
        $testRow = DB::table('qc_test_results')->where('qc_sample_id', $sample->id)->first();
        Sanctum::actingAs($qc);
        $this->postJson('/api/v1/quality/test/update', [
            'testId' => $testRow->id,
            'actualResult' => 'Out of spec',
            'status' => 'Fail',
        ])->assertStatus(200);

        Sanctum::actingAs($qa);
        // Failing test blocks release (422)
        $this->postJson('/api/v1/quality/release', ['batchNumber' => $batchNo])->assertStatus(422);

        // Wrong password blocks release (403)
        $this->postJson('/api/v1/quality/test/update', [
            'testId' => $testRow->id,
            'actualResult' => 'Conforms',
            'status' => 'Pass',
        ])->assertStatus(200);
        $this->postJson('/api/v1/quality/release', [
            'batchNumber' => $batchNo,
            'password' => 'WrongPassword!',
        ])->assertStatus(403);

        // Valid release
        $relRes = $this->postJson('/api/v1/quality/release', [
            'batchNumber' => $batchNo,
            'password' => 'Password123!',
            'output_qty' => 500,
            'output_unit' => 'pcs',
        ]);
        $relRes->assertStatus(200);
        $fgLotNo = $relRes->json('finishedGoodLot');
        $this->assertDatabaseHas('lots', ['lot_number' => $fgLotNo, 'status' => 'Approved']);
        $this->assertDatabaseHas('traceability_records', ['finished_lot' => $fgLotNo]);

        // Stage 6: Sales Order, Dispatch, Payment, & Emergency Recall
        Sanctum::actingAs($wh);
        $soRes = $this->postJson('/api/v1/sales-orders', [
            'customer_name' => 'Atelier Roma',
            'product_name' => 'Velvet Botanical Lip Treatment Balm 15ml',
            'quantity' => 100,
            'unit_price' => 18,
            'paid_amount' => 500,
        ]);
        $soRes->assertStatus(201);
        $soId = $soRes->json('id');

        $this->postJson("/api/v1/sales-orders/{$soId}/dispatch")->assertStatus(200);
        $this->assertDatabaseHas('lots', ['lot_number' => $fgLotNo, 'quantity' => 400]);

        $this->postJson("/api/v1/sales-orders/{$soId}/collect", ['amount' => 1300])->assertStatus(200);
        $this->assertDatabaseHas('sales_orders', ['id' => $soId, 'paid_amount' => 1800]);

        // Emergency Recall Hold by QA Manager (previously crashed on enum!)
        Sanctum::actingAs($qa);
        $this->postJson('/api/v1/traceability/recall-hold', [
            'lotNumber' => $fgLotNo,
            'reason' => 'Stability check hold',
        ])->assertStatus(200);
        $this->assertDatabaseHas('lots', ['lot_number' => $fgLotNo, 'status' => 'Quarantine']);
        $this->assertDatabaseHas('qa_releases', ['batch_number' => $fgLotNo, 'disposition' => 'Quarantine Recall']);
    }

    public function test_endpoints_have_no_n_plus_one_queries(): void
    {
        $admin = User::where('email', 'admin@beautyitaly.it')->firstOrFail();
        Sanctum::actingAs($admin);

        // Verify constant bounded query counts across core endpoints
        $endpoints = [
            '/api/v1/items' => 3,
            '/api/v1/suppliers' => 3,
            '/api/v1/invoices' => 4,
            '/api/v1/procurement/valuation' => 3,
            '/api/v1/warehouse/stats' => 3,
            '/api/v1/formulations/FRM-SC-0042' => 8,
            '/api/v1/dispensing/B-25-0415' => 8,
            '/api/v1/dashboard' => 14,
        ];

        foreach ($endpoints as $uri => $maxQueries) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson($uri)->assertStatus(200);
            $count = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(
                $maxQueries,
                $count,
                "Endpoint {$uri} executed {$count} queries (max allowed {$maxQueries})"
            );
        }
    }

    public function test_private_label_brand_partial_dispatch_and_customer_ledger(): void
    {
        $wh = User::where('email', 'warehouse@beautyitaly.it')->firstOrFail();
        Sanctum::actingAs($wh);

        $custRes = $this->postJson('/api/v1/customers', [
            'name' => 'Milano Atelier Holding',
            'brand_name' => 'Vero Lusso Cosmetics',
            'customer_type' => 'Private Label Brand',
            'phone' => '+39 02 1122 3344',
            'tax_number' => 'IT99887766551',
        ]);
        $custRes->assertStatus(201);
        $customerId = $custRes->json('customer.id');

        $soRes = $this->postJson('/api/v1/sales-orders', [
            'customer_id' => $customerId,
            'product_name' => 'Anti-Aging Renewal Cream 50ml',
            'quantity' => 500,
            'unit_price' => 20,
            'tax_percent' => 10,
            'paid_amount' => 3000,
        ]);
        $soRes->assertStatus(201);
        $orderId = $soRes->json('id');
        $this->assertDatabaseHas('sales_orders', [
            'id' => $orderId,
            'customer_id' => $customerId,
            'brand_name' => 'Vero Lusso Cosmetics',
            'total_amount' => 11000,
            'dispatched_qty' => 0,
        ]);

        // Partial dispatch 200 of 500
        $p1 = $this->postJson("/api/v1/sales-orders/{$orderId}/dispatch", ['dispatch_qty' => 200]);
        $p1->assertStatus(200)
            ->assertJsonPath('order_status', 'Partially Dispatched')
            ->assertJsonPath('dispatched_qty', 200)
            ->assertJsonPath('remaining_qty', 300);

        // Over-dispatching > remaining 300 must be blocked
        $this->postJson("/api/v1/sales-orders/{$orderId}/dispatch", ['dispatch_qty' => 350])->assertStatus(422);

        // Second dispatch completes order (300 of 300)
        $p2 = $this->postJson("/api/v1/sales-orders/{$orderId}/dispatch", ['dispatch_qty' => 300]);
        $p2->assertStatus(200)
            ->assertJsonPath('order_status', 'Dispatched')
            ->assertJsonPath('dispatched_qty', 500)
            ->assertJsonPath('remaining_qty', 0);

        $this->assertEquals(2, DB::table('sales_dispatches')->where('sales_order_id', $orderId)->count());

        // Verify /customers & /sales-orders remain N+1 free
        DB::flushQueryLog();
        DB::enableQueryLog();
        $custList = $this->getJson('/api/v1/customers')->assertStatus(200);
        $custQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(3, $custQueries);

        $brand = collect($custList->json())->firstWhere('id', $customerId);
        $this->assertEquals(500, $brand['total_ordered_qty']);
        $this->assertEquals(500, $brand['total_dispatched_qty']);
        $this->assertEquals(0, $brand['remaining_qty']);
        $this->assertEquals(11000, $brand['total_billed']);
        $this->assertEquals(8000, $brand['balance_due']);
    }

    public function test_formulation_piece_scaling_and_dispensing_saved_formulas(): void
    {
        $admin = User::where('email', 'admin@beautyitaly.it')->firstOrFail();
        Sanctum::actingAs($admin);

        // Pick two seeded raw material items with high approved stock (or create & stock them)
        $item1Id = DB::table('items')->insertGetId([
            'code' => 'RM-SCALE-1',
            'name' => 'Test Base Oil A',
            'type' => 'raw_material',
            'unit' => 'kg',
            'cost_per_unit' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $item2Id = DB::table('items')->insertGetId([
            'code' => 'RM-SCALE-2',
            'name' => 'Test Active B',
            'type' => 'raw_material',
            'unit' => 'kg',
            'cost_per_unit' => 20,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('lots')->insert([
            ['item_id' => $item1Id, 'lot_number' => 'LOT-SC-1', 'quantity' => 500, 'status' => 'Approved', 'storage_location' => 'WH-A1', 'expiry_date' => '2028-12-31', 'created_at' => now(), 'updated_at' => now()],
            ['item_id' => $item2Id, 'lot_number' => 'LOT-SC-2', 'quantity' => 500, 'status' => 'Approved', 'storage_location' => 'WH-A2', 'expiry_date' => '2028-12-31', 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Create formula: 100 kg yields 100 pcs (50 kg each material)
        $createRes = $this->postJson('/api/v1/formulations', [
            'product_name' => 'Scaling Cream 100pcs',
            'category' => 'Skincare',
            'target_batch_size' => 100,
            'standard_units' => 100,
            'lines' => [
                ['phase' => 'Phase 1', 'item_id' => $item1Id, 'percentage' => 50],
                ['phase' => 'Phase 2', 'item_id' => $item2Id, 'percentage' => 50],
            ],
        ])->assertStatus(201);

        $fCode = $createRes->json('code');

        // Check availability at 2x scale (200 kg for 200 pcs)
        $availRes = $this->getJson("/api/v1/formulations/{$fCode}/availability?target_size=200")
            ->assertStatus(200)
            ->assertJsonPath('can_produce', true)
            ->assertJsonPath('standard_units', 100)
            ->assertJsonPath('scale_factor', 2);

        $this->assertEquals(50, $availRes->json('materials.0.base_qty'));
        $this->assertEquals(100, $availRes->json('materials.0.required_qty'));

        // Launch doubled batch (200 pcs -> 200 kg)
        $batchRes = $this->postJson("/api/v1/formulations/{$fCode}/create-batch", [
            'target_size' => 200,
            'target_units' => 200,
            'line_code' => 'L01',
        ])->assertStatus(201);

        $batchNo = $batchRes->json('batch_number');
        $this->assertDatabaseHas('production_batches', [
            'batch_number' => $batchNo,
            'target_size' => 200,
            'target_units' => 200,
        ]);

        // Verify dispensing returns scaled step weights + targetUnits + savedFormulations
        $dispRes = $this->getJson("/api/v1/dispensing/{$batchNo}")
            ->assertStatus(200)
            ->assertJsonPath('batch.targetUnits', 200);

        $this->assertEquals(100, $dispRes->json('steps.0.target_weight'));
        $this->assertEquals(100, $dispRes->json('steps.1.target_weight'));
        $this->assertNotNull(collect($dispRes->json('savedFormulations'))->firstWhere('code', $fCode));
    }
}
