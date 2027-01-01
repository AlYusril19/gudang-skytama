{{--
  v1.16.4: struk penjualan lunas. Halaman berdiri sendiri (tanpa CSS panel) supaya selalu hitam di atas putih walau
  panel memakai mode gelap. Lebar mengikuti kertas: 58 mm, 80 mm, atau kertas biasa (tetap selebar 80 mm).
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="only light">
    <title>Struk Penjualan #{{ $penjualan->id }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('sneat') }}/assets/img/favicon/favicon.ico">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9e9e9; color: #000; font: 12px/1.35 Arial, Helvetica, sans-serif; }
        .alat { display: flex; gap: 8px; justify-content: center; padding: 16px; }
        .alat button, .alat a { font: 14px Arial, sans-serif; padding: 8px 16px; border: 1px solid #333; border-radius: 6px; background: #fff; color: #000; text-decoration: none; cursor: pointer; }
        .alat button { background: #222; color: #fff; }
        .struk { width: 100%; max-width: 80mm; margin: 0 auto 24px; padding: 4mm; background: #fff; overflow-wrap: break-word; font-variant-numeric: tabular-nums; }
        .tengah { text-align: center; }
        .toko { font-size: 18px; font-weight: 700; }
        .garis { border-top: 1px dashed #000; margin: 6px 0; }
        .baris { display: flex; justify-content: space-between; gap: 8px; break-inside: avoid; }
        .baris > :last-child { min-width: 0; text-align: right; }
        .baris > .uang { flex-shrink: 0; white-space: nowrap; }
        .barang { margin-bottom: 4px; break-inside: avoid; }
        .total { font-size: 14px; font-weight: 700; }
        .lunas { margin: 8px auto; padding: 3px 14px; width: max-content; border: 2px solid #000; font-size: 16px; font-weight: 700; letter-spacing: 2px; }
        @media print {
            body { background: #fff; }
            body > :not(.struk) { display: none !important; }
            .struk { margin-top: 0; margin-bottom: 0; }
        }
        /* Kertas 58 mm: area cetak printer hanya sekitar 48 mm. */
        @media print and (max-width: 60mm) {
            body { font-size: 11px; }
            .struk { padding: 3mm 5mm; }
        }
    </style>
</head>
<body>
    <div class="alat">
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="{{ route('penjualan.show', $penjualan->id) }}">Kembali ke penjualan</a>
    </div>

    <main class="struk">
        <div class="tengah">
            <div class="toko">{{ config('katalog.nama_toko') }}</div>
            @if ($telepon = \App\Support\Katalog::setting('katalog_wa'))<div>WA {{ $telepon }}</div>@endif
        </div>
        <div class="garis"></div>
        <div class="baris"><span>No.</span><span>Penjualan #{{ $penjualan->id }}</span></div>
        <div class="baris"><span>Tanggal</span><span>{{ \Illuminate\Support\Carbon::parse($penjualan->tanggal_penjualan)->format('d/m/Y') }}</span></div>
        <div class="baris"><span>Customer</span><span>{{ $penjualan->customer->nama ?? '-' }}</span></div>
        <div class="baris"><span>Kasir</span><span>{{ $penjualan->user->name ?? '-' }}</span></div>
        <div class="garis"></div>
        @foreach ($penjualan->penjualanBarang as $b)
            <div class="barang">
                <div>{{ $b->barang->nama_barang ?? 'Barang #' . $b->barang_id }}@if (($b->kondisi ?? 'normal') !== 'normal') ({{ \App\Support\KondisiStok::label($b->kondisi) }})@endif</div>
                <div class="baris"><span>{{ $b->jumlah }} x {{ formatRupiah($b->harga_jual) }}</span><span class="uang">{{ formatRupiah($b->harga_jual * $b->jumlah) }}</span></div>
            </div>
        @endforeach
        <div class="garis"></div>
        @if ($tagihan['ongkir'])
            <div class="baris"><span>Subtotal barang</span><span class="uang">{{ formatRupiah($tagihan['total'] - $tagihan['ongkir']) }}</span></div>
            <div class="baris"><span>Ongkir</span><span class="uang">{{ formatRupiah($tagihan['ongkir']) }}</span></div>
        @endif
        <div class="baris total"><span>TOTAL</span><span class="uang">{{ formatRupiah($tagihan['total']) }}</span></div>
        <div class="garis"></div>
        @foreach ($pembayaran as $p)
            <div class="baris">
                <span>{{ $p->jenis === 'bayar' ? 'Bayar' : 'Pengembalian' }} {{ $p->metode === 'tunai' ? 'tunai' : 'transfer' }}<br>{{ $p->waktu_bayar->format('d/m/Y H:i') }}</span>
                <span class="uang">{{ $p->jenis === 'bayar' ? '' : '-' }}{{ formatRupiah($p->nominal) }}</span>
            </div>
        @endforeach
        @if ($pembayaran->count() > 1)
            <div class="baris"><strong>Total dibayar</strong><strong class="uang">{{ formatRupiah($tagihan['dibayar']) }}</strong></div>
        @endif
        <div class="lunas">LUNAS</div>
        <div class="tengah">Terima kasih</div>
    </main>

    <script>window.addEventListener('load', () => window.print());</script>
    <script src="{{ asset('js/sesi-diam.js') }}?v=2"
      data-batas="{{ (int) config('session.batas_diam', 600) }}" data-peringatan="30"
      data-detak="{{ route('sesi.detak') }}" data-habis="{{ route('sesi.habis') }}" data-login="{{ route('login') }}"></script>
</body>
</html>
