<?php

namespace Tests\Feature;

use App\Enums\MaterialReceiptStatus;
use App\Enums\PurchaseOrderStatus;
use App\Enums\UserRole;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\MaterialReceipt;
use App\Models\MaterialRequest;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class WorkflowShortcutsAndSidebarBadgesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_immediately_confirm_catering_order(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $customer = Customer::factory()->create(['is_active' => true]);
        $product = Product::factory()->create(['is_active' => true, 'selling_price' => 25000]);
        $today = now()->addDay()->toDateString();

        $this->actingAs($admin)
            ->post(route('catering-orders.store'), [
                'customer_id' => $customer->id,
                'order_date' => now()->toDateString(),
                'delivery_date' => $today,
                'confirm_immediately' => '1',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 50, 'unit_price' => 25000],
                ],
            ])
            ->assertRedirect();

        $order = CateringOrder::latest('id')->firstOrFail();
        $this->assertSame('confirmed', $order->status);
    }

    public function test_confirmed_po_receipt_shows_shortcut_to_linked_unfulfilled_material_request(): void
    {
        $gudang = User::factory()->create(['role' => UserRole::Gudang]);
        $produksi = User::factory()->create(['role' => UserRole::Produksi]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $supplier = Supplier::factory()->create(['is_active' => true]);

        $mr = MaterialRequest::create([
            'request_date' => now()->toDateString(),
            'status' => 'partially_fulfilled',
            'requested_by' => $produksi->id,
        ]);

        $po = PurchaseOrder::create([
            'order_number' => 'PO-MR-LINK-01',
            'vendor_id' => $supplier->id,
            'material_request_id' => $mr->id,
            'order_date' => now()->toDateString(),
            'expected_date' => now()->toDateString(),
            'status' => PurchaseOrderStatus::Received,
            'created_by' => $gudang->id,
        ]);

        $receipt = MaterialReceipt::create([
            'receipt_number' => 'RC-MR-LINK-01',
            'purchase_order_id' => $po->id,
            'supplier_id' => $supplier->id,
            'receipt_date' => now()->toDateString(),
            'status' => MaterialReceiptStatus::Confirmed,
            'created_by' => $admin->id,
            'confirmed_by' => $gudang->id,
            'confirmed_at' => now(),
        ]);

        $mrCode = '#MR-'.str_pad((string) $mr->id, 4, '0', STR_PAD_LEFT);

        $this->actingAs($gudang)
            ->get(route('material-receipts.show', $receipt))
            ->assertOk()
            ->assertSee("Lanjut Kirim Sisa Bahan ke {$mrCode}");
    }

    public function test_sidebar_displays_cached_task_queue_badge_for_gudang(): void
    {
        Cache::flush();
        $gudang = User::factory()->create(['role' => UserRole::Gudang]);
        $produksi = User::factory()->create(['role' => UserRole::Produksi]);

        MaterialRequest::create([
            'request_date' => now()->toDateString(),
            'status' => 'pending',
            'requested_by' => $produksi->id,
        ]);

        $this->actingAs($gudang)
            ->get(route('gudang.dashboard'))
            ->assertOk()
            ->assertSee('Verifikasi Permintaan')
            ->assertSee('bg-amber-500/20', false);
    }
}
