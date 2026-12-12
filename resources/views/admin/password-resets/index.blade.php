<x-app-layout>
    @php
    $search = $filters['search'] ?? '';
    $status = $filters['status'] ?? '';
    $hasFilter = $search !== '' || $status !== '';
    $total = method_exists($requests, 'total') ? $requests->total() : null;

    // Tab status membawa kata kunci pencarian
    $tabLink = fn ($s) => route('admin.password-resets.index', array_filter(['search' => $search, 'status' => $s]));

    $tabs = [['label' => 'Semua', 'value' => '']];
    foreach ($statuses as $statusOption) {
    $tabs[] = ['label' => $statusOption->label(), 'value' => $statusOption->value];
    }
    foreach ($tabs as $i => $tab) {
    $tabs[$i]['href'] = $tabLink($tab['value']);
    $tabs[$i]['active'] = (string) $status === (string) $tab['value'];
    if ($tabs[$i]['active'] && $total !== null) {
    $tabs[$i]['count'] = $total;
    }
    }
    @endphp

    <x-page-header eyebrow="Pengguna" :title="__('Permintaan Pemulihan Kata Sandi')"
        subtitle="Daftar permohonan reset password dari pengguna sesuai use case UC-02.">
        <x-slot name="actions">
            @if ($pendingCount > 0)
            <x-badge variant="warning">{{ $pendingCount }} Menunggu Proses</x-badge>
            @endif
            <x-button variant="outline" :href="route('admin.users.index')">&larr; Kelola Pengguna</x-button>
        </x-slot>
    </x-page-header>

    <div class="space-y-6" x-data="{
        processModalOpen: false,
        rejectModalOpen: false,
        selectedRequest: null,
        processAction: '',
        rejectAction: ''
    }" @keydown.escape.window="processModalOpen = false; rejectModalOpen = false">

        <x-flash-alert />

        @if ($errors->any())
        <div class="rounded-input border border-danger-text/20 bg-danger-bg p-4 text-body text-danger-text" role="alert">
            <p class="mb-1.5 font-semibold">Permintaan reset kata sandi tidak dapat diproses:</p>
            <ul class="list-inside list-disc space-y-1 text-small">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Filter & Search -->
        <x-filter-bar :action="route('admin.password-resets.index')" :search="$search"
            placeholder="Cari email atau nama pengguna..."
            :tabs="$tabs" :hidden="['status' => $status]">
            @if ($hasFilter)
            <a href="{{ route('admin.password-resets.index') }}" class="text-small font-medium text-primary hover:text-primary-dark">Reset filter</a>
            @endif
        </x-filter-bar>

        <!-- Tabel -->
        <x-card :padding="false" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-body">
                    <thead class="bg-primary/5">
                        <tr>
                            <th scope="col" class="px-4 py-3.5 text-left text-label uppercase text-muted xl:px-6">Pengguna &amp; Email</th>
                            <th scope="col" class="px-4 py-3.5 text-left text-label uppercase text-muted xl:px-6">Waktu Diajukan</th>
                            <th scope="col" class="px-4 py-3.5 text-left text-label uppercase text-muted xl:px-6">Status</th>
                            <th scope="col" class="hidden px-4 py-3.5 text-left text-label uppercase text-muted xl:table-cell xl:px-6">Keterangan / Diproses Oleh</th>
                            <th scope="col" class="px-4 py-3.5 text-right text-label uppercase text-muted xl:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-white">
                        @forelse ($requests as $item)
                        <tr class="transition hover:bg-primary/5">
                            <td class="px-4 py-4 xl:px-6">
                                <div class="font-medium text-ink">{{ $item->user?->name ?? 'User Tidak Ditemukan' }}</div>
                                <div class="break-all text-small text-muted">{{ $item->email }}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-small text-muted">
                                    <span>Role: {{ $item->user?->role?->label() ?? '-' }}</span>
                                    @if (! empty($item->user?->google_id))
                                        <span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 border border-blue-200">Google Terhubung</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Email &amp; Kata Sandi</span>
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 text-small text-ink xl:px-6">
                                {{ $item->created_at->locale('id')->translatedFormat('d M Y, H:i') }}
                                <div class="text-small text-muted">{{ $item->created_at->locale('id')->diffForHumans() }}</div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-4 xl:px-6">
                                @php
                                $badgeVariant = match($item->status->value) {
                                'diajukan' => 'warning',
                                'diproses' => 'info',
                                'selesai' => 'success',
                                'gagal' => 'danger',
                                default => 'neutral',
                                };
                                @endphp
                                <x-badge :variant="$badgeVariant">{{ $item->status->label() }}</x-badge>
                            </td>

                            <td class="hidden px-4 py-4 text-small text-muted xl:table-cell xl:px-6">
                                @if ($item->processor)
                                <div class="font-medium text-ink">Oleh: {{ $item->processor->name }}</div>
                                <div class="text-small text-muted">{{ $item->processed_at?->locale('id')->translatedFormat('d M Y, H:i') }}</div>
                                @endif
                                @if ($item->admin_notes)
                                <div class="mt-1 italic text-muted">"{{ $item->admin_notes }}"</div>
                                @else
                                <div>-</div>
                                @endif
                            </td>

                            <!-- Aksi (teks, bukan tombol) -->
                            <td class="whitespace-nowrap px-4 py-4 text-right text-small font-medium xl:px-6">
                                @if ($item->isPending())
                                <div class="flex flex-wrap items-center justify-end gap-x-3 gap-y-1">
                                    @if (empty($item->user?->google_id))
                                    <button type="button"
                                        @click="processModalOpen = true; selectedRequest = @js(($item->user?->name ?? '-') . ' (' . $item->email . ')'); processAction = @js(route('admin.password-resets.approve', $item)); $nextTick(() => $dispatch('auto-generate-reset-pass'))"
                                        class="text-primary transition hover:text-primary-dark">Proses</button>
                                    @else
                                    <span class="cursor-not-allowed text-muted" title="Akun Google SSO tidak memerlukan reset kata sandi manual">Masuk via Google</span>
                                    @endif

                                    <button type="button"
                                        @click="rejectModalOpen = true; selectedRequest = @js(($item->user?->name ?? '-') . ' (' . $item->email . ')'); rejectAction = @js(route('admin.password-resets.reject', $item))"
                                        class="text-danger-text transition hover:underline">Tolak</button>
                                </div>
                                @else
                                <span class="italic text-muted">Sudah Diproses</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-muted">
                                <div class="flex flex-col items-center justify-center">
                                    <x-icon name="key" class="mb-3 h-10 w-10 text-muted/50" />
                                    <p class="font-medium text-ink">Belum ada permohonan pemulihan kata sandi.</p>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($requests->hasPages())
            <div class="border-t border-line bg-primary/5 px-6 py-4">
                {{ $requests->links() }}
            </div>
            @endif
        </x-card>

        <!-- Modal: Proses & Buat Password Baru -->
        <div x-show="processModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm" @click="processModalOpen = false" aria-hidden="true"></div>

            <div x-show="processModalOpen" x-transition.opacity.duration.150ms
                class="relative w-full max-w-md rounded-3xl bg-white p-7 shadow-card">
                <h3 class="font-display text-h2 text-ink">Buat Kata Sandi Baru</h3>
                <p class="mb-5 mt-1 text-small text-muted">
                    Masukkan kata sandi baru untuk <strong class="text-ink" x-text="selectedRequest"></strong> sesuai UC-02 Langkah 7.
                </p>

                <form :action="processAction" method="POST" novalidate class="space-y-4"
                    @auto-generate-reset-pass.window="generateRandomPassword()"
                    x-data="{
                        generatedPass: '',
                        copied: false,
                        generateRandomPassword() {
                            const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
                            const lower = 'abcdefghijkmnopqrstuvwxyz';
                            const digits = '23456789';
                            const all = upper + lower + digits;
                            let pwd = upper[Math.floor(Math.random() * upper.length)]
                                + lower[Math.floor(Math.random() * lower.length)]
                                + digits[Math.floor(Math.random() * digits.length)];
                            for (let i = 0; i < 9; i++) {
                                pwd += all[Math.floor(Math.random() * all.length)];
                            }
                            this.generatedPass = pwd.split('').sort(() => Math.random() - 0.5).join('');
                            this.$refs.pwdInput.value = this.generatedPass;
                            this.$refs.pwdConfirmInput.value = this.generatedPass;
                            this.copied = false;
                        }
                    }">
                    @csrf
                    @method('PUT')

                    <div class="rounded-input border border-blue-200 bg-blue-50/70 p-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-blue-900">Kata Sandi Acak Otomatis</span>
                            <button type="button" @click="generateRandomPassword()"
                                class="rounded-lg bg-primary px-2.5 py-1 text-xs font-semibold text-white transition hover:bg-primary-dark">
                                Buat Kata Sandi Acak
                            </button>
                        </div>
                        <p class="text-[11px] text-blue-800/80">Kata sandi kuat dibuat otomatis saat modal dibuka. Salin lalu serahkan ke staf terkait.</p>
                        <template x-if="generatedPass">
                            <div class="flex items-center justify-between gap-2 rounded bg-white px-2.5 py-1.5 border border-blue-200">
                                <code class="font-mono text-xs font-bold text-ink select-all" x-text="generatedPass"></code>
                                <button type="button"
                                    @click="navigator.clipboard?.writeText(generatedPass); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="text-xs font-semibold text-primary hover:underline"
                                    x-text="copied ? 'Tersalin!' : 'Salin'"></button>
                            </div>
                        </template>
                    </div>

                    <div>
                        <x-input-label for="approve_password" value="Kata Sandi Baru" />
                        <x-text-input x-ref="pwdInput" type="password" name="password" id="approve_password" required minlength="10" placeholder="Min. 10 karakter (huruf besar, kecil & angka)" class="mt-1.5 block" />
                        <p class="mt-1 text-xs text-muted">Minimal 10 karakter, terdiri dari huruf besar, huruf kecil, dan angka, serta tidak mengandung alamat email.</p>
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="approve_password_confirmation" value="Konfirmasi Kata Sandi Baru" />
                        <x-text-input x-ref="pwdConfirmInput" type="password" name="password_confirmation" id="approve_password_confirmation" required minlength="10" placeholder="Ulangi kata sandi" class="mt-1.5 block" />
                    </div>

                    <div>
                        <x-input-label for="approve_notes" value="Catatan Admin (Opsional)" />
                        <x-textarea name="notes" id="approve_notes" rows="2" placeholder="Contoh: Kata sandi sementara telah dikirimkan via WA/Email" class="mt-1.5 block"></x-textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                        <x-button type="button" variant="outline" @click="processModalOpen = false">Batal</x-button>
                        <x-button type="submit">Konfirmasi &amp; Aktifkan Kata Sandi</x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Tolak Permintaan -->
        <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm" @click="rejectModalOpen = false" aria-hidden="true"></div>

            <div x-show="rejectModalOpen" x-transition.opacity.duration.150ms
                class="relative w-full max-w-md rounded-3xl bg-white p-7 shadow-card">
                <h3 class="font-display text-h2 text-danger-text">Tolak Permintaan Pemulihan</h3>
                <p class="mb-5 mt-1 text-small text-muted">
                    Apakah Anda yakin ingin menolak permohonan dari <strong class="text-ink" x-text="selectedRequest"></strong>?
                </p>

                <form :action="rejectAction" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="reject_notes" value="Alasan Penolakan" />
                        <x-textarea name="notes" id="reject_notes" rows="2" placeholder="Contoh: Email tidak valid atau permintaan dibatalkan" class="mt-1.5 block"></x-textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                        <x-button type="button" variant="outline" @click="rejectModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="danger">Tolak Permintaan</x-button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>