@props(['mitra'])
@php
$stages = [
    ['Pengadaan', 'Bahan masuk dari supplier', 'truck', ['Purchase Order ke supplier', 'Terima dan cek kesegaran bahan', 'Stok gudang bertambah otomatis'], 'saldo stok'],
    ['Perencanaan Produksi', 'Pesanan jadi rencana masak', 'book', ['Pesanan katering masuk', 'Kalkulator resep hitung kebutuhan bahan', 'Jadwal masak untuk tim dapur'], 'kebutuhan bahan'],
    ['Produksi', 'Dapur memasak sesuai rencana', 'clock', ['Gudang keluarkan bahan sesuai resep', 'Chef catat porsi matang dan suhu', 'Pemakaian bahan tercatat per batch'], 'porsi matang'],
];
$feed = ['Bahan dari supplier diterima gudang', 'Kebutuhan bahan batch siang dihitung', 'Batch 2 selesai, 847 porsi tercatat'];
@endphp

<section id="alur" class="scroll-mt-24 border-y border-line bg-canvas py-20">
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <div class="reveal mb-12 text-center">
            <div class="mb-4 inline-flex items-center rounded-full border border-info-border bg-info-bg px-4 py-1.5 text-label uppercase text-info-text">Cara Kerja Dapur Kami</div>
            <h2 class="mb-3 font-display text-3xl font-bold text-ink sm:text-4xl">Dari bahan masuk sampai makanan terkirim,<br class="hidden sm:block"> semuanya terhubung</h2>
            <p class="mx-auto max-w-xl text-body text-muted">
                {{ $mitra['nama'] }} memakai <strong class="font-semibold text-ink">FoodFlow ERP</strong>. Data pengadaan menjadi dasar rencana masak, dan hasil produksi langsung tampil di dashboard.
            </p>
        </div>

        <div class="fl" id="flow">
            <div class="grid gap-0 lg:grid-cols-[1fr_3rem_1fr_3rem_1fr]">
                @foreach ($stages as $i => [$title, $sub, $icon, $steps, $send])
                <div class="fl-lit flex flex-col rounded-card border border-line bg-white p-5 shadow-card" style="--d:{{ $i * 1.5 }}s">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-input bg-primary text-white"><x-icon :name="$icon" class="h-5 w-5" /></span>
                        <div>
                            <div class="text-small text-muted">Tahap {{ $i + 1 }}</div>
                            <h3 class="font-display text-h3 text-ink">{{ $title }}</h3>
                        </div>
                    </div>
                    <p class="mb-3 text-small font-medium text-ink">{{ $sub }}</p>
                    <ul class="mb-4 flex-1 space-y-2">
                        @foreach ($steps as $s)
                        <li class="flex items-start gap-2 text-small text-muted"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary" /><span>{{ $s }}</span></li>
                        @endforeach
                    </ul>
                    <div class="border-t border-line pt-3 text-small text-muted">Dikirim ke dashboard: <span class="font-semibold text-primary">{{ $send }}</span></div>
                </div>
                @if (!$loop->last)
                <div class="relative mx-auto h-8 w-px bg-sky-200 lg:h-px lg:w-full lg:self-center" aria-hidden="true">
                    <span class="fl-hop absolute top-1/2 hidden h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-primary lg:block" style="--d:{{ .9 + $i * 1.5 }}s"></span>
                </div>
                @endif
                @endforeach
            </div>

            {{-- Tiga jalur menyatu ke dashboard (desktop) --}}
            <svg viewBox="0 0 976 110" class="hidden h-auto w-full lg:block" fill="none" aria-hidden="true">
                @foreach (['M147 0C147 80 488 30 488 110', 'M488 0V110', 'M829 0C829 80 488 30 488 110'] as $k => $d)
                <path id="fl-p{{ $k }}" d="{{ $d }}" stroke="#bae6fd" stroke-width="2" stroke-dasharray="4 6" />
                <circle r="6" fill="#2563eb" opacity="0">
                    <animateMotion dur="9s" repeatCount="indefinite" calcMode="linear" keyPoints="0;0;1;1" keyTimes="0;.4;.6;1"><mpath href="#fl-p{{ $k }}" /></animateMotion>
                    <animate attributeName="opacity" dur="9s" repeatCount="indefinite" values="0;0;1;1;0;0" keyTimes="0;.4;.42;.58;.6;1" />
                </circle>
                @endforeach
            </svg>
            <div class="mx-auto h-8 w-px bg-sky-200 lg:hidden" aria-hidden="true"></div>

            <div class="fl-lit mx-auto max-w-2xl overflow-hidden rounded-card border border-primary-container/40 bg-white shadow-popover" style="--d:5s">
                <div class="flex items-center justify-between bg-gradient-to-r from-sidebar-start to-sidebar-end px-5 py-3">
                    <span class="font-display text-h3 text-white">Monitoring Dashboard</span>
                    <span class="flex items-center gap-1.5 text-small text-sky-200"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Live</span>
                </div>
                <div class="grid grid-cols-3 gap-3 border-b border-line p-4">
                    @foreach ([['Stok kritis', '3'], ['PO berjalan', '2'], ['Pesanan hari ini', '1.250']] as [$l, $v])
                    <div class="rounded-input bg-canvas p-3"><div class="text-small text-muted">{{ $l }}</div><div class="tabular font-display text-h2 text-ink">{{ $v }}</div></div>
                    @endforeach
                </div>
                <div class="border-b border-line p-4">
                    <div class="mb-2 flex justify-between text-small text-muted"><span>Realisasi produksi</span><span class="tabular font-semibold text-primary">847 / 1.250 porsi</span></div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-sky-100"><div class="fl-fill h-full w-full rounded-full bg-primary"></div></div>
                </div>
                <ul class="space-y-2 p-4">
                    @foreach ($feed as $k => $line)
                    <li class="fl-pop flex items-center gap-2 text-small text-muted" style="--d:{{ 5.4 + $k * .5 }}s"><x-icon name="check" class="h-3.5 w-3.5 shrink-0 text-primary" />{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

<style>
    .fl:not(.on) * { animation-play-state: paused !important; }
    .fl-lit { animation: fl-lit 9s ease-in-out infinite both; animation-delay: var(--d, 0s); }
    @keyframes fl-lit { 0% { opacity: .4; transform: scale(.98); } 8%, 78% { opacity: 1; transform: none; } 90%, 100% { opacity: .4; transform: scale(.98); } }
    .fl-hop { animation: fl-hop 9s linear infinite both; animation-delay: var(--d, 0s); }
    @keyframes fl-hop { 0% { left: 0; opacity: 0; } 2% { opacity: 1; } 12% { left: 100%; opacity: 1; } 14%, 100% { left: 100%; opacity: 0; } }
    .fl-fill { transform-origin: left; animation: fl-fill 9s ease-out infinite both; animation-delay: 5s; }
    @keyframes fl-fill { 0% { transform: scaleX(0); } 40%, 85% { transform: scaleX(.68); } 100% { transform: scaleX(0); } }
    .fl-pop { animation: fl-pop 9s ease-out infinite both; animation-delay: var(--d, 0s); }
    @keyframes fl-pop { 0% { opacity: 0; transform: translateX(-8px); } 6%, 80% { opacity: 1; transform: none; } 92%, 100% { opacity: 0; } }
    @media (prefers-reduced-motion: reduce) {
        .fl-lit, .fl-pop { animation: none; opacity: 1; transform: none; }
        .fl-fill { animation: none; transform: scaleX(.68); }
        .fl-hop, .fl svg circle { display: none; }
    }
</style>
<script>
    (function () {
        const f = document.getElementById('flow'); if (!f) return;
        const s = f.querySelector('svg');
        try { s && s.pauseAnimations(); } catch (e) {}
        const run = () => { f.classList.add('on'); try { if (s) { s.setCurrentTime(0); s.unpauseAnimations(); } } catch (e) {} };
        if (!('IntersectionObserver' in window)) return run();
        new IntersectionObserver((e, io) => { if (e[0].isIntersecting) { run(); io.disconnect(); } }, { threshold: .3 }).observe(f);
    })();
</script>