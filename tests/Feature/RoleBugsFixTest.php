<?php

namespace Tests\Feature;

use App\Enums\ProductionPlanStatus;
use App\Enums\UserRole;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleBugsFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_gudang_login_ignores_admin_intended_url_and_redirects_to_gudang_dashboard(): void
    {
        $gudang = User::factory()->create([
            'role' => UserRole::Gudang,
            'password' => Hash::make('Password123'),
        ]);

        $response = $this
            ->withSession(['url.intended' => url('/admin/dashboard')])
            ->post(route('login'), [
                'email' => $gudang->email,
                'password' => 'Password123',
            ]);

        $this->assertAuthenticatedAs($gudang);
        $response->assertRedirect(route('gudang.dashboard'));
    }

    public function test_gudang_login_preserves_valid_same_role_intended_url(): void
    {
        $gudang = User::factory()->create([
            'role' => UserRole::Gudang,
            'password' => Hash::make('Password123'),
        ]);

        $intended = route('ingredients.index');

        $response = $this
            ->withSession(['url.intended' => $intended])
            ->post(route('login'), [
                'email' => $gudang->email,
                'password' => 'Password123',
            ]);

        $this->assertAuthenticatedAs($gudang);
        $response->assertRedirect($intended);
    }

    public function test_owner_logout_invalidates_session_clears_intended_url_and_uses_form_post(): void
    {
        $owner = User::factory()->create([
            'role' => UserRole::Owner,
        ]);

        $dashboard = $this->actingAs($owner)->get(route('owner.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('x-ref="logoutForm"', false);
        $dashboard->assertDontSee('res.status === 419', false);

        $logoutResponse = $this
            ->actingAs($owner)
            ->withSession(['url.intended' => url('/owner/dashboard')])
            ->post(route('logout'));

        $this->assertGuest();
        $logoutResponse->assertRedirect('/');
        $this->assertFalse(session()->has('url.intended'));

        $this->get(route('owner.dashboard'))->assertRedirect(route('login'));
    }

    public function test_production_plan_edit_cannot_jump_to_completed_without_realization(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $product = Product::factory()->create(['is_active' => true]);

        $plan = ProductionPlan::create([
            'plan_number' => 'PLN-20261212-9001',
            'plan_date' => now()->toDateString(),
            'production_date' => now()->addDay()->toDateString(),
            'status' => ProductionPlanStatus::Draft,
            'created_by' => $admin->id,
        ]);

        $plan->details()->create([
            'product_id' => $product->id,
            'planned_quantity' => 20,
        ]);

        $editResponse = $this->actingAs($admin)->get(route('production-plans.edit', $plan));
        $editResponse->assertOk();
        $editResponse->assertDontSee('value="completed"', false);

        $updateResponse = $this->actingAs($admin)->put(route('production-plans.update', $plan), [
            'plan_date' => now()->toDateString(),
            'production_date' => now()->addDay()->toDateString(),
            'status' => ProductionPlanStatus::Completed->value,
            'items' => [
                [
                    'product_id' => $product->id,
                    'planned_quantity' => 20,
                ],
            ],
        ]);

        $updateResponse->assertSessionHasErrors('status');
        $this->assertSame(ProductionPlanStatus::Draft, $plan->fresh()->status);
    }

    public function test_material_receipt_create_form_defaults_new_row_to_empty_ingredient(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        Ingredient::factory()->create(['name' => 'Bawang Merah', 'unit' => 'kg']);

        $response = $this->actingAs($admin)->get(route('material-receipts.create'));

        $response->assertOk();
        $response->assertSee('-- Pilih Bahan Baku --');
        $response->assertSee("ingredient_id: ''", false);
    }

    public function test_product_show_and_recipe_display_warning_when_hpp_exceeds_selling_price(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $ingredient = Ingredient::factory()->create([
            'name' => 'Daging Sapi Premium',
            'unit' => 'kg',
            'standard_price' => 150000,
        ]);

        $product = Product::factory()->create([
            'name' => 'Rendang Hemat',
            'unit' => 'porsi',
            'selling_price' => 20000,
        ]);

        $product->recipeItems()->create([
            'ingredient_id' => $ingredient->id,
            'quantity_per_unit' => 0.2,
            'unit' => 'kg',
        ]);

        $showResponse = $this->actingAs($admin)->get(route('products.show', $product));
        $showResponse->assertOk();
        $showResponse->assertSee('Peringatan: Estimasi HPP bahan melebihi harga jual');

        $recipeResponse = $this->actingAs($admin)->get(route('products.recipe.edit', $product));
        $recipeResponse->assertOk();
        $recipeResponse->assertSee('sellingPrice > 0 && totalHpp() > sellingPrice', false);
    }

    public function test_supplier_print_report_uses_mitra_address_not_malang(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Owner]);

        $response = $this->actingAs($owner)->get(route('owner.reports.suppliers'));

        $response->assertOk();
        $response->assertSee(config('mitra.address'));
        $response->assertDontSee('Jl. Soekarno Hatta No. 9, Malang');
    }

    public function test_catering_order_create_total_portions_ignores_empty_rows(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get(route('catering-orders.create'));

        $response->assertOk();
        $response->assertSee('item.product_id ? (parseInt(item.quantity, 10) || 0) : 0', false);
    }
}
