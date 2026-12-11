@props(['mitra'])
@php
$items = [
['name' => 'Nasi Lemak', 'note' => 'Nasi gurih dengan telur, sambal, kacang, dan pelengkap khas.', 'price' => 'Satuan?', 'img' => 'images/menu/nasi-lemak.webp', 'r' => 1.0],
['name' => 'Ayam Bakar', 'note' => 'Ayam bakar berbumbu rempah, disajikan dengan lalapan segar.', 'price' => 'Request?', 'img' => 'images/menu/ayam-bakar.webp', 'r' => 0.402],
['name' => 'Sate', 'note' => 'Sate bakar berbumbu dengan lalapan, cocok untuk prasmanan.', 'price' => 'Acara?', 'img' => 'images/menu/sate.webp', 'r' => 0.691],
['name' => 'Tumpeng', 'note' => 'Nasi kuning tumpeng lengkap untuk syukuran dan acara besar.', 'price' => 'Harian?', 'img' => 'images/menu/tumpeng.webp', 'r' => 0.931],
['name' => 'Nasi Goreng', 'note' => 'Nasi goreng spesial dengan bumbu rahasia dan topping pilihan.', 'price' => 'Paket?', 'img' => 'images/menu/nasi-goreng.webp', 'r' => 0.8],
];
// Foto latar menu: ubah nama file di sini, atau lewat 'menu_foto' di data $mitra (path dihitung dari folder public).
$bg = $mitra['menu_foto'] ?? 'images/hero-kitchen.avif';
$bgUrl = file_exists(public_path($bg)) ? asset($bg) : null;
$cfg = ['wa' => $mitra['wa'], 'items' => array_map(fn ($i) => array_intersect_key($i, array_flip(['name', 'note', 'price'])), $items)];
@endphp

<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700;1,800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;0,800;1,700;1,800&display=swap"></noscript>

