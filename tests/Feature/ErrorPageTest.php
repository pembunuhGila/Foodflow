<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_custom_404_page_for_unknown_web_url(): void
    {
        $response = $this->get('/halaman-tidak-ditemukan-xyz');

        $response->assertNotFound();
        $response->assertSee('Halaman Tidak Ditemukan');
        $response->assertSee('Kembali ke Halaman Depan');
        $response->assertSee('Masuk ke Sistem');
        $response->assertSee('/halaman-tidak-ditemukan-xyz');
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_authenticated_user_receives_custom_404_page_with_dashboard_link(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/users/999999/edit');

        $response->assertNotFound();
        $response->assertSee('Halaman Tidak Ditemukan');
        $response->assertSee('Kembali ke Dashboard');
    }

    public function test_unknown_api_endpoint_still_returns_json_404(): void
    {
        $response = $this->getJson('/api/endpoint-tidak-ada');

        $response->assertNotFound();
        $response->assertJson([
            'message' => 'Resource tidak ditemukan.',
        ]);
    }

    public function test_unauthorized_role_receives_custom_403_page_with_navigation_links(): void
    {
        $gudang = User::factory()->gudang()->create();

        $response = $this->actingAs($gudang)->get(route('owner.reports.index'));

        $response->assertForbidden();
        $response->assertSee('Akses Ditolak');
        $response->assertSee('Kembali ke Dashboard');
        $response->assertSee('Halaman Sebelumnya');
    }
}
