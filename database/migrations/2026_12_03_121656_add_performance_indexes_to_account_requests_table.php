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
        Schema::table('account_requests', function (Blueprint $table): void {
            $table->index(['deleted_at', 'created_at'], 'account_requests_deleted_created_idx');
            $table->index(['status', 'deleted_at'], 'account_requests_status_deleted_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('account_requests', function (Blueprint $table): void {
            $table->dropIndex('account_requests_deleted_created_idx');
            $table->dropIndex('account_requests_status_deleted_idx');
        });
    }
};
