<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sales_orders')) {
            Schema::create('sales_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number')->unique();
                $table->string('customer_name');
                $table->string('product_name');
                $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
                $table->decimal('quantity', 12, 3);
                $table->string('unit')->default('kg');
                $table->enum('status', ['Pending', 'Dispatched', 'Cancelled'])->default('Pending');
                $table->string('lot_number')->nullable();
                $table->timestamp('dispatched_at')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_orders');
    }
};