<section id="menu-pilihan" aria-label="Menu pilihan" x-data="mitraHero(@js($cfg))"
    @mouseenter="hold()" @mouseleave="release()" @focusin="hold()" @focusout="release()"
    @keydown.arrow-left="go(a - 1)" @keydown.arrow-right="go(a + 1)"
    class="mh relative flex min-h-[100svh] flex-col items-center overflow-hidden pb-14 pt-16 text-ink sm:pt-20">

    <h2 class="sr-only">Menu pilihan {{ $mitra['nama'] }}</h2>

    {{-- Latar: inti biru diam di tengah, cahaya di pinggir berputar mengelilinginya --}}
    <div class="mh-bg" aria-hidden="true">
        @if ($bgUrl)
        <img src="{{ $bgUrl }}" alt="" class="mh-photo" loading="lazy" decoding="async">
        @endif
        <div class="mh-spin">
            <i class="mh-blob" style="--x:-32vmax;--y:-26vmax;--c:#ffffff"></i>
            <i class="mh-blob" style="--x:34vmax;--y:-18vmax;--c:#8fbcf9"></i>
            <i class="mh-blob" style="--x:-30vmax;--y:30vmax;--c:#9fcaff"></i>
            <i class="mh-blob" style="--x:34vmax;--y:28vmax;--c:#ffffff"></i>
        </div>
        <div class="mh-core"></div>
        <svg class="mh-grain" width="100%" height="100%">
            <filter id="mh-noise">
                <feTurbulence type="fractalNoise" baseFrequency=".8" numOctaves="2" stitchTiles="stitch" />
                <feColorMatrix type="matrix" values=".33 .33 .33 0 0 .33 .33 .33 0 0 .33 .33 .33 0 0 0 0 0 0 1" />
            </filter>
            <rect width="100%" height="100%" filter="url(#mh-noise)" />
        </svg>
    </div>
    {{-- Sambungan dari hero: warna dasar menutupi bagian atas supaya tidak ada tepi --}}
    <div class="pointer-events-none absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-[#cfe2fc] to-transparent" aria-hidden="true"></div>
    {{-- Fade ke putih: menu menyatu dengan section di bawahnya --}}
    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-56 bg-gradient-to-b from-transparent to-white" aria-hidden="true"></div>

    {{-- Judul & catatan menu aktif di bagian atas --}}
    <div class="relative z-30 w-full max-w-3xl px-4 text-center" aria-live="polite">
        <div class="grid w-full">
            @foreach ($items as $i => $it)
            <div class="col-start-1 row-start-1 transition duration-500"
                :class="a === {{ $i }} ? 'translate-y-0 opacity-100' : 'pointer-events-none translate-y-3 opacity-0'"
                :aria-hidden="a !== {{ $i }}">
                <div
                    style="font-family: 'Playfair Display', Georgia, serif;"
                    class="text-[clamp(2.5rem,7vw,5.25rem)] font-extrabold italic leading-[1.02] tracking-normal">
                    {{ $it['name'] }}
                </div>
                <p class="mx-auto mt-3 max-w-md text-body font-medium text-slate-800">{{ $it['note'] }}</p>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Panggung carousel: posisi tiap kartu dihitung dari menu aktif --}}
    <div class="relative isolate w-full flex-1 touch-pan-y" x-cloak style="--u:clamp(12rem,min(36vw,34svh),20rem);min-height:calc(var(--u)*2.3)"
        @pointerdown="sx = $event.clientX" @pointerup="const d = $event.clientX - sx; Math.abs(d) > 50 && go(a + (d < 0 ? 1 : -1))">

        @foreach ($items as $i => $it)
        @php
        $topEdge = 0.625 - 0.75 * $it['r']; // tepi atas piring saat di tengah (satuan --u)
        $botEdge = 0.625 + 0.75 * $it['r']; // tepi bawah piring
        @endphp
        <button type="button" @click="go({{ $i }})" :aria-pressed="a === {{ $i }}" aria-label="Tampilkan {{ $it['name'] }}"
            class="mh-card absolute left-1/2 top-[56%] rounded-[2rem] shadow-popover focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary"
            style="width:var(--u);height:calc(var(--u)*1.25)"
            :class="a === {{ $i }} && 'mh-bare z-10'" :style="pos({{ $i }})">

            {{-- Bayangan lantai: mengecil saat piring naik --}}
            <span class="mh-floor pointer-events-none absolute left-1/2 transition-opacity duration-700" aria-hidden="true"
                style="top:calc(var(--u)*{{ round($botEdge + 0.02, 3) }})" :class="a === {{ $i }} ? 'opacity-100' : 'opacity-0'"></span>

            {{-- Uap panas: hanya di menu yang sedang di tengah --}}
            <svg class="mh-steam pointer-events-none absolute left-1/2 transition-opacity duration-700" viewBox="0 0 120 100" fill="none" aria-hidden="true"
                style="top:calc(var(--u)*{{ round($topEdge + 0.1, 3) }});width:calc(var(--u)*.5);height:calc(var(--u)*.4);transform:translate(-50%,-100%)"
                :class="a === {{ $i }} ? 'opacity-100' : 'opacity-0'">
                <path d="M30 100q-12-16 0-32t0-32t0-32" />
                <path d="M60 100q-12-16 0-32t0-32t0-32" />
                <path d="M90 100q-12-16 0-32t0-32t0-32" />
            </svg>

            <span class="relative block h-full w-full p-4 transition-all duration-700" :class="a === {{ $i }} && 'scale-[1.5] !p-0'">
                <img src="{{ asset($it['img']) }}" alt="" width="720" height="{{ round(720 * $it['r']) }}"
                    class="mh-pic h-full w-full object-contain" :class="a === {{ $i }} && 'mh-bob mh-pic-on'" loading="lazy" decoding="async">
            </span>

            <span class="absolute inset-x-3 bottom-3 rounded-full bg-ink/70 py-1.5 text-center text-[1.2rem] font-semibold text-white backdrop-blur transition-opacity duration-500"
                :class="a === {{ $i }} ? 'opacity-0' : 'opacity-100'">{{ $it['name'] }}</span>
        </button>
        @endforeach
    </div>

    <div class="relative z-20 flex w-full max-w-3xl flex-col items-center px-4 text-center" x-cloak>
        <div class="mb-4 flex items-center gap-3 rounded-[40px] border border-line bg-white py-2 pl-5 pr-2 text-ink shadow-card">
            <span class="tabular text-small font-semibold">Menjawab Segala Kebutuhanmu</span>
            <span
                class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[40px] bg-primary px-4 text-small font-semibold text-white"
                x-text="items[a].price">
                {{ $items[0]['price'] }}
            </span>
        </div>

        <div class="mt-2 flex items-center gap-1.5">
            <div class="flex gap-0.5">
                @foreach ($items as $i => $it)
                <button type="button" @click="go({{ $i }})" aria-label="Menu {{ $it['name'] }}" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-full">
                    <span class="block h-2 rounded-full bg-primary transition-all duration-300" :class="a === {{ $i }} ? 'w-8' : 'w-2 opacity-60'"></span>
                </button>
                @endforeach
            </div>
            <button type="button" @click="toggle()" :aria-label="paused ? 'Putar otomatis' : 'Jeda putar otomatis'"
                class="flex h-11 w-11 items-center justify-center rounded-full border border-primary/40 bg-white/80 text-primary transition hover:bg-white">
                <svg x-show="!paused" class="h-3 w-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                    <rect x="1.5" y="1" width="3" height="10" rx="1" />
                    <rect x="7.5" y="1" width="3" height="10" rx="1" />
                </svg>
                <svg x-show="paused" x-cloak class="h-3 w-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                    <path d="M2.5 1.2 10.5 6l-8 4.8z" />
                </svg>
            </button>
        </div>
    </div>
</section>

