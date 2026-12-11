<?php

namespace App\Http\Controllers\Owner;

use App\Enums\ProductionPlanStatus;
use App\Http\Controllers\Controller;
use App\Models\Production;
use App\Models\ProductionMaterialUsage;
use App\Models\ProductionPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ProductionMonitoringController extends Controller
{
    /**
     * Hitung rentang tanggal periode [fromDate, toDate] pada timezone aplikasi, atau null untuk semua waktu.
     *
     * @return array{0: string, 1: string}|null
     */
    private function resolvePeriodBounds(string $period, Carbon $today): ?array
    {
        return match ($period) {
            'today' => [$today->toDateString(), $today->toDateString()],
            'this_week' => [
                $today->copy()->startOfWeek()->toDateString(),
                $today->copy()->endOfWeek()->toDateString(),
            ],
            'this_month' => [
                $today->copy()->startOfMonth()->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
            ],
            default => null,
        };
    }

    /**
     * Terapkan filter periode berdasarkan jadwal produksi ATAU tanggal realisasi masak tercatat (baris rencana tetap unik).
     *
     * @param  Builder<ProductionPlan>  $query
     * @param  array{0: string, 1: string}|null  $bounds
     */
    private function applyPeriodFilter(Builder $query, ?array $bounds): void
    {
        if ($bounds === null) {
            return;
        }

        [$fromDate, $toDate] = $bounds;

        $query->where(function (Builder $q) use ($fromDate, $toDate): void {
            $q->where(function (Builder $planQ) use ($fromDate, $toDate): void {
                $planQ->whereDate('production_date', '>=', $fromDate)
                    ->whereDate('production_date', '<=', $toDate);
            })->orWhereHas('details.production', function (Builder $prodQ) use ($fromDate, $toDate): void {
                $prodQ->whereDate('production_date', '>=', $fromDate)
                    ->whereDate('production_date', '<=', $toDate);
            });
        });
    }

    /**
     * Menampilkan dashboard monitoring live capaian produksi dapur untuk Owner dan Admin (FR-37, UC-10).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user->isOwner() && ! $user->isAdmin()) {
            abort(403, 'Akses ditolak: Hanya Owner dan Admin yang memiliki otorisasi mengakses dashboard monitoring produksi.');
        }

        $period = $request->input('period', 'today');
        $status = $request->input('status');
        $search = trim((string) $request->input('search'));

        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $today = Carbon::today($timezone);
        $bounds = $this->resolvePeriodBounds($period, $today);

        $excludedStatuses = [
            ProductionPlanStatus::Draft->value,
            ProductionPlanStatus::Cancelled->value,
        ];

        // 1. Target Jadwal Periode: murni dari rencana yang dijadwalkan pada periode terpilih (tidak tercampur jadwal lain)
        $scheduledPlans = ProductionPlan::query()
            ->whereNotIn('status', $excludedStatuses)
            ->when($bounds !== null, function (Builder $q) use ($bounds): void {
                $q->whereDate('production_date', '>=', $bounds[0])
                    ->whereDate('production_date', '<=', $bounds[1]);
            })
            ->with(['details.production'])
            ->get()
            ->unique('id');

        $totalPlannedPortions = (int) $scheduledPlans->sum(fn (ProductionPlan $plan): int => $plan->totalPlannedQuantity());
        $scheduledActualPortions = (int) $scheduledPlans->sum(fn (ProductionPlan $plan): int => $plan->totalActualQuantity());

        // 2. Realisasi Masak Periode: murni dari catatan masak (productions.production_date) di periode terpilih
        if ($bounds !== null) {
            $periodProductions = Production::query()
                ->whereDate('production_date', '>=', $bounds[0])
                ->whereDate('production_date', '<=', $bounds[1])
                ->whereHas('planDetail.plan', function (Builder $q) use ($excludedStatuses): void {
                    $q->whereNotIn('status', $excludedStatuses);
                })
                ->with(['planDetail.plan:id,production_date'])
                ->get();

            $totalActualPortions = (int) $periodProductions->sum('actual_quantity');
            $earlyRealizedPortions = (int) $periodProductions
                ->filter(function (Production $production) use ($bounds): bool {
                    $planDate = $production->planDetail?->plan?->production_date?->toDateString();

                    return $planDate !== null && ($planDate < $bounds[0] || $planDate > $bounds[1]);
                })
                ->sum('actual_quantity');
        } else {
            $totalActualPortions = $scheduledActualPortions;
            $earlyRealizedPortions = 0;
        }

        // Efisiensi dihitung hanya terhadap target jadwal periode agar tidak bias oleh realisasi dari jadwal lain
        $overallEfficiencyRate = $totalPlannedPortions > 0
            ? round(($scheduledActualPortions / $totalPlannedPortions) * 100, 1)
            : 0.0;

        // 3. Hitungan Batch Unik (dijadwalkan di periode ATAU memiliki realisasi masak pada periode tersebut)
        $summaryQuery = ProductionPlan::query()
            ->whereNotIn('status', $excludedStatuses);
        $this->applyPeriodFilter($summaryQuery, $bounds);

        $activeBatchCount = (clone $summaryQuery)
            ->whereIn('status', [
                ProductionPlanStatus::Scheduled->value,
                ProductionPlanStatus::InProgress->value,
            ])
            ->distinct('production_plans.id')
            ->count('production_plans.id');

        $completedBatchCount = (clone $summaryQuery)
            ->where('status', ProductionPlanStatus::Completed->value)
            ->distinct('production_plans.id')
            ->count('production_plans.id');

        // 4. Metrik Efisiensi Pemakaian Bahan Baku Riil Dapur (FR-35 & FR-37)
        $summaryPlanIds = (clone $summaryQuery)->pluck('id')->unique()->values();
        $materialUsages = ProductionMaterialUsage::query()
            ->whereIn('production_plan_id', $summaryPlanIds)
            ->get();

        $totalPlannedMaterial = (float) $materialUsages->sum('planned_quantity');
        $totalActualMaterial = (float) $materialUsages->sum('actual_quantity');
        $materialVariance = (float) $materialUsages->sum('difference_quantity');

        // 5. Query Tabel Pemantauan Batch Produksi Realtime (rencana unik)
        $plansQuery = ProductionPlan::query()
            ->with([
                'cateringOrder.customer',
                'creator',
                'details.product',
                'details.production',
                'materialUsages.ingredient',
            ])
            ->orderByDesc('production_date')
            ->orderByDesc('id');

        $this->applyPeriodFilter($plansQuery, $bounds);

        if ($status && $status !== 'all') {
            $plansQuery->where('status', $status);
        }

        if ($search !== '') {
            $plansQuery->where(function ($q) use ($search) {
                $q->where('plan_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('cateringOrder', function ($orderQ) use ($search) {
                        $orderQ->where('order_number', 'LIKE', "%{$search}%")
                            ->orWhereHas('customer', function ($custQ) use ($search) {
                                $custQ->where('name', 'LIKE', "%{$search}%");
                            });
                    });
            });
        }

        $plans = $plansQuery->paginate(10)->withQueryString();

        return view('owner.production-monitoring.index', [
            'plans' => $plans,
            'period' => $period,
            'currentStatus' => $status,
            'currentSearch' => $search,
            'totalPlannedPortions' => $totalPlannedPortions,
            'totalActualPortions' => $totalActualPortions,
            'scheduledActualPortions' => $scheduledActualPortions,
            'earlyRealizedPortions' => $earlyRealizedPortions,
            'overallEfficiencyRate' => $overallEfficiencyRate,
            'activeBatchCount' => $activeBatchCount,
            'completedBatchCount' => $completedBatchCount,
            'totalPlannedMaterial' => $totalPlannedMaterial,
            'totalActualMaterial' => $totalActualMaterial,
            'materialVariance' => $materialVariance,
        ]);
    }
}
