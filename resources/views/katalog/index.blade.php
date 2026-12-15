@extends('layouts.katalog')
@section('judul', 'Katalog Barang')
@section('isi')
    @if ($mitra)
        <div class="alert alert-primary py-2 small mb-3 d-flex gap-2 align-items-start">
            <i class="bx bx-badge-check fs-5"></i>
            <span>Masuk sebagai mitra <b>{{ $mitra->name }}</b>.
            @if ($diskon > 0) Harga sudah termasuk potongan mitra {{ rtrim(rtrim(number_format($diskon, 2, ',', ''), '0'), ',') }}%. @endif</span>
        </div>
    @endif

    <div class="d-flex flex-column flex-md-row gap-2 align-items-md-center mb-3">
        <div class="kt-chips flex-grow-1 mx-md-0 px-md-0" style="min-width:0">
            <a href="{{ route('katalog.index', array_filter(['cari' => $cari, 'urut' => $urut !== 'populer' ? $urut : null])) }}"
               class="kt-chip {{ $kategoriId ? '' : 'aktif' }}">Semua</a>
            @foreach ($kategoris as $k)
                <a href="{{ route('katalog.index', array_filter(['cari' => $cari, 'kategori' => $k->id, 'urut' => $urut !== 'populer' ? $urut : null])) }}"
                   class="kt-chip {{ $kategoriId == $k->id ? 'aktif' : '' }}">{{ $k->nama_kategori }}</a>
            @endforeach
        </div>
        <div class="d-flex align-items-center justify-content-between gap-2">
            <span class="small text-muted d-md-none">{{ $barangs->total() }} barang</span>
            <form method="GET" action="{{ route('katalog.index') }}" class="d-flex align-items-center gap-2">
                @if ($cari !== '')<input type="hidden" name="cari" value="{{ $cari }}">@endif
                @if ($kategoriId)<input type="hidden" name="kategori" value="{{ $kategoriId }}">@endif
                <label for="urut" class="small text-muted text-nowrap mb-0"><i class="bx bx-sort-alt-2"></i></label>
                <select name="urut" id="urut" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Urutkan">
                    @foreach (['populer' => 'Terpopuler', 'terbaru' => 'Terbaru', 'termurah' => 'Harga termurah', 'termahal' => 'Harga termahal', 'nama' => 'Nama A–Z'] as $kode => $label)
                        <option value="{{ $kode }}" @selected($urut === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    @if ($cari !== '')
        <p class="small mb-3">Hasil untuk "<b>{{ $cari }}</b>": {{ $barangs->total() }} barang. <a href="{{ route('katalog.index') }}">Hapus pencarian</a></p>
    @endif

    @if ($barangs->isEmpty())
        <div class="card"><div class="card-body text-center py-5">
            <i class="bx bx-search-alt fs-1 text-muted"></i>
            <p class="mt-2 mb-3">Tidak ada barang yang cocok. Coba kata lain atau lihat semua kategori.</p>
            <a href="{{ route('katalog.index') }}" class="btn btn-outline-primary">Lihat semua barang</a>
        </div></div>
    @else
        <div class="row g-2 g-md-3">
            @foreach ($barangs as $b)
                <div class="col-6 col-sm-4 col-lg-3 col-xxl-2">@include('katalog._kartu')</div>
            @endforeach
        </div>
        <div class="mt-4 d-flex justify-content-center">{{ $barangs->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    @endif
@endsection
