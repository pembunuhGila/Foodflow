<?php

namespace App\Http\Controllers;

use App\Enums\ProductionPlanStatus;
use App\Http\Requests\StoreProductionRealizationRequest;
use App\Models\Ingredient;
use App\Models\MaterialRequestDetail;
use App\Models\Production;
use App\Models\ProductionMaterialUsage;
use App\Models\ProductionPlan;
use App\Services\ProductionIngredientCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductionRealizationController extends Controller
{
    public function __construct(
        protected ProductionIngredientCalculator $calculator
    ) {}

    /**
     * Menampilkan daftar rencana produksi aktif yang siap / sedang dicatat realisasinya.
     */
    public function index(Request $request): View
    {
        $hasSearch = $request->filled('search');
        $statusFilter = $request->has('status')
            ? (string) $request->input('status', 'in_progress')
            : ($hasSearch ? 'all' : 'in_progress');

        $query = ProductionPlan::query()
            ->with(['creator', 'details.product', 'details.production'])
            ->withCount([
                'details',
                'materialUsages',
                'materialUsages as needs_review_count' => fn ($q) => $q->where('needs_review', true),
            ]);

        if ($hasSearch) {
            $search = trim((string) $request->input('search'));
            $like = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('plan_number', $like, "%{$search}%");
        }

        if ($request->filled('production_date')) {
            $query->productionDate($request->input('production_date'));
        }

        if ($statusFilter === 'all') {
            $query->whereIn('status', [
                ProductionPlanStatus::Scheduled->value,
                ProductionPlanStatus::InProgress->value,
                ProductionPlanStatus::Completed->value,
            ]);
        } elseif ($statusFilter === 'scheduled') {
            $query->status(ProductionPlanStatus::Scheduled);
        } elseif ($statusFilter === 'completed') {
            $query->status(ProductionPlanStatus::Completed);
        } else {
            // Default: tampilkan yang sedang dimasak (in_progress)
            $query->status(ProductionPlanStatus::InProgress);
        }

        $sortDirection = strtolower((string) $request->input('sort', 'desc')) === 'asc' ? 'asc' : 'desc';

        $plans = $query->orderBy('production_date', $sortDirection)
            ->orderBy('id', $sortDirection)
            ->paginate(10)
            ->withQueryString();

        // Rencana produksi in_progress & scheduled yang tersedia untuk tombol cepat
        $inProgressCount = ProductionPlan::query()
            ->status(ProductionPlanStatus::InProgress)
            ->count();

        $scheduledCount = ProductionPlan::query()
            ->status(ProductionPlanStatus::Scheduled)
            ->count();

        return view('productions.index', [
            'plans' => $plans,
            'currentSearch' => $request->input('search'),
            'currentStatus' => $statusFilter,
            'currentDate' => $request->input('production_date'),
            'currentSort' => $sortDirection,
            'inProgressCount' => $inProgressCount,
            'scheduledCount' => $scheduledCount,
        ]);
    }

    /**
     * Menampilkan formulir pencatatan realisasi porsi masak untuk rencana produksi terpilih.
     */
    public function create(Request $request, ?ProductionPlan $productionPlan = null): View|RedirectResponse
    {
        if (! $request->user()?->isProduksi()) {
            abort(403, 'Akses Ditolak: Hanya staf produksi yang dapat mencatat realisasi masak.');
        }

        // Jika parameter model binding tidak ada, cari lewat query parameter ?plan_id=
        if (! $productionPlan && $request->filled('plan_id')) {
            $productionPlan = ProductionPlan::find($request->input('plan_id'));
        }

        // Jika masih belum ada rencana terpilih, arahkan ke daftar rencana
        if (! $productionPlan) {
            $firstInProgress = ProductionPlan::query()
                ->status(ProductionPlanStatus::InProgress)
                ->orderBy('production_date')
                ->first();

            if ($firstInProgress) {
                return redirect()->route('production-plans.realization.create', $firstInProgress);
            }

            return redirect()
                ->route('productions.index')
                ->with('info', 'Silakan pilih salah satu rencana produksi yang sedang berjalan untuk mencatat realisasi masakan.');
        }

        // Periksa status rencana produksi
        $statusValue = $productionPlan->status instanceof ProductionPlanStatus
            ? $productionPlan->status->value
            : $productionPlan->status;

        if ($statusValue !== ProductionPlanStatus::InProgress->value) {
            if ($statusValue === ProductionPlanStatus::Completed->value) {
                return redirect()
                    ->route('productions.index')
                    ->with('warning', "Rencana produksi {$productionPlan->plan_number} sudah berstatus Selesai dan tidak menerima pencatatan baru.");
            }

            return redirect()
                ->route('productions.index')
                ->with('warning', "Pencatatan realisasi hanya dapat dilakukan pada rencana produksi yang sedang berjalan (In Progress). Status saat ini: {$productionPlan->status->label()}.");
        }

        $productionPlan->load([
            'creator',
            'details.product.recipeItems.ingredient',
            'details.production',
            'materialUsages',
        ]);

        $calculation = $this->calculator->calculateForPlan($productionPlan);
        $existingUsages = $productionPlan->materialUsages->keyBy('ingredient_id');
        $actualPortionsByDetailId = $productionPlan->details->mapWithKeys(
            fn ($detail): array => [$detail->id => (int) ($detail->production?->actual_quantity ?? 0)]
        );
        $issuedByIngredient = MaterialRequestDetail::query()
            ->whereHas('materialRequest', fn ($q) => $q->where('production_plan_id', $productionPlan->id))
            ->selectRaw('ingredient_id, SUM(issued_quantity) as total_issued')
            ->groupBy('ingredient_id')
            ->pluck('total_issued', 'ingredient_id')
            ->map(fn ($v): float => (float) $v);

        $materialUsageItems = collect($calculation['items'])->map(function (array $item) use ($existingUsages, $issuedByIngredient, $actualPortionsByDetailId): array {
            $ingredient = $item['ingredient'];
            $existing = $existingUsages->get($ingredient->id);
            $planned = round((float) ($item['required_quantity'] ?? 0), 3);
            $issued = round((float) ($issuedByIngredient->get($ingredient->id) ?? 0.0), 3);

            $detailRates = [];
            foreach ($item['menu_breakdown'] ?? [] as $breakdown) {
                $detailId = (int) ($breakdown['detail_id'] ?? 0);
                $plannedPortions = (float) ($breakdown['planned_quantity'] ?? 0);
                $subtotalQty = (float) ($breakdown['subtotal_quantity'] ?? 0);

                if ($detailId > 0 && $plannedPortions > 0) {
                    $detailRates[$detailId] = round(($detailRates[$detailId] ?? 0.0) + ($subtotalQty / $plannedPortions), 6);
                }
            }

            $autoForCurrentPortions = 0.0;
            foreach ($detailRates as $detailId => $rate) {
                $autoForCurrentPortions += ((int) ($actualPortionsByDetailId->get($detailId) ?? 0)) * $rate;
            }
            $autoForCurrentPortions = round($autoForCurrentPortions, 3);

            if ($existing) {
                $actual = round((float) $existing->actual_quantity, 3);
                $manualDelta = round($actual - $autoForCurrentPortions, 3);
                $remaining = round((float) $existing->remaining_quantity, 3);
                $expectedAutoRemaining = $issued > 0 ? max(0.0, round($issued - $actual, 3)) : 0.0;
                $remainingManual = $issued > 0 && abs($remaining - $expectedAutoRemaining) > 0.0001;
            } else {
                $actual = $autoForCurrentPortions;
                $manualDelta = 0.0;
                $remaining = $issued > 0 ? max(0.0, round($issued - $actual, 3)) : 0.0;
                $remainingManual = false;
            }

            return [
                'ingredient_id' => $ingredient->id,
                'ingredient_name' => $ingredient->name,
                'unit' => $item['unit'] ?? $ingredient->unit,
                'planned_quantity' => $planned,
                'issued_quantity' => $issued,
                'actual_quantity' => $actual,
                'auto_quantity' => $autoForCurrentPortions,
                'manual_delta' => $manualDelta,
                'detail_rates' => $detailRates,
                'remaining_quantity' => $remaining,
                'remaining_manual' => $remainingManual,
                'waste_quantity' => $existing ? round((float) $existing->waste_quantity, 3) : 0.0,
                'return_status' => $existing?->return_status ?? 'none',
                'notes' => $existing?->notes ?? '',
            ];
        })->values()->all();

        return view('productions.create', [
            'plan' => $productionPlan,
            'today' => Carbon::today()->format('Y-m-d'),
            'materialUsageItems' => $materialUsageItems,
        ]);
    }

    /**
     * Menyimpan atau memperbarui data realisasi porsi masak dan mengevaluasi status penyelesaian rencana.
     */
    public function store(StoreProductionRealizationRequest $request, ProductionPlan $productionPlan): RedirectResponse
    {
        if (! $request->user()?->isProduksi()) {
            abort(403, 'Akses Ditolak: Hanya staf produksi yang dapat mencatat realisasi masak.');
        }

        $validated = $request->validated();
        $productionDate = $validated['production_date'] ?? Carbon::today()->format('Y-m-d');
        $userId = $request->user()->id;

        // Cek apakah kolom notes tersedia pada tabel productions di database aktif
        $hasNotesColumn = Schema::hasColumn('productions', 'notes');

        // Deteksi apakah pengguna memasukkan catatan (umum maupun per menu)
        $hasUserNotes = ! empty(trim((string) ($validated['notes'] ?? '')));

        $result = DB::transaction(function () use ($validated, $productionPlan, $productionDate, $userId, $hasNotesColumn, &$hasUserNotes) {
            // Peta detail yang valid
            $details = $productionPlan->details()->with('product')->get()->keyBy('id');

            foreach ($validated['items'] as $item) {
                $detailId = (int) $item['detail_id'];
                $detail = $details->get($detailId);

                if (! $detail) {
                    continue;
                }

                if (! empty(trim((string) ($item['notes'] ?? '')))) {
                    $hasUserNotes = true;
                }

                $actualQty = (int) $item['actual_quantity'];
                $plannedQty = (int) $detail->planned_quantity;

                // Tentukan status realisasi per menu
                // completed: realisasi memenuhi atau melampaui rencana
                // partial: realisasi masih di bawah target rencana
                $itemStatus = ($actualQty >= $plannedQty) ? 'completed' : 'partial';

                $existing = Production::where('production_plan_detail_id', $detail->id)->first();

                if ($existing) {
                    $updatePayload = [
                        'actual_quantity' => $actualQty,
                        'production_date' => $productionDate,
                        'status' => $itemStatus,
                    ];

                    if ($hasNotesColumn) {
                        $updatePayload['notes'] = $item['notes'] ?? null;
                    }

                    $existing->update($updatePayload);
                } else {
                    $createPayload = [
                        'production_number' => Production::generateProductionNumber(Carbon::parse($productionDate)),
                        'production_plan_detail_id' => $detail->id,
                        'created_by' => $userId,
                        'production_date' => $productionDate,
                        'actual_quantity' => $actualQty,
                        'status' => $itemStatus,
                    ];

                    if ($hasNotesColumn) {
                        $createPayload['notes'] = $item['notes'] ?? null;
                    }

                    Production::create($createPayload);
                }
            }

            // Simpan pemakaian bahan aktual (opsional, untuk metrik Efisiensi Bahan & Varians Biaya)
            if (! empty($validated['material_usages']) && is_array($validated['material_usages'])) {
                $usageIngredientIds = collect($validated['material_usages'])->pluck('ingredient_id')->filter()->unique()->all();
                $usageIngredients = Ingredient::query()->whereIn('id', $usageIngredientIds)->get()->keyBy('id');
                $receivedCosts = Ingredient::latestReceivedUnitCosts($usageIngredientIds);
                $existingUsages = ProductionMaterialUsage::query()
                    ->where('production_plan_id', $productionPlan->id)
                    ->whereIn('ingredient_id', $usageIngredientIds)
                    ->get()
                    ->keyBy('ingredient_id');
                $issuedByIngredient = MaterialRequestDetail::query()
                    ->whereHas('materialRequest', fn ($q) => $q->where('production_plan_id', $productionPlan->id))
                    ->whereIn('ingredient_id', $usageIngredientIds)
                    ->selectRaw('ingredient_id, SUM(issued_quantity) as total_issued')
                    ->groupBy('ingredient_id')
                    ->pluck('total_issued', 'ingredient_id')
                    ->map(fn ($v): float => (float) $v);

                foreach ($validated['material_usages'] as $usageIndex => $usageItem) {
                    if (! isset($usageItem['actual_quantity']) || $usageItem['actual_quantity'] === '' || $usageItem['actual_quantity'] === null) {
                        continue;
                    }

                    $ingredientId = (int) $usageItem['ingredient_id'];
                    $plannedQty = round((float) ($usageItem['planned_quantity'] ?? 0), 3);
                    $actualQty = round((float) $usageItem['actual_quantity'], 3);
                    $remainingQty = round((float) ($usageItem['remaining_quantity'] ?? 0), 3);
                    $wasteQty = round((float) ($usageItem['waste_quantity'] ?? 0), 3);
                    $diffQty = round($actualQty - $plannedQty, 3);
                    $existingUsage = $existingUsages->get($ingredientId);
                    $ingredient = $usageIngredients->get($ingredientId);
                    $issuedQty = (float) ($issuedByIngredient->get($ingredientId) ?? 0.0);
                    $noteText = trim((string) ($usageItem['notes'] ?? ''));
                    $needsReview = false;

                    $exceedsActualOnly = $issuedQty > 0 && $actualQty > ($issuedQty + 0.0001);
                    $exceedsTotal = $issuedQty > 0 && ($actualQty + $remainingQty) > ($issuedQty + 0.0001);

                    if ($exceedsActualOnly || $exceedsTotal) {
                        if ($noteText === '') {
                            $ingName = $ingredient?->name ?? 'Bahan #'.$ingredientId;
                            $unitLabel = (string) ($usageItem['unit'] ?? $ingredient?->unit ?? 'unit');
                            $msg = $exceedsActualOnly
                                ? "Pemakaian aktual {$ingName} ({$actualQty} {$unitLabel}) melebihi jumlah yang dikeluarkan Gudang ({$issuedQty} {$unitLabel}). Wajib mengisi catatan penjelasan."
                                : "Total terpakai + sisa layak {$ingName} (".round($actualQty + $remainingQty, 3)." {$unitLabel}) melebihi jumlah yang dikeluarkan Gudang ({$issuedQty} {$unitLabel}). Wajib mengisi catatan penjelasan.";
                            throw ValidationException::withMessages([
                                "material_usages.{$usageIndex}.notes" => $msg,
                            ]);
                        }
                        $needsReview = true;
                    }

                    if ($existingUsage && $existingUsage->unit_cost !== null && (float) $existingUsage->unit_cost > 0) {
                        $snapshotCost = (float) $existingUsage->unit_cost;
                    } else {
                        $resolved = $ingredient?->resolveEffectiveUnitCost($receivedCosts);
                        $snapshotCost = ($resolved !== null && $resolved > 0) ? round($resolved, 2) : null;
                    }

                    $returnStatus = $existingUsage?->return_status === 'returned'
                        ? 'returned'
                        : ($remainingQty > 0 ? 'pending_return' : 'none');

                    ProductionMaterialUsage::updateOrCreate(
                        [
                            'production_plan_id' => $productionPlan->id,
                            'ingredient_id' => $ingredientId,
                        ],
                        [
                            'planned_quantity' => $plannedQty,
                            'actual_quantity' => $actualQty,
                            'difference_quantity' => $diffQty,
                            'remaining_quantity' => $remainingQty,
                            'waste_quantity' => $wasteQty,
                            'return_status' => $returnStatus,
                            'needs_review' => $needsReview,
                            'unit' => $usageItem['unit'] ?? 'kg',
                            'unit_cost' => $snapshotCost,
                            'notes' => $noteText !== '' ? $noteText : null,
                            'recorded_by' => $userId,
                        ]
                    );
                }
            }

            // Muat ulang data terbaru untuk mengevaluasi apakah seluruh menu telah selesai
            $productionPlan->load(['details.production', 'cateringOrder']);

            $allCompleted = $productionPlan->details->every(function ($d) {
                $prod = $d->production;

                return $prod !== null && $prod->actual_quantity >= $d->planned_quantity;
            });

            if ($allCompleted) {
                $productionPlan->update(['status' => ProductionPlanStatus::Completed]);

                if ($productionPlan->cateringOrder && $productionPlan->cateringOrder->status !== 'cancelled') {
                    $productionPlan->cateringOrder->update(['status' => 'delivered']);
                }

                $message = "Realisasi berhasil disimpan! Seluruh target menu telah terpenuhi, sehingga rencana produksi {$productionPlan->plan_number} otomatis ditandai 'Selesai'.";
            } else {
                // Tetap in_progress jika masih ada menu yang belum selesai
                $productionPlan->update(['status' => ProductionPlanStatus::InProgress]);

                $message = "Realisasi porsi masakan untuk rencana produksi {$productionPlan->plan_number} berhasil diperbarui (Status: Sedang Dimasak / Parsial).";
            }

            return $message;
        });

        $redirect = redirect()
            ->route('productions.index')
            ->with('success', $result);

        if (! $hasNotesColumn && $hasUserNotes) {
            $redirect->with(
                'warning',
                'Catatan realisasi belum tersimpan permanen karena kolom catatan pada database sistem belum diaktifkan oleh Administrator. Porsi dan status realisasi tetap berhasil dicatat.'
            );
        }

        return $redirect;
    }
}
