<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar index performa untuk tabel inti yang paling sering difilter & diurutkan lewat sidebar.
     *
     * @return array<string, array<string, list<string>>>
     */
    private function indexDefinitions(): array
    {
        return [
            'users' => [
                'idx_users_role_status' => ['role', 'status'],
            ],
            'ingredients' => [
                'idx_ingredients_active_stock' => ['is_active', 'current_stock', 'minimum_stock'],
            ],
            'products' => [
                'idx_products_is_active' => ['is_active'],
            ],
            'catering_orders' => [
                'idx_catering_orders_status' => ['status'],
                'idx_catering_orders_delivery_date' => ['delivery_date'],
            ],
            'production_plans' => [
                'idx_production_plans_status' => ['status'],
                'idx_production_plans_production_date' => ['production_date'],
            ],
            'purchase_orders' => [
                'idx_purchase_orders_status' => ['status'],
                'idx_purchase_orders_order_date' => ['order_date'],
            ],
            'material_receipts' => [
                'idx_material_receipts_receipt_date' => ['receipt_date'],
            ],
            'material_requests' => [
                'idx_material_requests_status' => ['status'],
                'idx_material_requests_created_at' => ['created_at'],
            ],
            'ingredient_stock_transactions' => [
                'idx_stock_tx_created_at' => ['created_at'],
                'idx_stock_tx_transaction_date' => ['transaction_date'],
            ],
        ];
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->indexDefinitions() as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $indexes) {
                foreach ($indexes as $indexName => $columns) {
                    $allColumnsExist = true;
                    foreach ($columns as $column) {
                        if (! Schema::hasColumn($tableName, $column)) {
                            $allColumnsExist = false;
                            break;
                        }
                    }

                    if ($allColumnsExist && ! Schema::hasIndex($tableName, $indexName)) {
                        $table->index($columns, $indexName);
                    }
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->indexDefinitions() as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $indexes) {
                foreach (array_keys($indexes) as $indexName) {
                    if (Schema::hasIndex($tableName, $indexName)) {
                        $table->dropIndex($indexName);
                    }
                }
            });
        }
    }
};
