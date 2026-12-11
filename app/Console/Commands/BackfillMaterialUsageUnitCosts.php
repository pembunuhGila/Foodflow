<?php

namespace App\Console\Commands;

use App\Models\Ingredient;
use App\Models\ProductionMaterialUsage;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BackfillMaterialUsageUnitCosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'production:backfill-usage-costs {--dry-run : Tampilkan ringkasan perubahan tanpa mengubah database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Isi snapshot unit_cost pada production_material_usages yang masih NULL berdasarkan harga standar bahan atau PO diterima sebelum tanggal pencatatan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $usages = ProductionMaterialUsage::query()
            ->with('ingredient')
            ->whereNull('unit_cost')
            ->orderBy('id')
            ->get();

        if ($usages->isEmpty()) {
            $this->info('Tidak ada baris production_material_usages dengan unit_cost NULL.');

            return self::SUCCESS;
        }

        $updated = 0;
        $skipped = 0;

        foreach ($usages as $usage) {
            $ingredient = $usage->ingredient;
            if (! $ingredient) {
                $skipped++;

                continue;
            }

            $cost = null;
            if ($ingredient->standard_price !== null && (float) $ingredient->standard_price > 0) {
                $cost = (float) $ingredient->standard_price;
            } else {
                $asOf = $usage->created_at instanceof Carbon
                    ? $usage->created_at
                    : ($usage->created_at ? Carbon::parse($usage->created_at) : null);

                $receivedCosts = Ingredient::latestReceivedUnitCosts([$ingredient->id], $asOf);
                $poCost = $receivedCosts[$ingredient->id] ?? null;

                if ($poCost !== null && $poCost > 0) {
                    $cost = (float) $poCost;
                }
            }

            if ($cost === null || $cost <= 0) {
                $skipped++;

                continue;
            }

            $roundedCost = round($cost, 2);

            if (! $dryRun) {
                $usage->update(['unit_cost' => $roundedCost]);
            }

            $updated++;
        }

        $mode = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$mode}Selesai memproses {$usages->count()} baris: {$updated} diisi, {$skipped} dilewati (belum ada harga valid).");

        return self::SUCCESS;
    }
}
