{{-- v1.16.2: satu baris Daftar Barang. Dipakai halaman penuh dan pembaruan otomatis (BarangController@segar), jadi jangan
     bergantung pada variabel lain selain $barang (kategori, galeri, komentar.user sudah dimuat). --}}
@php($kelola = auth()->user()->can('barang.kelola'))
@php($kondisi = auth()->user()->can('stok_kondisi.lihat'))
@php($detail = route('barang.show', $barang->id))
@php($foto = $barang->galeri->map(fn ($g) => asset('storage/' . $g->file_path))->values())
@php($aktif = $barang->status === 'aktif')
@php($satuan = $barang->kategori->satuan ?? '')
<tr id="barang-{{ $barang->id }}" data-id="{{ $barang->id }}" data-sidik="{{ $barang->sidikDaftar() }}" data-stok="{{ (int) $barang->stok }}"
    data-nama="{{ $barang->nama_barang }}" class="{{ $aktif ? '' : 'brg-arsip' }}">
    <td class="brg-utama">
        <div class="d-flex align-items-center gap-3">
            @if ($foto->isNotEmpty())
                <button type="button" class="brg-foto" data-foto="{{ $foto->toJson() }}" aria-label="Lihat foto {{ $barang->nama_barang }}">
                    <img src="{{ $foto[0] }}" alt="" loading="lazy" width="44" height="44">
                    @if ($foto->count() > 1)<span>{{ $foto->count() }}</span>@endif
                </button>
            @else
                <span class="brg-foto brg-tanpa-foto" aria-hidden="true"><i class="bx bx-package"></i></span>
            @endif
            <div class="brg-nama">
                <a href="{{ $detail }}">{{ $barang->nama_barang }}</a>
                <small>{{ $barang->kode_barang }}@if ($barang->kategori) · {{ $barang->kategori->nama_kategori }}@endif</small>
                <small class="d-md-none brg-angka">{{ formatRupiah($barang->harga_jual) }}@unless ($aktif) · Arsip @endunless</small>
            </div>
        </div>
    </td>
    <td class="text-end brg-angka d-none d-lg-table-cell">{{ formatRupiah($barang->harga_beli) }}</td>
    <td class="text-end brg-angka d-none d-md-table-cell">{{ formatRupiah($barang->harga_jual) }}</td>
    <td class="text-end brg-stok">
        <div><strong class="brg-angka">{{ number_format($barang->stok, 0, ',', '.') }}</strong> {{ $satuan }}<span class="brg-selisih" aria-hidden="true"></span></div>
        @if ($aktif && $barang->stok <= 0)
            <span class="badge bg-label-danger">Habis</span>
        @elseif ($barang->is_restok)
            <span class="badge bg-label-warning" title="Stok minimal {{ $barang->stok_minimal }}">Menipis</span>
        @endif
        @if ($kondisi && ($barang->stok_second > 0 || $barang->stok_rusak > 0))
            <small class="d-block">{{ collect(['Second' => $barang->stok_second, 'Rusak' => $barang->stok_rusak])->filter(fn ($n) => $n > 0)->map(fn ($n, $k) => "$k $n")->implode(' · ') }}</small>
        @endif
    </td>
    <td class="d-none d-md-table-cell">
        @if ($kelola)
            <div class="form-check form-switch mb-1">
                <input type="checkbox" role="switch" class="form-check-input toggle-status" id="status-{{ $barang->id }}" data-ubah="status" @checked($aktif)>
                <label class="form-check-label" for="status-{{ $barang->id }}">{{ $aktif ? 'Aktif' : 'Arsip' }}</label>
            </div>
            <div class="form-check form-switch mb-0">
                <input type="checkbox" role="switch" class="form-check-input toggle-retur" id="retur-{{ $barang->id }}" data-ubah="retur" @checked($barang->retur)>
                <label class="form-check-label" for="retur-{{ $barang->id }}">{{ $barang->retur ? 'Bisa retur' : 'Tanpa retur' }}</label>
            </div>
        @else
            <span class="badge bg-label-{{ $aktif ? 'success' : 'secondary' }}">{{ $aktif ? 'Aktif' : 'Arsip' }}</span>
            <small class="d-block mt-1">{{ $barang->retur ? 'Bisa retur' : 'Tanpa retur' }}</small>
        @endif
    </td>
    <td class="text-center">
        <div class="aksi-grup">
            @include('komentar._tombol', ['jenis' => 'barang', 'subjek' => $barang, 'komentar' => $barang->komentar, 'detail' => $detail])
            <a href="{{ $detail }}" class="aksi-btn d-none d-sm-inline-flex" data-bs-toggle="tooltip" title="Lihat detail" aria-label="Detail {{ $barang->nama_barang }}"><i class="bx bx-show"></i></a>
            @if ($kelola)
                <div class="dropdown">
                    <button type="button" class="aksi-btn dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Aksi lain {{ $barang->nama_barang }}"><i class="bx bx-dots-vertical-rounded"></i></button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item" href="{{ route('barang.edit', $barang->id) }}"><i class="bx bx-edit-alt me-2"></i> Edit</a>
                        {{-- Di HP kolom Status disembunyikan, jadi saklarnya dipindah ke sini. --}}
                        <button type="button" class="dropdown-item d-md-none" data-ubah="status" data-nilai="{{ $aktif ? 'arsip' : 'aktif' }}"><i class="bx bx-archive me-2"></i> {{ $aktif ? 'Arsipkan' : 'Aktifkan' }}</button>
                        <button type="button" class="dropdown-item d-md-none" data-ubah="retur" data-nilai="{{ $barang->retur ? 0 : 1 }}"><i class="bx bx-undo me-2"></i> {{ $barang->retur ? 'Matikan retur' : 'Bisa diretur' }}</button>
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('barang.destroy', $barang->id) }}" method="POST" onsubmit="return confirm('Hapus barang ini? Data yang dihapus tidak bisa dikembalikan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dropdown-item text-danger"><i class="bx bx-trash me-2"></i> Hapus</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </td>
</tr>
