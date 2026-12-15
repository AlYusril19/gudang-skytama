@extends('layouts.app_sneat')

{{-- v1.8: barang hilang dicatat dari panel; stok kondisi asal berkurang --}}
@section('content')
    @php($bolehKelola = auth()->user()->can('barang_hilang.kelola'))

    @if ($bolehKelola)
    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">Catat Barang Hilang</h5></div>
        <div class="card-body">
            <form action="{{ route('barang-hilang.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="barang_id">Barang</label>
                    <select name="barang_id" id="barang_id" class="form-control select2" required>
                        <option value="">Pilih Barang</option>
                        @foreach ($pilihanBarang as $b)
                            <option value="{{ $b->id }}" @selected(old('barang_id') == $b->id)>{{ $b->nama_barang }} | normal {{ $b->stok }} · second {{ $b->stok_second }} · rusak {{ $b->stok_rusak }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="dari">Dari stok</label>
                    <select name="dari" id="dari" class="form-control" required>
                        @foreach (\App\Support\KondisiStok::LABEL as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('dari') === $kode)>{{ $label }}</option>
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
                <div class="col-md-3">
                    <label class="form-label" for="keterangan">Keterangan</label>
                    <input type="text" name="keterangan" id="keterangan" class="form-control" maxlength="500" placeholder="mis. hilang di lokasi / nama teknisi" value="{{ old('keterangan') }}">
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">Barang Hilang <small class="text-muted">— total kerugian {{ formatRupiah($totalKerugian) }}</small></h5>
            <form method="GET" action="{{ route('barang-hilang.index') }}" class="d-flex gap-2">
                <input type="text" name="search" class="form-control" placeholder="Cari barang / user / keterangan" value="{{ $search }}">
                <input type="date" name="dari" class="form-control" value="{{ $dari }}" title="Dari tanggal">
                <input type="date" name="sampai" class="form-control" value="{{ $sampai }}" title="Sampai tanggal">
                <button class="btn btn-outline-primary" type="submit">Cari</button>
            </form>
        </div>
        <div class="text-nowrap table-responsive ms-2 me-2">
            <table class="table table-striped table-sm">
                <thead>
                    <tr align="center">
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Barang</th>
                        <th>Dari Stok</th>
                        <th>Jumlah</th>
                        <th>Kerugian</th>
                        <th>Dicatat oleh</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($hilang as $m)
                        <tr>
                            <td align="center">{{ $hilang->firstItem() + $loop->index }}</td>
                            <td align="center">{{ \Illuminate\Support\Carbon::parse($m->tanggal)->format('Y-m-d') }}</td>
                            <td>{{ $m->barang->nama_barang ?? '-' }}</td>
                            <td align="center">{{ \App\Support\KondisiStok::label($m->dari) }}</td>
                            <td align="center">{{ $m->jumlah }}</td>
                            <td align="right">{{ formatRupiah($m->harga_beli * $m->jumlah) }}</td>
                            <td>{{ $m->user->name ?? '-' }}</td>
                            <td class="text-wrap">{{ $m->keterangan }}</td>
                            <td align="center">
                                @if ($bolehKelola)
                                    <form action="{{ route('barang-hilang.destroy', $m->id) }}" method="POST" onsubmit="return confirm('Hapus catatan barang hilang ini? Stok akan dikembalikan.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bx bx-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" align="center" class="text-muted">Belum ada barang hilang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-3">{{ $hilang->links() }}</div>
    </div>
@endsection

@section('js')
<script>
    $(function () { $('.select2').select2({ width: '100%' }); });
</script>
@endsection
