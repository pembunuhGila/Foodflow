@php
// ============ DATA MITRA: edit bagian ini saja ============
$mitra = [
    'nama'   => 'Nama Mitra',
    'kota'   => 'Malang',
    'logo'   => null,                                   // contoh: 'images/logo-mitra.png' (di folder public)
    'wa'     => 'https://wa.me/6281234567890',
    'telp'   => '(0341) 491-234',
    'telp_href' => '+62341491234',
    'email'  => 'kontak@foodflow-catering.id',
    'alamat' => 'Jl. Soekarno-Hatta No. 9, Kota Malang 65141',
    'jam'    => 'Setiap Hari, 04.00 – 16.00 WIB',
    'tagline'=> 'Katering nasi kotak, prasmanan, dan acara instansi dari dapur sentral Malang.',
    // 'tema' => ['spot'=>'#4a6a35','mid'=>'#24351b','deep'=>'#111a0d','paper'=>'#efe9d8','accent'=>'#fcd34d'],
];

$nav = [['#beranda', 'Beranda'], ['#menu', 'Menu & Paket'], ['#alur', 'Cara Kerja'], ['#profil', 'Profil Dapur'], ['#kontak', 'Kontak']];

// Sesuaikan angka dengan data riil mitra sebelum dipublikasikan
$stats = [
    ['package', '1.500+', 'Porsi / Hari', 'Rata-rata produksi harian'],
    ['users', '14+', 'Instansi & Mitra', 'Sekolah, korporat & event'],
    ['check', '99.2%', 'Ketepatan Waktu', 'Pengiriman sebelum acara'],
    ['clock', '04.00–16.00', 'Jam Operasional', 'Setiap hari'],
];
$profile = [
    ['Nama Unit Usaha', 'Dapur Sentral '.$mitra['nama']],
    ['Wilayah Layanan', 'Kota '.$mitra['kota'].' & Wilayah Sekitarnya'],
    ['Kapasitas Dapur', 'Maksimal 2.000 porsi per hari'],
    ['Jadwal Operasional', $mitra['jam']],
    ['Standar Sanitasi', 'Sertifikasi Laik Higiene Sanitasi Jasa Boga'],
    ['Jenis Layanan', 'Nasi Kotak, Prasmanan Event, Katering Instansi'],
];
$groups = [
    ['Karbohidrat Pilihan', 'Nasi Liwet, Nasi Kuning, Kentang', '±250 kkal'],
    ['Protein Unggulan', 'Ayam Bakar, Rendang, Ikan Dori', '±180 kkal'],
    ['Sayuran Segar', 'Capcay, Tumis Buncis, Sayur Asem', '±40 kkal'],
    ['Buah & Pencuci Mulut', 'Semangka, Melon, Puding Buah', '±60 kkal'],
    ['Minuman Pelengkap', 'Infused Water, Jus Buah, Teh Dingin', '±75 kkal'],
];
$packages = [
    ['Paket Reguler', 'Nasi Kotak Harian', 22000, ['Nasi putih pulen (200g)', 'Ayam goreng laos gurih (85g)', 'Tumis buncis wortel bakso', 'Kerupuk udang renyah', 'Air mineral & buah pisang']],
    ['Paket Premium', 'Corporate Buffet / Prasmanan', 45000, ['Nasi liwet / nasi putih wangi', 'Daging sapi rendang empuk (90g)', 'Kakap asam manis krispi', 'Capcay kuah seafood spesial', 'Puding cokelat vla vanila']],
    ['Paket Sehat', 'Healthy Box Gizi Seimbang', 28000, ['Nasi merah organik (180g)', 'Dada ayam panggang rosemary', 'Tahu bacem kukus rendah lemak', 'Salad sayur saus wijen sangrai', 'Jus jeruk murni tanpa gula']],
];
$standar = ['Sertifikat Laik Higiene Sanitasi Jasa Boga', 'Standar Keamanan Pangan Olahan Siap Saji', 'Formula Resep Terstandarisasi Chef', 'Audit Mutasi Stok Realtime & Transparan', 'Perlindungan Privasi Data Pelanggan'];

$btnPrimary = 'inline-flex items-center justify-center gap-2 rounded-full bg-primary px-6 py-3 text-body font-semibold text-white transition hover:bg-primary-container hover:shadow-glow active:scale-[0.98]';
$btnLight = 'inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-body font-semibold text-primary shadow-sm border border-line transition hover:bg-sky-50 active:scale-[0.98]';

