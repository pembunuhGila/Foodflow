<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertDontSee('Ingat sesi saya');
    }

    public function test_session_is_configured_to_expire_on_close(): void
    {
        $this->assertTrue((bool) config('session.expire_on_close'));
    }

    public function test_login_does_not_issue_persistent_remember_cookie(): void
    {
        $user = User::factory()->admin()->create([
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertNull($user->fresh()->remember_token);

        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertStringNotContainsString('remember_web', $cookie->getName());
        }
    }

    public function test_admin_can_authenticate_and_redirect_to_admin_dashboard(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_gudang_can_authenticate_and_redirect_to_gudang_dashboard(): void
    {
        $user = User::factory()->gudang()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('gudang.dashboard', absolute: false));
    }

    public function test_produksi_can_authenticate_and_redirect_to_produksi_dashboard(): void
    {
        $user = User::factory()->produksi()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('produksi.dashboard', absolute: false));
    }

    public function test_owner_can_authenticate_and_redirect_to_owner_dashboard(): void
    {
        $user = User::factory()->owner()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('owner.dashboard', absolute: false));
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        $user = User::factory()->inactive()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('welcome'));
    }

    public function test_user_cannot_access_other_role_dashboard(): void
    {
        $gudang = User::factory()->gudang()->create();

        $response = $this->actingAs($gudang)->get(route('admin.dashboard'));

        $response->assertStatus(403);
    }

    public function test_login_stores_tab_session_token_and_renders_guard_on_dashboard(): void
    {
        $gudang = User::factory()->gudang()->create();

        $response = $this->post('/login', [
            'email' => $gudang->email,
            'password' => 'password',
        ]);

        $response->assertSessionHas('auth_tab_token');
        $response->assertSessionHas('auth_tab_fresh', true);

        $dashboard = $this->followRedirects($response);
        $dashboard->assertOk();
        $dashboard->assertSee('foodflow_tab_guard', false);
        $dashboard->assertSee('foodflow_tab_token', false);
    }

    public function test_tab_expired_endpoint_logs_out_user_and_redirects(): void
    {
        $gudang = User::factory()->gudang()->create();

        $loginRedirect = $this->actingAs($gudang)->post(route('session.tab-expired'));
        $this->assertGuest();
        $loginRedirect->assertRedirect(route('login'));
        $loginRedirect->assertSessionHas('status');

        $welcomeRedirect = $this->actingAs($gudang)->post(route('session.tab-expired'), [
            'redirect' => 'welcome',
        ]);
        $this->assertGuest();
        $welcomeRedirect->assertRedirect(route('welcome'));
    }
}
