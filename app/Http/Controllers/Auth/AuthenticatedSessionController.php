<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->put('auth_tab_token', Str::random(32));
        $request->session()->put('auth_tab_fresh', true);

        /** @var User $user */
        $user = $request->user();

        return redirect()->intended(route($user->getDashboardRoute(), absolute: false));
    }

    /**
     * Akhiri sesi ketika seluruh tab aktif sebelumnya telah ditutup oleh pengguna.
     */
    public function tabExpired(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->input('redirect') === 'welcome') {
            return redirect()->route('welcome');
        }

        return redirect()->route('login')
            ->with('status', 'Sesi Anda telah berakhir karena tab sebelumnya ditutup. Silakan masuk kembali.');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('welcome');
    }

    /**
     * Alihkan akses registrasi publik ke halaman login sesuai kebijakan akun internal (UC-21).
     */
    public function redirectDisabledRegister(): RedirectResponse
    {
        return redirect()->route('login');
    }
}
