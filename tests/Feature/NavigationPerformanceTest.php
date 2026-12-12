<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NavigationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(UserRole $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'status' => UserStatus::Aktif,
        ]);
    }

    public function test_all_dashboards_avoid_runtime_schema_introspection_queries(): void
    {
        $rolesAndRoutes = [
            [UserRole::Admin, 'admin.dashboard'],
            [UserRole::Gudang, 'gudang.dashboard'],
            [UserRole::Produksi, 'produksi.dashboard'],
            [UserRole::Owner, 'owner.dashboard'],
        ];

        foreach ($rolesAndRoutes as [$role, $routeName]) {
            $user = $this->createUser($role);

            DB::flushQueryLog();
            DB::enableQueryLog();

            $response = $this->actingAs($user)->get(route($routeName));
            $response->assertOk();

            $queries = DB::getQueryLog();
            DB::disableQueryLog();

            foreach ($queries as $entry) {
                $sql = strtolower((string) ($entry['query'] ?? ''));
                $this->assertStringNotContainsString(
                    'information_schema',
                    $sql,
                    "Dashboard {$routeName} tidak boleh menjalankan query information_schema."
                );
                $this->assertStringNotContainsString(
                    'pragma_table_info',
                    $sql,
                    "Dashboard {$routeName} tidak boleh menjalankan query pragma_table_info."
                );
                $this->assertStringNotContainsString(
                    'show columns',
                    $sql,
                    "Dashboard {$routeName} tidak boleh menjalankan query SHOW COLUMNS."
                );
            }
        }
    }

    public function test_erp_layout_includes_speculation_rules_prefetch_and_nav_progress_bar(): void
    {
        $admin = $this->createUser(UserRole::Admin);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('type="speculationrules"', false);
        $response->assertSee('"eagerness": "moderate"', false);
        $response->assertSee('"/logout"', false);
        $response->assertSee('"/export/*"', false);
        $response->assertSee('id="ff-nav-progress"', false);
    }

    public function test_google_linked_account_cannot_create_password_reset_request(): void
    {
        User::factory()->create([
            'email' => 'google.staff@gmail.com',
            'google_id' => 'google-oauth-12345',
            'role' => UserRole::Gudang,
            'status' => UserStatus::Aktif,
        ]);

        $response = $this->post(route('password.email'), [
            'email' => 'google.staff@gmail.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');
        $this->assertSame(0, PasswordResetRequest::count());
    }
}
