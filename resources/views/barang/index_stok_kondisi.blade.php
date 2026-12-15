@extends('layouts.app_sneat')

{{-- v1.8: stok rusak & second per barang + riwayat mutasi antar kondisi --}}
@section('content')
    @php($bolehKelola = auth()->user()->can('stok_kondisi.kelola'))

    @if ($bolehKelola)
    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Catat Mutasi Stok</h5></div>
        <div class="card-body">
            <form action="{{ route('stok-kondisi.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="jenis">Jenis</label>
                    <select name="jenis" id="jenis" class="form-control" required>
                        @foreach ($jenis as $kode => $j)
                            <option value="{{ $kode }}" @selected(old('jenis') === $kode)>{{ $j['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="barang_id">Barang</label>
                    <select name="barang_id" id="barang_id" class="form-control select2" required>
                        <option value="">Pilih Barang</option>
                        @foreach ($pilihanBarang as $b)
                            <option value="{{ $b->id }}" @selected(old('barang_id') == $b->id)>{{ $b->nama_barang }} | normal {{ $b->stok }} · second {{ $b->stok_second }} · rusak {{ $b->stok_rusak }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="jumlah">Jumlah</label>
                    <input type="number" name="jumlah" id="jumlah" class="form-control" min="1" value="{{ old('jumlah', 1) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="tanggal">Tanggal</label>
                    <input type="date" name="tanggal" id="tanggal" class="form-control" value="{{ old('tanggal', date('Y-m-d')) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="keterangan">Keterangan</label>
                    <input type="text" name="keterangan" id="keterangan" class="form-control" maxlength="500" value="{{ old('keterangan') }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <small class="text-muted ms-2">Stok rusak tidak bisa dijual/dipakai. Barang rusak yang sudah diperbaiki masuk ke stok second.</small>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">Stok Rusak & Second</h5>
            <form method="GET" action="{{ route('stok-kondisi.index') }}" class="d-flex gap-2 align-items-center">
                <input type="text" name="search" class="form-control" placeholder="Cari barang" value="{{ $search }}">
                <div class="form-check text-nowrap">
                    <input class="form-check-input" type="checkbox" name="semua" value="1" id="semua" @checked($semua)>
                    <label class="form-check-label" for="semua">Semua barang</label>
                </div>
                <button class="btn btn-outline-primary" type="submit">Tampilkan</button>
            </form>
        </div>
        <div class="text-nowrap table-responsive ms-2 me-2">
            <table class="table table-striped table-sm">
                <thead>
                    <tr align="center">
                        <th>No</th>
                        <th>Barang</th>
                        <th>Stok Normal</th>
                        <th>Stok Second</th>
                        <th>Stok Rusak</th>
                        <th>Harga Jual</th>
                        <th>Harga Second</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($barangs as $b)
                        <tr>
                            <td align="center">{{ $barangs->firstItem() + $loop->index }}</td>
                            <td>{{ $b->nama_barang }} <small class="text-muted">{{ $b->kode_barang }}</small></td>
                            <td align="center">{{ $b->stok }}</td>
                            <td align="center"><span class="badge bg-label-info">{{ $b->stok_second }}</span></td>
                            <td align="center"><span class="badge bg-label-danger">{{ $b->stok_rusak }}</span></td>
                            <td align="right">{{ formatRupiah($b->harga_jual) }}</td>
                            <td>
                                @if ($bolehKelola)
                                    <form action="{{ route('stok-kondisi.harga', $b->id) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="harga_second" class="form-control form-control-sm" min="0" style="width: 130px" value="{{ $b->harga_second !== null ? (int) $b->harga_second : '' }}" placeholder="= harga jual">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Simpan</button>
                                    </form>
                                @else
                                    {{ $b->harga_second !== null ? formatRupiah($b->harga_second) : '-' }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" align="center" class="text-muted">Belum ada barang dengan stok second atau rusak.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-3">{{ $barangs->links() }}</div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Riwayat Mutasi</h5></div>
        <div class="text-nowrap table-responsive ms-2 me-2">
            <table class="table table-striped table-sm">
                <thead>
                    <tr align="center">
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th>Barang</th>
                        <th>Jumlah</th>
                        <th>Dari → Ke</th>
                        <th>User</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($mutasi as $m)
                        <tr>
                            <td align="center">{{ \Illuminate\Support\Carbon::parse($m->tanggal)->format('Y-m-d') }}</td>
                            <td>{{ \App\Support\KondisiStok::JENIS[$m->jenis]['label'] ?? $m->jenis }}</td>
                            <td>{{ $m->barang->nama_barang ?? '-' }}</td>
                            <td align="center">{{ $m->jumlah }}</td>
                            <td align="center">{{ $m->dari ? \App\Support\KondisiStok::label($m->dari) : 'luar' }} → {{ $m->ke ? \App\Support\KondisiStok::label($m->ke) : 'keluar' }}</td>
                            <td>{{ $m->user->name ?? '-' }}</td>
                            <td class="text-wrap">{{ $m->keterangan }}</td>
                            <td align="center">
                                @if ($bolehKelola)
                                    <form action="{{ route('stok-kondisi.destroy', $m->id) }}" method="POST" onsubmit="return confirm('Hapus mutasi ini? Stok akan dikembalikan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bx bx-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" align="center" class="text-muted">Belum ada mutasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-3">{{ $mutasi->links() }}</div>
    </div>
@endsection

@section('js')
<script>
    $(function () { $('.select2').select2({ width: '100%' }); });
</script>
@endsection
