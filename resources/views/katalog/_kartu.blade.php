{{-- Kartu barang katalog. Butuh: $b, $tersedia, $diskon, $mitra --}}
@php
    $sisa = $tersedia[$b->id] ?? 0;
    [$labelStok, $warnaStok] = \App\Support\Katalog::labelStok($sisa, (int) $b->stok_minimal);
    $harga = \App\Support\Katalog::harga($b->harga_jual, $diskon);
    $foto = $b->galeri->first();
@endphp
<div class="card kt-card">
    <a href="{{ route('katalog.show', $b->id) }}" class="kt-foto" tabindex="-1" aria-hidden="true">
        @if ($foto)
            <img src="{{ asset('storage/' . $foto->file_path) }}" class="kt-img" alt="" loading="lazy">
        @else
            <div class="kt-img-kosong"><i class="bx bx-chip"></i></div>
        @endif
    </a>
    <div class="p-2 p-md-3 d-flex flex-column flex-grow-1">
        <a href="{{ route('katalog.show', $b->id) }}" class="kt-nama mb-1">{{ $b->nama_barang }}</a>
        <div class="kt-harga">{{ formatRupiah($harga) }}</div>
        @if ($diskon > 0)
            <div class="kt-coret">{{ formatRupiah($b->harga_jual) }} <span class="kt-potong">-{{ rtrim(rtrim(number_format($diskon, 2, ',', ''), '0'), ',') }}%</span></div>
        @elseif ($b->harga_lama && $b->harga_lama > $b->harga_jual)
            <div class="kt-coret">{{ formatRupiah($b->harga_lama) }}</div>
        @endif
        <div class="d-flex align-items-center justify-content-between gap-2 mt-auto pt-2">
            <span class="kt-led kt-led-{{ $warnaStok }}">{{ $mitra && $sisa > 0 ? 'Stok ' . $sisa : $labelStok }}</span>
            @if ($sisa > 0)
                <form action="{{ route('katalog.keranjang.tambah') }}" method="POST" class="m-0">
                    @csrf
                    <input type="hidden" name="barang_id" value="{{ $b->id }}">
                    <button class="btn btn-primary kt-tambah" aria-label="Tambah {{ $b->nama_barang }} ke keranjang"><i class="bx bx-plus"></i></button>
                </form>
            @endif
        </div>
    </div>
</div>
