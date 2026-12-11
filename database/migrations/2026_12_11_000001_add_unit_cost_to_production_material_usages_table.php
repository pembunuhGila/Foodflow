<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom nullable unit_cost pada production_material_usages untuk menyimpan snapshot harga bahan saat pencatatan.
     * Backfill data historis dipisahkan ke Artisan command `production:backfill-usage-costs` agar dapat diaudit & diulang.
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
