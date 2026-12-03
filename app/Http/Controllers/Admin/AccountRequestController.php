<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountRequestStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveAccountRequest;
use App\Models\AccountRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountRequestController extends Controller
{
    /**
     * Tampilkan daftar permohonan pembuatan akun staf operasional.
     */
    public function index(Request $request): View
    {
        $query = AccountRequest::with('processor')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $requests = $query->paginate(10)->withQueryString();

        $pendingCount = AccountRequest::where('status', AccountRequestStatus::Diajukan)->count();

        return view('admin.account-requests.index', [
            'requests' => $requests,
            'statuses' => AccountRequestStatus::cases(),
            'roles' => UserRole::cases(),
            'pendingCount' => $pendingCount,
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    /**
     * Setujui pengajuan dan buat akun staf aktif pada sistem.
     */
    public function approve(ApproveAccountRequest $request, AccountRequest $accountRequest): RedirectResponse
    {
        if (! $accountRequest->isPending()) {
            return redirect()
                ->route('admin.account-requests.index')
                ->with('error', 'Pengajuan akun ini sudah pernah diproses sebelumnya.');
        }

        $normalizedEmail = Str::lower($accountRequest->email);

        if (User::where('email', $normalizedEmail)->exists()) {
            return redirect()
                ->route('admin.account-requests.index')
                ->with('error', "Email {$normalizedEmail} sudah terdaftar pada data pengguna sistem.");
        }

        $validated = $request->validated();

        DB::transaction(function () use ($accountRequest, $normalizedEmail, $validated, $request): void {
            User::create([
                'name' => $accountRequest->name,
                'email' => $normalizedEmail,
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'status' => UserStatus::Aktif,
            ]);

            $accountRequest->update([
                'status' => AccountRequestStatus::Disetujui,
                'processed_by' => $request->user()->id,
                'admin_notes' => $validated['notes'] ?: 'Akun staf telah dibuat dan diaktifkan oleh Admin.',
                'processed_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.account-requests.index')
            ->with('status', "Pengajuan akun untuk {$accountRequest->name} ({$normalizedEmail}) berhasil disetujui dan diaktifkan.");
    }

    /**
     * Tolak permohonan pembuatan akun staf dengan catatan Admin.
     */
    public function reject(Request $request, AccountRequest $accountRequest): RedirectResponse
    {
        if (! $accountRequest->isPending()) {
            return redirect()
                ->route('admin.account-requests.index')
                ->with('error', 'Pengajuan akun ini sudah pernah diproses sebelumnya.');
        }

        $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $accountRequest->update([
            'status' => AccountRequestStatus::Ditolak,
            'processed_by' => $request->user()->id,
            'admin_notes' => $request->input('notes') ?: 'Pengajuan akun belum dapat disetujui oleh Admin.',
            'processed_at' => now(),
        ]);

        return redirect()
            ->route('admin.account-requests.index')
            ->with('status', "Pengajuan akun untuk {$accountRequest->email} telah ditolak.");
    }
}