$judul = $mitra['nama'].' — Katering Nasi Kotak & Prasmanan '.$mitra['kota'];
$deskripsi = $mitra['nama'].' melayani katering nasi kotak, prasmanan, dan acara instansi di '.$mitra['kota'].'. Pesanan, stok bahan, dan produksi dapur dipantau terpadu dengan FoodFlow ERP agar tepat waktu dan tepat porsi.';
$seoSchema = [
    '@context' => 'https://schema.org',
    '@graph' => [
        ['@type' => 'WebSite', '@id' => url('/').'#website', 'url' => url('/'), 'name' => $mitra['nama'], 'inLanguage' => 'id-ID'],
        [
            '@type' => 'FoodEstablishment', '@id' => url('/').'#organization',
            'name' => $mitra['nama'], 'url' => url('/'), 'telephone' => '+'.ltrim($mitra['telp_href'], '+'), 'email' => $mitra['email'],
            'image' => asset('images/og-foodflow.png'), 'servesCuisine' => 'Indonesian Catering',
            'priceRange' => 'Rp'.number_format(min(array_column($packages, 2)), 0, ',', '.').' - Rp'.number_format(max(array_column($packages, 2)), 0, ',', '.'),
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $mitra['alamat'], 'addressLocality' => $mitra['kota'], 'addressCountry' => 'ID'],
            'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'], 'opens' => '04:00', 'closes' => '16:00']],
            'hasOfferCatalog' => ['@type' => 'OfferCatalog', 'name' => 'Paket Katering '.$mitra['nama'], 'itemListElement' => array_map(fn ($p) => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $p[0].' — '.$p[1]], 'price' => (string) $p[2], 'priceCurrency' => 'IDR'], $packages)],
        ],
    ],
];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul }}</title>

    <x-seo-meta :title="$judul" :description="$deskripsi"
        keywords="katering {{ $mitra['kota'] }}, nasi kotak {{ $mitra['kota'] }}, prasmanan, katering instansi, {{ $mitra['nama'] }}"
        :canonical="url('/')" robots="index, follow" />

    <script type="application/ld+json">{!! json_encode($seoSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
        html { scroll-behavior: smooth; }
        .reveal, .reveal-group > * { opacity: 0; transform: translateY(24px); transition: opacity .55s ease, transform .55s ease; }
        .reveal.visible, .reveal-group.visible > * { opacity: 1; transform: none; }
        .reveal-group.visible > *:nth-child(2) { transition-delay: .08s; }
        .reveal-group.visible > *:nth-child(3) { transition-delay: .16s; }
        .reveal-group.visible > *:nth-child(4) { transition-delay: .24s; }
        .reveal-group.visible > *:nth-child(5) { transition-delay: .32s; }
        @media (prefers-reduced-motion: reduce) { .reveal, .reveal-group > * { opacity: 1; transform: none; transition: none; } }
    </style>
</head>

<body class="bg-white font-sans text-ink antialiased" x-data="{ mobileMenuOpen: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 20">

    {{-- ===== STRIP FOODFLOW (ikut tergulung) ===== --}}
    <div class="bg-ink px-4 py-2 text-center text-small text-white/85 print:hidden">
        Sistem dapur ini dibuat oleh tim <strong class="font-semibold text-white">FoodFlow</strong>, ERP untuk katering dan dapur sentral.
        <a href="#alur" class="ml-1 font-semibold text-sky-300 underline-offset-4 hover:underline">Lihat cara kerjanya</a>
    </div>

    {{-- ===== NAVBAR ===== --}}
    <header>
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-primary focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">Loncat ke konten utama</a>
        <nav aria-label="Navigasi Utama"
            class="fixed left-1/2 top-11 z-50 w-[calc(100%-1.5rem)] max-w-6xl -translate-x-1/2 rounded-full border border-line transition-[top,background-color,box-shadow] duration-300 print:hidden sm:top-12 sm:w-[calc(100%-3rem)]"
            :class="scrolled ? '!top-3 sm:!top-4 bg-white/95 shadow-[0_10px_30px_-10px_rgba(29,78,216,0.25)] backdrop-blur-md' : 'bg-white/85 shadow-sm backdrop-blur-md'">
            <div class="grid h-14 grid-cols-[auto_1fr] items-center gap-3 pl-3 pr-2 sm:h-16 sm:pl-4 sm:pr-3 lg:grid-cols-[1fr_auto_1fr] lg:pl-5">
                <a href="#beranda" class="flex min-h-[44px] items-center gap-2.5 justify-self-start" @click="mobileMenuOpen = false">
                    @if ($mitra['logo'])
                    <img src="{{ asset($mitra['logo']) }}" alt="" class="h-9 w-auto">
                    @endif
                    <span class="font-display text-h3 text-ink">{{ $mitra['nama'] }}</span>
                </a>

                <div class="hidden items-center gap-1 lg:flex">
                    @foreach ($nav as [$href, $label])
                    <a href="{{ $href }}" class="rounded-full px-4 py-2 text-body font-medium text-slate-600 transition hover:bg-primary/10 hover:text-primary">{{ $label }}</a>
                    @endforeach
                </div>

                <div class="hidden justify-self-end lg:block">
                    <a href="{{ $mitra['wa'] }}" class="{{ $btnPrimary }} !px-5 !py-2.5"><x-icon name="arrow" class="h-4 w-4" /> Pesan Katering</a>
                </div>

                <button type="button" class="flex h-11 w-11 items-center justify-center justify-self-end rounded-full text-ink transition hover:bg-primary/10 hover:text-blue-700 lg:hidden"
                    @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Menu" :aria-expanded="mobileMenuOpen">
                    <x-icon name="menu" class="h-6 w-6" x-show="!mobileMenuOpen" />
                    <x-icon name="close" class="h-6 w-6" x-show="mobileMenuOpen" x-cloak />
                </button>
            </div>

            <div x-show="mobileMenuOpen" x-cloak
                x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                @click.outside="mobileMenuOpen = false"
                class="absolute inset-x-0 top-full mt-2 rounded-3xl border border-line bg-white p-3 shadow-popover lg:hidden">
                <div class="flex flex-col gap-1">
                    @foreach ($nav as [$href, $label])
                    <a href="{{ $href }}" @click="mobileMenuOpen = false" class="flex min-h-[44px] items-center rounded-full px-4 py-3 text-body font-medium text-slate-700 transition hover:bg-primary/10 hover:text-blue-700">{{ $label }}</a>
                    @endforeach
                    <a href="{{ $mitra['wa'] }}" class="{{ $btnPrimary }} mt-2">Pesan Katering</a>
                </div>
            </div>
        </nav>
    </header>

    <main id="konten-utama">

        {{-- ===== HERO: carousel menu ===== --}}
        <x-mitra.hero :mitra="$mitra" />

        {{-- ===== MENU & PAKET ===== --}}
        <section id="menu" class="scroll-mt-24 bg-white py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="reveal mb-12 text-center">
                    <div class="mb-4 inline-flex items-center rounded-full border border-info-border bg-info-bg px-4 py-1.5 text-label uppercase text-info-text">Katalog Hidangan &amp; Paket</div>
                    <h2 class="mb-3 font-display text-3xl font-bold text-ink sm:text-4xl">Pilih Paket Katering<br class="hidden sm:block"> Sesuai Kebutuhan Acara</h2>
                    <p class="mx-auto max-w-lg text-body text-muted">Resep, takaran porsi, dan komposisi gizi sudah distandarisasi oleh chef kami, sehingga rasa dan porsi konsisten di setiap pesanan.</p>
                </div>

                <div class="reveal-group mb-12 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($groups as [$label, $example, $kcal])
                    <div class="rounded-card border border-line bg-canvas p-5 text-center transition hover:-translate-y-1 hover:border-primary-container/40">
                        <div class="mb-1 text-body font-semibold text-ink">{{ $label }}</div>
                        <div class="mb-3 text-small leading-relaxed text-muted">{{ $example }}</div>
                        <span class="tabular inline-flex items-center rounded-full border border-success-border bg-success-bg px-2.5 py-0.5 text-small font-semibold text-success-text">{{ $kcal }}</span>
                    </div>
                    @endforeach
                </div>

                <div class="reveal-group grid gap-6 sm:grid-cols-3">
                    @foreach ($packages as [$type, $title, $harga, $items])
                    <div class="flex flex-col overflow-hidden rounded-card border border-line bg-white shadow-card transition hover:-translate-y-1 hover:border-primary-container/40">
                        <div class="border-b border-line bg-primary/5 p-5">
                            <div class="text-label uppercase text-primary">{{ $type }}</div>
                            <h3 class="font-display text-h3 text-ink">{{ $title }}</h3>
                        </div>
                        <div class="flex items-center justify-between border-b border-line px-5 py-3">
                            <span class="text-small font-medium text-muted">Estimasi Harga</span>
                            <span class="tabular rounded-full bg-primary px-3 py-1 text-small font-semibold text-white">Rp {{ number_format($harga, 0, ',', '.') }} / porsi</span>
                        </div>
                        <ul class="flex-1 space-y-2.5 p-5">
                            @foreach ($items as $item)
                            <li class="flex items-center gap-2.5 text-small text-muted"><x-icon name="check" class="h-4 w-4 shrink-0 text-primary" /><span>{{ $item }}</span></li>
                            @endforeach
                        </ul>
                        <div class="border-t border-line p-4">
                            <a href="{{ $mitra['wa'] }}?text={{ rawurlencode('Halo, saya mau pesan '.$type.' ('.$title.')') }}" class="{{ $btnPrimary }} w-full">Pesan Paket Ini</a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== CARA KERJA (alur terintegrasi) ===== --}}
        <x-mitra.alur :mitra="$mitra" />

        {{-- ===== PROFIL DAPUR ===== --}}
        <section id="profil" class="scroll-mt-24 bg-gradient-to-br from-ink via-slate-900 to-blue-950 py-20">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="reveal mb-12 text-center">
                    <div class="mb-4 inline-flex items-center rounded-full border border-white/25 bg-white/10 px-4 py-1.5 text-label uppercase text-white">Kapasitas &amp; Skala Dapur</div>
                    <h2 class="mb-3 font-display text-3xl font-bold text-white sm:text-4xl">Dapur Sentral {{ $mitra['nama'] }}</h2>
                    <p class="mx-auto max-w-xl text-body text-white/85">Kapasitas produksi harian dan data operasional dikelola terpusat melalui sistem FoodFlow ERP.</p>
                </div>

                <div class="reveal-group mb-10 grid grid-cols-2 gap-4 sm:gap-5 lg:grid-cols-4">
                    @foreach ($stats as [$icon, $val, $label, $sub])
                    <div class="rounded-card border border-white/15 bg-white/10 p-5 text-center backdrop-blur-sm">
                        <span class="mx-auto mb-3.5 flex h-12 w-12 items-center justify-center rounded-input bg-white/10 text-sky-300"><x-icon :name="$icon" class="h-6 w-6" /></span>
                        <div class="tabular mb-1 font-display text-2xl font-bold text-white sm:text-3xl">{{ $val }}</div>
                        <div class="mb-0.5 text-body font-semibold text-white">{{ $label }}</div>
                        <div class="text-small text-white/85">{{ $sub }}</div>
                    </div>
                    @endforeach
                </div>

                <div class="reveal-group grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($profile as [$label, $val])
                    <div class="rounded-input border border-white/15 bg-white/10 p-4">
                        <div class="mb-0.5 text-label uppercase text-blue-200">{{ $label }}</div>
                        <div class="text-body font-medium text-white">{{ $val }}</div>
                    </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ===== PESAN + PORTAL PETUGAS ===== --}}
        <section id="kontak" class="relative scroll-mt-24 overflow-hidden bg-gradient-to-br from-sidebar-start via-sidebar-end to-primary-container py-20">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -left-24 -top-24 h-80 w-80 rounded-full bg-white/10 blur-2xl"></div>
                <div class="absolute -bottom-24 -right-24 h-80 w-80 rounded-full bg-cyan-ops/25 blur-2xl"></div>
            </div>

            <div class="relative z-10 mx-auto max-w-4xl px-4 text-center sm:px-6 lg:px-8">
                <h2 class="reveal mb-4 font-display text-3xl font-bold text-white sm:text-4xl">Siap Memesan Katering<br class="hidden sm:block"> untuk Acara Anda?</h2>
                <p class="reveal mx-auto mb-8 max-w-lg text-body text-blue-100/90">Hubungi kami untuk konsultasi menu, jumlah porsi, dan jadwal kirim. Pesanan dicatat langsung di sistem sehingga tidak ada yang terlewat.</p>
                <div class="reveal mb-12 flex flex-wrap justify-center gap-3">
                    <a href="{{ $mitra['wa'] }}" class="{{ $btnLight }}"><x-icon name="arrow" class="h-5 w-5" /> Pesan via WhatsApp</a>
                    <a href="tel:{{ $mitra['telp_href'] }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-white/40 px-6 py-3 text-body font-medium text-white transition hover:bg-white/10">{{ $mitra['telp'] }}</a>
                </div>

                <div class="reveal mx-auto max-w-md rounded-card border border-white/25 bg-white/10 p-6 text-left shadow-modal backdrop-blur-md">
                    <div class="mb-1 flex items-center gap-2 text-label uppercase text-white"><x-icon name="lock" class="h-3.5 w-3.5" /> Portal Petugas Dapur</div>
                    <p class="mb-4 text-small text-blue-100/90">Khusus staf yang akunnya sudah didaftarkan Admin: kasir, gudang, chef, dan owner.</p>
                    @auth
                    <a href="{{ route('dashboard') }}" class="{{ $btnLight }} w-full"><x-icon name="grid" class="h-5 w-5" /> Buka Dashboard Saya</a>
                    @else
                    @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="{{ $btnLight }} w-full"><x-icon name="arrow" class="h-5 w-5" /> Login Petugas</a>
                    @endif
                    @if (Route::has('auth.google'))
                    <a href="{{ route('auth.google') }}" class="mt-3 inline-flex w-full items-center justify-center gap-2.5 rounded-full border border-white/40 px-6 py-3 text-body font-medium text-white transition hover:bg-white/10"><x-icon name="key" class="h-4 w-4" /> Masuk dengan Google SSO</a>
                    @endif
                    @endauth
                </div>
            </div>
        </section>
    </main>

    {{-- ===== FOOTER ===== --}}
    <footer class="bg-ink text-white/80">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="sm:col-span-2 lg:col-span-1">
                    <div class="mb-4 flex items-center gap-3">
                        @if ($mitra['logo'])
                        <span class="flex h-10 w-14 items-center justify-center rounded-input bg-white p-1.5"><img src="{{ asset($mitra['logo']) }}" alt="" class="h-full w-full object-contain" loading="lazy"></span>
                        @endif
                        <div class="font-display text-h3 text-white">{{ $mitra['nama'] }}</div>
                    </div>
                    <p class="text-small leading-relaxed">{{ $mitra['tagline'] }}</p>
                </div>

                <div>
                    <h3 class="mb-4 text-body font-semibold text-white">Navigasi Halaman</h3>
                    <ul class="space-y-1">
                        @foreach ($nav as [$href, $label])
                        <li><a href="{{ $href }}" class="inline-flex min-h-[44px] items-center text-body transition hover:text-white">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div>
                    <h3 class="mb-4 text-body font-semibold text-white">Kontak Dapur Sentral</h3>
                    <ul class="space-y-1 text-small leading-relaxed">
                        <li class="py-1.5">{{ $mitra['alamat'] }}</li>
                        <li><a href="tel:{{ $mitra['telp_href'] }}" class="inline-flex min-h-[44px] items-center transition hover:text-white">{{ $mitra['telp'] }}</a></li>
                        <li><a href="mailto:{{ $mitra['email'] }}" class="inline-flex min-h-[44px] items-center transition hover:text-white">{{ $mitra['email'] }}</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="mb-4 text-body font-semibold text-white">Standar &amp; Mutu Usaha</h3>
                    <ul class="space-y-2.5">
                        @foreach ($standar as $std)
                        <li class="flex items-start gap-2 text-small"><x-icon name="check" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-sky-300" /><span>{{ $std }}</span></li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-white/15 pt-6 sm:flex-row">
                <p class="text-small text-white/75">&copy; {{ date('Y') }} {{ $mitra['nama'] }}. Sistem dapur ditenagai FoodFlow ERP.</p>
                <div class="flex flex-wrap items-center justify-center gap-4 text-small text-white/80">
                    @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center transition hover:text-white">Login Petugas</a>
                    <span aria-hidden="true">&bull;</span>
                    @endif
                    @if (Route::has('sitemap'))
                    <a href="{{ route('sitemap') }}" class="inline-flex min-h-[44px] items-center transition hover:text-white">Sitemap XML</a>
                    @endif
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Munculkan elemen saat mendekati viewport; fallback agar tidak pernah blank
        (function () {
            const targets = document.querySelectorAll('.reveal, .reveal-group');
            if (!('IntersectionObserver' in window)) { targets.forEach((el) => el.classList.add('visible')); return; }
            const io = new IntersectionObserver((entries) => {
                entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('visible'); io.unobserve(e.target); } });
            }, { threshold: 0.02, rootMargin: '120px 0px' });
            targets.forEach((el) => io.observe(el));
        })();
    </script>
</body>

</html>