<style>
    .mh { background: #cfe2fc; }
    .mh-bg { position: absolute; inset: 0; overflow: hidden; pointer-events: none; }
    /* Foto latar: dibuat abu-abu lalu di-multiply ke biru muda, jadi foto tampak kebiruan */
    .mh-photo { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; opacity: .4; filter: grayscale(1) contrast(1.1); mix-blend-mode: multiply; }
    .mh-spin { position: absolute; left: 50%; top: 50%; width: 0; height: 0; will-change: transform; animation: mh-spin 50s linear infinite; }
    .mh-blob {
        backface-visibility: hidden;
        position: absolute; width: 72vmax; height: 72vmax; margin: -36vmax 0 0 -36vmax; border-radius: 50%;
        transform: translate(var(--x), var(--y));
        background: radial-gradient(circle closest-side, var(--c) 0%, transparent 100%);
    }
    .mh-core {
        position: absolute; left: 50%; top: 50%; width: 80vmax; height: 66vmax; margin: -33vmax 0 0 -40vmax; border-radius: 50%;
        background: radial-gradient(closest-side, #1573e6 0%, rgba(54, 134, 242, .8) 34%, rgba(130, 186, 251, .45) 64%, transparent 100%);
        animation: mh-pulse 9s ease-in-out infinite;
    }
    .mh-grain { position: absolute; inset: 0; opacity: .5; mix-blend-mode: soft-light; }
    @keyframes mh-spin { to { transform: rotate(360deg); } }
    @keyframes mh-pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.07); } }

    .mh-card { background: #fff; transform-origin: center; will-change: transform; transition: transform .9s cubic-bezier(.2, .8, .2, 1), opacity .9s, background-color .5s, box-shadow .5s; }
    .mh-card.mh-bare { background: transparent; box-shadow: none; }
    .mh-pic { filter: drop-shadow(0 6px 8px rgba(0, 0, 0, .25)); transition: filter .7s; }
    .mh-pic-on { filter: drop-shadow(0 22px 22px rgba(0, 0, 0, .45)); }
    .mh-bob { animation: mh-bob 5s ease-in-out infinite; }
    @keyframes mh-bob { 0%, 100% { transform: translateY(0) rotate(-1deg); } 50% { transform: translateY(-12px) rotate(1deg); } }

    /* Bayangan di lantai, ritmenya sama dengan bob: piring naik, bayangan mengecil */
    .mh-floor { width: calc(var(--u) * 1.3); height: calc(var(--u) * .16); translate: -50% 0; border-radius: 50%; background: radial-gradient(ellipse at center, rgba(0, 0, 0, .55), transparent 70%); filter: blur(6px); animation: mh-floor 5s ease-in-out infinite; }
    @keyframes mh-floor { 0%, 100% { scale: 1; } 50% { scale: .82; } }

    .mh-steam path { stroke: #fff; stroke-width: 5; stroke-linecap: round; opacity: 0; filter: blur(1.2px) drop-shadow(0 0 6px rgba(29, 78, 216, .35)); animation: mh-steam 3.2s ease-in-out infinite; }
    .mh-steam path:nth-child(2) { animation-delay: .8s; }
    .mh-steam path:nth-child(3) { animation-delay: 1.6s; }
    @keyframes mh-steam { 0% { opacity: 0; transform: translateY(10px); } 40% { opacity: .5; } 100% { opacity: 0; transform: translateY(-14px); } }

    @media (prefers-reduced-motion: reduce) {
        .mh-bob, .mh-floor, .mh-steam path, .mh-spin, .mh-core { animation: none; }
        .mh-card, .mh-pic { transition: none; }
    }
</style>
<script>
    window.mitraHero = ({ items, wa }) => ({
        items, wa, a: 0, t: null, paused: false, hovering: false, sx: 0,
        init() {
            this.paused = matchMedia('(prefers-reduced-motion: reduce)').matches;
            this.tick();
        },
        tick() {
            clearInterval(this.t);
            if (!this.paused && !this.hovering) this.t = setInterval(() => { this.a = (this.a + 1) % this.items.length; }, 4500);
        },
        hold() { this.hovering = true; this.tick(); },
        release() { this.hovering = false; this.tick(); },
        toggle() { this.paused = !this.paused; this.tick(); },
        go(i) { this.a = (i + this.items.length) % this.items.length; this.tick(); },
        pos(i) {
            const n = this.items.length, h = Math.floor(n / 2);
            // d = jarak dari menu aktif: ..., -2, -1, 0, 1, 2, ...
            const d = ((i - this.a + n + h) % n) - h, k = Math.abs(d), sg = d < 0 ? -1 : 1;
            // per jarak: [geser (x --u), rotasi, skala, opasitas, z-index]
            const m = [[0, 0, 1, 1, 4], [1.05, 9, .6, .95, 3], [1.9, 16, .42, .6, 2]][Math.min(k, 2)];
            const hide = k > 2;
            return {
                transform: `translate(-50%,-50%) translateX(calc(var(--u)*${hide ? sg * 2.6 : sg * m[0]})) rotate(${sg * m[1]}deg) scale(${hide ? .3 : m[2]})`,
                opacity: hide ? 0 : m[3],
                zIndex: m[4]
            };
        },
    });
</script>