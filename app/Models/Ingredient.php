<?php

namespace App\Models;

use Database\Factories\IngredientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ingredient extends Model
{
    /** @use HasFactory<IngredientFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'category',
        'unit',
        'minimum_stock',
        'current_stock',
        'standard_price',
        'calories',
        'protein',
        'fat',
        'carbohydrates',
        'notes',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_stock' => 'decimal:2',
            'minimum_stock' => 'decimal:2',
            'standard_price' => 'decimal:2',
            'calories' => 'decimal:2',
            'protein' => 'decimal:2',
            'fat' => 'decimal:2',
            'carbohydrates' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope a query to only include active ingredients.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope query to ingredients where current_stock is below or equal to minimum_stock (BR-06).
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '<=', 'minimum_stock');
    }

    /**
     * Scope alias for low stock ingredients.
     */
    public function scopeUnderMinimumStock(Builder $query): Builder
    {
        return $this->scopeLowStock($query);
    }

    /**
     * Scope alias for ingredients needing restock.
     */
    public function scopeNeedsRestock(Builder $query): Builder
    {
        return $this->scopeLowStock($query);
    }

    /**
     * Scope query to ingredients that are completely out of stock (current_stock <= 0).
     */
    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('current_stock', '<=', 0);
    }

    /**
     * Scope query to ingredients with sufficient stock (> minimum_stock).
     */
    public function scopeSufficientStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '>', 'minimum_stock');
    }

    /**
     * Determine if the ingredient is active.
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Check if current stock (or provided stock) is below or equal to the minimum stock threshold (BR-06).
     */
    public function isLowStock(float|int|string|null $currentStock = null): bool
    {
        $stock = $currentStock !== null ? (float) $currentStock : (float) ($this->current_stock ?? 0);

        return $stock <= (float) $this->minimum_stock;
    }

    /**
     * Check if the ingredient is at or below its minimum stock threshold (alias for isLowStock).
     */
    public function isUnderMinimumStock(float|int|string|null $currentStock = null): bool
    {
        return $this->isLowStock($currentStock);
    }

    /**
     * Check if the ingredient is completely out of stock.
     */
    public function isOutOfStock(float|int|string|null $currentStock = null): bool
    {
        $stock = $currentStock !== null ? (float) $currentStock : (float) ($this->current_stock ?? 0);

        return $stock <= 0;
    }

    /**
     * Check if the ingredient needs restock (alias for isLowStock).
     */
    public function needsRestock(float|int|string|null $currentStock = null): bool
    {
        return $this->isLowStock($currentStock);
    }

    /**
     * Calculate stock deficit below minimum stock threshold.
     */
    public function getStockDeficit(float|int|string|null $currentStock = null): float
    {
        $stock = $currentStock !== null ? (float) $currentStock : (float) ($this->current_stock ?? 0);

        return max(0.0, (float) $this->minimum_stock - $stock);
    }

    /**
     * Get stock status level: 'out_of_stock', 'low_stock', or 'sufficient'.
     */
    public function getStockStatusLevel(float|int|string|null $currentStock = null): string
    {
        $stock = $currentStock !== null ? (float) $currentStock : (float) ($this->current_stock ?? 0);

        if ($stock <= 0) {
            return 'out_of_stock';
        }

        if ($stock <= (float) $this->minimum_stock) {
            return 'low_stock';
        }

        return 'sufficient';
    }

    /**
     * Menu masakan yang menggunakan bahan baku ini dalam resepnya.
     *
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_ingredients')
            ->withPivot(['id', 'quantity_per_unit', 'unit'])
            ->withTimestamps();
    }

    /**
     * Detail item resep terkait.
     *
     * @return HasMany<ProductIngredient, $this>
     */
    public function recipeItems(): HasMany
    {
        return $this->hasMany(ProductIngredient::class);
    }

    /**
     * Riwayat transaksi pergerakan stok bahan baku.
     *
     * @return HasMany<IngredientStockTransaction, $this>
     */
    public function stockTransactions(): HasMany
    {
        return $this->hasMany(IngredientStockTransaction::class, 'ingredient_id');
    }

    /**
     * Rincian purchase order yang memuat bahan baku ini.
     *
     * @return HasMany<PurchaseOrderDetail, $this>
     */
    public function purchaseOrderDetails(): HasMany
    {
        return $this->hasMany(PurchaseOrderDetail::class, 'ingredient_id');
    }

    /**
     * Estimasi biaya acuan per unit satuan bahan baku (diambil dari PO supplier terbaru, estimasi harga master, atau estimasi kategori).
     */
    public function getEstimatedCostPerUnitAttribute(): float
    {
        $latestPrice = $this->purchaseOrderDetails()->latest('id')->value('price');
        if ($latestPrice && (float) $latestPrice > 0) {
            return (float) $latestPrice;
        }

        if ($this->standard_price && (float) $this->standard_price > 0) {
            return (float) $this->standard_price;
        }

        return match (strtolower($this->category ?? '')) {
            'protein hewani', 'daging' => 45000.0,
            'protein nabati' => 15000.0,
            'karbohidrat' => 14000.0,
            'sayuran' => 12000.0,
            'bumbu & rempah' => 25000.0,
            'minyak & lemak' => 20000.0,
            default => 15000.0,
        };
    }

    /**
     * Harga beli terakhir dari PO atau harga estimasi master bahan baku (untuk ekspor & tampilan ringkas).
     */
    public function getLastPurchasePriceAttribute(): ?float
    {
        $latestPrice = $this->purchaseOrderDetails()->latest('id')->value('price');
        if ($latestPrice && (float) $latestPrice > 0) {
            return (float) $latestPrice;
        }

        return ($this->standard_price && (float) $this->standard_price > 0)
            ? (float) $this->standard_price
            : null;
    }

    /**
     * Harga satuan aktual bahan baku (standard_price jika > 0, else harga PO terakhir, else 0.0).
     */
    public function getEffectiveUnitCostAttribute(): float
    {
        if ($this->standard_price !== null && (float) $this->standard_price > 0) {
            return (float) $this->standard_price;
        }

        if ($this->relationLoaded('purchaseOrderDetails')) {
            $latestLoaded = $this->purchaseOrderDetails
                ->sortByDesc('id')
                ->first(fn (PurchaseOrderDetail $detail): bool => (float) ($detail->price ?? 0) > 0);

            return $latestLoaded ? (float) $latestLoaded->price : 0.0;
        }

        $latestPrice = $this->purchaseOrderDetails()
            ->where('price', '>', 0)
            ->latest('id')
            ->value('price');

        return $latestPrice !== null ? (float) $latestPrice : 0.0;
    }

    /**
     * Rincian permintaan bahan baku yang melibatkan bahan ini.
     *
     * @return HasMany<MaterialRequestDetail, $this>
     */
    public function materialRequestDetails(): HasMany
    {
        return $this->hasMany(MaterialRequestDetail::class, 'ingredient_id');
    }

    /**
     * Determine if this ingredient's unit allows decimal quantities (weight/volume).
     */
    public function allowsDecimalQuantity(): bool
    {
        return in_array(strtolower($this->unit), ['kg', 'g', 'gram', 'l', 'liter', 'ml']);
    }

    public function getCurrentStock(): ?float
    {
        return $this->current_stock !== null ? (float) $this->current_stock : null;
    }

    /**
     * Format nilai stok gudang dengan satuan (strip '-' jika data tidak tersedia).
     */
    public function formattedCurrentStock(): string
    {
        $stock = $this->getCurrentStock();

        if ($stock === null) {
            return '-';
        }

        $amount = rtrim(rtrim(number_format($stock, 2, ',', '.'), '0'), ',');

        return "{$amount} {$this->unit}";
    }
}
