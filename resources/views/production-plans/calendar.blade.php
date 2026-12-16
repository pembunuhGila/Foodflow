<x-app-layout>
    @php
        $canManage = in_array(Auth::user()->role?->value, ['admin', 'produksi'], true);
        $isProduksi = Auth::user()->isProduksi();
        $monthName = $currentDate->copy()->locale('id')->translatedFormat('F Y');
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $pillTone = [
            'scheduled'   => ['bg-blue-50 text-blue-800 border-blue-200', 'bg-blue-500', 'Dijadwalkan'],
            'in_progress' => ['bg-amber-50 text-amber-900 border-amber-200', 'bg-amber-500', 'Sedang Dimasak'],
            'completed'   => ['bg-emerald-50 text-emerald-800 border-emerald-200', 'bg-emerald-500', 'Selesai'],
            'draft'       => ['bg-slate-100 text-slate-700 border-slate-200', 'bg-slate-400', 'Draft'],
            'cancelled'   => ['bg-rose-50 text-rose-700 border-rose-200', 'bg-rose-500', 'Dibatalkan'],
        ];
        $defaultWeekIndex = collect($calendarDays)->firstWhere('date_string', $defaultSelectedDate)['week_index'] ?? 0;
        $unplannedMonthOrders = ($monthOrders ?? collect())->filter(fn ($o) => ! ($orderMeta[$o->id]['has_plan'] ?? false));
    @endphp

    <x-page-header eyebrow="Operasional Dapur" :title="__('Kalender Jadwal Masak Dapur')"
        subtitle="Klik tanggal pada kalender untuk melihat detail jadwal masak, kebutuhan bahan, dan aksi cepat.">
        <x-slot name="actions">
            <div class="flex items-center gap-2">
                <a href="{{ route('production-plans.index') }}"
                   class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-primary">
                    <x-icon name="table" class="h-4 w-4 text-muted" />
                    <span>Tampilan Tabel</span>
                </a>
                @if ($canManage)
                <x-button :href="route('production-plans.create')" id="btn-create-production-plan">
                    <x-icon name="plus" class="h-4 w-4" />
                    <span>Buat Rencana</span>
                </x-button>
                @endif
            </div>
        </x-slot>
    </x-page-header>

    <div class="space-y-4"
         x-data="{
            selectedDate: @js($defaultSelectedDate),
            viewMode: 'month',
            activeWeek: {{ (int) $defaultWeekIndex }},
            statusFilter: 'all',
            details: @js($calendarDayDetails),
            get currentDay() {
                return this.details[this.selectedDate] || { date_label: this.selectedDate, total_portions: 0, items: [] };
            },
            get filteredItems() {
                const items = this.currentDay.items || [];
                if (this.statusFilter === 'all') return items;
                return items.filter(i => i.status === this.statusFilter);
            },
            selectDay(dateStr, weekIdx) {
                this.selectedDate = dateStr;
                this.activeWeek = weekIdx;
            },
            matchesStatus(status) {
                return this.statusFilter === 'all' || this.statusFilter === status;
            }
         }">

        <x-flash-alert />

        {{-- Toolbar Kalender Ringan ala Google/Notion Calendar --}}
        <div class="flex flex-col gap-3 rounded-card border border-line bg-white p-3.5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('production-plans.calendar', ['month' => now()->month, 'year' => now()->year]) }}"
                   class="rounded-lg border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink hover:bg-slate-50">
                    Hari Ini
                </a>

                <div class="inline-flex items-center rounded-lg border border-line bg-white">
                    <a href="{{ route('production-plans.calendar', ['month' => $prevMonth, 'year' => $prevYear]) }}"
                       class="inline-flex h-8 w-8 items-center justify-center text-slate-600 hover:bg-slate-50 hover:text-primary"
                       aria-label="Bulan sebelumnya">
                        <x-icon name="chevron-left" class="h-4 w-4" />
                    </a>
                    <a href="{{ route('production-plans.calendar', ['month' => $nextMonth, 'year' => $nextYear]) }}"
                       class="inline-flex h-8 w-8 items-center justify-center border-l border-line text-slate-600 hover:bg-slate-50 hover:text-primary"
                       aria-label="Bulan berikutnya">
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </a>
                </div>

                <form method="GET" action="{{ route('production-plans.calendar') }}" class="inline-flex items-center gap-1.5">
                    <select name="month" onchange="this.form.submit()" aria-label="Pilih bulan"
                            class="h-8 rounded-lg border border-line bg-white px-2.5 text-xs font-semibold text-ink focus:border-primary focus:outline-none">
                        @foreach ($monthNames as $mNum => $mLabel)
                            <option value="{{ $mNum }}" @selected($selectedMonth === $mNum)>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                    <select name="year" onchange="this.form.submit()" aria-label="Pilih tahun"
                            class="h-8 rounded-lg border border-line bg-white px-2.5 text-xs font-semibold text-ink focus:border-primary focus:outline-none">
                        @for ($y = now()->year - 1; $y <= now()->year + 2; $y++)
                            <option value="{{ $y }}" @selected($selectedYear === $y)>{{ $y }}</option>
                        @endfor
                    </select>
                </form>

                <span class="hidden text-xs text-muted sm:inline">
                    &middot; <strong class="text-ink">{{ $totalPlans }}</strong> batch
                    &middot; <strong class="text-primary">{{ number_format($totalPortions, 0, ',', '.') }}</strong> porsi
                    &middot; <strong class="{{ ($unplannedOrdersCount ?? 0) > 0 ? 'text-amber-700' : 'text-emerald-700' }}">{{ $unplannedOrdersCount ?? 0 }}</strong> belum direncanakan
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Filter Status Cepat --}}
                <div class="inline-flex flex-wrap items-center gap-1 rounded-lg bg-slate-100 p-0.5 text-[11px] font-semibold">
                    @foreach ([
                        'all' => 'Semua',
                        'unplanned' => 'Baru',
                        'scheduled' => 'Dijadwalkan',
                        'in_progress' => 'Dimasak',
                        'completed' => 'Selesai',
                    ] as $fKey => $fLabel)
                    <button type="button" @click="statusFilter = '{{ $fKey }}'"
                            :class="statusFilter === '{{ $fKey }}' ? 'bg-white text-primary shadow-2xs' : 'text-slate-600 hover:text-ink'"
                            class="rounded-md px-2.5 py-1 transition">
                        {{ $fLabel }}
                    </button>
                    @endforeach
                </div>

                {{-- Switcher Bulan / Minggu --}}
                <div class="inline-flex items-center rounded-lg border border-line bg-slate-50 p-0.5 text-[11px] font-semibold">
                    <button type="button" @click="viewMode = 'month'"
                            :class="viewMode === 'month' ? 'bg-primary text-white' : 'text-slate-600 hover:text-ink'"
                            class="rounded-md px-2.5 py-1">Bulan</button>
                    <button type="button" @click="viewMode = 'week'"
                            :class="viewMode === 'week' ? 'bg-primary text-white' : 'text-slate-600 hover:text-ink'"
                            class="rounded-md px-2.5 py-1">Minggu</button>
                </div>
            </div>
        </div>

        {{-- Layout 2 Kolom: Grid Kalender Utama (Kiri) + Panel Detail Harian (Kanan) --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_21rem]">

            {{-- KIRI: Grid Kalender --}}
            <div class="overflow-hidden rounded-card border border-line bg-white">
                <div class="overflow-x-auto">
                    <div class="min-w-[680px]">
                        <div class="grid grid-cols-7 border-b border-line bg-slate-50 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <div class="py-2.5">Sen</div>
                            <div class="py-2.5">Sel</div>
                            <div class="py-2.5">Rab</div>
                            <div class="py-2.5">Kam</div>
                            <div class="py-2.5">Jum</div>
                            <div class="py-2.5 text-blue-700">Sab</div>
                            <div class="py-2.5 text-rose-600">Min</div>
                        </div>

                        <div class="grid grid-cols-7 divide-x divide-y divide-slate-200 border-b border-slate-200">
                            @foreach ($calendarDays as $day)
                                @php
                                    $isCurrentMonth = $day['is_current_month'];
                                    $isToday = $day['is_today'];
                                    $dateStr = $day['date_string'];
                                    $weekIdx = (int) $day['week_index'];
                                    $uOrders = $day['unplanned_orders'] ?? collect();
                                    $dPlans = $day['plans'] ?? collect();
                                    $totalItems = $uOrders->count() + $dPlans->count();
                                    $shown = 0;
                                @endphp
                                <div x-show="viewMode === 'month' || activeWeek === {{ $weekIdx }}"
                                     @click="selectDay('{{ $dateStr }}', {{ $weekIdx }})"
                                     :class="selectedDate === '{{ $dateStr }}' ? 'ring-2 ring-inset ring-primary bg-primary/[0.03]' : '{{ $isCurrentMonth ? 'bg-white' : 'bg-slate-50/70' }}'"
                                     class="cursor-pointer p-2 transition-colors hover:bg-slate-50"
                                     :style="viewMode === 'week' ? 'min-height: 220px' : 'min-height: 112px'">

                                    {{-- Header Nomor Tanggal & Total Porsi Harian --}}
                                    <div class="mb-1.5 flex items-center justify-between gap-1">
                                        @if ($isToday)
                                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-primary text-xs font-bold text-white">
                                                {{ $day['day_number'] }}
                                            </span>
                                        @else
                                            <span class="text-xs font-semibold {{ $isCurrentMonth ? 'text-slate-800' : 'text-slate-400' }}">
                                                {{ $day['day_number'] }}
                                                @if ($loop->first || $day['day_number'] === 1)
                                                    <span class="text-[10px] font-normal text-muted">{{ $day['date']->locale('id')->translatedFormat('M') }}</span>
                                                @endif
                                            </span>
                                        @endif

                                        @if (($day['total_portions'] ?? 0) > 0)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600">
                                                {{ number_format($day['total_portions'], 0, ',', '.') }}p
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Event Pills Ringkas (maks 3 pill agar sel seragam & ringan) --}}
                                    <div class="space-y-1">
                                        @foreach ($uOrders as $uOrder)
                                            @if ($shown < 3)
                                                @php $uMeta = $orderMeta[$uOrder->id] ?? []; $shown++; @endphp
                                                <div x-show="matchesStatus('unplanned')"
                                                     class="flex items-center gap-1.5 truncate rounded border border-dashed border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[11px] font-medium text-amber-900"
                                                     title="{{ $uOrder->order_number }} — {{ $uOrder->customer?->name ?? 'Pelanggan' }}">
                                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                                                    <span class="truncate">{{ $uOrder->customer?->name ?? $uOrder->order_number }}</span>
                                                </div>
                                            @endif
                                        @endforeach

                                        @foreach ($dPlans as $plan)
                                            @if ($shown < 3)
                                                @php
                                                    $st = $pillTone[$plan->status->value] ?? ['bg-slate-100 text-slate-700 border-slate-200', 'bg-slate-400', $plan->status->label()];
                                                    $cust = $plan->cateringOrder?->customer?->name ?? $plan->plan_number;
                                                    $shown++;
                                                @endphp
                                                <div x-show="matchesStatus('{{ $plan->status->value }}')"
                                                     class="flex items-center gap-1.5 truncate rounded border px-1.5 py-0.5 text-[11px] font-medium {{ $st[0] }}"
                                                     title="{{ $plan->plan_number }} — {{ $cust }} ({{ $st[2] }})">
                                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $st[1] }}"></span>
                                                    <span class="truncate">{{ $cust }}</span>
                                                </div>
                                            @endif
                                        @endforeach

                                        @if ($totalItems > 3)
                                            <div class="px-1 text-[10px] font-semibold text-primary">
                                                +{{ $totalItems - 3 }} lainnya
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            {{-- KANAN: Panel Detail Hari Terpilih + Antrean Belum Direncanakan --}}
            <div class="space-y-4">
                {{-- Panel Detail Tanggal --}}
                <div class="rounded-card border border-line bg-white p-4">
                    <div class="flex items-start justify-between gap-2 border-b border-line pb-3">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-muted">Jadwal Harian</div>
                            <h2 class="mt-0.5 font-display text-base font-bold capitalize text-ink" x-text="currentDay.date_label"></h2>
                        </div>
                        <span class="rounded-full bg-primary/10 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-primary"
                              x-text="(currentDay.total_portions || 0).toLocaleString('id-ID') + ' porsi'"></span>
                    </div>

                    <div class="mt-3 space-y-2.5">
                        <template x-if="filteredItems.length === 0">
                            <div class="rounded-lg border border-dashed border-line px-4 py-6 text-center text-xs text-muted">
                                Tidak ada jadwal masak atau pesanan pada tanggal ini.
                            </div>
                        </template>

                        <template x-for="(ev, idx) in filteredItems" :key="idx">
                            <div class="rounded-lg border border-line bg-slate-50/60 p-3 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="font-bold text-ink truncate" x-text="ev.customer"></div>
                                        <div class="font-mono text-[11px] text-muted" x-text="ev.code + (ev.order_code ? ' · ' + ev.order_code : '')"></div>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                          :class="{
                                            'bg-amber-100 text-amber-900': ev.status === 'unplanned' || ev.status === 'in_progress',
                                            'bg-blue-100 text-blue-800': ev.status === 'scheduled',
                                            'bg-emerald-100 text-emerald-800': ev.status === 'completed',
                                            'bg-slate-200 text-slate-700': ev.status === 'draft' || ev.status === 'cancelled'
                                          }"
                                          x-text="ev.status_label"></span>
                                </div>

                                <div class="mt-2 text-[11px] text-slate-700">
                                    <span class="font-semibold text-ink" x-text="ev.portions.toLocaleString('id-ID') + ' porsi'"></span>
                                    &middot; <span x-text="ev.menu"></span>
                                </div>

                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                                    <span class="rounded bg-white px-1.5 py-0.5 text-slate-600 border border-line" x-text="'MR: ' + ev.mr_label"></span>
                                    <template x-if="ev.has_shortage">
                                        <span class="rounded bg-rose-50 px-1.5 py-0.5 font-semibold text-rose-700 border border-rose-200"
                                              x-text="'Stok Kurang (' + ev.shortage_count + ' bahan)'"></span>
                                    </template>
                                </div>

                                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                    @if ($canManage)
                                    <template x-if="ev.type === 'unplanned'">
                                        <a :href="ev.url" class="inline-flex items-center rounded-md bg-primary px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-primary-dark">
                                            + Buat Rencana
                                        </a>
                                    </template>
                                    @endif
                                    <template x-if="ev.type === 'plan'">
                                        <a :href="ev.url" class="inline-flex items-center rounded-md border border-line bg-white px-2.5 py-1 text-[11px] font-semibold text-primary hover:bg-primary/5">
                                            Lihat Rencana &rarr;
                                        </a>
                                    </template>
                                    @if ($isProduksi)
                                    <template x-if="ev.start_cooking_url">
                                        <form method="POST" :action="ev.start_cooking_url" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700">
                                                Mulai Masak
                                            </button>
                                        </form>
                                    </template>
                                    @endif
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Antrean Kompak: Pesanan Terkonfirmasi Belum Direncanakan --}}
                @if ($unplannedMonthOrders->isNotEmpty())
                <div class="rounded-card border border-amber-200 bg-amber-50/50 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-amber-900">Belum Direncanakan ({{ $unplannedMonthOrders->count() }})</h3>
                        <span class="text-[11px] text-amber-800">{{ $monthName }}</span>
                    </div>
                    <div class="mt-2.5 space-y-2">
                        @foreach ($unplannedMonthOrders as $ord)
                            @php $meta = $orderMeta[$ord->id] ?? []; @endphp
                            <div class="flex items-center justify-between gap-2 rounded-lg border border-amber-200/80 bg-white p-2.5 text-xs">
                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-ink">{{ $ord->order_number }} — {{ $ord->customer?->name ?? 'Pelanggan' }}</div>
                                    <div class="text-[11px] text-muted">
                                        {{ $ord->delivery_date?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                                        &middot; {{ number_format($meta['total_portions'] ?? 0, 0, ',', '.') }} porsi
                                        @if ($meta['has_shortage'] ?? false)
                                            &middot; <span class="font-semibold text-rose-700">Stok Kurang ({{ $meta['shortage_count'] }} bahan)</span>
                                        @endif
                                    </div>
                                </div>
                                @if ($canManage)
                                <a href="{{ route('production-plans.create', ['catering_order_id' => $ord->id]) }}"
                                   class="shrink-0 rounded-md bg-primary px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-primary-dark">
                                    Buat Rencana
                                </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
