<x-guest-layout>
    <x-slot name="back">
        <a href="{{ route('welcome') }}" class="inline-flex items-center gap-1.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:text-primary">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" />
            <span>Kembali ke Halaman Depan</span>
        </a>
    </x-slot>

    <x-slot name="intro">
        <div class="mb-2 inline-flex items-center gap-1.5 rounded-md bg-primary/10 px-2.5 py-0.5 text-[11px] font-bold text-blue-700 uppercase">
        </div>
        <h1 class="text-2xl font-bold font-display text-ink tracking-tight">Masuk ke Sistem</h1>
        <p class="mt-1 text-sm text-muted">Akses dashboard operasional pesanan dan dapur katering.</p>
    </x-slot>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @php
        $googleAlert = $googleAlert ?? session('google_unauthorized');
        $googleError = $googleError ?? null;
        $bannerErrorMessage = ! empty($googleError) ? $googleError : ($errors->any() ? $errors->first() : null);
        $showEmailFieldError = $errors->has('email') && $errors->first('email') !== $bannerErrorMessage;
    @endphp

    @if (! empty($googleAlert))
        @php
            $hasPendingGoogleRequest = (bool) ($googleAlert['has_pending_request'] ?? false);
            $requestAccountUrl = ! empty($googleAlert['email'])
                ? route('account-request.create', array_filter([
                    'email' => $googleAlert['email'],
                    'name' => $googleAlert['name'] ?? null,
                ]))
                : route('account-request.create');
        @endphp

        <div x-data="{ googleModalOpen: true }"
             x-init="if (window.location.search.includes('google_notice=')) { window.history.replaceState({}, document.title, window.location.pathname); }"
             @keydown.escape.window="googleModalOpen = false">
            {{-- Banner Peringatan Tetap (terlihat juga setelah modal konfirmasi ditutup) --}}
            <div class="mb-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950" role="alert">
                <div class="flex gap-3">
                    <x-icon name="lock" class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
                    <div class="space-y-1.5">
                        <div class="font-bold text-amber-900">Akses Google Ditolak — Akun Google Belum Dibuat</div>
                        <p class="leading-relaxed text-amber-900/90">
                            {{ $googleAlert['message'] }}
                        </p>
                        @if (! empty($googleAlert['email']) && ! $hasPendingGoogleRequest)
                            <div class="pt-0.5">
                                <a href="{{ $requestAccountUrl }}"
                                   class="inline-flex items-center gap-1 font-semibold text-blue-700 hover:text-primary-dark hover:underline">
                                    <span>Ajukan Akun Staf untuk email ini</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Modal Peringatan & Konfirmasi Pengajuan Akun Google --}}
            <div x-show="googleModalOpen" x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 role="alertdialog" aria-modal="true" aria-labelledby="google-unregistered-title">
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="googleModalOpen = false" aria-hidden="true"></div>

                <div x-show="googleModalOpen" x-transition.opacity.duration.150ms
                     class="relative w-full max-w-md rounded-2xl border border-amber-200 bg-white p-6 shadow-xl">
                    <div class="flex items-start gap-3.5">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                            <x-icon name="alert" class="h-5 w-5" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 id="google-unregistered-title" class="font-display text-lg font-bold text-ink">
                                {{ $hasPendingGoogleRequest ? 'Pengajuan Akun Sedang Diproses' : 'Akun Google Belum Dibuat' }}
                            </h2>
                            @if (! empty($googleAlert['email']))
                                <div class="mt-1.5 inline-flex max-w-full items-center rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                    <span class="truncate">{{ $googleAlert['email'] }}</span>
                                </div>
                            @endif
                            <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                                {{ $googleAlert['message'] }}
                            </p>
                            @if (! $hasPendingGoogleRequest)
                                <p class="mt-2 text-sm font-medium text-ink">
                                    Apakah Anda ingin mengajukan pembuatan akun staf ke Admin menggunakan email Google ini?
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-2.5 border-t border-line pt-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="googleModalOpen = false"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-line bg-white px-4 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            {{ $hasPendingGoogleRequest ? 'Mengerti, Tutup' : 'Batal' }}
                        </button>
                        @if (! $hasPendingGoogleRequest)
                            <a href="{{ $requestAccountUrl }}"
                               class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-dark">
                                <span>Ya, Ajukan Akun Sekarang</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @elseif (! empty($googleError) || $errors->any())
        <div class="mb-5 flex gap-3 rounded-lg border border-danger-text/20 bg-danger-bg p-3.5 text-xs text-danger-text" role="alert"
             x-data
             x-init="if (window.location.search.includes('google_notice=')) { window.history.replaceState({}, document.title, window.location.pathname); }">
            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
            <div>
                <div class="font-bold">Gagal masuk</div>
                <div>{{ ! empty($googleError) ? $googleError : $errors->first() }}</div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate
          x-data="{
              show: false,
              loading: false,
              emailVal: @js(old('email', '')),
              emailError: '',
              passwordError: '',
              submitForm(e) {
                  this.emailError = '';
                  this.passwordError = '';
                  const email = (this.$refs.emailInput?.value || '').trim();
                  const pass = this.$refs.passwordInput?.value || '';
                  if (!email) {
                      this.emailError = 'Alamat email wajib diisi.';
                  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                      this.emailError = 'Format alamat email tidak valid. Contoh: nama@email.com.';
                  }
                  if (!pass) {
                      this.passwordError = 'Kata sandi wajib diisi.';
                  }
                  if (this.emailError || this.passwordError) {
                      e.preventDefault();
                      return;
                  }
                  this.loading = true;
              }
          }"
          @submit="submitForm($event)"
          class="space-y-4">
        @csrf

        {{-- Email: border & fokus otomatis dari app.css --}}
        <div>
            <label for="email" class="mb-1.5 block text-label uppercase text-muted">Alamat Email</label>
            <div class="relative">
                <x-icon name="mail" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                <input id="email" type="email" name="email" x-model="emailVal" x-ref="emailInput" @input="emailError = ''"
                       required autofocus autocomplete="email" placeholder="nama@email.com"
                       :class="(emailError || {{ $showEmailFieldError ? 'true' : 'false' }}) ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/20' : ''"
                       class="h-11 w-full pl-10 pr-4 text-body">
            </div>
            <p x-show="emailError" x-cloak x-text="emailError" class="mt-1.5 text-xs font-medium text-danger-text" role="alert"></p>
            @if ($showEmailFieldError)
                <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
            @endif
        </div>

        {{-- Password --}}
        <div>
            <label for="password" class="mb-1.5 block text-label uppercase text-muted">Kata Sandi</label>
            <div class="relative">
                <x-icon name="key" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                <input id="password" name="password" :type="show ? 'text' : 'password'" x-ref="passwordInput" @input="passwordError = ''"
                       required autocomplete="current-password" placeholder="••••••••"
                       :class="(passwordError || {{ $errors->has('password') ? 'true' : 'false' }}) ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/20' : ''"
                       class="h-11 w-full pl-10 pr-11 text-body">
                <button type="button" @click="show = !show"
                        class="absolute right-0 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-r-lg text-slate-500 hover:text-slate-700"
                        :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                    <x-icon name="eye" class="h-4 w-4" x-show="!show" />
                    <x-icon name="eye-off" class="h-4 w-4" x-show="show" x-cloak />
                </button>
            </div>
            <p x-show="passwordError" x-cloak x-text="passwordError" class="mt-1.5 text-xs font-medium text-danger-text" role="alert"></p>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        @if (Route::has('password.request'))
            <div class="flex items-center justify-end">
                <a href="{{ route('password.request') }}" class="inline-flex min-h-[44px] items-center px-1 text-xs font-semibold text-blue-700 hover:text-primary-dark">
                    Lupa Kata Sandi?
                </a>
            </div>
        @endif

        {{-- Tombol: .btn-primary dari app.css --}}
        <button type="submit"
                :disabled="loading"
                :class="{ 'opacity-75 cursor-wait pointer-events-none': loading }"
                class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary text-sm font-semibold text-white shadow-sm transition hover:bg-primary-dark active:scale-[0.99]">
            <svg x-show="loading" x-cloak aria-hidden="true" class="h-4 w-4 animate-spin shrink-0 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span x-show="!loading">Masuk ke Sistem</span>
            <span x-show="loading" x-cloak>Memproses Masuk...</span>
            <x-icon x-show="!loading" name="arrow" class="h-4 w-4" />
        </button>

        <div class="relative my-4 flex items-center justify-center">
            <div class="w-full border-t border-line"></div>
            <span class="absolute bg-white px-3 text-[10px] font-bold uppercase tracking-wider text-slate-600">atau</span>
        </div>

        {{-- Tombol Google Socialite SSO --}}
        <a href="{{ route('auth.google') }}"
           class="flex h-11 w-full items-center justify-center gap-2.5 rounded-lg border border-line bg-white text-sm font-medium text-ink shadow-sm transition hover:bg-slate-50 active:scale-[0.99]">
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z" />
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" />
            </svg>
            <span>Masuk dengan Akun Google</span>
        </a>
        <p class="text-center text-[11px] text-muted">Khusus akun Google staf yang sudah didaftarkan oleh Admin FoodFlow.</p>
    </form>
</x-guest-layout>
