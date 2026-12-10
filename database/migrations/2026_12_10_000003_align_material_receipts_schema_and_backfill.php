<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Selaraskan skema tabel material_receipts di PostgreSQL/Supabase dengan model aplikasi:
     * 1) Tambah kolom received_by jika belum ada (legacy hanya punya created_by).
     * 2) Jadikan created_by dan purchase_order_id nullable agar penerimaan mandiri (tanpa PO)
     *    dan insert via received_by tidak gagal constraint NOT NULL.
     * 3) Jalankan backfill idempoten untuk PO historis berstatus received/completed yang belum
     *    memiliki catatan MaterialReceipt tanpa mengubah saldo current_stock.
     */
    public function up(): void
    {
        if (! Schema::hasTable('material_receipts')) {
            return;
        }

        if (! Schema::hasColumn('material_receipts', 'received_by')) {
            Schema::table('material_receipts', function (Blueprint $table): void {
                $table->foreignId('received_by')
                    ->nullable()
                    ->constrained('users')
                    ->restrictOnDelete();
            });
        }

        $hasCreatedBy = Schema::hasColumn('material_receipts', 'created_by');
        $hasStatus = Schema::hasColumn('material_receipts', 'status');

        if ($hasCreatedBy) {
            DB::table('material_receipts')
                ->whereNull('received_by')
                ->whereNotNull('created_by')
                ->update(['received_by' => DB::raw('created_by')]);
        }

        $driver = DB::getDriverName();
        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE material_receipts ALTER COLUMN purchase_order_id DROP NOT NULL');
            if ($hasCreatedBy) {
                DB::statement('ALTER TABLE material_receipts ALTER COLUMN created_by DROP NOT NULL');
            }
        } else {
            Schema::table('material_receipts', function (Blueprint $table) use ($hasCreatedBy): void {
                $table->unsignedBigInteger('purchase_order_id')->nullable()->change();
                if ($hasCreatedBy) {
                    $table->unsignedBigInteger('created_by')->nullable()->change();
                }
            });
        }

        if (! Schema::hasTable('purchase_orders') || ! Schema::hasTable('material_receipt_details')) {
            return;
        }

        $legacyOrders = DB::table('purchase_orders')
            ->whereNull('deleted_at')
            ->whereIn('status', ['received', 'completed'])
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('material_receipts')
                    ->whereColumn('material_receipts.purchase_order_id', 'purchase_orders.id')
                    ->whereNull('material_receipts.deleted_at');
            })
            ->orderBy('id')
            ->get();

        if ($legacyOrders->isEmpty()) {
            return;
        }

        $fallbackReceiverId = DB::table('users')
            ->whereNull('deleted_at')
            ->orderByRaw("CASE WHEN role IN ('gudang', 'admin') THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->value('id');

        DB::transaction(function () use ($legacyOrders, $fallbackReceiverId, $hasCreatedBy, $hasStatus): void {
            $now = now();

            foreach ($legacyOrders as $po) {
                $receiverId = $po->created_by ?: $fallbackReceiverId;
                if (! $receiverId) {
                    continue;
                }

                $receiptDate = Carbon::parse($po->expected_date ?? $po->order_date ?? $now->toDateString());
                $prefix = 'RC-'.$receiptDate->format('Ymd').'-';

                $lastNumber = DB::table('material_receipts')
                    ->where('receipt_number', 'like', $prefix.'%')
                    ->orderByDesc('id')
                    ->value('receipt_number');

                $nextSeq = $lastNumber ? ((int) substr((string) $lastNumber, -4)) + 1 : 1;
                $receiptNumber = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

                while (DB::table('material_receipts')->where('receipt_number', $receiptNumber)->exists()) {
                    $nextSeq++;
                    $receiptNumber = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
                }

                $insertPayload = [
                    'purchase_order_id' => $po->id,
                    'received_by' => $receiverId,
                    'receipt_number' => $receiptNumber,
                    'receipt_date' => $receiptDate->format('Y-m-d'),
                    'notes' => "Penyelarasan otomatis riwayat penerimaan historis untuk PO {$po->order_number}.",
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if ($hasCreatedBy) {
                    $insertPayload['created_by'] = $receiverId;
                }

                if ($hasStatus) {
                    $insertPayload['status'] = 'Completed';
                }

                $receiptId = DB::table('material_receipts')->insertGetId($insertPayload);

                $details = DB::table('purchase_order_details')
                    ->where('purchase_order_id', $po->id)
                    ->whereNull('deleted_at')
                    ->get();

                foreach ($details as $detail) {
                    DB::table('material_receipt_details')->insert([
                        'material_receipt_id' => $receiptId,
                        'ingredient_id' => $detail->ingredient_id,
                        'quantity' => $detail->quantity,
                        'unit' => $detail->unit,
                        'condition' => 'baik',
                        'notes' => "Data historis dari {$po->order_number} (tanpa perubahan ulang saldo stok).",
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                if ($po->status === 'completed') {
                    DB::table('purchase_orders')
                        ->where('id', $po->id)
                        ->update([
                            'status' => 'received',
                            'updated_at' => $now,
                        ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Skema alignment & backfill tidak di-rollback agar data penerimaan bahan tetap utuh.
    }
};
