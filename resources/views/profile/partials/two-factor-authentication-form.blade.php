<section class="space-y-5">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-ink">Autentikasi Dua Faktor (2FA)</h2>
            <p class="mt-1 text-sm text-muted">
                Tambahkan lapisan keamanan ekstra menggunakan aplikasi Authenticator (Google Authenticator, Microsoft Authenticator, atau Authy) khusus untuk akun Admin dan Owner.
            </p>
        </div>
        @if ($user->hasTwoFactorEnabled())
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                Aktif
            </span>
        @elseif ($user->hasPendingTwoFactorSetup())
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 border border-amber-200">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                Menunggu Konfirmasi
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 border border-slate-200">
                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                Belum Aktif
            </span>
        @endif
    </header>

    @if (session('two_factor_status'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3.5 text-xs font-medium text-emerald-800" role="status">
            {{ session('two_factor_status') }}
        </div>
    @endif

    @if (is_array(session('two_factor_recovery_codes')) && count(session('two_factor_recovery_codes')) > 0)
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-3">
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-amber-900">Kode Pemulihan Darurat (Simpan Sekarang)</div>
                <p class="mt-1 text-xs text-amber-900/90">
                    Kode di bawah hanya ditampilkan <strong>satu kali</strong>. Simpan di tempat aman untuk berjaga-jaga jika ponsel Authenticator Anda hilang.
                </p>
            </div>
            <div class="grid grid-cols-2 gap-2 rounded-lg border border-amber-200 bg-white p-3 font-mono text-xs text-ink sm:grid-cols-4">
                @foreach (session('two_factor_recovery_codes') as $recoveryCode)
                    <div class="rounded bg-slate-50 px-2 py-1.5 text-center font-semibold tracking-wider">{{ $recoveryCode }}</div>
                @endforeach
            </div>
        </div>
    @endif

    @if (! $user->hasTwoFactorEnabled() && ! $user->hasPendingTwoFactorSetup())
        <form method="POST" action="{{ route('profile.two-factor.enable') }}">
            @csrf
            <x-primary-button>Aktifkan 2FA</x-primary-button>
        </form>
    @elseif ($user->hasPendingTwoFactorSetup())
        <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 space-y-4">
            <div class="space-y-1">
                <div class="text-xs font-bold uppercase tracking-wide text-blue-900">Langkah Pengaturan Authenticator</div>
                <ol class="list-decimal pl-4 text-xs text-slate-700 space-y-1">
                    <li>Buka aplikasi <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong>, atau <strong>Authy</strong> di ponsel Anda.</li>
                    <li>Pilih <strong>Tambah Akun → Masukkan Kunci Penyiapan (Setup Key)</strong> berbasis waktu (TOTP), lalu salin kunci di bawah ini.</li>
                    <li>Masukkan 6 angka yang muncul di aplikasi ke kolom konfirmasi di bawah untuk menyelesaikan aktivasi.</li>
                </ol>
            </div>

            @if (! empty($twoFactorFormattedSecret))
                <div class="space-y-2" x-data="{ copied: false }">
                    <div class="text-xs font-semibold text-ink">Kunci Penyiapan (Setup Key)</div>
                    <div class="flex flex-wrap items-center gap-2">
                        <code class="rounded-lg border border-line bg-white px-3 py-2 font-mono text-xs font-semibold tracking-wider text-ink select-all">
                            {{ $twoFactorFormattedSecret }}
                        </code>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText(@js(str_replace(' ', '', $twoFactorFormattedSecret))); copied = true; setTimeout(() => copied = false, 2000)"
                            class="inline-flex items-center rounded-lg border border-line bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            x-text="copied ? 'Tersalin!' : 'Salin Kunci'"
                        ></button>
                        @if (! empty($twoFactorProvisioningUri))
                            <a href="{{ $twoFactorProvisioningUri }}" class="inline-flex items-center rounded-lg border border-blue-200 bg-white px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                Buka di Aplikasi Authenticator
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('profile.two-factor.confirm') }}" class="space-y-3 pt-1">
                @csrf
                <div>
                    <x-input-label for="two_factor_confirm_code" value="Kode Verifikasi 6 Digit" />
                    <x-text-input
                        id="two_factor_confirm_code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="10"
                        placeholder="123456"
                        class="mt-1 block w-full max-w-xs font-mono tracking-widest"
                        required
                    />
                    <x-input-error :messages="$errors->twoFactorConfirm->get('code')" class="mt-2" />
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <x-primary-button>Konfirmasi &amp; Aktifkan 2FA</x-primary-button>
                </div>
            </form>

            <form method="POST" action="{{ route('profile.two-factor.destroy') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="text-xs font-semibold text-slate-600 hover:text-danger-text hover:underline">
                    Batalkan pengaturan 2FA
                </button>
            </form>
        </div>
    @else
        <div class="space-y-4">
            <p class="text-xs text-muted">
                2FA aktif sejak <span class="font-semibold text-ink">{{ $user->two_factor_confirmed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>.
                Sisa kode pemulihan darurat: <span class="font-semibold text-ink">{{ $twoFactorRemainingRecoveryCodes ?? 0 }} kode</span>.
            </p>

            {{-- Regenerasi Kode Pemulihan --}}
            <form method="POST" action="{{ route('profile.two-factor.recovery-codes') }}" class="rounded-lg border border-line bg-slate-50/70 p-4 space-y-3">
                @csrf
                <div class="text-xs font-semibold text-ink">Buat Ulang Kode Pemulihan</div>
                <p class="text-xs text-muted">Kode pemulihan lama akan hangus dan diganti dengan 8 kode baru.</p>
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full max-w-xs">
                        <x-input-label for="two_factor_recovery_password" value="Kata Sandi Saat Ini" />
                        <x-text-input
                            id="two_factor_recovery_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            class="mt-1 block w-full"
                            required
                        />
                        <x-input-error :messages="$errors->twoFactorRecovery->get('current_password')" class="mt-2" />
                    </div>
                    <x-secondary-button type="submit">Buat Ulang Kode</x-secondary-button>
                </div>
            </form>

            {{-- Nonaktifkan 2FA --}}
            <form method="POST" action="{{ route('profile.two-factor.destroy') }}" class="rounded-lg border border-rose-200 bg-rose-50/40 p-4 space-y-3">
                @csrf
                @method('DELETE')
                <div class="text-xs font-semibold text-rose-900">Nonaktifkan 2FA</div>
                <p class="text-xs text-rose-800/80">Masukkan kata sandi Anda saat ini untuk menonaktifkan perlindungan dua faktor.</p>
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-full max-w-xs">
                        <x-input-label for="two_factor_disable_password" value="Kata Sandi Saat Ini" />
                        <x-text-input
                            id="two_factor_disable_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            class="mt-1 block w-full"
                            required
                        />
                        <x-input-error :messages="$errors->twoFactorDisable->get('current_password')" class="mt-2" />
                    </div>
                    <x-danger-button>Nonaktifkan 2FA</x-danger-button>
                </div>
            </form>
        </div>
    @endif
</section>
