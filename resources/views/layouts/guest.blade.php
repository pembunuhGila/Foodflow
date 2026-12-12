<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Portal autentikasi staf operasional FoodFlow — Sistem ERP Manajemen Katering, Stok Bahan Baku, dan Produksi Dapur.">
    <meta name="robots" content="{{ $robots }}">
    <meta name="theme-color" content="#1D4ED8">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo.png') }}">

    <title>{{ config('app.name', 'FoodFlow') }} — Portal Akses Sistem Katering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap">
    <link data-async-font rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap" media="print">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700&display=swap">
    </noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] {
            display: none !important
        }
    </style>
</head>

<body class="font-sans antialiased bg-canvas text-ink">
    <div class="min-h-screen lg:grid lg:grid-cols-2">

        {{-- Panel kiri: branding katering operasional --}}
        <aside class="relative hidden min-h-screen overflow-hidden bg-gradient-to-br from-slate-900 via-blue-950 to-blue-900 px-10 py-10 lg:px-12 lg:py-10 text-white lg:flex lg:flex-col lg:justify-between shadow-2xl">
            <div class="relative flex items-center gap-3">
                <span class="flex h-11 w-14 items-center justify-center rounded-lg bg-white/95 p-1.5 border border-white/40 shadow-sm">
                    <x-brand-logo class="h-full w-full object-contain" />
                </span>
                <div class="leading-tight">
                    <span class="font-display text-2xl font-bold tracking-tight text-white flex items-center gap-2">
                        FoodFlow
                    </span>
                    <span class="text-xs text-blue-200/70">Operasional &amp; Dapur Sentral</span>
                </div>
            </div>

            <div class="relative max-w-lg mt-8 mb-auto pt-2 pb-6">
                <div class="inline-flex items-center gap-2 rounded-md bg-blue-500/10 border border-blue-400/20 px-3 py-1 text-xs font-semibold text-blue-300 uppercase tracking-wider mb-4">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-400"></span>
                    Sistem Operasional Katering
                </div>
                <p class="font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl">
                    Kelola pesanan dapur,
                    <span class="text-blue-300">presisi di setiap porsi.</span>
                </p>
                <p class="mt-4 text-sm leading-relaxed text-blue-100/75">
                    Platform terpadu untuk mengontrol pesanan katering, kalkulasi komposisi resep, mutasi stok gudang, hingga realisasi masak dapur harian.
                </p>

                <ul class="mt-8 space-y-3">
                    @foreach ([
                    ['cart', 'Pesanan & Komposisi Resep', 'Kalkulasi otomatis kebutuhan bahan baku per porsi menu katering'],
                    ['package', 'Stok Gudang & PO Supplier', 'Peringatan stok minimum dan alur penerimaan barang dari vendor'],
                    ['clock', 'Jadwal & Realisasi Masak', 'Pencatatan hasil olahan dapur dan pemantauan distribusi tepat waktu'],
                    ] as [$icon, $title, $desc])
                    <li class="flex items-center gap-4 rounded-xl border border-white/10 bg-white/5 p-3.5 backdrop-blur-sm">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-500/20 border border-blue-400/20 text-blue-200">
                            <x-icon :name="$icon" class="h-5 w-5" />
                        </span>
                        <div>
                            <div class="text-sm font-semibold text-white">{{ $title }}</div>
                            <div class="text-xs text-blue-100/70">{{ $desc }}</div>
                        </div>
                    </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative mt-auto flex items-center justify-between border-t border-white/10 pt-4 pb-1 text-xs text-blue-200/60">
                <span>Khusus staf operasional: Admin, Gudang, Dapur, &amp; Manajemen</span>
                <span>Versi 0.1</span>
            </div>
        </aside>

        {{-- Panel kanan: form --}}
        <main class="flex min-h-screen flex-col bg-canvas">
            @isset($back)
                <div class="flex h-12 shrink-0 items-center border-b border-line/80 bg-white/80 px-6 backdrop-blur-sm">
                    {{ $back }}
                </div>
            @endisset

            <div class="flex flex-1 flex-col items-center justify-center px-6 py-8 sm:py-10">
                <div class="w-full max-w-md">

                    {{-- Logo untuk layar kecil --}}
                    <div class="mb-6 flex items-center gap-3 lg:hidden">
                        <x-brand-logo class="h-10 w-14" />
                        <span class="font-display text-2xl font-bold text-ink">FoodFlow</span>
                    </div>
                    @isset($intro)
                        <div class="mb-6">{{ $intro }}</div>
                    @endisset

                    <div class="rounded-2xl border border-line bg-white p-7 shadow-card sm:p-8">
                        {{ $slot }}
                    </div>

                    <div class="mt-6 text-center text-xs text-muted">
                        @if (! request()->routeIs('account-request.*'))
                            <p class="flex flex-wrap items-center justify-center gap-x-1.5">
                                <span>Membutuhkan akun staf operasional?</span>
                                <a href="{{ route('account-request.create') }}"
                                   class="inline-flex min-h-[44px] items-center font-semibold text-blue-700 hover:text-primary-dark hover:underline">
                                    Ajukan Akun Staf
                                </a>
                            </p>
                        @endif
                        <p class="mt-0.5">&copy; {{ date('Y') }} FoodFlow Katering</p>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>

</html>
