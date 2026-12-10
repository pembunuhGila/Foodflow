<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\MaterialReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MaterialReceipt extends Model
{
    /** @use HasFactory<MaterialReceiptFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Cache metadata kolom opsional legacy per driver database.
     *
     * @var array<string, array{created_by: bool, status: bool}>
     */
    protected static array $legacyColumnCache = [];

    protected $table = 'material_receipts';

    protected $fillable = [
        'purchase_order_id',
        'received_by',
        'created_by',
        'receipt_number',
        'receipt_date',
        'status',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $receipt): void {
            $driver = DB::getDriverName();

            if (! isset(self::$legacyColumnCache[$driver])) {
                self::$legacyColumnCache[$driver] = [
                    'created_by' => Schema::hasColumn('material_receipts', 'created_by'),
                    'status' => Schema::hasColumn('material_receipts', 'status'),
                ];
            }

            if (self::$legacyColumnCache[$driver]['created_by'] && empty($receipt->created_by) && ! empty($receipt->received_by)) {
                $receipt->setAttribute('created_by', $receipt->received_by);
            }

            if (self::$legacyColumnCache[$driver]['status'] && empty($receipt->status)) {
                $receipt->setAttribute('status', 'Completed');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(MaterialReceiptDetail::class, 'material_receipt_id');
    }

    /**
     * Menghasilkan nomor tanda terima penerimaan bahan: RC-YYYYMMDD-XXXX.
     */
    public static function generateReceiptNumber(?CarbonInterface $date = null): string
    {
        $date = $date ?? Carbon::now();
        $datePrefix = 'RC-'.$date->format('Ymd').'-';

        $last = static::withTrashed()
            ->where('receipt_number', 'LIKE', $datePrefix.'%')
            ->orderByDesc('id')
            ->first();

        $nextSeq = $last ? ((int) substr($last->receipt_number, -4)) + 1 : 1;
        $candidate = $datePrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        while (static::withTrashed()->where('receipt_number', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $datePrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
