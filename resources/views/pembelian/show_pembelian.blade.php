@extends('layouts.app_sneat')

{{-- v1.14: detail pembelian + diskusi (siapa pun yang boleh melihat pembelian boleh berkomentar & tag @user) --}}
@section('content')
    <div class="mb-3"><a href="{{ route('pembelian.index') }}"><i class="bx bx-chevron-left"></i> Kembali ke daftar pembelian</a></div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-1">Pembelian #{{ $pembelian->id }}</h5>
                    <small class="text-muted">Dicatat {{ $pembelian->user->name ?? '-' }} · {{ $pembelian->created_at?->format('d/m/Y H:i') }}</small>
                </div>
                <div class="card-body">
                    <dl class="row mb-3">
                        <dt class="col-sm-4">Supplier</dt><dd class="col-sm-8">{{ $pembelian->supplier->nama ?? '-' }}</dd>
                        <dt class="col-sm-4">Tanggal pembelian</dt><dd class="col-sm-8">{{ $pembelian->tanggal_pembelian }}</dd>
                        @if ($pembelian->kegiatan)
                        <dt class="col-sm-4">Kegiatan</dt><dd class="col-sm-8">{{ $pembelian->kegiatan }}</dd>
                        @endif
                    </dl>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Barang</th><th class="text-end">Jumlah</th><th class="text-end">Harga beli</th><th class="text-end">Subtotal</th></tr></thead>
                            <tbody>
                            @foreach ($pembelian->pembelianBarang as $b)
                                <tr>
                                    <td>{{ $b->barang->nama_barang ?? 'Barang #' . $b->barang_id . ' (sudah dihapus)' }}
                                        @if (($b->kondisi ?? 'normal') !== 'normal')<span class="badge bg-label-info">{{ \App\Support\KondisiStok::label($b->kondisi) }}</span>@endif</td>
                                    <td class="text-end">{{ $b->jumlah }}</td>
                                    <td class="text-end">{{ formatRupiah($b->harga_beli) }}</td>
                                    <td class="text-end">{{ formatRupiah($b->harga_beli * $b->jumlah) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end">{{ formatRupiah($pembelian->total_harga) }}</th></tr></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            @include('pembayaran._kartu', ['subjek' => $pembelian, 'jenis' => 'pembelian'])
            <div class="card">
                @php($utas = \App\Support\Diskusi::utas($pembelian))
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bx bx-message-rounded-dots me-1"></i> Diskusi</h5>
                    <span class="badge rounded-pill bg-label-primary">{{ $utas->whereNull('deleted_at')->count() }} komentar</span>
                </div>
                <div class="card-body">
                    @include('komentar._utas', ['subjek' => $pembelian, 'utas' => $utas, 'jenis' => 'pembelian'])
                </div>
            </div>
        </div>
    </div>
@endsection
