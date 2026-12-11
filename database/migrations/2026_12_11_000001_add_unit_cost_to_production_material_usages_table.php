<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom unit_cost pada production_material_usages untuk mengunci snapshot harga bahan historis,
     * serta backfill data historis yang sudah tercatat sebelum migrasi ini.
     */
    public function up(): void
    {
        if (! Schema::hasTable('production_material_usages')) {
            return;
        }

        if (! Schema::hasColumn('production_material_usages', 'unit_cost')) {
            Schema::table('production_material_usages', function (Blueprint $table): void {
                $table->decimal('unit_cost', 14, 2)->nullable()->after('unit');
            });
        }

        $usages = DB::table('production_material_usages')
            ->whereNull('unit_cost')
            ->orderBy('id')
            ->get(['id', 'ingredient_id', 'created_at']);

        if ($usages->isEmpty()) {
            return;
        }

        $ingredients = DB::table('ingredients')
            ->whereIn('id', $usages->pluck('ingredient_id')->unique()->all())
            ->pluck('standard_price', 'id');

        foreach ($usages as $usage) {
            $standardPrice = (float) ($ingredients->get($usage->ingredient_id) ?? 0);
            $snapshotCost = $standardPrice > 0 ? $standardPrice : null;

            if ($snapshotCost === null && Schema::hasTable('purchase_order_details')) {
                $poPrice = DB::table('purchase_order_details')
                    ->where('ingredient_id', $usage->ingredient_id)
                    ->whereNull('deleted_at')
                    ->where('price', '>', 0)
                    ->when($usage->created_at, fn ($q) => $q->where('created_at', '<=', $usage->created_at))
                    ->orderByDesc('id')
                    ->value('price');

                if ($poPrice !== null && (float) $poPrice > 0) {
                    $snapshotCost = (float) $poPrice;
                }
            }

            if ($snapshotCost !== null) {
                DB::table('production_material_usages')
                    ->where('id', $usage->id)
                    ->update(['unit_cost' => round($snapshotCost, 2)]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('production_material_usages') && Schema::hasColumn('production_material_usages', 'unit_cost')) {
            Schema::table('production_material_usages', function (Blueprint $table): void {
                $table->dropColumn('unit_cost');
            });
        }
    }
};
