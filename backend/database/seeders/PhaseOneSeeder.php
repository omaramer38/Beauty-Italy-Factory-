<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PhaseOneSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('audit_logs')->delete();
        DB::table('sales_dispatches')->delete();
        DB::table('sales_orders')->delete();
        DB::table('customers')->delete();
        DB::table('traceability_records')->delete();
        DB::table('qa_releases')->delete();
        DB::table('qc_test_results')->delete();
        DB::table('qc_samples')->delete();
        DB::table('batch_dispense_steps')->delete();
        DB::table('production_batches')->delete();
        DB::table('formulation_approvals')->delete();
        DB::table('formulation_lines')->delete();
        DB::table('formulations')->delete();
        DB::table('inventory_ledger')->delete();
        DB::table('lots')->delete();
        DB::table('items')->delete();
        Schema::enableForeignKeyConstraints();

        $now = now();
        $itemsData = [
            'aqua' => [
                'code' => 'RM-00001',
                'name' => 'Purified Water EP/USP',
                'type' => 'raw_material',
                'inci_name' => 'Aqua / Water',
                'technical_name' => 'Purified Water EP demineralized',
                'cas_number' => '7732-18-5',
                'allergens' => 'None',
                'function' => 'Solvent',
                'unit' => 'kg',
                'cost_per_unit' => 0.15,
            ],
            'gly' => [
                'code' => 'RM-00142',
                'name' => 'Vegetable Glycerin 99.5%',
                'type' => 'raw_material',
                'inci_name' => 'Glycerin',
                'technical_name' => 'Vegetable Glycerin 99.5% USP/EP',
                'cas_number' => '56-81-5',
                'allergens' => 'None',
                'function' => 'Humectant',
                'unit' => 'kg',
                'cost_per_unit' => 2.40,
            ],
            'nia' => [
                'code' => 'RM-00056',
                'name' => 'Niacinamide USP (Vitamin B3)',
                'type' => 'raw_material',
                'inci_name' => 'Niacinamide',
                'technical_name' => 'Vitamin B3 USP Grade High Purity',
                'cas_number' => '98-92-0',
                'allergens' => 'None',
                'function' => 'Active',
                'unit' => 'kg',
                'cost_per_unit' => 14.50,
            ],
            'cet' => [
                'code' => 'RM-00104',
                'name' => 'Cetearyl Alcohol (Lanette O)',
                'type' => 'raw_material',
                'inci_name' => 'Cetearyl Alcohol',
                'technical_name' => 'Lanette O Fatty Alcohol 50/50',
                'cas_number' => '67762-27-0',
                'allergens' => 'None',
                'function' => 'Emulsifier',
                'unit' => 'kg',
                'cost_per_unit' => 3.80,
            ],
            'mct' => [
                'code' => 'RM-00118',
                'name' => 'Caprylic/Capric Triglyceride (MCT)',
                'type' => 'raw_material',
                'inci_name' => 'Caprylic/Capric Triglyceride',
                'technical_name' => 'Fractionated Coconut MCT Oil',
                'cas_number' => '73398-61-5',
                'allergens' => 'None',
                'function' => 'Emollient',
                'unit' => 'kg',
                'cost_per_unit' => 5.20,
            ],
            'shea' => [
                'code' => 'RM-00135',
                'name' => 'Organic Shea Butter Refined',
                'type' => 'raw_material',
                'inci_name' => 'Butyrospermum Parkii (Shea) Butter',
                'technical_name' => 'Organic Refined Shea Butter EP',
                'cas_number' => '91080-23-8',
                'allergens' => 'None',
                'function' => 'Emollient',
                'unit' => 'kg',
                'cost_per_unit' => 8.50,
            ],
            'ret' => [
                'code' => 'RM-00028',
                'name' => 'Retinol 10% Encapsulated Liposomes',
                'type' => 'raw_material',
                'inci_name' => 'Retinol (and) Phospholipids',
                'technical_name' => 'Encapsulated Retinol 10% Active Liposphere',
                'cas_number' => '68-26-8',
                'allergens' => 'None',
                'function' => 'Active',
                'unit' => 'kg',
                'cost_per_unit' => 125.00,
            ],
            'eux' => [
                'code' => 'RM-00091',
                'name' => 'Euxyl PE 9010 Preservative System',
                'type' => 'raw_material',
                'inci_name' => 'Phenoxyethanol, Ethylhexylglycerin',
                'technical_name' => 'Euxyl PE 9010 Liquid Broad Spectrum',
                'cas_number' => '122-99-6',
                'allergens' => 'None',
                'function' => 'Preservative',
                'unit' => 'kg',
                'cost_per_unit' => 9.20,
            ],
            'rf' => [
                'code' => 'RM-00201',
                'name' => 'Signature Bloom 114 Aroma',
                'type' => 'raw_material',
                'inci_name' => 'Parfum',
                'technical_name' => 'Signature Bloom 114 Natural Essences',
                'cas_number' => 'Complex Mix',
                'allergens' => 'Linalool (0.04%), Citronellol (0.02%)',
                'function' => 'Fragrance',
                'unit' => 'kg',
                'cost_per_unit' => 48.00,
            ],
            'ha' => [
                'code' => 'RM-00193',
                'name' => 'Hyaluronic Acid LMW (Oligo)',
                'type' => 'raw_material',
                'inci_name' => 'Sodium Hyaluronate',
                'technical_name' => 'Low Molecular Weight Hyaluronic Acid (5-10 kDa)',
                'cas_number' => '9067-32-7',
                'allergens' => 'None',
                'function' => 'Active',
                'unit' => 'kg',
                'cost_per_unit' => 320.00,
            ],
            'xan' => [
                'code' => 'RM-00062',
                'name' => 'Xanthan Gum Transparent Grade',
                'type' => 'raw_material',
                'inci_name' => 'Xanthan Gum',
                'technical_name' => 'Transparent High Clarity Xanthan',
                'cas_number' => '11138-66-2',
                'allergens' => 'None',
                'function' => 'Rheology Modifier',
                'unit' => 'kg',
                'cost_per_unit' => 7.50,
            ],
            'toc' => [
                'code' => 'RM-00077',
                'name' => 'Natural Tocopherol 70% (Vit E)',
                'type' => 'raw_material',
                'inci_name' => 'Tocopherol',
                'technical_name' => 'Non-GMO D-Mixed Tocopherols 70%',
                'cas_number' => '1406-18-4',
                'allergens' => 'None',
                'function' => 'Antioxidant',
                'unit' => 'kg',
                'cost_per_unit' => 28.00,
            ],
            'vitc' => [
                'code' => 'RM-00085',
                'name' => 'Ascorbyl Glucoside AA2G',
                'type' => 'raw_material',
                'inci_name' => 'Ascorbyl Glucoside',
                'technical_name' => 'Stabilized Bio-active Vitamin C AA2G',
                'cas_number' => '129499-78-1',
                'allergens' => 'None',
                'function' => 'Active',
                'unit' => 'kg',
                'cost_per_unit' => 75.00,
            ],
            'poly20' => [
                'code' => 'RM-00033',
                'name' => 'Polysorbate 20 (Tween 20)',
                'type' => 'raw_material',
                'inci_name' => 'Polysorbate 20',
                'technical_name' => 'High Purity Non-ionic Solubilizer',
                'cas_number' => '9005-64-5',
                'allergens' => 'None',
                'function' => 'Solubilizer',
                'unit' => 'kg',
                'cost_per_unit' => 4.10,
            ],
            'bot' => [
                'code' => 'PK-00414',
                'name' => 'Glass Dropper Bottle 30ml Amber',
                'type' => 'packaging',
                'inci_name' => null,
                'technical_name' => 'Flacon verre 30ml ambré + Pipette silicone',
                'cas_number' => null,
                'allergens' => 'None',
                'function' => 'Primary Packaging',
                'unit' => 'pcs',
                'cost_per_unit' => 0.45,
            ],
            'jar' => [
                'code' => 'PK-00520',
                'name' => 'Frosted Glass Cosmetic Jar 50ml',
                'type' => 'packaging',
                'inci_name' => null,
                'technical_name' => 'Heavy Base Frosted Glass Jar + Matte Silver Cap',
                'cas_number' => null,
                'allergens' => 'None',
                'function' => 'Primary Packaging',
                'unit' => 'pcs',
                'cost_per_unit' => 0.65,
            ],
            'fg1' => [
                'code' => 'FG-250415',
                'name' => 'Anti-Aging Renewal Cream 50ml',
                'type' => 'finished_good',
                'inci_name' => null,
                'technical_name' => 'Finished Anti-Aging Cream in Boxed Jar',
                'cas_number' => null,
                'allergens' => 'Linalool, Citronellol',
                'function' => 'Finished Cosmetic Product',
                'unit' => 'pcs',
                'cost_per_unit' => 4.85,
            ],
            'fg2' => [
                'code' => 'FG-250418',
                'name' => 'HydraGlow Hyaluronic Vitamin C Serum 30ml',
                'type' => 'finished_good',
                'inci_name' => null,
                'technical_name' => 'Finished Glowing Serum in Dropper Bottle',
                'cas_number' => null,
                'allergens' => 'None',
                'function' => 'Finished Cosmetic Product',
                'unit' => 'pcs',
                'cost_per_unit' => 3.90,
            ],
            'fg3' => [
                'code' => 'FG-250422',
                'name' => 'Gentle Purifying Micellar Water 200ml',
                'type' => 'finished_good',
                'inci_name' => null,
                'technical_name' => 'Finished Micellar Solution in 200ml Bottle',
                'cas_number' => null,
                'allergens' => 'None',
                'function' => 'Finished Cosmetic Product',
                'unit' => 'pcs',
                'cost_per_unit' => 2.10,
            ],
        ];

        $itemIds = [];
        foreach ($itemsData as $key => $data) {
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
            $itemIds[$key] = DB::table('items')->insertGetId($data);
        }

        // Dynamic valid future expiry dates relative to current clock (so FEFO logic always works cleanly)
        $lotsData = [
            ['lot_number' => 'PW-250415', 'item_id' => $itemIds['aqua'], 'status' => 'Approved', 'quantity' => 15000.00, 'unit' => 'kg', 'storage_location' => 'WH-A · Tank Bay 01', 'expiry_date' => $now->copy()->addMonths(10)->toDateString(), 'supplier_name' => 'On-Site Osmosis EP Generation', 'source_document' => 'WTP-2026-0041'],
            ['lot_number' => 'GLY-8821-IT', 'item_id' => $itemIds['gly'], 'status' => 'Approved', 'quantity' => 1240.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A03 · S12', 'expiry_date' => $now->copy()->addDays(42)->toDateString(), 'supplier_name' => 'Cosmetica Materie S.p.A.', 'source_document' => 'GR-2026-00842'],
            ['lot_number' => 'NIA-24091', 'item_id' => $itemIds['nia'], 'status' => 'Approved', 'quantity' => 320.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A02 · S04', 'expiry_date' => $now->copy()->addMonths(14)->toDateString(), 'supplier_name' => 'Lonza Special Ingredients', 'source_document' => 'GR-2026-00711'],
            ['lot_number' => 'CET-25011', 'item_id' => $itemIds['cet'], 'status' => 'Approved', 'quantity' => 850.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A01 · S09', 'expiry_date' => $now->copy()->addMonths(16)->toDateString(), 'supplier_name' => 'BASF Personal Care Europe', 'source_document' => 'GR-2026-00910'],
            ['lot_number' => 'MCT-24089', 'item_id' => $itemIds['mct'], 'status' => 'Approved', 'quantity' => 920.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A02 · S07', 'expiry_date' => $now->copy()->addMonths(11)->toDateString(), 'supplier_name' => 'Oleon Natural Chemistry', 'source_document' => 'GR-2026-00788'],
            ['lot_number' => 'SHE-25004', 'item_id' => $itemIds['shea'], 'status' => 'Approved', 'quantity' => 450.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A03 · S05', 'expiry_date' => $now->copy()->addMonths(9)->toDateString(), 'supplier_name' => 'AAK Personal Care Sweden', 'source_document' => 'GR-2026-00812'],
            ['lot_number' => 'RET-24018', 'item_id' => $itemIds['ret'], 'status' => 'Quarantine', 'quantity' => 18.50, 'unit' => 'kg', 'storage_location' => 'WH-Q · Quarantine Bay · Q01', 'expiry_date' => $now->copy()->addMonths(12)->toDateString(), 'supplier_name' => 'Retinoid Labs Europe', 'source_document' => 'GR-2026-00850'],
            ['lot_number' => 'RET-23992', 'item_id' => $itemIds['ret'], 'status' => 'Approved', 'quantity' => 45.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A04 · S02', 'expiry_date' => $now->copy()->addMonths(8)->toDateString(), 'supplier_name' => 'Retinoid Labs Europe', 'source_document' => 'GR-2026-00620'],
            ['lot_number' => 'EUX-25012', 'item_id' => $itemIds['eux'], 'status' => 'Approved', 'quantity' => 210.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A02 · S11', 'expiry_date' => $now->copy()->addMonths(18)->toDateString(), 'supplier_name' => 'Schülke & Mayr GmbH', 'source_document' => 'GR-2026-00902'],
            ['lot_number' => 'RF-25019', 'item_id' => $itemIds['rf'], 'status' => 'Approved', 'quantity' => 85.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A04 · S08', 'expiry_date' => $now->copy()->addMonths(15)->toDateString(), 'supplier_name' => 'Givaudan Fragrances S.A.', 'source_document' => 'GR-2026-00890'],
            ['lot_number' => 'HA-25-0031', 'item_id' => $itemIds['ha'], 'status' => 'Approved', 'quantity' => 42.75, 'unit' => 'kg', 'storage_location' => 'WH-A · A01 · S08', 'expiry_date' => $now->copy()->addMonths(13)->toDateString(), 'supplier_name' => 'BioActive Swiss AG', 'source_document' => 'GR-2026-00790'],
            ['lot_number' => 'XAN-24102', 'item_id' => $itemIds['xan'], 'status' => 'Approved', 'quantity' => 180.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A01 · S14', 'expiry_date' => $now->copy()->addMonths(20)->toDateString(), 'supplier_name' => 'CP Kelco BioGums', 'source_document' => 'GR-2026-00822'],
            ['lot_number' => 'TOC-25008', 'item_id' => $itemIds['toc'], 'status' => 'Approved', 'quantity' => 65.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A03 · S02', 'expiry_date' => $now->copy()->addMonths(12)->toDateString(), 'supplier_name' => 'DSM Nutritional Products', 'source_document' => 'GR-2026-00860'],
            ['lot_number' => 'VC-25015', 'item_id' => $itemIds['vitc'], 'status' => 'Approved', 'quantity' => 95.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A02 · S01', 'expiry_date' => $now->copy()->addMonths(14)->toDateString(), 'supplier_name' => 'Hayashibara Japan', 'source_document' => 'GR-2026-00874'],
            ['lot_number' => 'POL-24099', 'item_id' => $itemIds['poly20'], 'status' => 'Approved', 'quantity' => 310.00, 'unit' => 'kg', 'storage_location' => 'WH-A · A02 · S09', 'expiry_date' => $now->copy()->addMonths(15)->toDateString(), 'supplier_name' => 'Croda Beauty Actives', 'source_document' => 'GR-2026-00755'],
            ['lot_number' => 'BOT-250322', 'item_id' => $itemIds['bot'], 'status' => 'Approved', 'quantity' => 4800.00, 'unit' => 'pcs', 'storage_location' => 'WH-P · P07 · S02', 'expiry_date' => null, 'supplier_name' => 'Vetro Packaging Italia', 'source_document' => 'GR-2026-00780'],
            ['lot_number' => 'JAR-250210', 'item_id' => $itemIds['jar'], 'status' => 'Approved', 'quantity' => 6200.00, 'unit' => 'pcs', 'storage_location' => 'WH-P · P04 · S01', 'expiry_date' => null, 'supplier_name' => 'Bormioli Luigi Glassworks', 'source_document' => 'GR-2026-00762'],
            ['lot_number' => 'REJ-SHE-2309', 'item_id' => $itemIds['shea'], 'status' => 'Rejected', 'quantity' => 80.00, 'unit' => 'kg', 'storage_location' => 'WH-R · Isolation Cage · R02', 'expiry_date' => $now->copy()->subDays(15)->toDateString(), 'supplier_name' => 'Unverified African Imports', 'source_document' => 'GR-2025-00410'],
            // Approved Finished Goods Ready for Commercial Dispatch
            ['lot_number' => 'FG-250415-A', 'item_id' => $itemIds['fg1'], 'status' => 'Approved', 'quantity' => 12000.00, 'unit' => 'pcs', 'storage_location' => 'WH-FG-D01', 'expiry_date' => $now->copy()->addYears(2)->toDateString(), 'supplier_name' => 'Beauty Italy Factory (In-House)', 'source_document' => 'B-25-0412'],
            ['lot_number' => 'FG-250398-B', 'item_id' => $itemIds['fg2'], 'status' => 'Approved', 'quantity' => 8500.00, 'unit' => 'pcs', 'storage_location' => 'WH-FG-D01', 'expiry_date' => $now->copy()->addYears(2)->toDateString(), 'supplier_name' => 'Beauty Italy Factory (In-House)', 'source_document' => 'B-25-0398'],
            ['lot_number' => 'FG-250416-C', 'item_id' => $itemIds['fg3'], 'status' => 'Approved', 'quantity' => 4200.00, 'unit' => 'pcs', 'storage_location' => 'WH-FG-D02', 'expiry_date' => $now->copy()->addYears(2)->toDateString(), 'supplier_name' => 'Beauty Italy Factory (In-House)', 'source_document' => 'B-25-0410'],
        ];

        $lotIds = [];
        foreach ($lotsData as $ld) {
            $ld['created_at'] = $now->copy()->subDays(random_int(3, 25));
            $ld['updated_at'] = $now;
            $lotIds[$ld['lot_number']] = DB::table('lots')->insertGetId($ld);

            $txType = str_starts_with($ld['lot_number'], 'FG-') ? 'finished_output' : 'receipt';
            DB::table('inventory_ledger')->insert([
                'lot_id' => $lotIds[$ld['lot_number']],
                'transaction_type' => $txType,
                'quantity_change' => $ld['quantity'],
                'running_balance' => $ld['quantity'],
                'source_document' => $ld['source_document'],
                'user_name' => 'Giulia Romano',
                'notes' => "Initial GMP balance ({$ld['status']}) · {$ld['supplier_name']}",
                'created_at' => $ld['created_at'],
            ]);
        }

        // 3. Formulations (All sum to 100.00%)
        $form1Id = DB::table('formulations')->insertGetId([
            'code' => 'FRM-SC-0042',
            'product_name' => 'Anti-Aging Renewal Cream 50ml',
            'category' => 'Skincare & Emulsions',
            'version' => 'v2.4',
            'status' => 'Approved',
            'target_batch_size' => 1000.00,
            'author_name' => 'Dr. Sofia Bianchi',
            'ph_spec' => '5.50 - 6.50',
            'viscosity_spec' => '18,000 - 24,000 cP',
            'density_spec' => '0.98 - 1.02 g/ml',
            'method_instructions' => json_encode([
                '1. [Phase A] Charge Purified Water into main vacuum homogenizer, hydrate Xanthan Gum and dissolve Glycerin & Niacinamide at 75°C.',
                '2. [Phase B] Melt Cetearyl Alcohol, MCT Oil, Shea Butter and Tocopherol at 75°C until clear.',
                '3. [Emulsification] Draw Phase B into Phase A under -0.65 bar vacuum and homogenize at 3,200 RPM for 15 minutes.',
                '4. [Phase C] Cool below 38°C; introduce Retinol Liposomes, Euxyl PE 9010, and Signature Bloom aroma.',
                '5. [QC Sampling] Sample 500g for pH, viscosity, density, and ISO 17516 microbiology verification.',
            ]),
            'effective_date' => $now->copy()->subDays(45)->toDateString(),
            'created_at' => $now->copy()->subDays(60),
            'updated_at' => $now,
        ]);

        $form1Lines = [
            ['phase' => 'A', 'item_id' => $itemIds['aqua'], 'pct' => 67.650, 'qty' => 676.50, 'func' => 'Solvent', 'temp' => '75°C', 'notes' => 'Demineralized EP Water'],
            ['phase' => 'A', 'item_id' => $itemIds['gly'], 'pct' => 5.000, 'qty' => 50.00, 'func' => 'Humectant', 'temp' => '75°C', 'notes' => 'Dissolve completely'],
            ['phase' => 'A', 'item_id' => $itemIds['nia'], 'pct' => 4.000, 'qty' => 40.00, 'func' => 'Active', 'temp' => '75°C', 'notes' => 'Vitamin B3 USP'],
            ['phase' => 'A', 'item_id' => $itemIds['xan'], 'pct' => 0.300, 'qty' => 3.00, 'func' => 'Rheology Modifier', 'temp' => '75°C', 'notes' => '2,200 RPM high shear'],
            ['phase' => 'B', 'item_id' => $itemIds['cet'], 'pct' => 6.000, 'qty' => 60.00, 'func' => 'Emulsifier', 'temp' => '75°C', 'notes' => 'Lanette O'],
            ['phase' => 'B', 'item_id' => $itemIds['mct'], 'pct' => 8.000, 'qty' => 80.00, 'func' => 'Emollient', 'temp' => '75°C', 'notes' => 'Carrier oil'],
            ['phase' => 'B', 'item_id' => $itemIds['shea'], 'pct' => 5.000, 'qty' => 50.00, 'func' => 'Emollient', 'temp' => '75°C', 'notes' => 'Refined Shea Butter'],
            ['phase' => 'B', 'item_id' => $itemIds['toc'], 'pct' => 1.000, 'qty' => 10.00, 'func' => 'Antioxidant', 'temp' => '75°C', 'notes' => 'Lipid protection'],
            ['phase' => 'C', 'item_id' => $itemIds['ret'], 'pct' => 1.000, 'qty' => 10.00, 'func' => 'Active', 'temp' => '< 38°C', 'notes' => 'Add below 38°C'],
            ['phase' => 'C', 'item_id' => $itemIds['eux'], 'pct' => 1.000, 'qty' => 10.00, 'func' => 'Preservative', 'temp' => '< 38°C', 'notes' => 'ISO 17516 antimicrobial'],
            ['phase' => 'C', 'item_id' => $itemIds['rf'], 'pct' => 1.050, 'qty' => 10.50, 'func' => 'Fragrance', 'temp' => '< 38°C', 'notes' => 'IFRA compliant'],
        ];
        foreach ($form1Lines as $l) {
            DB::table('formulation_lines')->insert([
                'formulation_id' => $form1Id, 'phase' => $l['phase'], 'item_id' => $l['item_id'], 'percentage' => $l['pct'],
                'function' => $l['func'], 'scale_qty' => $l['qty'], 'target_temp' => $l['temp'], 'notes' => $l['notes'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $form2Id = DB::table('formulations')->insertGetId([
            'code' => 'FRM-SE-0108',
            'product_name' => 'HydraGlow Hyaluronic Vitamin C Serum 30ml',
            'category' => 'Concentrated Serums',
            'version' => 'v1.8',
            'status' => 'Approved',
            'target_batch_size' => 500.00,
            'author_name' => 'Dr. Sofia Bianchi',
            'ph_spec' => '5.20 - 6.00',
            'viscosity_spec' => '2,500 - 4,500 cP',
            'density_spec' => '1.02 - 1.05 g/ml',
            'method_instructions' => json_encode([
                '1. [Phase A] Disperse Hyaluronic Acid LMW in cold Purified Water for 45 min until clear gel.',
                '2. [Phase A] Dissolve Ascorbyl Glucoside AA2G, Glycerin and Niacinamide USP.',
                '3. [Phase B] Premix Polysorbate 20, Fragrance and Tocopherol; blend gently into Phase A.',
                '4. [Phase C] Add Euxyl PE 9010 preservative and verify pH 5.60.',
            ]),
            'effective_date' => $now->copy()->subDays(60)->toDateString(),
            'created_at' => $now->copy()->subDays(90),
            'updated_at' => $now,
        ]);

        $form2Lines = [
            ['phase' => 'A', 'item_id' => $itemIds['aqua'], 'pct' => 84.400, 'qty' => 422.00, 'func' => 'Solvent', 'temp' => 'Ambient', 'notes' => 'Purified Water'],
            ['phase' => 'A', 'item_id' => $itemIds['gly'], 'pct' => 4.000, 'qty' => 20.00, 'func' => 'Humectant', 'temp' => 'Ambient', 'notes' => 'Hydrating booster'],
            ['phase' => 'A', 'item_id' => $itemIds['ha'], 'pct' => 1.500, 'qty' => 7.50, 'func' => 'Active', 'temp' => 'Ambient', 'notes' => 'Oligo Hyaluronic Acid'],
            ['phase' => 'A', 'item_id' => $itemIds['vitc'], 'pct' => 5.000, 'qty' => 25.00, 'func' => 'Active', 'temp' => 'Ambient', 'notes' => 'Stabilized AA2G'],
            ['phase' => 'A', 'item_id' => $itemIds['nia'], 'pct' => 2.000, 'qty' => 10.00, 'func' => 'Active', 'temp' => 'Ambient', 'notes' => 'Barrier support'],
            ['phase' => 'B', 'item_id' => $itemIds['poly20'], 'pct' => 1.500, 'qty' => 7.50, 'func' => 'Solubilizer', 'temp' => 'Ambient', 'notes' => 'Micro-solubilizer'],
            ['phase' => 'B', 'item_id' => $itemIds['rf'], 'pct' => 0.300, 'qty' => 1.50, 'func' => 'Fragrance', 'temp' => 'Ambient', 'notes' => 'Subtle floral'],
            ['phase' => 'B', 'item_id' => $itemIds['toc'], 'pct' => 0.300, 'qty' => 1.50, 'func' => 'Antioxidant', 'temp' => 'Ambient', 'notes' => 'Stabilizer'],
            ['phase' => 'C', 'item_id' => $itemIds['eux'], 'pct' => 1.000, 'qty' => 5.00, 'func' => 'Preservative', 'temp' => 'Ambient', 'notes' => 'Broad spectrum'],
        ];
        foreach ($form2Lines as $l) {
            DB::table('formulation_lines')->insert([
                'formulation_id' => $form2Id, 'phase' => $l['phase'], 'item_id' => $l['item_id'], 'percentage' => $l['pct'],
                'function' => $l['func'], 'scale_qty' => $l['qty'], 'target_temp' => $l['temp'], 'notes' => $l['notes'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $form3Id = DB::table('formulations')->insertGetId([
            'code' => 'FRM-CL-0025',
            'product_name' => 'Gentle Purifying Micellar Water 200ml',
            'category' => 'Cleansers & Toners',
            'version' => 'v3.1',
            'status' => 'Approved',
            'target_batch_size' => 2000.00,
            'author_name' => 'Dr. Sofia Bianchi',
            'ph_spec' => '5.00 - 5.80',
            'viscosity_spec' => 'Water-thin (< 50 cP)',
            'density_spec' => '1.00 - 1.01 g/ml',
            'method_instructions' => json_encode([
                '1. [Phase A] Charge purified water; dissolve Glycerin and Niacinamide for 15 minutes.',
                '2. [Phase B] Premix Polysorbate 20 and fragrance; blend under low shear to avoid foaming.',
                '3. [Phase C] Add Euxyl PE 9010 and stir 20 minutes until crystal clear.',
            ]),
            'effective_date' => $now->copy()->subDays(90)->toDateString(),
            'created_at' => $now->copy()->subDays(120),
            'updated_at' => $now,
        ]);

        $form3Lines = [
            ['phase' => 'A', 'item_id' => $itemIds['aqua'], 'pct' => 91.500, 'qty' => 1830.00, 'func' => 'Solvent', 'temp' => 'Ambient', 'notes' => 'Purified EP Water'],
            ['phase' => 'A', 'item_id' => $itemIds['gly'], 'pct' => 3.500, 'qty' => 70.00, 'func' => 'Humectant', 'temp' => 'Ambient', 'notes' => 'Glycerin 99.5%'],
            ['phase' => 'A', 'item_id' => $itemIds['nia'], 'pct' => 1.000, 'qty' => 20.00, 'func' => 'Active', 'temp' => 'Ambient', 'notes' => 'Skin conditioner'],
            ['phase' => 'B', 'item_id' => $itemIds['poly20'], 'pct' => 2.800, 'qty' => 56.00, 'func' => 'Surfactant', 'temp' => 'Ambient', 'notes' => 'Micellar surfactant'],
            ['phase' => 'B', 'item_id' => $itemIds['rf'], 'pct' => 0.200, 'qty' => 4.00, 'func' => 'Fragrance', 'temp' => 'Ambient', 'notes' => 'Hypoallergenic aroma'],
            ['phase' => 'C', 'item_id' => $itemIds['eux'], 'pct' => 1.000, 'qty' => 20.00, 'func' => 'Preservative', 'temp' => 'Ambient', 'notes' => 'Preservative'],
        ];
        foreach ($form3Lines as $l) {
            DB::table('formulation_lines')->insert([
                'formulation_id' => $form3Id, 'phase' => $l['phase'], 'item_id' => $l['item_id'], 'percentage' => $l['pct'],
                'function' => $l['func'], 'scale_qty' => $l['qty'], 'target_temp' => $l['temp'], 'notes' => $l['notes'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $form4Id = DB::table('formulations')->insertGetId([
            'code' => 'FRM-BM-0015',
            'product_name' => 'Velvet Botanical Lip Treatment Balm 15ml',
            'category' => 'Lip Care & Balms',
            'version' => 'v1.2',
            'status' => 'Under Review',
            'target_batch_size' => 250.00,
            'author_name' => 'Dr. Sofia Bianchi',
            'ph_spec' => 'Anhydrous (N/A)',
            'viscosity_spec' => 'Solid / Semi-solid balm',
            'density_spec' => '0.92 - 0.95 g/ml',
            'method_instructions' => json_encode([
                '1. [Phase A] Melt Shea Butter and Cetearyl Alcohol at 80°C.',
                '2. [Phase B] Blend MCT Oil and Tocopherol at 65°C.',
                '3. [Phase C] Add aroma at 55°C and hot-pour into tubes at 50°C.',
            ]),
            'effective_date' => null,
            'created_at' => $now->copy()->subDays(15),
            'updated_at' => $now,
        ]);

        $form4Lines = [
            ['phase' => 'A', 'item_id' => $itemIds['shea'], 'pct' => 45.000, 'qty' => 112.50, 'func' => 'Emollient Base', 'temp' => '80°C', 'notes' => 'Refined Shea Butter'],
            ['phase' => 'A', 'item_id' => $itemIds['cet'], 'pct' => 15.000, 'qty' => 37.50, 'func' => 'Consistency', 'temp' => '80°C', 'notes' => 'Structure'],
            ['phase' => 'B', 'item_id' => $itemIds['mct'], 'pct' => 36.500, 'qty' => 91.25, 'func' => 'Emollient Oil', 'temp' => '65°C', 'notes' => 'Cushion feel'],
            ['phase' => 'B', 'item_id' => $itemIds['toc'], 'pct' => 2.000, 'qty' => 5.00, 'func' => 'Antioxidant', 'temp' => '65°C', 'notes' => 'Rancidity guard'],
            ['phase' => 'C', 'item_id' => $itemIds['rf'], 'pct' => 1.500, 'qty' => 3.75, 'func' => 'Fragrance', 'temp' => '55°C', 'notes' => 'Rose aroma'],
        ];
        foreach ($form4Lines as $l) {
            DB::table('formulation_lines')->insert([
                'formulation_id' => $form4Id, 'phase' => $l['phase'], 'item_id' => $l['item_id'], 'percentage' => $l['pct'],
                'function' => $l['func'], 'scale_qty' => $l['qty'], 'target_temp' => $l['temp'], 'notes' => $l['notes'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach ([$form1Id, $form2Id, $form3Id] as $fid) {
            DB::table('formulation_approvals')->insert([
                ['formulation_id' => $fid, 'role_title' => 'Formulator (R&D)', 'approver_name' => 'Dr. Sofia Bianchi', 'initials' => 'SB', 'signed_at' => $now->copy()->subDays(20)],
                ['formulation_id' => $fid, 'role_title' => 'Lab Supervisor', 'approver_name' => 'Luca Bellini', 'initials' => 'LB', 'signed_at' => $now->copy()->subDays(19)],
                ['formulation_id' => $fid, 'role_title' => 'QA Head', 'approver_name' => 'Elena Rossi', 'initials' => 'ER', 'signed_at' => $now->copy()->subDays(18)],
            ]);
        }
        DB::table('formulation_approvals')->insert([
            ['formulation_id' => $form4Id, 'role_title' => 'Formulator (R&D)', 'approver_name' => 'Dr. Sofia Bianchi', 'initials' => 'SB', 'signed_at' => $now->copy()->subDays(5)],
        ]);

        // 4. Production Batches (Consistent lifecycle states!)
        $batch1Id = DB::table('production_batches')->insertGetId([
            'batch_number' => 'B-25-0415',
            'formulation_id' => $form1Id,
            'product_name' => 'Anti-Aging Renewal Cream 50ml',
            'target_size' => 1000.00,
            'line_code' => 'L01',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'progress' => 22,
            'status' => 'Running',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $batch2Id = DB::table('production_batches')->insertGetId([
            'batch_number' => 'B-25-0398',
            'formulation_id' => $form2Id,
            'product_name' => 'HydraGlow Hyaluronic Vitamin C Serum 30ml',
            'target_size' => 500.00,
            'line_code' => 'L03',
            'start_time' => '06:30',
            'end_time' => '14:00',
            'progress' => 100,
            'status' => 'Released',
            'created_at' => $now->copy()->subDays(3),
            'updated_at' => $now->copy()->subDays(2),
        ]);

        $batch3Id = DB::table('production_batches')->insertGetId([
            'batch_number' => 'B-25-0416',
            'formulation_id' => $form3Id,
            'product_name' => 'Gentle Purifying Micellar Water 200ml',
            'target_size' => 2000.00,
            'line_code' => 'L04',
            'start_time' => '07:00',
            'end_time' => '15:00',
            'progress' => 100,
            'status' => 'Completed',
            'created_at' => $now->copy()->subDay(),
            'updated_at' => $now,
        ]);

        // 5. Dispense Steps for Batch B-25-0415 (2 signed by Matteo Ferri, 7 pending)
        $b1Steps = [
            [1, 'A', 'Purified Water EP/USP', 'RM-00001', 'PW-250415', 676.50, 676.50, true],
            [2, 'A', 'Vegetable Glycerin 99.5%', 'RM-00142', 'GLY-8821-IT', 50.00, 50.042, true],
            [3, 'A', 'Niacinamide USP (Vitamin B3)', 'RM-00056', 'NIA-24091', 40.00, null, false],
            [4, 'A', 'Xanthan Gum Transparent Grade', 'RM-00062', 'XAN-24102', 3.00, null, false],
            [5, 'B', 'Cetearyl Alcohol (Lanette O)', 'RM-00104', 'CET-25011', 60.00, null, false],
            [6, 'B', 'Caprylic/Capric Triglyceride (MCT)', 'RM-00118', 'MCT-24089', 80.00, null, false],
            [7, 'B', 'Organic Shea Butter Refined', 'RM-00135', 'SHE-25004', 50.00, null, false],
            [8, 'B', 'Natural Tocopherol 70% (Vit E)', 'RM-00077', 'TOC-25008', 10.00, null, false],
            [9, 'C', 'Retinol 10% Encapsulated Liposomes', 'RM-00028', 'RET-23992', 10.00, null, false],
        ];
        foreach ($b1Steps as [$num, $phase, $mat, $code, $lotNo, $target, $actual, $signed]) {
            DB::table('batch_dispense_steps')->insert([
                'batch_id' => $batch1Id,
                'step_number' => $num,
                'phase' => $phase,
                'material_name' => $mat,
                'item_code' => $code,
                'scanned_lot_number' => $lotNo,
                'target_weight' => $target,
                'actual_weight' => $actual,
                'tolerance_percent' => 0.50,
                'scale_id' => 'WS-02',
                'operator_name' => $signed ? 'Matteo Ferri' : null,
                'is_signed' => $signed,
                'signed_at' => $signed ? $now->copy()->subMinutes(30) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Completed steps for B-25-0416 (so it appears in Completed Log & Pending QA cleanly)
        DB::table('batch_dispense_steps')->insert([
            'batch_id' => $batch3Id, 'step_number' => 1, 'phase' => 'A', 'material_name' => 'Purified Water EP/USP',
            'item_code' => 'RM-00001', 'scanned_lot_number' => 'PW-250415', 'target_weight' => 1830.00,
            'actual_weight' => 1830.00, 'tolerance_percent' => 0.50, 'scale_id' => 'WS-02',
            'operator_name' => 'Matteo Ferri', 'is_signed' => true, 'signed_at' => $now->copy()->subHours(2),
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // 6. QC Samples & QA Releases (Consistent!)
        $sampleReleasedId = DB::table('qc_samples')->insertGetId([
            'sample_number' => 'QC-S-004182',
            'batch_number' => 'B-25-0398',
            'product_name' => 'HydraGlow Hyaluronic Vitamin C Serum 30ml',
            'status' => 'Approved',
            'analyst_name' => 'Luca Bellini',
            'coa_filename' => 'COA-QC-004182.pdf',
            'created_at' => $now->copy()->subDays(2),
            'updated_at' => $now->copy()->subDays(2),
        ]);
        DB::table('qc_test_results')->insert([
            ['qc_sample_id' => $sampleReleasedId, 'parameter_name' => 'Appearance', 'min_spec' => 'Translucent viscous serum', 'max_spec' => null, 'actual_result' => 'Conforms (Translucent)', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
            ['qc_sample_id' => $sampleReleasedId, 'parameter_name' => 'pH @ 25°C', 'min_spec' => '5.20', 'max_spec' => '6.00', 'actual_result' => '5.58', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
            ['qc_sample_id' => $sampleReleasedId, 'parameter_name' => 'Viscosity @ 25°C', 'min_spec' => '2,500 cP', 'max_spec' => '4,500 cP', 'actual_result' => '3,420 cP', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
            ['qc_sample_id' => $sampleReleasedId, 'parameter_name' => 'Microbiology (TVC)', 'min_spec' => '< 100 CFU/g', 'max_spec' => '< 100 CFU/g', 'actual_result' => '< 10 CFU/g', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('qa_releases')->insert([
            'batch_number' => 'B-25-0398',
            'disposition' => 'Released',
            'qa_manager_name' => 'Elena Rossi',
            'approval_reason' => 'All analytical and microbiological specs conform to ISO 22716',
            'signature_statement' => '21 CFR Part 11 Electronic Release Signature',
            'released_at' => $now->copy()->subDays(2),
        ]);

        // Pending QA Release Sample for B-25-0416 (ready for Elena Rossi to inspect & release!)
        $samplePendingId = DB::table('qc_samples')->insertGetId([
            'sample_number' => 'QC-S-004189',
            'batch_number' => 'B-25-0416',
            'product_name' => 'Gentle Purifying Micellar Water 200ml',
            'status' => 'Pending QA release',
            'analyst_name' => 'Luca Bellini',
            'coa_filename' => 'COA-QC-004189.pdf',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('qc_test_results')->insert([
            ['qc_sample_id' => $samplePendingId, 'parameter_name' => 'Appearance', 'min_spec' => 'Clear aqueous liquid', 'max_spec' => null, 'actual_result' => 'Clear sparkling liquid', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
            ['qc_sample_id' => $samplePendingId, 'parameter_name' => 'pH @ 25°C', 'min_spec' => '5.00', 'max_spec' => '5.80', 'actual_result' => '5.42', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
            ['qc_sample_id' => $samplePendingId, 'parameter_name' => 'Density @ 20°C', 'min_spec' => '1.00 g/ml', 'max_spec' => '1.01 g/ml', 'actual_result' => '1.004 g/ml', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
            ['qc_sample_id' => $samplePendingId, 'parameter_name' => 'Microbiology (TVC)', 'min_spec' => '< 100 CFU/g', 'max_spec' => '< 100 CFU/g', 'actual_result' => '< 10 CFU/g', 'status' => 'Pass', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 7. Sales Orders (Matching unit 'pcs' + real financials)
        DB::table('sales_orders')->insert([
            [
                'order_number' => 'SO-26-0101',
                'customer_name' => 'Sephora Milano Flagship',
                'product_name' => 'Anti-Aging Renewal Cream 50ml',
                'item_id' => $itemIds['fg1'],
                'quantity' => 1500,
                'unit' => 'pcs',
                'unit_price' => 24.00,
                'total_amount' => 36000.00,
                'paid_amount' => 36000.00,
                'status' => 'Dispatched',
                'lot_number' => 'FG-250415-A',
                'dispatched_at' => $now->copy()->subDays(3),
                'notes' => 'Monthly flagship replenishment',
                'created_at' => $now->copy()->subDays(5),
                'updated_at' => $now->copy()->subDays(3),
            ],
            [
                'order_number' => 'SO-26-0102',
                'customer_name' => 'Douglas Italia Retail',
                'product_name' => 'Anti-Aging Renewal Cream 50ml',
                'item_id' => $itemIds['fg1'],
                'quantity' => 800,
                'unit' => 'pcs',
                'unit_price' => 24.00,
                'total_amount' => 19200.00,
                'paid_amount' => 5760.00,
                'status' => 'Pending',
                'lot_number' => null,
                'dispatched_at' => null,
                'notes' => '30% deposit collected · Ready for FEFO dispatch',
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDays(2),
            ],
            [
                'order_number' => 'SO-26-0103',
                'customer_name' => 'La Rinascente Beauty',
                'product_name' => 'HydraGlow Hyaluronic Vitamin C Serum 30ml',
                'item_id' => $itemIds['fg2'],
                'quantity' => 600,
                'unit' => 'pcs',
                'unit_price' => 28.00,
                'total_amount' => 16800.00,
                'paid_amount' => 0.00,
                'status' => 'Pending',
                'lot_number' => null,
                'dispatched_at' => null,
                'notes' => 'Net 30 corporate account',
                'created_at' => $now->copy()->subDay(),
                'updated_at' => $now->copy()->subDay(),
            ],
            [
                'order_number' => 'SO-26-0104',
                'customer_name' => 'Farmacia Centrale Roma',
                'product_name' => 'Gentle Purifying Micellar Water 200ml',
                'item_id' => $itemIds['fg3'],
                'quantity' => 1200,
                'unit' => 'pcs',
                'unit_price' => 12.50,
                'total_amount' => 15000.00,
                'paid_amount' => 15000.00,
                'status' => 'Dispatched',
                'lot_number' => 'FG-250416-C',
                'dispatched_at' => $now->copy()->subDay(),
                'notes' => 'Pharmacy chain quarterly order',
                'created_at' => $now->copy()->subDays(4),
                'updated_at' => $now->copy()->subDay(),
            ],
        ]);

        // 8. Traceability Genealogy
        DB::table('traceability_records')->insert([
            [
                'finished_lot' => 'FG-250415-A',
                'supplier_po' => 'PO-2026-0189',
                'supplier_name' => 'Cosmetica Materie S.p.A. & Lonza Special Ingredients',
                'raw_materials' => json_encode([
                    ['lot' => 'GLY-8821-IT', 'name' => 'Vegetable Glycerin 99.5%', 'qty' => '50.00 kg', 'status' => 'Dispensed', 'supplier' => 'Cosmetica Materie S.p.A.'],
                    ['lot' => 'NIA-24091', 'name' => 'Niacinamide USP', 'qty' => '40.00 kg', 'status' => 'Dispensed', 'supplier' => 'Lonza Special Ingredients'],
                    ['lot' => 'CET-25011', 'name' => 'Cetearyl Alcohol', 'qty' => '60.00 kg', 'status' => 'Dispensed', 'supplier' => 'BASF Personal Care'],
                    ['lot' => 'MCT-24089', 'name' => 'MCT Oil', 'qty' => '80.00 kg', 'status' => 'Dispensed', 'supplier' => 'Oleon Chemistry'],
                    ['lot' => 'RET-23992', 'name' => 'Retinol 10% Liposomes', 'qty' => '10.00 kg', 'status' => 'Dispensed', 'supplier' => 'Retinoid Labs Europe'],
                ]),
                'production_order' => 'B-25-0412',
                'bulk_batch' => 'BULK-25-0412',
                'customer_deliveries' => json_encode([
                    ['doc' => 'SO-26-0101', 'customer' => 'Sephora Milano Flagship', 'qty' => '1,500 pcs', 'status' => 'Dispatched'],
                ]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'finished_lot' => 'FG-250398-B',
                'supplier_po' => 'PO-2026-0142',
                'supplier_name' => 'BioActive Swiss AG & Hayashibara Japan',
                'raw_materials' => json_encode([
                    ['lot' => 'HA-25-0031', 'name' => 'Hyaluronic Acid LMW', 'qty' => '7.50 kg', 'status' => 'Dispensed', 'supplier' => 'BioActive Swiss AG'],
                    ['lot' => 'VC-25015', 'name' => 'Ascorbyl Glucoside AA2G', 'qty' => '25.00 kg', 'status' => 'Dispensed', 'supplier' => 'Hayashibara Japan'],
                    ['lot' => 'GLY-8821-IT', 'name' => 'Vegetable Glycerin 99.5%', 'qty' => '20.00 kg', 'status' => 'Dispensed', 'supplier' => 'Cosmetica Materie S.p.A.'],
                ]),
                'production_order' => 'B-25-0398',
                'bulk_batch' => 'BULK-25-0398',
                'customer_deliveries' => json_encode([]),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }
}
