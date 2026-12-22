<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Users RBAC & Security Metadata
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 64)->default('Shopfloor Operator')->after('email');
            }
            if (!Schema::hasColumn('users', 'title')) {
                $table->string('title', 120)->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'initials')) {
                $table->string('initials', 8)->default('BF')->after('title');
            }
            if (!Schema::hasColumn('users', 'department')) {
                $table->string('department', 80)->nullable()->after('initials');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('department');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('is_active');
            }
            $table->index(['role', 'is_active'], 'idx_users_role_active');
        });

        // 2. Formulations: qc_specs & indexes
        Schema::table('formulations', function (Blueprint $table) {
            if (!Schema::hasColumn('formulations', 'qc_specs')) {
                $table->text('qc_specs')->nullable()->after('method_instructions');
            }
            $table->index('status', 'idx_formulations_status');
            $table->index('product_name', 'idx_formulations_product');
            $table->index('category', 'idx_formulations_category');
        });

        // 3. Formulation lines: widen phase & add indexes
        Schema::table('formulation_lines', function (Blueprint $table) {
            $table->string('phase', 64)->default('A')->change();
            $table->index(['formulation_id', 'phase'], 'idx_flines_formulation_phase');
            $table->index('item_id', 'idx_flines_item');
        });

        // 4. Batch dispense steps: widen phase, add audit/override fields & indexes
        Schema::table('batch_dispense_steps', function (Blueprint $table) {
            $table->string('phase', 64)->default('A')->change();
            if (!Schema::hasColumn('batch_dispense_steps', 'operator_id')) {
                $table->foreignId('operator_id')->nullable()->after('operator_name')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('batch_dispense_steps', 'is_manual_override')) {
                $table->boolean('is_manual_override')->default(false)->after('is_signed');
            }
            if (!Schema::hasColumn('batch_dispense_steps', 'manual_reason')) {
                $table->string('manual_reason', 255)->nullable()->after('is_manual_override');
            }
            if (!Schema::hasColumn('batch_dispense_steps', 'tare_weight')) {
                $table->decimal('tare_weight', 10, 3)->default(0)->after('manual_reason');
            }
            $table->index(['batch_id', 'step_number'], 'idx_bds_batch_step');
            $table->index(['item_code', 'is_signed'], 'idx_bds_item_signed');
            $table->index('scanned_lot_number', 'idx_bds_lot');
        });

        // 5. Sales orders: financial fields & indexes
        Schema::table('sales_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_orders', 'unit_price')) {
                $table->decimal('unit_price', 12, 2)->default(0)->after('unit');
            }
            if (!Schema::hasColumn('sales_orders', 'total_amount')) {
                $table->decimal('total_amount', 12, 2)->default(0)->after('unit_price');
            }
            if (!Schema::hasColumn('sales_orders', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->default(0)->after('total_amount');
            }
            if (!Schema::hasColumn('sales_orders', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            }
            $table->index(['status', 'product_name'], 'idx_sales_status_product');
            $table->index('lot_number', 'idx_sales_lot');
            $table->index('created_at', 'idx_sales_created');
        });

        // 6. QA Releases: flexible disposition string (prevents enum crash on Quarantine Recall) + user_id + index
        Schema::table('qa_releases', function (Blueprint $table) {
            $table->string('disposition', 40)->default('Released')->change();
            if (!Schema::hasColumn('qa_releases', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('batch_number')->constrained('users')->nullOnDelete();
            }
            $table->index(['batch_number', 'released_at'], 'idx_qa_batch_released');
        });

        // 7. Core Performance Indexes
        Schema::table('items', function (Blueprint $table) {
            $table->index('type', 'idx_items_type');
            $table->index('name', 'idx_items_name');
        });

        Schema::table('lots', function (Blueprint $table) {
            $table->index(['item_id', 'status', 'expiry_date'], 'idx_lots_item_status_exp');
            $table->index(['status', 'quantity'], 'idx_lots_status_qty');
            $table->index('expiry_date', 'idx_lots_expiry');
            $table->index('source_document', 'idx_lots_source_doc');
            $table->index('storage_location', 'idx_lots_location');
        });

        Schema::table('inventory_ledger', function (Blueprint $table) {
            $table->index(['lot_id', 'created_at'], 'idx_ledger_lot_created');
            $table->index('transaction_type', 'idx_ledger_type');
            $table->index('source_document', 'idx_ledger_source');
        });

        Schema::table('production_batches', function (Blueprint $table) {
            $table->index(['status', 'progress'], 'idx_batches_status_progress');
            $table->index('formulation_id', 'idx_batches_formulation');
            $table->index('line_code', 'idx_batches_line');
        });

        Schema::table('qc_samples', function (Blueprint $table) {
            $table->index('batch_number', 'idx_qcs_batch');
            $table->index('status', 'idx_qcs_status');
        });

        Schema::table('qc_test_results', function (Blueprint $table) {
            $table->index('qc_sample_id', 'idx_qctr_sample');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->index('status', 'idx_suppliers_status');
            $table->index('name', 'idx_suppliers_name');
        });

        Schema::table('purchase_invoices', function (Blueprint $table) {
            $table->index(['supplier_id', 'status'], 'idx_pinv_supplier_status');
            $table->index('created_at', 'idx_pinv_created');
        });

        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            $table->index('purchase_invoice_id', 'idx_pitems_invoice');
            $table->index('item_id', 'idx_pitems_item');
        });

        Schema::table('traceability_records', function (Blueprint $table) {
            $table->index('finished_lot', 'idx_trace_finished_lot');
        });

        // 8. Immutable 21 CFR Part 11 / ISO 22716 Audit Logs Table
        if (!Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('user_name', 120);
                $table->string('user_role', 64);
                $table->string('action', 80);
                $table->string('entity_type', 64);
                $table->string('entity_id', 100);
                $table->string('summary', 255);
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['entity_type', 'entity_id'], 'idx_audit_entity');
                $table->index(['user_id', 'created_at'], 'idx_audit_user_time');
                $table->index('action', 'idx_audit_action');
                $table->index('created_at', 'idx_audit_created');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
