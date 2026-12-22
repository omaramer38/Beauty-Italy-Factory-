<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formulations', function (Blueprint $table) {
            if (!Schema::hasColumn('formulations', 'standard_units')) {
                $table->unsignedInteger('standard_units')->nullable()->after('target_batch_size');
            }
            if (!Schema::hasColumn('formulations', 'unit_weight_grams')) {
                $table->decimal('unit_weight_grams', 10, 2)->nullable()->after('standard_units');
            }
        });

        Schema::table('production_batches', function (Blueprint $table) {
            if (!Schema::hasColumn('production_batches', 'target_units')) {
                $table->unsignedInteger('target_units')->nullable()->after('target_size');
            }
        });
    }

    public function down(): void
    {
        Schema::table('production_batches', function (Blueprint $table) {
            $cols = array_filter(['target_units'], fn($c) => Schema::hasColumn('production_batches', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('formulations', function (Blueprint $table) {
            $cols = array_filter(['standard_units', 'unit_weight_grams'], fn($c) => Schema::hasColumn('formulations', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
