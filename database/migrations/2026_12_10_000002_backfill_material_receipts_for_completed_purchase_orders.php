<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lengkapi catatan penerimaan bahan (MaterialReceipt) untuk PO historis yang sudah selesai/diterima
     * tanpa mengubah atau menggandakan saldo stok bahan baku saat ini.
     */
    public function up(): void
    {
        if (! Schema::hasTable('purchase_orders')
            || ! Schema::hasTable('material_receipts')
            || ! Schema::hasTable('material_receipt_details')
            || ! Schema::hasColumn('material_receipts', 'received_by')) {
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

        DB::transaction(function () use ($legacyOrders, $fallbackReceiverId): void {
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

                $receiptId = DB::table('material_receipts')->insertGetId([
                    'purchase_order_id' => $po->id,
                    'received_by' => $receiverId,
                    'receipt_number' => $receiptNumber,
                    'receipt_date' => $receiptDate->format('Y-m-d'),
                    'notes' => "Penyelarasan otomatis riwayat penerimaan historis untuk PO {$po->order_number}.",
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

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
        // Backfill data historis sengaja tidak di-rollback agar audit trail tetap terjaga.
    }
};
