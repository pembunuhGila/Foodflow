<?php

namespace App\Models;

use App\Services\UnitConverter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'unit',
        'selling_price',
        'is_active',
        'calories',
        'protein',
        'fat',
        'carbohydrates',
        'dietary_fiber',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'calories' => 'decimal:2',
            'protein' => 'decimal:2',
            'fat' => 'decimal:2',
            'carbohydrates' => 'decimal:2',
            'dietary_fiber' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Scope query to only include active products.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if the product is active.
     */
    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    /**
     * Get formatted Indonesian rupiah price.
     */
    public function formattedPrice(): string
    {
        return 'Rp '.number_format((float) $this->selling_price, 0, ',', '.');
    }

    /**
     * Calculate total macronutrients in grams (protein + fat + carbohydrates).
     */
    public function totalMacroNutrients(): float
    {
        return (float) $this->protein + (float) $this->fat + (float) $this->carbohydrates;
    }

    /**
     * Hitung estimasi HPP (Harga Pokok Produksi) bahan baku per 1 satuan menu berdasarkan resep dan harga bahan aktual.
     *
     * @param  array<int, float>|null  $preloadedReceivedCosts
     * @return array{
     *     hpp: float,
     *     margin: float,
     *     margin_percent: ?float,
     *     has_selling_price: bool,
     *     missing_price_count: int,
     *     item_costs: array<int, array{unit_cost: ?float, converted_quantity: float, line_cost: float, has_price: bool}>
     * }
     */
    public function calculateHppBreakdown(?UnitConverter $converter = null, ?array $preloadedReceivedCosts = null): array
    {
        $converter ??= app(UnitConverter::class);

        if (! $this->relationLoaded('recipeItems')) {
            $this->load('recipeItems.ingredient');
        }

        if ($preloadedReceivedCosts === null) {
            $ingredientIds = $this->recipeItems
                ->pluck('ingredient_id')
                ->filter()
                ->unique()
                ->all();
            $preloadedReceivedCosts = Ingredient::latestReceivedUnitCosts($ingredientIds, null, $converter);
        }

        $totalHpp = 0.0;
        $missingPriceCount = 0;
        $itemCosts = [];

        foreach ($this->recipeItems as $item) {
            $ingredient = $item->ingredient;
            $unitCost = $ingredient ? $ingredient->resolveEffectiveUnitCost($preloadedReceivedCosts) : null;
            $hasPrice = $unitCost !== null && $unitCost > 0;

            if (! $hasPrice) {
                $missingPriceCount++;
            }

            $convertedQty = (float) $item->quantity_per_unit;
            if ($ingredient && $item->unit && $ingredient->unit) {
                $converted = $converter->convert($item->quantity_per_unit, $item->unit, $ingredient->unit);
                if ($converted !== null) {
                    $convertedQty = $converted;
                }
            }

            $lineCost = $hasPrice ? round($convertedQty * $unitCost, 2) : 0.0;
            $totalHpp += $lineCost;

            $itemCosts[$item->id] = [
                'unit_cost' => $hasPrice ? round($unitCost, 2) : null,
                'converted_quantity' => round($convertedQty, 4),
                'line_cost' => $lineCost,
                'has_price' => $hasPrice,
            ];
        }

        $totalHpp = round($totalHpp, 2);
        $sellingPrice = (float) ($this->selling_price ?? 0);
        $hasSellingPrice = $sellingPrice > 0;
        $margin = round($sellingPrice - $totalHpp, 2);
        $marginPercent = $hasSellingPrice ? round(($margin / $sellingPrice) * 100, 1) : null;

        return [
            'hpp' => $totalHpp,
            'margin' => $margin,
            'margin_percent' => $marginPercent,
            'has_selling_price' => $hasSellingPrice,
            'missing_price_count' => $missingPriceCount,
            'item_costs' => $itemCosts,
        ];
    }

    /**
     * Hitung estimasi HPP per 1 satuan menu.
     */
    public function calculateHpp(?UnitConverter $converter = null): float
    {
        return $this->calculateHppBreakdown($converter)['hpp'];
    }

    /**
     * Detail rincian komposisi resep bahan baku.
     *
     * @return HasMany<ProductIngredient, $this>
     */
    public function recipeItems(): HasMany
    {
        return $this->hasMany(ProductIngredient::class);
    }

    /**
     * Cek apakah menu sudah memiliki komposisi resep bahan baku.
     */
    public function hasRecipe(): bool
    {
        return $this->recipeItems()->exists();
    }

    /**
     * Bahan baku yang terhubung dengan menu ini melalui resep.
     *
     * @return BelongsToMany<Ingredient, $this>
     */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'product_ingredients')
            ->withPivot(['id', 'quantity_per_unit', 'unit'])
            ->withTimestamps();
    }

    /**
     * Rincian rencana produksi yang memuat menu ini.
     *
     * @return HasMany<ProductionPlanDetail, $this>
     */
    public function productionPlanDetails(): HasMany
    {
        return $this->hasMany(ProductionPlanDetail::class, 'product_id');
    }

    /**
     * Rencana produksi yang memuat menu ini.
     *
     * @return BelongsToMany<ProductionPlan, $this>
     */
    public function productionPlans(): BelongsToMany
    {
        return $this->belongsToMany(ProductionPlan::class, 'production_plan_details', 'product_id', 'production_plan_id')
            ->withPivot(['id', 'planned_quantity', 'notes'])
            ->withTimestamps();
    }
}
