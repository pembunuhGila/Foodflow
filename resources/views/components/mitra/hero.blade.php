@props(['mitra'])
@php
// Foto latar: public/images/hero/katering.jpg (rasio 16:9, min. 2000px lebar). Tanpa foto, tampil gradien biru.
$foto = $mitra['hero_foto'] ?? (file_exists(public_path('images/hero/katering.webp')) ? 'images/hero/katering.webp' : 'images/hero/katering.jpg');
$fotoUrl = file_exists(public_path($foto)) ? asset($foto) : null;
$fotoMobileUrl = file_exists(public_path('images/hero/katering-mobile.webp')) ? asset('images/hero/katering-mobile.webp') : null;
$kata = $mitra['hero_kata'] ?? 'Katering';
$stat = $mitra['hero_stat'] ?? ['1.500+', 'porsi / hari'];   // sesuaikan dengan data riil
$thumb = file_exists(public_path('images/menu/sate-thumb.webp'))
    ? asset('images/menu/sate-thumb.webp')
    : (file_exists(public_path('images/menu/sate.webp')) ? asset('images/menu/sate.webp') : null);
@endphp

<section id="beranda" aria-labelledby="hero-judul"
    class="kh relative flex min-h-[100svh] overflow-hidden bg-gradient-to-br from-sidebar-start to-sidebar-end text-white">
    @if ($fotoUrl)
    <img src="{{ $fotoUrl }}"
        @if ($fotoMobileUrl && str_ends_with($foto, '.webp')) srcset="{{ $fotoMobileUrl }} 768w, {{ $fotoUrl }} 1220w" sizes="100vw" @endif
        alt="Hidangan katering {{ $mitra['nama'] }}" width="1220" height="650"
        class="absolute inset-0 h-full w-full object-cover" fetchpriority="high" decoding="async">
    @endif
    {{-- Selimut biru di atas foto (tema biru) --}}
    <div class="absolute inset-0 bg-gradient-to-b from-sidebar-start/70 via-primary/10 to-sidebar-end/50" aria-hidden="true"></div>
    {{-- Fade ke biru muda: hero menyatu dengan section menu di bawahnya --}}
    <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-b from-transparent to-[#cfe2fc]" aria-hidden="true"></div>

    <div class="relative z-10 mx-auto flex w-full max-w-[100rem] flex-col px-4 pb-32 pt-28 sm:px-8 sm:pt-32">

        {{-- Baris tengah: lencana putar, tagline, sapaan --}}
        <div class="flex flex-1 items-center justify-between gap-6 py-8">
            <a href="#menu-pilihan" class="relative hidden h-28 w-28 shrink-0 sm:block" aria-label="Lihat menu pilihan">
                <svg viewBox="0 0 120 120" class="kh-spin h-full w-full" aria-hidden="true">
                    <defs><path id="kh-c" d="M60 60m-46 0a46 46 0 1 1 92 0a46 46 0 1 1 -92 0"/></defs>
                    <text fill="#fff" font-size="10.5" font-weight="700"><textPath href="#kh-c" textLength="283" lengthAdjust="spacing">PESAN SEKARANG • LIHAT MENU •</textPath></text>
                </svg>
                <span class="absolute left-1/2 top-1/2 flex h-12 w-12 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white text-ink">
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 14 14 6M7 6h7v7"/></svg>
                </span>
            </a>

            <div class="max-w-sm">
                <p class="mb-2 text-small font-bold uppercase tracking-wider text-sky-100 [text-shadow:0_1px_8px_rgba(0,0,0,.5)]">{{ $mitra['nama'] }} &middot; {{ $mitra['kota'] }}</p>
                <p class="text-small font-semibold uppercase leading-relaxed tracking-wide [text-shadow:0_1px_8px_rgba(0,0,0,.5)] sm:text-body">{{ $mitra['tagline'] }}</p>
            </div>

            <div class="hidden items-center gap-2 md:flex">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink"><x-icon name="cart" class="h-5 w-5" /></span>
                <span class="rounded-full border border-white/70 px-4 py-2 text-small font-bold uppercase backdrop-blur-sm">Sudah lapar?</span>
            </div>
        </div>

        {{-- Baris bawah: judul raksasa + kartu biru --}}
        <div class="grid items-end gap-8 lg:grid-cols-[minmax(0,1fr)_19.5rem] xl:grid-cols-[minmax(0,1fr)_22rem]">
            <div class="relative min-w-0">
                <span class="absolute right-[8%] top-[6%] z-10 hidden -rotate-6 rounded-full bg-primary px-5 py-2 font-display text-body font-extrabold uppercase text-white shadow-lg md:block">Ayo pesan!</span>
                <h1 id="hero-judul">
                    <span class="kh-title block text-[clamp(3.75rem,13.5vw,15rem)] xl:text-[clamp(5.5rem,16vw,18rem)] leading-[.84] [text-shadow:0_4px_30px_rgba(0,0,0,.35)]">{{ $kata }}</span>
                    <span class="sr-only">FoodFlow ERP Katering — {{ $mitra['nama'] }}, katering {{ $mitra['kota'] }}</span>
                </h1>
            </div>

            <div class="relative w-full rounded-[1.75rem] bg-gradient-to-br from-primary to-primary-container p-5 text-white shadow-popover lg:mb-2">
                @if ($thumb)
                <a href="#menu-pilihan" aria-label="Lihat menu pilihan" class="absolute -top-9 right-4 hidden h-24 w-36 overflow-hidden rounded-2xl border-4 border-white bg-white shadow-lg sm:block">
                    <img src="{{ $thumb }}" alt="" width="144" height="96" class="h-full w-full object-cover" loading="lazy" decoding="async">
                    <span class="absolute inset-0 flex items-center justify-center"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-ink shadow"><svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 14 14 6M7 6h7v7"/></svg></span></span>
                </a>
                @endif
                <div class="font-display text-[2.25rem] font-extrabold leading-none">{{ $stat[0] }}</div>
                <div class="text-small font-bold uppercase">{{ $stat[1] }}</div>
                <div class="mt-10 flex items-end justify-between gap-3">
                    <div class="text-small font-bold uppercase leading-tight">Lihat menu<br>pilihan kami</div>
                    <a href="#menu-pilihan" class="inline-flex min-h-[44px] items-center gap-2 rounded-full bg-white px-5 text-small font-bold uppercase text-primary transition hover:bg-sky-50">
                        Jelajahi
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 14 14 6M7 6h7v7"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .kh-title { font-family: 'Anton', Impact, 'Arial Narrow', sans-serif; text-transform: uppercase; letter-spacing: .01em; font-weight: 400; }
    .kh-spin { animation: kh-spin 18s linear infinite; }
    @keyframes kh-spin { to { transform: rotate(360deg); } }
    @media (prefers-reduced-motion: reduce) { .kh-spin { animation: none; } }
</style>