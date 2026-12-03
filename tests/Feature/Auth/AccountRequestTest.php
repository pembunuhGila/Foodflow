<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountRequestStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AccountRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_request_screen_can_be_rendered_with_prefilled_email(): void
    {
        $response = $this->get(route('account-request.create', ['email' => 'stafbaru@gmail.com']));

        $response->assertOk();
        $response->assertSee('Ajukan Akun Staf');
        $response->assertSee('stafbaru@gmail.com');
        $response->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_guest_can_submit_operational_staff_account_request(): void
    {
        $response = $this->post(route('account-request.store'), [
            'name' => 'Siti Dapur',
            'email' => 'Siti.Dapur@Foodflow.Test',
            'requested_role' => UserRole::Produksi->value,
            'phone' => '081234567890',
            'notes' => 'Staf dapur shift pagi',
        ]);

        $response->assertRedirect(route('account-request.create'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('account_requests', [
            'name' => 'Siti Dapur',
            'email' => 'siti.dapur@foodflow.test',
            'requested_role' => UserRole::Produksi->value,
            'phone' => '081234567890',
            'status' => AccountRequestStatus::Diajukan->value,
        ]);
    }

    public function test_guest_cannot_submit_account_request_for_existing_user_or_pending_email(): void
    {
        User::factory()->create(['email' => 'existing@foodflow.test']);
        AccountRequest::factory()->create([
            'email' => 'pending@foodflow.test',
            'status' => AccountRequestStatus::Diajukan,
        ]);

        $existingResponse = $this->post(route('account-request.store'), [
            'name' => 'Existing User',
            'email' => 'existing@foodflow.test',
            'requested_role' => UserRole::Gudang->value,
        ]);
        $existingResponse->assertSessionHasErrors('email');

        $pendingResponse = $this->post(route('account-request.store'), [
            'name' => 'Pending User',
            'email' => 'pending@foodflow.test',
            'requested_role' => UserRole::Gudang->value,
        ]);
        $pendingResponse->assertSessionHasErrors('email');
    }

    public function test_guest_cannot_request_owner_role(): void
    {
        $response = $this->post(route('account-request.store'), [
            'name' => 'Calon Owner',
            'email' => 'owner.calon@foodflow.test',
            'requested_role' => UserRole::Owner->value,
        ]);

        $response->assertSessionHasErrors('requested_role');
    }

    public function test_admin_can_view_account_requests_list(): void
    {
        $admin = User::factory()->admin()->create();
        AccountRequest::factory()->create([
            'name' => 'Budi Pemohon Akun',
            'email' => 'budi.akun@foodflow.test',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.account-requests.index'));

        $response->assertOk();
        $response->assertSee('Permintaan Akun Staf Operasional');
        $response->assertSee('Budi Pemohon Akun');
        $response->assertSee('budi.akun@foodflow.test');
    }

    public function test_non_admin_cannot_access_admin_account_requests(): void
    {
        $gudang = User::factory()->gudang()->create();
        $accountRequest = AccountRequest::factory()->create();

        $this->actingAs($gudang)->get(route('admin.account-requests.index'))->assertForbidden();
        $this->actingAs($gudang)->put(route('admin.account-requests.approve', $accountRequest))->assertForbidden();
        $this->actingAs($gudang)->patch(route('admin.account-requests.reject', $accountRequest))->assertForbidden();
    }

    public function test_admin_can_approve_account_request_and_new_staff_can_login(): void
    {
        $admin = User::factory()->admin()->create();
        $accountRequest = AccountRequest::factory()->create([
            'name' => 'Dewi Gudang',
            'email' => 'dewi.gudang@foodflow.test',
            'requested_role' => UserRole::Gudang,
            'status' => AccountRequestStatus::Diajukan,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.account-requests.approve', $accountRequest), [
            'role' => UserRole::Gudang->value,
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'notes' => 'Akun diaktifkan untuk staf gudang.',
        ]);

        $response->assertRedirect(route('admin.account-requests.index'));
        $response->assertSessionHas('status');

        $accountRequest->refresh();
        $this->assertSame(AccountRequestStatus::Disetujui, $accountRequest->status);
        $this->assertSame($admin->id, $accountRequest->processed_by);
        $this->assertNotNull($accountRequest->processed_at);

        $createdUser = User::where('email', 'dewi.gudang@foodflow.test')->first();
        $this->assertNotNull($createdUser);
        $this->assertSame('Dewi Gudang', $createdUser->name);
        $this->assertSame(UserRole::Gudang, $createdUser->role);
        $this->assertSame(UserStatus::Aktif, $createdUser->status);
        $this->assertTrue(Hash::check('Password123', $createdUser->password));

        $this->post('/logout');

        $loginResponse = $this->post('/login', [
            'email' => 'dewi.gudang@foodflow.test',
            'password' => 'Password123',
        ]);

        $loginResponse->assertRedirect(route('gudang.dashboard', absolute: false));
        $this->assertAuthenticatedAs($createdUser);
    }

    public function test_admin_can_reject_account_request_without_creating_user(): void
    {
        $admin = User::factory()->admin()->create();
        $accountRequest = AccountRequest::factory()->create([
            'email' => 'tolak@foodflow.test',
            'status' => AccountRequestStatus::Diajukan,
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.account-requests.reject', $accountRequest), [
            'notes' => 'Tidak terdaftar dalam jadwal shift karyawan.',
        ]);

        $response->assertRedirect(route('admin.account-requests.index'));
        $response->assertSessionHas('status');

        $accountRequest->refresh();
        $this->assertSame(AccountRequestStatus::Ditolak, $accountRequest->status);
        $this->assertSame('Tidak terdaftar dalam jadwal shift karyawan.', $accountRequest->admin_notes);
        $this->assertDatabaseMissing('users', ['email' => 'tolak@foodflow.test']);
    }
}
