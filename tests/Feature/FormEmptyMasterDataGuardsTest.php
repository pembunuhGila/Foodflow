<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormEmptyMasterDataGuardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_creation_forms_show_alert_banners_when_prerequisite_master_data_is_empty(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $gudang = User::factory()->create(['role' => UserRole::Gudang]);
        $produksi = User::factory()->create(['role' => UserRole::Produksi]);

        // 1. Buat Pesanan Katering tanpa pelanggan & menu
        $this->actingAs($admin)
            ->get(route('catering-orders.create'))
            ->assertOk()
            ->assertSee('Data Master Belum Lengkap')
            ->assertSee('data-searchable=', false);

        // 2. Buat Purchase Order tanpa supplier & bahan baku
        $this->actingAs($gudang)
            ->get(route('purchase-orders.create'))
            ->assertOk()
            ->assertSee('Data Master Belum Lengkap')
            ->assertSee('data-searchable=', false);

        // 3. Catat Penerimaan Bahan tanpa bahan baku
        $this->actingAs($admin)
            ->get(route('material-receipts.create'))
            ->assertOk()
            ->assertSee('Belum Ada Bahan Baku Aktif')
            ->assertSee('data-searchable=', false);

        // 4. Permintaan Bahan tanpa bahan baku
        $this->actingAs($produksi)
            ->get(route('material-requests.create'))
            ->assertOk()
            ->assertSee('Belum Ada Bahan Baku Aktif')
            ->assertSee('data-searchable=', false);

        // 5. Rencana Produksi tanpa pesanan terkonfirmasi
        $this->actingAs($produksi)
            ->get(route('production-plans.create'))
            ->assertOk()
            ->assertSee('Belum ada pesanan katering terkonfirmasi')
            ->assertSee('data-searchable=', false);
    }
}
