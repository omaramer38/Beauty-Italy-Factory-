<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('name', 255);
                $table->string('brand_name', 255)->nullable();
                $table->string('customer_type', 64)->default('Private Label Brand');
                $table->string('contact_person', 120)->nullable();
                $table->string('phone', 64)->nullable();
                $table->string('email', 120)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('tax_number', 64)->nullable();
                $table->string('payment_terms', 80)->default('Net 30 Days');
                $table->string('status', 32)->default('Active');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index('status', 'idx_customers_status');
                $table->index('name', 'idx_customers_name');
                $table->index('brand_name', 'idx_customers_brand');
            });
        }

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->string('status', 32)->default('Pending')->change();
            if (!Schema::hasColumn('sales_orders', 'customer_id')) {
                $table->foreignId('customer_id')->nullable()->after('order_number')->constrained('customers')->nullOnDelete();
            }
            if (!Schema::hasColumn('sales_orders', 'brand_name')) {
                $table->string('brand_name', 255)->nullable()->after('customer_name');
            }
            if (!Schema::hasColumn('sales_orders', 'dispatched_qty')) {
                $table->decimal('dispatched_qty', 12, 3)->default(0)->after('quantity');
            }
            if (!Schema::hasColumn('sales_orders', 'tax_percent')) {
                $table->decimal('tax_percent', 5, 2)->default(0)->after('unit_price');
            }
            if (!Schema::hasColumn('sales_orders', 'tax_amount')) {
                $table->decimal('tax_amount', 12, 2)->default(0)->after('tax_percent');
            }
            if (!Schema::hasColumn('sales_orders', 'due_date')) {
                $table->date('due_date')->nullable()->after('dispatched_at');
            }
            $table->index(['customer_id', 'status'], 'idx_sales_customer_status');
        });

        if (!Schema::hasTable('sales_dispatches')) {
            Schema::create('sales_dispatches', function (Blueprint $table) {
                $table->id();
                $table->string('dispatch_number', 64)->unique();
                $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
                $table->string('lot_number', 64);
                $table->decimal('quantity', 12, 3);
                $table->string('unit', 32)->default('pcs');
                $table->string('dispatched_by', 120);
                $table->string('notes', 255)->nullable();
                $table->timestamp('dispatched_at')->useCurrent();

                $table->index(['sales_order_id', 'dispatched_at'], 'idx_sdisp_order_time');
                $table->index('lot_number', 'idx_sdisp_lot');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_dispatches');
        Schema::dropIfExists('customers');
    }
};
