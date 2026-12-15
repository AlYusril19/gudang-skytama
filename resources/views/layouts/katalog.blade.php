<!DOCTYPE html>
{{-- v1.9: layout katalog online B2B (publik). Terpisah dari layout panel admin. Mobile-first: pembeli B2B
     kebanyakan dari HP, jadi navigasi utama ada di bar bawah (jangkauan jempol), header atas hanya merek + cari. --}}
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="theme-color" content="#13293D" />
    <title>@yield('judul', 'Katalog') — {{ config('katalog.nama_toko') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('sneat') }}/assets/img/favicon/favicon.ico" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" />
    <link rel="stylesheet" href="{{ asset('sneat') }}/assets/vendor/fonts/boxicons.css" />
    <link rel="stylesheet" href="{{ asset('sneat') }}/assets/vendor/css/core.css" />
    <link rel="stylesheet" href="{{ asset('sneat') }}/assets/vendor/css/theme-default.css" />
    <style>
        :root {
            --kt-ink: #13293D; --kt-ink-2: #3D5266; --kt-muted: #6B7785;
            --kt-teal: #0F7B70; --kt-teal-dk: #0B5F57; --kt-teal-bg: #E2F1EF;
            --kt-amber: #C47F17; --kt-red: #C2412D;
            --kt-surface: #F2F4F6; --kt-line: #E2E6EA;
            --kt-nav-h: 62px;
        }
        body { background: var(--kt-surface); color: var(--kt-ink-2); font-family: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
               font-size: .9375rem; -webkit-tap-highlight-color: transparent; }
        h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6 { color: var(--kt-ink); font-weight: 700; letter-spacing: -.01em; }
        .kt-detail-foto .kt-img-kosong { aspect-ratio: 16 / 10; }
        a { color: var(--kt-teal); }
        a:hover { color: var(--kt-teal-dk); }
        .text-muted { color: var(--kt-muted) !important; }

        /* Warna aksi katalog (menimpa ungu bawaan Sneat hanya di layout ini) */
        .btn { border-radius: .6rem; font-weight: 600; }
        .btn-primary, .btn-primary:disabled { background: var(--kt-teal); border-color: var(--kt-teal); color: #fff; box-shadow: none; }
        .btn-primary:hover, .btn-primary:focus, .btn-primary:active, .btn-primary.active { background: var(--kt-teal-dk) !important; border-color: var(--kt-teal-dk) !important; color: #fff !important; box-shadow: none !important; }
        .btn-link, .btn-link:hover { color: var(--kt-teal); text-decoration: none; }
        .btn-outline-primary { color: var(--kt-teal); border-color: var(--kt-teal); background: #fff; }
        .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active { background: var(--kt-teal-bg) !important; color: var(--kt-teal-dk) !important; border-color: var(--kt-teal) !important; box-shadow: none !important; }
        .btn:focus-visible, a:focus-visible, .form-control:focus-visible, .form-select:focus-visible { outline: 3px solid rgba(15,123,112,.35); outline-offset: 2px; }
        .form-control, .form-select { border-radius: .6rem; border-color: #D5DBE1; }
        .form-label { text-transform: none; letter-spacing: 0; font-size: .85rem; font-weight: 600; color: var(--kt-ink); }
        .form-control:focus, .form-select:focus { border-color: var(--kt-teal); box-shadow: 0 0 0 .2rem rgba(15,123,112,.12); }
        .form-check-input:checked { background-color: var(--kt-teal); border-color: var(--kt-teal); }
        .page-item.active .page-link, .page-link:hover { background: var(--kt-teal) !important; border-color: var(--kt-teal) !important; color: #fff !important; }
        .alert-primary { background: var(--kt-teal-bg); border-color: transparent; color: var(--kt-teal-dk); }
        .badge { text-transform: none; letter-spacing: 0; font-weight: 600; }
        .card { border: 1px solid var(--kt-line); border-radius: .85rem; box-shadow: none; }
        .card-header { background: transparent; border-bottom: 1px solid var(--kt-line); }
        /* Input 16px di HP supaya iOS tidak zoom saat fokus */
        @media (max-width: 767.98px) { .form-control, .form-select { font-size: 16px; } }

        /* Header */
        .kt-nav { background: var(--kt-ink); position: sticky; top: 0; z-index: 1030; padding-top: env(safe-area-inset-top); }
        .kt-brand { font-weight: 700; font-size: 1.1rem; color: #fff; white-space: nowrap; display: inline-flex; align-items: center; gap: .4rem; }
        .kt-brand:hover { color: #fff; }
        .kt-brand i { color: #6FD3C6; font-size: 1.35rem; }
        .kt-nav .kt-tautan { color: #C9D4DE; display: inline-flex; align-items: center; gap: .3rem; font-weight: 500; }
        .kt-nav .kt-tautan:hover { color: #fff; }
        .kt-cari { position: relative; }
        .kt-cari i { position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: var(--kt-muted); font-size: 1.15rem; pointer-events: none; }
        .kt-cari input { padding-left: 2.4rem; height: 42px; border: 0; background: #fff; border-radius: .7rem; }
        .kt-cart { position: relative; color: #fff; font-size: 1.5rem; line-height: 1; }
        .kt-cart:hover { color: #fff; }
        .kt-badge { position: absolute; top: -6px; right: -9px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px;
                    background: #F2B33D; color: var(--kt-ink); font-size: .68rem; font-weight: 700; line-height: 18px; text-align: center; }
        .kt-akun { color: #fff; font-weight: 600; font-size: .85rem; }
        .kt-akun:hover { color: #fff; }

        /* Kartu barang */
        .kt-card { height: 100%; overflow: hidden; display: flex; flex-direction: column; background: #fff; }
        .kt-foto { display: block; aspect-ratio: 1 / 1; background: #fff; border-bottom: 1px solid var(--kt-line); }
        .kt-img { width: 100%; height: 100%; aspect-ratio: 1 / 1; object-fit: contain; padding: 6%; background: #fff; }
        .kt-img-kosong { aspect-ratio: 1 / 1; width: 100%; display: flex; align-items: center; justify-content: center;
                         background: #F4F6F8; color: #B3BDC7; font-size: 2.6rem; }
        .kt-nama { font-size: .875rem; font-weight: 500; line-height: 1.35; color: var(--kt-ink); display: -webkit-box; -webkit-line-clamp: 2;
                   -webkit-box-orient: vertical; overflow: hidden; min-height: 2.7em; }
        .kt-harga { font-weight: 700; color: var(--kt-ink); }
        .kt-coret { text-decoration: line-through; color: var(--kt-muted); font-size: .78rem; }
        .kt-potong { background: var(--kt-teal-bg); color: var(--kt-teal-dk); font-size: .7rem; font-weight: 700; border-radius: .35rem; padding: .05rem .35rem; text-decoration: none; display: inline-block; }
        .kt-tambah { width: 40px; height: 40px; flex: 0 0 40px; border-radius: .65rem; display: inline-flex; align-items: center; justify-content: center; padding: 0; font-size: 1.3rem; }

        /* Lampu stok: seperti LED status di perangkat jaringan */
        .kt-led { display: inline-flex; align-items: center; gap: .35rem; font-size: .75rem; font-weight: 600; color: var(--kt-ink-2); white-space: nowrap; }
        .kt-led::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: currentColor; box-shadow: 0 0 0 3px color-mix(in srgb, currentColor 18%, transparent); }
        .kt-led-success { color: #1E8A4C; } .kt-led-warning { color: var(--kt-amber); } .kt-led-secondary { color: #8A96A3; }

        /* Chip kategori: geser horizontal di HP */
        .kt-chips { display: flex; gap: .5rem; overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch; margin: 0 -1rem; padding: 0 1rem .1rem; }
        .kt-chips::-webkit-scrollbar { display: none; }
        .kt-chip { white-space: nowrap; border-radius: 999px; padding: .45rem .95rem; font-size: .85rem; font-weight: 600; border: 1px solid var(--kt-line);
                   background: #fff; color: var(--kt-ink-2); text-decoration: none; }
        .kt-chip:hover { color: var(--kt-ink); border-color: #C5CED6; }
        .kt-chip.aktif { background: var(--kt-ink); border-color: var(--kt-ink); color: #fff; }

        /* Qty stepper */
        .kt-qty { display: inline-flex; align-items: stretch; border: 1px solid #D5DBE1; border-radius: .6rem; overflow: hidden; background: #fff; height: 42px; }
        .kt-qty button { width: 42px; border: 0; background: #F5F7F8; color: var(--kt-ink); font-size: 1.2rem; font-weight: 600; }
        .kt-qty button:active { background: var(--kt-teal-bg); }
        .kt-qty input { width: 56px; border: 0; text-align: center; font-weight: 600; color: var(--kt-ink); font-size: 16px; -moz-appearance: textfield; }
        .kt-qty input::-webkit-outer-spin-button, .kt-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .kt-qty-sm { height: 36px; } .kt-qty-sm button { width: 36px; } .kt-qty-sm input { width: 46px; }

        /* Bar aksi bawah (detail, keranjang, checkout) dan navigasi bawah HP */
        .kt-aksi { position: sticky; bottom: 0; z-index: 1020; background: #fff; border-top: 1px solid var(--kt-line); }
        .kt-navbawah { display: none; }
        @media (max-width: 767.98px) {
            body { padding-bottom: calc(var(--kt-nav-h) + env(safe-area-inset-bottom)); }
            .kt-navbawah { display: flex; position: fixed; left: 0; right: 0; bottom: 0; z-index: 1040; background: #fff; border-top: 1px solid var(--kt-line);
                           height: calc(var(--kt-nav-h) + env(safe-area-inset-bottom)); padding-bottom: env(safe-area-inset-bottom); }
            .kt-navbawah a { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; font-size: .7rem; font-weight: 600;
                             color: var(--kt-muted); position: relative; }
            .kt-navbawah a i { font-size: 1.45rem; }
            .kt-navbawah a.aktif { color: var(--kt-teal); }
            .kt-navbawah .kt-badge { top: 6px; right: calc(50% - 22px); }
            .kt-aksi { position: fixed; left: 0; right: 0; bottom: calc(var(--kt-nav-h) + env(safe-area-inset-bottom)); box-shadow: 0 -6px 16px rgba(19,41,61,.06); }
            body.kt-ada-aksi { padding-bottom: calc(var(--kt-nav-h) + 84px + env(safe-area-inset-bottom)); }
        }
        @media (min-width: 768px) { .kt-aksi { border: 1px solid var(--kt-line); border-radius: .85rem; } }

        /* Langkah status order */
        .kt-langkah { display: flex; list-style: none; padding: 0; counter-reset: l; }
        .kt-langkah li { flex: 1; position: relative; text-align: center; font-size: .72rem; font-weight: 600; color: var(--kt-muted); padding-top: 26px; }
        .kt-langkah li::before { content: ""; position: absolute; top: 4px; left: 50%; transform: translateX(-50%); width: 14px; height: 14px; border-radius: 50%;
                                 background: #fff; border: 2px solid #C5CED6; z-index: 1; }
        .kt-langkah li + li::after { content: ""; position: absolute; top: 10px; right: 50%; width: 100%; height: 2px; background: #D5DBE1; }
        .kt-langkah li.lewat { color: var(--kt-ink); }
        .kt-langkah li.lewat::before { background: var(--kt-teal); border-color: var(--kt-teal); }
        .kt-langkah li.lewat::after { background: var(--kt-teal); }
        .kt-langkah li.kini::before { box-shadow: 0 0 0 4px var(--kt-teal-bg); }

        footer { color: var(--kt-muted); font-size: .82rem; }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; scroll-behavior: auto !important; } }
    </style>
    @stack('head')
</head>
<body class="@yield('kelasBody')">
@php
    $mitraLogin = \App\Support\Katalog::mitra();
    $jumlahKeranjang = count(session(\App\Support\Katalog::KERANJANG, []));
    $rute = request()->route()?->getName() ?? '';
@endphp
<nav class="kt-nav">
    <div class="container-xxl py-2 d-flex align-items-center gap-3" style="min-height:56px">
        <a href="{{ route('katalog.index') }}" class="kt-brand"><i class="bx bx-broadcast"></i>{{ config('katalog.nama_toko') }}</a>
        <form action="{{ route('katalog.index') }}" method="GET" class="flex-grow-1 d-none d-md-block kt-cari" role="search" style="max-width:560px">
            <i class="bx bx-search"></i>
            <input type="search" name="cari" class="form-control" placeholder="Cari router, kabel, ONU…" value="{{ request('cari') }}" aria-label="Cari barang">
        </form>
        <div class="ms-auto d-flex align-items-center gap-4">
            <a href="{{ route('katalog.lacak') }}" class="kt-tautan d-none d-md-inline-flex"><i class="bx bx-package"></i> Lacak order</a>
            @if ($mitraLogin)
                <div class="dropdown">
                    <a href="#" class="kt-akun dropdown-toggle d-inline-flex align-items-center gap-1" data-bs-toggle="dropdown" aria-label="Akun mitra">
                        <i class="bx bx-user-circle fs-4"></i><span>{{ \Illuminate\Support\Str::limit($mitraLogin->name, 16) }}</span></a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small text-muted">Akun mitra</span></li>
                        <li><a class="dropdown-item" href="{{ route('katalog.order-saya') }}"><i class="bx bx-receipt me-1"></i> Order saya</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('katalog.keluar') }}" method="POST">@csrf
                                <button class="dropdown-item text-danger"><i class="bx bx-log-out me-1"></i> Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('katalog.masuk') }}" class="kt-tautan d-none d-md-inline-flex"><i class="bx bx-log-in-circle"></i> Masuk mitra</a>
            @endif
            <a href="{{ route('katalog.keranjang') }}" class="kt-cart d-none d-md-inline-block" aria-label="Keranjang">
                <i class="bx bx-cart"></i>@if ($jumlahKeranjang)<span class="kt-badge">{{ $jumlahKeranjang }}</span>@endif
            </a>
        </div>
    </div>
    <div class="container-xxl pb-2 d-md-none">
        <form action="{{ route('katalog.index') }}" method="GET" class="kt-cari" role="search">
            <i class="bx bx-search"></i>
            <input type="search" name="cari" class="form-control" placeholder="Cari router, kabel, ONU…" value="{{ request('cari') }}" aria-label="Cari barang">
        </form>
    </div>
</nav>

<main class="container-xxl py-3 py-md-4">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('isi')
</main>

<footer class="container-xxl pb-4 pt-2 text-center">
    {{ config('katalog.nama_toko') }}, penjualan B2B perangkat jaringan.
    <span class="d-none d-md-inline"><a href="{{ route('katalog.lacak') }}">Lacak order</a></span>
</footer>

{{-- Navigasi bawah HP: 4 tujuan utama dalam jangkauan jempol --}}
<nav class="kt-navbawah" aria-label="Navigasi utama">
    <a href="{{ route('katalog.index') }}" class="{{ in_array($rute, ['katalog.index', 'katalog.show']) ? 'aktif' : '' }}"><i class="bx bx-grid-alt"></i>Katalog</a>
    <a href="{{ route('katalog.lacak') }}" class="{{ str_starts_with($rute, 'katalog.lacak') || $rute === 'katalog.order' ? 'aktif' : '' }}"><i class="bx bx-package"></i>Lacak</a>
    <a href="{{ route('katalog.keranjang') }}" class="{{ str_starts_with($rute, 'katalog.keranjang') || str_starts_with($rute, 'katalog.checkout') ? 'aktif' : '' }}">
        <i class="bx bx-cart"></i>Keranjang @if ($jumlahKeranjang)<span class="kt-badge">{{ $jumlahKeranjang }}</span>@endif</a>
    @if ($mitraLogin)
        <a href="{{ route('katalog.order-saya') }}" class="{{ $rute === 'katalog.order-saya' ? 'aktif' : '' }}"><i class="bx bx-receipt"></i>Order saya</a>
    @else
        <a href="{{ route('katalog.masuk') }}" class="{{ $rute === 'katalog.masuk' ? 'aktif' : '' }}"><i class="bx bx-user"></i>Masuk</a>
    @endif
</nav>

<script src="{{ asset('sneat') }}/assets/vendor/libs/jquery/jquery.js"></script>
<script src="{{ asset('sneat') }}/assets/vendor/libs/popper/popper.js"></script>
<script src="{{ asset('sneat') }}/assets/vendor/js/bootstrap.js"></script>
<script>
    // Stepper jumlah: tombol −/+ di dalam .kt-qty; data-kirim="1" → kirim form setelah berubah (keranjang)
    document.addEventListener('click', function (e) {
        const b = e.target.closest('.kt-qty button[data-langkah]');
        if (!b) return;
        const el = b.parentElement.querySelector('input');
        const min = parseInt(el.min || '1'), max = parseInt(el.max || '9999');
        const v = Math.min(Math.max(min, (parseInt(el.value) || 0) + parseInt(b.dataset.langkah)), max);
        if (v === parseInt(el.value)) return;
        el.value = v;
        if (b.parentElement.dataset.kirim) el.form.submit();
    });
</script>
@stack('script')
</body>
</html>
