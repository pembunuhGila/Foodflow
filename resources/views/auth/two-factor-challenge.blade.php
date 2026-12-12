<x-guest-layout>
    <x-slot name="back">
        <form method="POST" action="{{ route('two-factor.cancel') }}">
            @csrf
            <button type="submit" class="inline-flex items-center gap-1.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:text-primary">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                <span>Kembali ke Halaman Masuk</span>
            </button>
        </form>
    </x-slot>

    <x-slot name="intro">
        <div class="mb-2 inline-flex items-center gap-1.5 rounded-md bg-primary/10 px-2.5 py-0.5 text-[11px] font-bold uppercase text-blue-700">
            <span>Verifikasi Dua Faktor (2FA)</span>
        </div>
        <h1 class="font-display text-2xl font-bold tracking-tight text-ink">Masukkan Kode Autentikasi</h1>
        <p class="mt-1 text-sm text-muted">
            Akun <span class="font-semibold text-ink">{{ $maskedEmail }}</span> dilindungi autentikasi dua faktor.
        </p>
    </x-slot>

    @if ($errors->any())
        <div class="mb-5 flex gap-3 rounded-lg border border-danger-text/20 bg-danger-bg p-3.5 text-xs text-danger-text" role="alert">
            <x-icon name="alert-circle" class="mt-0.5 h-4 w-4 shrink-0" />
            <div>
                <div class="font-bold">Verifikasi Gagal</div>
                <div>{{ $errors->first() }}</div>
            </div>
        </div>
    @endif

    <div x-data="{ useRecovery: @js($errors->has('recovery_code')), loading: false }">
        <form method="POST" action="{{ route('two-factor.verify') }}" class="space-y-4" @submit="loading = true">
            @csrf

            <div x-show="!useRecovery" x-cloak>
                <label for="code" class="mb-1.5 block text-xs font-semibold text-ink">
                    Kode 6 Digit (Google / Microsoft Authenticator)
                </label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="10"
                    placeholder="123456"
                    :disabled="useRecovery"
                    autofocus
                    class="w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-center font-mono text-lg tracking-[0.35em] text-ink placeholder:tracking-normal placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                <p class="mt-1.5 text-xs text-muted">Buka aplikasi Authenticator di ponsel Anda dan masukkan 6 angka yang tampil.</p>
            </div>

            <div x-show="useRecovery" x-cloak>
                <label for="recovery_code" class="mb-1.5 block text-xs font-semibold text-ink">
                    Kode Pemulihan Sekali Pakai
                </label>
                <input
                    id="recovery_code"
                    name="recovery_code"
                    type="text"
                    autocomplete="off"
                    placeholder="XXXXX-XXXXX"
                    :disabled="!useRecovery"
                    class="w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-center font-mono text-base uppercase tracking-widest text-ink placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                <p class="mt-1.5 text-xs text-muted">Gunakan salah satu kode pemulihan darurat yang Anda simpan saat mengaktifkan 2FA.</p>
            </div>

            <button
                type="submit"
                :disabled="loading"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:opacity-70"
            >
                <span x-show="!loading">Verifikasi &amp; Masuk</span>
                <span x-show="loading" x-cloak>Memverifikasi...</span>
            </button>
        </form>

        <div class="mt-5 border-t border-line pt-4 text-center">
            <button
                type="button"
                @click="useRecovery = !useRecovery"
                class="text-xs font-semibold text-blue-700 hover:text-primary-dark hover:underline"
                x-text="useRecovery ? 'Gunakan kode 6 digit Authenticator' : 'Tidak bisa mengakses Authenticator? Gunakan kode pemulihan'"
            ></button>
        </div>
    </div>
</x-guest-layout>
