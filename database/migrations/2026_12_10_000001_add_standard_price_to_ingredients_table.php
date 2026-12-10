<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('ingredients') && ! Schema::hasColumn('ingredients', 'standard_price')) {
            Schema::table('ingredients', function (Blueprint $table) {
                $table->decimal('standard_price', 14, 2)->nullable()->default(0)->after('current_stock');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('ingredients') && Schema::hasColumn('ingredients', 'standard_price')) {
            Schema::table('ingredients', function (Blueprint $table) {
                $table->dropColumn('standard_price');
            });
        }
    }
};
