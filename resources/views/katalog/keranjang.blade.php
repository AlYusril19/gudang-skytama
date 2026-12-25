@extends('layouts.katalog')
@section('judul', 'Keranjang')
@if ($baris)
    @section('kelasBody', 'kt-ada-aksi')
@endif
@section('isi')
    <h1 class="h4 mb-3">Keranjang</h1>
    @if (! $baris)
        <div class="card"><div class="card-body text-center py-5">
            <i class="bx bx-cart fs-1 text-muted"></i>
            <p class="mt-2 mb-3">Keranjang masih kosong. Pilih barang dari katalog untuk mulai order.</p>
            <a href="{{ route('katalog.index') }}" class="btn btn-primary">Lihat katalog</a>
        </div></div>
    @else
        <form action="{{ route('katalog.keranjang.ubah') }}" method="POST" id="formKeranjang">
            @csrf @method('PATCH')
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card">
                        <ul class="list-group list-group-flush">
                            @foreach ($baris as $r)
                                @php($foto = $r['barang']->galeri->first())
                                <li class="list-group-item d-flex gap-3 py-3">
                                    <a href="{{ route('katalog.show', $r['barang']->id) }}" class="flex-shrink-0 border rounded overflow-hidden bg-white" style="width:72px;height:72px" tabindex="-1" aria-hidden="true">
                                        @if ($foto)
                                            <img src="{{ asset('storage/' . $foto->file_path) }}" style="width:100%;height:100%;object-fit:contain" alt="">
                                        @else
                                            <div class="kt-img-kosong fs-4" style="height:100%"><i class="bx bx-chip"></i></div>
                                        @endif
                                    </a>
                                    <div class="flex-grow-1" style="min-width:0">
                                        <div class="d-flex justify-content-between gap-2">
                                            <a href="{{ route('katalog.show', $r['barang']->id) }}" class="kt-nama" style="min-height:0">{{ $r['barang']->nama_barang }}</a>
                                            <button type="submit" form="hapus{{ $r['barang']->id }}" class="btn btn-sm btn-icon text-muted flex-shrink-0" aria-label="Hapus {{ $r['barang']->nama_barang }}"><i class="bx bx-trash"></i></button>
                                        </div>
                                        <div class="small text-muted">{{ formatRupiah($r['harga']) }} / {{ $r['barang']->kategori?->satuan ?? 'pcs' }}</div>
                                        @if ($r['kurang'])
                                            <div class="small text-danger">Stok tersedia hanya {{ $r['tersedia'] }}. Kurangi jumlahnya.</div>
                                        @endif
                                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2">
                                            <div class="kt-qty kt-qty-sm {{ $r['kurang'] ? 'border-danger' : '' }}" data-kirim="1">
                                                <button type="button" data-langkah="-1" aria-label="Kurangi">−</button>
                                                <input type="number" name="jumlah[{{ $r['barang']->id }}]" value="{{ $r['jumlah'] }}" min="1" max="{{ max($r['tersedia'], $r['jumlah']) }}"
                                                       onchange="this.form.submit()" aria-label="Jumlah {{ $r['barang']->nama_barang }}">
                                                <button type="button" data-langkah="1" aria-label="Tambah">+</button>
                                            </div>
                                            <span class="kt-harga">{{ formatRupiah($r['subtotal']) }}</span>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <a href="{{ route('katalog.index') }}" class="btn btn-link px-0 mt-2"><i class="bx bx-plus"></i> Tambah barang lain</a>
                </div>
                <div class="col-lg-4">
                    <div class="kt-aksi px-3 py-2 p-md-3">
                        <div class="d-flex align-items-center justify-content-between gap-3">
                            <div style="min-width:0">
                                <div class="small text-muted">Subtotal {{ count($baris) }} barang<span class="d-none d-md-inline">{{ $mitra ? '' : ', belum termasuk ongkir' }}</span></div>
                                <div class="fs-5 kt-harga">{{ formatRupiah($subtotal) }}</div>
                                @if ($diskon > 0 && $totalNormal > $subtotal)<div class="small" style="color:var(--kt-teal)">Hemat {{ formatRupiah($totalNormal - $subtotal) }}</div>@endif
                            </div>
                            <button class="btn btn-primary px-4 d-md-none" style="height:44px" name="lanjut" value="1" @disabled($adaMasalah)>Checkout</button>
                        </div>
                        <button class="btn btn-primary w-100 mt-3 d-none d-md-block" name="lanjut" value="1" @disabled($adaMasalah)>Lanjut ke checkout</button>
                    </div>
                </div>
            </div>
        </form>
        @foreach ($baris as $r)
            <form id="hapus{{ $r['barang']->id }}" action="{{ route('katalog.keranjang.hapus', $r['barang']->id) }}" method="POST" class="d-none">@csrf @method('DELETE')</form>
        @endforeach
    @endif
@endsection
