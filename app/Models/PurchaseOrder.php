<?php

namespace App\Models;

use App\Enums\PurchaseOrderStatus;
use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class PurchaseOrder extends Model
{
    /** @use HasFactory<PurchaseOrderFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'purchase_orders';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'created_by',
        'order_number',
        'order_date',
        'expected_date',
        'status',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'expected_date' => 'date',
            'status' => PurchaseOrderStatus::class,
        ];
    }

    /**
     * Simpan order_date dalam format tanggal murni Y-m-d tanpa memotong jam pada created_at/updated_at.
     *
     * @return Attribute<Carbon|null, mixed>
     */
    protected function orderDate(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): ?string => $value !== null && $value !== '' ? Carbon::parse($value)->toDateString() : null,
        );
    }

    /**
     * Simpan expected_date dalam format tanggal murni Y-m-d tanpa memotong jam pada created_at/updated_at.
     *
     * @return Attribute<Carbon|null, mixed>
     */
    protected function expectedDate(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): ?string => $value !== null && $value !== '' ? Carbon::parse($value)->toDateString() : null,
        );
    }

    /**
     * Vendor/supplier tempat PO ini dikirimkan.
     *
     * @return BelongsTo<Supplier, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'vendor_id');
    }

    /**
     * Pengguna yang membuat purchase order ini.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Rincian bahan baku yang dipesan dalam PO ini.
     *
     * @return HasMany<PurchaseOrderDetail, $this>
     */
    public function details(): HasMany
    {
        return $this->hasMany(PurchaseOrderDetail::class, 'purchase_order_id');
    }

    /**
     * Riwayat penerimaan fisik bahan baku untuk PO ini.
     *
     * @return HasMany<MaterialReceipt, $this>
     */
    public function materialReceipts(): HasMany
    {
        return $this->hasMany(MaterialReceipt::class, 'purchase_order_id');
    }

    /**
     * Menghitung grand total semua item dalam PO ini.
     */
    public function grandTotal(): float
    {
        return (float) $this->details->sum('subtotal');
    }

    /**
     * Scope filter berdasarkan status PO.
     *
     * @param  Builder<PurchaseOrder>  $query
     * @return Builder<PurchaseOrder>
     */
    public function scopeStatus(Builder $query, string|PurchaseOrderStatus|null $status): Builder
    {
        if (empty($status)) {
            return $query;
        }

        $value = $status instanceof PurchaseOrderStatus ? $status->value : $status;

        return $query->where('status', $value);
    }

    /**
     * Scope filter berdasarkan tanggal pesan.
     *
     * @param  Builder<PurchaseOrder>  $query
     * @return Builder<PurchaseOrder>
     */
    public function scopeOrderDate(Builder $query, ?string $date): Builder
    {
        if (empty($date)) {
            return $query;
        }

        return $query->whereDate('order_date', $date);
    }

    /**
     * Menghasilkan nomor PO baru otomatis dengan format: PO-YYYYMMDD-XXXX.
     */
    public static function generateOrderNumber(?Carbon $date = null): string
    {
        $date = $date ?? Carbon::now();
        $datePrefix = 'PO-'.$date->format('Ymd').'-';

        $lastOrder = static::withTrashed()
            ->where('order_number', 'LIKE', $datePrefix.'%')
            ->orderByDesc('order_number')
            ->first();

        $nextSeq = $lastOrder ? ((int) substr($lastOrder->order_number, -4)) + 1 : 1;
        $candidate = $datePrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        while (static::withTrashed()->where('order_number', $candidate)->exists()) {
            $nextSeq++;
            $candidate = $datePrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
