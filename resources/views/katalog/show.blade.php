@extends('layouts.katalog')
@section('judul', $barang->nama_barang)
@php
    $sisa = $tersedia[$barang->id] ?? 0;
    [$labelStok, $warnaStok] = \App\Support\Katalog::labelStok($sisa, (int) $barang->stok_minimal);
    $harga = \App\Support\Katalog::harga($barang->harga_jual, $diskon);
@endphp
@section('kelasBody', 'kt-ada-aksi')
@section('isi')
    <nav class="small mb-3 d-flex align-items-center gap-1 text-muted" aria-label="Lokasi">
        <a href="{{ route('katalog.index') }}" class="d-inline-flex align-items-center"><i class="bx bx-chevron-left fs-5"></i>Katalog</a>
        @if ($barang->kategori)<span>/</span><a href="{{ route('katalog.index', ['kategori' => $barang->kategori_id]) }}">{{ $barang->kategori->nama_kategori }}</a>@endif
    </nav>
    <div class="card mb-4 overflow-hidden">
        <div class="row g-0">
            <div class="col-md-5 border-end-md kt-detail-foto">
                @if ($barang->galeri->isNotEmpty())
                    <img id="fotoUtama" src="{{ asset('storage/' . $barang->galeri->first()->file_path) }}" class="kt-img" alt="{{ $barang->nama_barang }}">
                    @if ($barang->galeri->count() > 1)
                        <div class="d-flex gap-2 p-2 overflow-auto border-top">
                            @foreach ($barang->galeri as $g)
                                <button type="button" class="p-0 border rounded bg-white flex-shrink-0" style="width:60px;height:60px"
                                        onclick="document.getElementById('fotoUtama').src=this.firstElementChild.src" aria-label="Lihat foto {{ $loop->iteration }}">
                                    <img src="{{ asset('storage/' . $g->file_path) }}" class="rounded" style="width:100%;height:100%;object-fit:contain" alt="">
                                </button>
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="kt-img-kosong"><i class="bx bx-chip"></i></div>
                @endif
            </div>
            <div class="col-md-7">
                <div class="p-3 p-md-4">
                    <h1 class="h4 mb-2">{{ $barang->nama_barang }}</h1>
                    <div class="d-flex flex-wrap align-items-baseline gap-2 mb-1">
                        <span class="fs-3 kt-harga">{{ formatRupiah($harga) }}</span>
                        @if ($barang->kategori?->satuan)<span class="text-muted">/ {{ $barang->kategori->satuan }}</span>@endif
                    </div>
                    @if ($diskon > 0)
                        <div class="mb-2"><span class="kt-coret">{{ formatRupiah($barang->harga_jual) }}</span> <span class="kt-potong">Harga mitra</span></div>
                    @elseif ($barang->harga_lama && $barang->harga_lama > $barang->harga_jual)
                        <div class="kt-coret mb-2">{{ formatRupiah($barang->harga_lama) }}</div>
                    @endif
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <span class="kt-led kt-led-{{ $warnaStok }}">{{ $mitra && $sisa > 0 ? 'Stok tersedia ' . $sisa : $labelStok }}</span>
                        @if ($barang->terjual > 0)<span class="text-muted small">{{ $barang->terjual }} terjual</span>@endif
                    </div>

                    {{-- Desktop: aksi di sini. HP: aksi pindah ke bar bawah (form sama, id beda). --}}
                    @if ($sisa > 0)
                        <form action="{{ route('katalog.keranjang.tambah') }}" method="POST" class="d-none d-md-flex flex-wrap gap-2 align-items-center">
                            @csrf
                            <input type="hidden" name="barang_id" value="{{ $barang->id }}">
                            <div class="kt-qty">
                                <button type="button" data-langkah="-1" aria-label="Kurangi">−</button>
                                <input type="number" name="jumlah" value="1" min="1" max="{{ $sisa }}" aria-label="Jumlah">
                                <button type="button" data-langkah="1" aria-label="Tambah">+</button>
                            </div>
                            <button class="btn btn-outline-primary"><i class="bx bx-cart"></i> Tambah ke keranjang</button>
                            <button class="btn btn-primary" name="beli" value="1">Beli sekarang</button>
                        </form>
                    @else
                        <button class="btn btn-secondary d-none d-md-inline-block" disabled>Stok habis</button>
                    @endif

                    @if ($barang->deskripsi)
                        <hr class="my-3 my-md-4">
                        <h2 class="h6 mb-2">Deskripsi</h2>
                        <div style="white-space: pre-line; line-height: 1.6">{{ $barang->deskripsi }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($lainnya->isNotEmpty())
        <h2 class="h5 mb-3">Barang lainnya</h2>
        <div class="row g-2 g-md-3">
            @foreach ($lainnya as $b)
                <div class="col-6 col-sm-4 col-lg-3">@include('katalog._kartu')</div>
            @endforeach
        </div>
    @endif

    {{-- Bar aksi HP --}}
    <div class="kt-aksi d-md-none px-3 py-2">
        @if ($sisa > 0)
            <form action="{{ route('katalog.keranjang.tambah') }}" method="POST" class="d-flex gap-2 align-items-center">
                @csrf
                <input type="hidden" name="barang_id" value="{{ $barang->id }}">
                <div class="kt-qty flex-shrink-0">
                    <button type="button" data-langkah="-1" aria-label="Kurangi">−</button>
                    <input type="number" name="jumlah" value="1" min="1" max="{{ $sisa }}" aria-label="Jumlah">
                    <button type="button" data-langkah="1" aria-label="Tambah">+</button>
                </div>
                <button class="btn btn-outline-primary px-3" style="height:42px" aria-label="Tambah ke keranjang"><i class="bx bx-cart fs-5"></i></button>
                <button class="btn btn-primary flex-grow-1" style="height:42px" name="beli" value="1">Beli sekarang</button>
            </form>
        @else
            <button class="btn btn-secondary w-100" style="height:42px" disabled>Stok habis</button>
        @endif
    </div>
@endsection
@push('head')
<style>@media (min-width: 768px) { .border-end-md { border-right: 1px solid var(--kt-line); } }</style>
@endpush
