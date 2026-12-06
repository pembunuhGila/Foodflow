<x-guest-layout>
    <x-slot name="back">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:text-primary">
            <x-icon name="arrow-left" class="h-3.5 w-3.5" />
            <span>Kembali ke Login</span>
        </a>
    </x-slot>

    <x-slot name="intro">
        <div class="mb-2 inline-flex items-center gap-1.5 rounded-md bg-primary/10 px-2.5 py-0.5 text-[11px] font-bold uppercase text-blue-700">
            <span>Pengajuan Akun Internal</span>
        </div>
        <h1 class="font-display text-2xl font-bold tracking-tight text-ink">Ajukan Akun Staf</h1>
        <p class="mt-1 text-sm text-muted">Lengkapi data berikut. Admin FoodFlow akan meninjau permohonan sebelum mengaktifkan akses Anda.</p>
    </x-slot>

    @if (session('status'))
        <div class="mb-5 flex gap-3 rounded-lg border border-success-text/20 bg-success-bg p-3.5 text-xs text-success-text" role="status">
            <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
            <div class="space-y-1">
                <div class="font-bold">Pengajuan Terkirim</div>
                <p>{{ session('status') }}</p>
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1 font-semibold underline hover:no-underline">
                    Kembali ke halaman masuk &rarr;
                </a>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-5 flex gap-3 rounded-lg border border-danger-text/20 bg-danger-bg p-3.5 text-xs text-danger-text" role="alert">
            <x-icon name="alert-circle" class="mt-0.5 h-4 w-4 shrink-0" />
            <div>
                <div class="font-bold">Periksa kembali isian Anda</div>
                <div>{{ $errors->first() }}</div>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('account-request.store') }}" class="space-y-4">
        @csrf

        {{-- Nama Lengkap --}}
        <div>
            <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Nama Lengkap</label>
            <div class="relative">
                <x-icon name="user" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input id="name" type="text" name="name" value="{{ old('name', $prefilledName ?? '') }}"
                       required autofocus autocomplete="name" placeholder="Contoh: Rina Wijaya"
                       class="h-11 w-full rounded-lg border bg-white pl-10 pr-4 text-sm text-ink placeholder:text-muted/60 focus:ring-2
                              {{ $errors->has('name') ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/20' : 'border-line focus:border-primary focus:ring-primary/20' }}">
            </div>
        </div>

        {{-- Alamat Email --}}
        <div>
            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Alamat Email</label>
            <div class="relative">
                <x-icon name="mail" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input id="email" type="email" name="email" value="{{ old('email', $prefilledEmail) }}"
                       required autocomplete="email" placeholder="nama@foodflow.test"
                       class="h-11 w-full rounded-lg border bg-white pl-10 pr-4 text-sm text-ink placeholder:text-muted/60 focus:ring-2
                              {{ $errors->has('email') ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/20' : 'border-line focus:border-primary focus:ring-primary/20' }}">
            </div>
            <p class="mt-1.5 flex items-start gap-1.5 text-xs text-muted">
                <x-icon name="info" class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                <span>Gunakan email Google Anda jika ingin masuk menggunakan tombol Masuk dengan Google setelah disetujui.</span>
            </p>
        </div>

        {{-- Peran / Departemen yang Dibutuhkan --}}
        <div>
            <label for="requested_role" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">Departemen / Peran</label>
            <div class="relative">
                <select id="requested_role" name="requested_role" required
                        class="h-11 w-full rounded-lg border bg-white px-3.5 text-sm text-ink focus:ring-2
                               {{ $errors->has('requested_role') ? 'border-danger-text focus:border-danger-text focus:ring-danger-text/20' : 'border-line focus:border-primary focus:ring-primary/20' }}">
                    <option value="" disabled @selected(old('requested_role') === null)>Pilih departemen kerja...</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('requested_role') === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </select>
                <x-icon name="chevron" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            </div>
        </div>

        {{-- Nomor Telepon / WhatsApp (Opsional) --}}
        <div>
            <label for="phone" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                No. WhatsApp / Telepon <span class="font-normal normal-case text-muted">(Opsional)</span>
            </label>
            <input id="phone" type="text" name="phone" value="{{ old('phone') }}"
                   autocomplete="tel" placeholder="0812xxxxxxxx"
                   class="h-11 w-full rounded-lg border border-line bg-white px-3.5 text-sm text-ink placeholder:text-muted/60 focus:border-primary focus:ring-2 focus:ring-primary/20">
        </div>

        {{-- Catatan Pengajuan (Opsional) --}}
        <div>
            <label for="notes" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                Catatan / Keterangan <span class="font-normal normal-case text-muted">(Opsional)</span>
            </label>
            <textarea id="notes" name="notes" rows="2" maxlength="500"
                      placeholder="Contoh: Staf dapur shift pagi atau bagian pengadaan bahan baku"
                      class="w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-sm text-ink placeholder:text-muted/60 focus:border-primary focus:ring-2 focus:ring-primary/20">{{ old('notes') }}</textarea>
        </div>

        <button type="submit"
                x-data="{ loading: false }"
                @click="if ($el.form && $el.form.checkValidity()) { setTimeout(() => { loading = true }, 50) }"
                :disabled="loading"
                :class="{ 'opacity-75 cursor-wait pointer-events-none': loading }"
                class="flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary text-sm font-semibold text-white shadow-sm transition hover:bg-primary-dark active:scale-[0.99]">
            <svg x-show="loading" x-cloak aria-hidden="true" class="h-4 w-4 shrink-0 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span x-show="!loading">Kirim Pengajuan Akun</span>
            <span x-show="loading" x-cloak>Mengirim Pengajuan...</span>
            <x-icon x-show="!loading" name="send" class="h-4 w-4" />
        </button>
    </form>
</x-guest-layout>
