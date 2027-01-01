@extends('layouts.app_sneat')

@section('content')
@include('komentar._gaya_tabel')
<link rel="stylesheet" href="{{ asset('css/daftar-barang.css') }}?v={{ filemtime(public_path('css/daftar-barang.css')) }}" />
@php($saringan = array_filter(request()->only('status', 'stok_minimal', 'order_by', 'direction'), 'is_string'))
@php($kepala = function (string $kolom, string $judul) use ($orderBy, $direction) {
    $ini = request()->filled('order_by') && $orderBy === $kolom;
    $arah = $ini && $direction === 'asc' ? 'desc' : 'asc';
    $url = route('barang.index', ['order_by' => $kolom, 'direction' => $arah] + request()->only('search', 'kategori', 'status', 'stok_minimal'));
    $ikon = ! $ini ? 'bx-sort-alt-2' : ($direction === 'asc' ? 'bx-up-arrow-alt' : 'bx-down-arrow-alt');

    return new \Illuminate\Support\HtmlString('<a href="' . e($url) . '" class="brg-urut' . ($ini ? ' aktif' : '') . '">' . e($judul) . ' <i class="bx ' . $ikon . '" aria-hidden="true"></i></a>');
})
@php($aria = fn (string $kolom) => request()->filled('order_by') && $orderBy === $kolom ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none')

<div class="card brg" id="daftarBarang" data-url="{{ request()->fullUrlWithQuery(['segar' => 1]) }}" data-sidik="{{ $sidik }}"
     data-ubah-url="{{ route('barang.toggleStatus') }}">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h5 class="mb-0">Daftar Barang</h5>
            <small class="brg-langsung" data-langsung><i aria-hidden="true"></i> <span>Stok diperbarui otomatis</span></small>
        </div>
        @if (auth()->user()->can('barang.kelola'))
            <a href="{{ route('barang.create') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i> Tambah Barang</a>
        @endif
    </div>
    <div class="brg-alat">
        @include('barang.navbar_index_barang')
        <form action="{{ route('barang.index') }}" method="GET" class="brg-cari" role="search">
            @foreach ($saringan as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <select name="kategori" class="form-select" aria-label="Kategori" onchange="this.form.submit()">
                <option value="">Semua kategori</option>
                @foreach ($kategoris as $data)
                    <option value="{{ $data->id }}" @selected(request('kategori') == $data->id)>{{ $data->nama_kategori }}</option>
                @endforeach
            </select>
            <div class="input-group">
                <input type="search" name="search" class="form-control" placeholder="Nama atau kode barang" aria-label="Cari barang" value="{{ $search }}">
                <button type="submit" class="btn btn-outline-primary" aria-label="Cari"><i class="bx bx-search"></i></button>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover tabel-transaksi">
            <thead>
                <tr>
                    <th aria-sort="{{ $aria('nama_barang') }}">{{ $kepala('nama_barang', 'Barang') }}</th>
                    <th class="text-end d-none d-lg-table-cell" aria-sort="{{ $aria('harga_beli') }}">{{ $kepala('harga_beli', 'Harga beli') }}</th>
                    <th class="text-end d-none d-md-table-cell" aria-sort="{{ $aria('harga_jual') }}">{{ $kepala('harga_jual', 'Harga jual') }}</th>
                    <th class="text-end" aria-sort="{{ $aria('stok') }}">{{ $kepala('stok', 'Stok') }}</th>
                    <th class="d-none d-md-table-cell">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @foreach ($barangs as $barang)
                    @include('barang.partials.baris_barang')
                @endforeach
                <tr data-kosong @if ($barangs->isNotEmpty()) hidden @endif>
                    <td colspan="6" class="text-center py-5">
                        @if ($search !== '' || request('kategori'))
                            <div class="mb-1">Tidak ada barang yang cocok dengan pencarian atau kategori ini.</div>
                            <a href="{{ route('barang.index', $saringan) }}">Hapus pencarian</a>
                        @elseif (request()->has('stok_minimal'))
                            Semua stok masih di atas batas minimal.
                        @elseif (request('status') === 'arsip')
                            Belum ada barang yang diarsipkan.
                        @else
                            Belum ada barang. Barang yang ditambahkan akan tampil di sini.
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="card-footer"><small><span data-jumlah="tampil">{{ number_format($jumlah['tampil'], 0, ',', '.') }}</span> barang ditampilkan</small></div>
    <div class="visually-hidden" aria-live="polite" data-kabar></div>
</div>
<hr class="my-12">

<div class="modal fade" id="imageModal" tabindex="-1" aria-labelledby="imageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="imageModalLabel">Foto barang</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img id="modalImage" src="" alt="" class="img-fluid rounded">
                <div class="brg-foto-lain" data-foto-lain></div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('js')
    <script src="{{ asset('js/barang-live.js') }}?v={{ filemtime(public_path('js/barang-live.js')) }}"></script>
    @include('komentar._modal')
@endsection
