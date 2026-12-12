<x-app-layout>
    @php
        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? '';
        $hasFilter = $search !== '' || $status !== '';
        $total = method_exists($requests, 'total') ? $requests->total() : null;

        $tabLink = fn ($s) => route('admin.account-requests.index', array_filter(['search' => $search, 'status' => $s]));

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

    <x-page-header eyebrow="Pengguna" :title="__('Permintaan Akun Staf Operasional')"
        subtitle="Daftar permohonan pembuatan akun dari calon staf operasional untuk ditinjau dan diaktifkan Admin.">
        <x-slot name="actions">
            @if ($pendingCount > 0)
                <x-badge variant="warning">{{ $pendingCount }} Menunggu Persetujuan</x-badge>
            @endif
            <x-button variant="outline" :href="route('admin.users.index')">&larr; Kelola Pengguna</x-button>
        </x-slot>
    </x-page-header>

    <div class="space-y-6" x-data="{
        approveModalOpen: false,
        rejectModalOpen: false,
        selectedName: '',
        selectedEmail: '',
        selectedRole: 'produksi',
        approveAuthMode: 'hybrid',
        approveAction: '',
        rejectAction: ''
    }" @keydown.escape.window="approveModalOpen = false; rejectModalOpen = false">

        <x-flash-alert />

        @if ($errors->any())
            <div class="rounded-input border border-danger-text/20 bg-danger-bg p-4 text-body text-danger-text" role="alert">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter & Search -->
        <x-filter-bar :action="route('admin.account-requests.index')" :search="$search"
            placeholder="Cari nama, email, atau no. telepon..."
            :tabs="$tabs" :hidden="['status' => $status]">
            @if ($hasFilter)
                <a href="{{ route('admin.account-requests.index') }}" class="text-small font-medium text-primary hover:text-primary-dark">Reset filter</a>
            @endif
        </x-filter-bar>

        <!-- Tabel -->
        <x-card :padding="false" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-body">
                    <thead class="bg-primary/5">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Pemohon & Kontak</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Peran Diminta</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Waktu Diajukan</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Keterangan / Diproses Oleh</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-label uppercase text-muted">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-white">
                        @forelse ($requests as $item)
                            <tr class="transition hover:bg-primary/5">
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="font-medium text-ink">{{ $item->name }}</div>
                                    <div class="text-small text-muted">{{ $item->email }}</div>
                                    @if ($item->phone)
                                        <div class="mt-0.5 text-small text-muted">WA/Telp: {{ $item->phone }}</div>
                                    @endif
                                </td>

                                <td class="px-6 py-4 text-small">
                                    <div class="font-medium text-ink">{{ $item->requested_role->label() }}</div>
                                    @if ($item->notes)
                                        <div class="mt-1 max-w-xs text-muted">"{{ $item->notes }}"</div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-small text-ink">
                                    {{ $item->created_at->locale('id')->translatedFormat('d M Y, H:i') }}
                                    <div class="text-small text-muted">{{ $item->created_at->locale('id')->diffForHumans() }}</div>
                                </td>

                                <td class="whitespace-nowrap px-6 py-4">
                                    @php
                                        $badgeVariant = match ($item->status->value) {
                                            'diajukan' => 'warning',
                                            'disetujui' => 'success',
                                            'ditolak' => 'danger',
                                            default => 'neutral',
                                        };
                                    @endphp
                                    <x-badge :variant="$badgeVariant">{{ $item->status->label() }}</x-badge>
                                </td>

                                <td class="px-6 py-4 text-small text-muted">
                                    @if ($item->processor)
                                        <div class="font-medium text-ink">Oleh: {{ $item->processor->name }}</div>
                                        <div class="text-small text-muted">{{ $item->processed_at?->locale('id')->translatedFormat('d M Y, H:i') }}</div>
                                    @endif
                                    @if ($item->admin_notes)
                                        <div class="mt-1 italic text-muted">"{{ $item->admin_notes }}"</div>
                                    @elseif (! $item->processor)
                                        <div>-</div>
                                    @endif
                                </td>

                                <td class="whitespace-nowrap px-6 py-4 text-right text-small font-medium">
                                    @if ($item->isPending())
                                        <div class="flex items-center justify-end gap-3">
                                            <button type="button"
                                                @click="approveModalOpen = true; selectedName = @js($item->name); selectedEmail = @js($item->email); selectedRole = @js($item->requested_role->value); approveAuthMode = selectedEmail.toLowerCase().endsWith('@gmail.com') ? 'google_only' : 'hybrid'; approveAction = @js(route('admin.account-requests.approve', $item))"
                                                class="text-primary transition hover:text-primary-dark">Setujui &amp; Buat Akun</button>

                                            <button type="button"
                                                @click="rejectModalOpen = true; selectedName = @js($item->name); selectedEmail = @js($item->email); rejectAction = @js(route('admin.account-requests.reject', $item))"
                                                class="text-danger-text transition hover:underline">Tolak</button>
                                        </div>
                                    @else
                                        <span class="italic text-muted">Sudah Diproses</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-muted">
                                    <div class="flex flex-col items-center justify-center">
                                        <x-icon name="user-plus" class="mb-3 h-10 w-10 text-muted/50" />
                                        <p class="font-medium text-ink">Belum ada pengajuan akun staf operasional.</p>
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

        <!-- Modal: Setujui & Buat Akun -->
        <div x-show="approveModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm" @click="approveModalOpen = false" aria-hidden="true"></div>

            <div x-show="approveModalOpen" x-transition.opacity.duration.150ms
                class="relative w-full max-w-md rounded-3xl bg-white p-7 shadow-card">
                <h3 class="font-display text-h2 text-ink">Setujui &amp; Buat Akun Staf</h3>
                <p class="mb-5 mt-1 text-small text-muted">
                    Akun baru akan dibuat untuk <strong class="text-ink" x-text="selectedName"></strong> (<span x-text="selectedEmail"></span>).
                </p>

                <form :action="approveAction" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="approve_role" value="Peran (Role) Akun" />
                        <x-select name="role" id="approve_role" x-model="selectedRole" required class="mt-1.5 block">
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div>
                        <span class="block text-label uppercase text-muted">Metode Akses Akun</span>
                        <div class="mt-1.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <label class="flex cursor-pointer items-center gap-2 rounded-input border px-3 py-2 text-small transition"
                                :class="approveAuthMode === 'google_only' ? 'border-primary bg-primary/5 font-semibold text-ink' : 'border-line bg-white text-muted'">
                                <input type="radio" name="auth_mode" value="google_only" x-model="approveAuthMode" class="text-primary focus:ring-primary">
                                <span>Khusus Google SSO</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-input border px-3 py-2 text-small transition"
                                :class="approveAuthMode === 'hybrid' ? 'border-primary bg-primary/5 font-semibold text-ink' : 'border-line bg-white text-muted'">
                                <input type="radio" name="auth_mode" value="hybrid" x-model="approveAuthMode" class="text-primary focus:ring-primary">
                                <span>Password + Google</span>
                            </label>
                        </div>
                    </div>

                    <div x-show="approveAuthMode === 'google_only'" x-cloak class="rounded-input border border-blue-200 bg-blue-50 p-3 text-small text-blue-900">
                        Kata sandi manual tidak diperlukan. Setelah disetujui, staf cukup mengklik <strong>Masuk dengan Google</strong> memakai email <strong x-text="selectedEmail"></strong>.
                    </div>

                    <div x-show="approveAuthMode === 'hybrid'">
                        <x-input-label for="approve_password" value="Kata Sandi Awal" />
                        <x-text-input type="password" name="password" id="approve_password"
                            x-bind:required="approveAuthMode === 'hybrid'"
                            x-bind:disabled="approveAuthMode === 'google_only'"
                            minlength="10" placeholder="Min. 10 karakter (huruf besar, kecil & angka)" class="mt-1.5 block" />
                        <p class="mt-1 text-xs text-muted">Minimal 10 karakter, terdiri dari huruf besar, huruf kecil, dan angka, serta tidak mengandung alamat email.</p>
                    </div>

                    <div x-show="approveAuthMode === 'hybrid'">
                        <x-input-label for="approve_password_confirmation" value="Konfirmasi Kata Sandi Awal" />
                        <x-text-input type="password" name="password_confirmation" id="approve_password_confirmation"
                            x-bind:required="approveAuthMode === 'hybrid'"
                            x-bind:disabled="approveAuthMode === 'google_only'"
                            minlength="10" placeholder="Ulangi kata sandi" class="mt-1.5 block" />
                    </div>

                    <div>
                        <x-input-label for="approve_notes" value="Catatan Admin (Opsional)" />
                        <x-textarea name="notes" id="approve_notes" rows="2" placeholder="Contoh: Akun diaktifkan dan kredensial dikirim via WhatsApp" class="mt-1.5 block"></x-textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                        <x-button type="button" variant="outline" @click="approveModalOpen = false">Batal</x-button>
                        <x-button type="submit">Setujui &amp; Aktifkan Akun</x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Tolak Pengajuan -->
        <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-ink/40 backdrop-blur-sm" @click="rejectModalOpen = false" aria-hidden="true"></div>

            <div x-show="rejectModalOpen" x-transition.opacity.duration.150ms
                class="relative w-full max-w-md rounded-3xl bg-white p-7 shadow-card">
                <h3 class="font-display text-h2 text-danger-text">Tolak Pengajuan Akun</h3>
                <p class="mb-5 mt-1 text-small text-muted">
                    Apakah Anda yakin ingin menolak permohonan akun dari <strong class="text-ink" x-text="selectedName"></strong> (<span x-text="selectedEmail"></span>)?
                </p>

                <form :action="rejectAction" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="reject_notes" value="Alasan Penolakan (Opsional)" />
                        <x-textarea name="notes" id="reject_notes" rows="2" placeholder="Contoh: Belum terdaftar sebagai staf operasional aktif" class="mt-1.5 block"></x-textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                        <x-button type="button" variant="outline" @click="rejectModalOpen = false">Batal</x-button>
                        <x-button type="submit" variant="danger">Tolak Pengajuan</x-button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
