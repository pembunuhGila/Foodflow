<x-app-layout>
    @php
        $canManage = in_array(auth()->user()->role?->value, ['admin', 'gudang'], true);

        $search = $filters['search'] ?? '';
        $status = $filters['status'] ?? '';
        $category = $filters['category'] ?? '';
        $stockStatus = $filters['stock_status'] ?? '';

        $hasFilter = $search !== '' || $status !== '' || $category !== '' || $stockStatus !== '';
        $total = method_exists($ingredients, 'total') ? $ingredients->total() : null;

        // Tab status tetap membawa pencarian, kategori, dan kondisi stok
        $tabLink = fn ($s) => route('ingredients.index', array_filter([
            'search' => $search,
            'category' => $category,
            'stock_status' => $stockStatus,
            'status' => $s,
        ]));
        $tabs = [
            ['label' => 'Semua', 'href' => $tabLink(''), 'active' => $status === ''],
            ['label' => 'Aktif', 'href' => $tabLink('active'), 'active' => $status === 'active'],
            ['label' => 'Nonaktif', 'href' => $tabLink('inactive'), 'active' => $status === 'inactive'],
        ];
        foreach ($tabs as $i => $tab) {
            if ($tab['active'] && $total !== null) {
                $tabs[$i]['count'] = $total;
            }
        }

        $selectClass = 'block w-full rounded-input border border-line bg-white px-3 py-2.5 text-body text-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary';
    @endphp

    <x-page-header eyebrow="Master Data" :title="__('Master Data Bahan Baku')"
                   subtitle="Kelola data bahan makanan mentah, satuan unit, dan batas minimum stok persediaan.">
        <x-slot name="actions">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('export.data', ['module' => 'ingredients', 'format' => 'excel', 'search' => request('search')]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3.5 py-2 text-small font-medium text-ink shadow-sm transition hover:bg-primary/5"
                    title="Ekspor format Excel / Spreadsheet">
                    <x-icon name="file" class="h-4 w-4 text-success-text" />
                    <span>Excel</span>
                </a>
                <a href="{{ route('export.data', ['module' => 'ingredients', 'format' => 'pdf', 'search' => request('search')]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3.5 py-2 text-small font-medium text-ink shadow-sm transition hover:bg-primary/5"
                    title="Cetak Laporan / Simpan PDF">
                    <x-icon name="printer" class="h-4 w-4 text-primary" />
                    <span>PDF</span>
                </a>
                @if ($canManage)
                <button type="button" @click="$dispatch('open-modal', 'import-ingredients-modal')"
                    class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-3.5 py-2 text-small font-medium text-ink shadow-sm transition hover:bg-primary/5"
                    title="Import bahan baku dari berkas CSV">
                    <x-icon name="inbox" class="h-4 w-4 text-primary" />
                    <span>Import CSV</span>
                </button>
                <x-button :href="route('ingredients.create')">
                    <x-icon name="plus" class="h-4 w-4" />
                    Tambah Bahan Baku Baru
                </x-button>
                @endif
            </div>
        </x-slot>
    </x-page-header>

    <div class="space-y-6">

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

        <!-- Peringatan Stok Kritis -->
        @if (($criticalCount ?? 0) > 0)
        <div class="flex flex-col gap-3 rounded-input border border-amber-200 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between" role="alert">
            <div>
                <p class="text-body font-semibold text-amber-900">Peringatan batas minimum stok</p>
                <p class="mt-0.5 text-small text-amber-800">
                    Terdapat <span class="font-semibold">{{ $criticalCount }}</span> bahan baku yang berada pada batas kritis atau di bawah stok minimum.
                </p>
            </div>
            @if ($stockStatus === 'low_stock')
            <a href="{{ route('ingredients.index') }}" class="text-small font-medium text-amber-900 transition hover:underline">Tampilkan semua bahan</a>
            @else
            <a href="{{ route('ingredients.index', ['stock_status' => 'low_stock']) }}" class="text-small font-medium text-amber-900 transition hover:underline">Lihat {{ $criticalCount }} bahan kritis</a>
            @endif
        </div>
        @endif

        <!-- Filter: pencarian + kategori + kondisi stok + tab status dalam satu card -->
<x-card>
    <div class="flex flex-col gap-3 xl:flex-row xl:items-center">

        {{-- Pencarian & dropdown (satu form) --}}
        <form method="GET" action="{{ route('ingredients.index') }}"
              class="flex flex-1 flex-col gap-3 md:flex-row md:items-center">
            <input type="hidden" name="status" value="{{ $status }}">

            <div class="relative min-w-0 flex-1">
                <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                </svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama bahan atau catatan..." aria-label="Cari nama bahan atau catatan"
                       class="block w-full rounded-full border-0 bg-primary/5 py-3 pl-12 pr-4 text-body text-ink placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-primary/30">
            </div>

            <select name="category" onchange="this.form.submit()" aria-label="Kategori"
                    class="rounded-full border-0 bg-primary/5 px-4 py-3 text-body text-ink focus:outline-none focus:ring-2 focus:ring-primary/30 md:w-48">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                <option value="{{ $cat }}" @selected($category === $cat)>{{ $cat }}</option>
                @endforeach
            </select>

            <select name="stock_status" onchange="this.form.submit()" aria-label="Kondisi stok"
                    class="rounded-full border-0 bg-primary/5 px-4 py-3 text-body text-ink focus:outline-none focus:ring-2 focus:ring-primary/30 md:w-52">
                <option value="">Semua Kondisi Stok</option>
                <option value="low_stock" @selected($stockStatus === 'low_stock')>Kritis / Menipis</option>
                <option value="out_of_stock" @selected($stockStatus === 'out_of_stock')>Stok Habis (0)</option>
                <option value="sufficient" @selected($stockStatus === 'sufficient')>Stok Aman</option>
            </select>

            <button type="submit" class="sr-only">Cari</button>
        </form>

        {{-- Tab status + reset --}}
        <div class="flex flex-wrap items-center gap-3">
            <nav class="inline-flex items-center gap-1 rounded-full bg-primary/5 p-1" aria-label="Filter status bahan baku">
                @foreach ($tabs as $tab)
                <a href="{{ $tab['href'] }}"
                   @if ($tab['active']) aria-current="page" @endif
                   class="rounded-full px-5 py-2 text-small font-semibold transition {{ $tab['active'] ? 'bg-primary text-white shadow-sm' : 'text-ink hover:text-primary' }}">
                    {{ $tab['label'] }}@if (isset($tab['count'])) ({{ $tab['count'] }})@endif
                </a>
                @endforeach
            </nav>

            @if ($hasFilter)
            <a href="{{ route('ingredients.index') }}" class="text-small font-medium text-primary hover:text-primary-dark">Reset</a>
            @endif
        </div>
    </div>
</x-card>

        <!-- Tabel Bahan Baku -->
        <x-card :padding="false" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-body">
                    <thead class="bg-primary/5">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Nama Bahan Baku</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Kategori</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Satuan</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-label uppercase text-muted">Stok Saat Ini</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-label uppercase text-muted">Batas Min</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Kondisi Stok</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-label uppercase text-muted">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-label uppercase text-muted">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line bg-white">
                        @forelse ($ingredients as $item)
                        <tr class="transition hover:bg-primary/5">
                            <!-- Nama -->
                            <td class="px-6 py-4 font-medium text-ink">{{ $item->name }}</td>

                            <!-- Kategori -->
                            <td class="whitespace-nowrap px-6 py-4 text-muted">{{ $item->category_label }}</td>

                            <!-- Satuan -->
                            <td class="whitespace-nowrap px-6 py-4 text-ink">{{ $item->unit }}</td>

                            <!-- Stok saat ini -->
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                @if ($item->isOutOfStock())
                                <span class="font-medium text-danger-text">0,00</span>
                                @elseif ($item->isLowStock())
                                <span class="font-medium text-amber-700">{{ number_format($item->current_stock, 2, ',', '.') }}</span>
                                @else
                                <span class="font-medium text-ink">{{ number_format($item->current_stock, 2, ',', '.') }}</span>
                                @endif
                                <span class="text-small text-muted">{{ $item->unit }}</span>
                            </td>

                            <!-- Batas minimum -->
                            <td class="whitespace-nowrap px-6 py-4 text-right">
                                <span class="font-medium text-ink">{{ number_format($item->minimum_stock, 2, ',', '.') }}</span>
                                <span class="text-small text-muted">{{ $item->unit }}</span>
                            </td>

                            <!-- Kondisi stok -->
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($item->isOutOfStock())
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-danger-text/20 bg-danger-bg px-2.5 py-1 text-small font-medium text-danger-text">
                                    <span class="h-1.5 w-1.5 rounded-full bg-danger-text"></span> Stok Habis
                                </span>
                                @elseif ($item->isLowStock())
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-small font-medium text-amber-800">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Stok Menipis
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-success-text/20 bg-success-bg px-2.5 py-1 text-small font-medium text-success-text">
                                    <span class="h-1.5 w-1.5 rounded-full bg-success-text"></span> Stok Aman
                                </span>
                                @endif
                            </td>

                            <!-- Status: Aktif hijau, Nonaktif abu-abu -->
                            <td class="whitespace-nowrap px-6 py-4">
                                @if ($item->isActive())
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-success-text/20 bg-success-bg px-2.5 py-1 text-small font-medium text-success-text">
                                    <span class="h-1.5 w-1.5 rounded-full bg-success-text"></span> Aktif
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-line bg-gray-100 px-2.5 py-1 text-small font-medium text-gray-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span> Nonaktif
                                </span>
                                @endif
                            </td>

                            <!-- Aksi (tombol pill nyaman sentuh) -->
                            <td class="whitespace-nowrap px-6 py-4 text-right text-small font-medium">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('ingredients.show', $item) }}"
                                       class="inline-flex min-w-[4.25rem] items-center justify-center rounded-full border border-line bg-white px-3 py-1.5 text-small font-medium text-ink shadow-sm transition hover:border-primary hover:text-primary">
                                        Detail
                                    </a>

                                    @if ($canManage)
                                    <a href="{{ route('ingredients.edit', $item) }}"
                                       class="inline-flex min-w-[3.75rem] items-center justify-center rounded-full bg-primary/10 px-3 py-1.5 text-small font-medium text-primary shadow-sm transition hover:bg-primary/20">
                                        Edit
                                    </a>

                                    @php
                                    $confirmData = [
                                        'formId' => 'toggle-ingredient-' . $item->getKey(),
                                        'tone' => $item->isActive() ? 'danger' : 'primary',
                                        'eyebrow' => 'Ubah status bahan baku',
                                        'title' => $item->isActive() ? 'Nonaktifkan bahan baku ini?' : 'Aktifkan bahan baku ini?',
                                        'subjectLabel' => 'Bahan Baku',
                                        'subject' => $item->name,
                                        'message' => 'Apakah Anda yakin ingin mengubah status bahan baku ini?',
                                        'detail' => '',
                                        'confirmLabel' => $item->isActive() ? 'Ya, Nonaktifkan Bahan Baku' : 'Ya, Aktifkan Bahan Baku',
                                    ];
                                    @endphp
                                    <form id="toggle-ingredient-{{ $item->getKey() }}" method="POST" action="{{ route('ingredients.toggle-status', $item) }}" class="inline-block">
                                        @csrf
                                        @method('PATCH')
                                        <button type="button" @click="$dispatch('open-confirm', @js($confirmData))"
                                            class="inline-flex min-w-[6.75rem] items-center justify-center rounded-full border px-3 py-1.5 text-small font-medium shadow-sm transition {{ $item->isActive() ? 'border-danger-text/20 bg-danger-bg/50 text-danger-text hover:bg-danger-bg' : 'border-success-text/20 bg-success-bg/50 text-success-text hover:bg-success-bg' }}">
                                            {{ $item->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-muted">
                                <p class="font-medium text-ink">Tidak ada data bahan baku yang ditemukan.</p>
                                <p class="mt-1 text-small text-muted">Coba sesuaikan kata kunci pencarian atau filter Anda.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($ingredients->hasPages())
            <div class="border-t border-line bg-primary/5 px-6 py-4">
                {{ $ingredients->links() }}
            </div>
            @endif
        </x-card>

        @if ($canManage)
        <x-modal name="import-ingredients-modal" :show="$errors->has('csv')" maxWidth="lg">
            <form method="POST" action="{{ route('ingredients.import') }}" enctype="multipart/form-data" novalidate class="p-6">
                @csrf
                <h2 class="text-h3 font-semibold text-ink">
                    Import Master Bahan Baku (CSV)
                </h2>
                <p class="mt-1 text-small text-muted">
                    Unggah berkas CSV untuk memperbarui atau menambahkan daftar bahan baku secara massal. Proses bersifat <em>idempotent</em> (aman diulang tanpa data ganda).
                </p>

                <div class="mt-4">
                    <label for="ingredient_csv_file" class="block text-small font-medium text-ink">Berkas CSV</label>
                    <input id="ingredient_csv_file" type="file" name="csv" accept=".csv,.txt,text/csv" required
                        class="mt-1.5 block w-full rounded-input border border-line bg-white p-2.5 text-small text-ink file:mr-3 file:rounded-full file:border-0 file:bg-primary file:px-4 file:py-1.5 file:text-small file:font-medium file:text-white hover:file:bg-primary-dark">
                    <x-input-error :messages="$errors->get('csv')" class="mt-1.5" />
                    <p class="mt-2 text-xs text-muted">
                        Batas unggahan: format <strong>.csv / .txt</strong>, ukuran maksimal <strong>5 MB</strong>, maksimal <strong>1.000 baris</strong> data per unggahan.
                    </p>
                    <p class="mt-1 text-xs text-muted">
                        Format kolom yang didukung: <code class="rounded bg-primary/5 px-1 py-0.5 text-primary">name, category, unit, minimum_stock, current_stock, price_per_unit</code> (wajib ada <code class="rounded bg-primary/5 px-1 py-0.5 text-primary">name</code> dan <code class="rounded bg-primary/5 px-1 py-0.5 text-primary">unit</code>).
                    </p>
                    <div class="mt-2.5">
                        <a href="{{ route('ingredients.import.template') }}" download data-no-prefetch
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:text-primary-dark hover:underline">
                            <x-icon name="download" class="h-3.5 w-3.5" />
                            <span>Unduh Template CSV (.csv)</span>
                        </a>
                    </div>
                </div>

                <div class="mt-4 flex items-center gap-2">
                    <input type="checkbox" id="queue_import" name="queue" value="1" class="rounded border-line text-primary focus:ring-primary">
                    <label for="queue_import" class="text-small text-ink">
                        Jalankan di latar belakang (Background Queue Worker)
                    </label>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" x-on:click="$dispatch('close')" class="rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-ink hover:bg-slate-50 transition">
                        Batal
                    </button>
                    <x-primary-button type="submit">
                        Mulai Import
                    </x-primary-button>
                </div>
            </form>
        </x-modal>
        @endif

    </div>
</x-app-layout>