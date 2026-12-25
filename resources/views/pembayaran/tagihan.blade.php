@extends('layouts.app_sneat')

{{-- v1.15: piutang & hutang milik gudang; mitra & laporan teknisi tidak ada di sini (ditagih di web teknisi) --}}
@section('content')
    @php($parameter = fn (array $ubah) => route('tagihan.index', array_filter(array_merge(['jenis' => $jenis, 'tampil' => $semua ? 'semua' : null], $ubah))))
    <div class="row g-3 mb-3">
        @foreach (['penjualan' => 'Belum dibayar customer', 'pembelian' => 'Belum dibayar ke supplier'] as $j => $judul)
            <div class="col-sm-6">
                <a href="{{ $parameter(['jenis' => $j, 'tampil' => null]) }}" class="card text-body {{ $jenis === $j ? 'border border-primary' : '' }}">
                    <div class="card-body">
                        <div class="text-muted">{{ $judul }}</div>
                        <div class="fs-4 fw-semibold">{{ formatRupiah($sisa[$j]['total']) }}</div>
                        <small class="text-muted">{{ $sisa[$j]['jumlah'] }} transaksi</small>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
            <div>
                <h5 class="mb-0">Tagihan Gudang: {{ $jenis === 'penjualan' ? 'Penjualan' : 'Pembelian' }}</h5>
                <small class="text-muted">Penjualan ke mitra dan barang laporan teknisi ada di web teknisi.</small>
            </div>
            <form method="GET" action="{{ route('tagihan.index') }}" class="d-flex gap-2">
                <input type="hidden" name="jenis" value="{{ $jenis }}">
                @if ($semua)<input type="hidden" name="tampil" value="semua">@endif
                <input type="text" name="search" class="form-control" placeholder="Cari {{ $pihak }} / nomor" aria-label="Cari {{ $pihak }} atau nomor" value="{{ $search }}">
                <button class="btn btn-outline-primary">Cari</button>
            </form>
        </div>
        <div class="px-3 pt-3">
            <ul class="nav nav-pills gap-1 mb-2">
                <li class="nav-item"><a class="nav-link {{ $semua ? '' : 'active' }}" href="{{ $parameter(['tampil' => null, 'search' => $search]) }}">Belum lunas</a></li>
                <li class="nav-item"><a class="nav-link {{ $semua ? 'active' : '' }}" href="{{ $parameter(['tampil' => 'semua', 'search' => $search]) }}">Semua</a></li>
            </ul>
        </div>
        <div class="table-responsive text-nowrap">
            <table class="table table-hover">
                <thead><tr><th>No.</th><th>{{ ucfirst($pihak) }}</th><th>Tanggal</th><th class="text-end">Tagihan</th><th class="text-end">Dibayar</th><th class="text-end">Sisa</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($daftar as $t)
                    @php($r = \App\Support\Pembayaran::ringkas($t))
                    @php([$label, $warna] = \App\Support\Pembayaran::STATUS[$r['status']])
                    <tr>
                        <td><a href="{{ route($jenis . '.show', $t->id) }}#pembayaran" class="fw-semibold">#{{ $t->id }}</a></td>
                        <td>{{ $t->$pihak->nama ?? '-' }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($t->{'tanggal_' . $jenis})->format('d/m/Y') }}</td>
                        <td class="text-end">{{ formatRupiah($r['total']) }}</td>
                        <td class="text-end">{{ $r['status'] === 'tidak_dicatat' ? '–' : formatRupiah($r['dibayar']) }}</td>
                        <td class="text-end fw-semibold">{{ $r['status'] === 'tidak_dicatat' ? '–' : formatRupiah($r['sisa']) }}</td>
                        <td><span class="badge bg-label-{{ $warna }}">{{ $label }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ $semua || $search ? 'Tidak ada transaksi.' : 'Semua tagihan sudah lunas.' }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $daftar->links() }}</div>
    </div>

    @if ($orderMitraTransfer->isNotEmpty())
        <div class="card mt-3">
            <div class="card-header"><h5 class="mb-1">Order mitra lama dengan transfer</h5>
                <small class="text-muted">Order ini dibuat sebelum semua order mitra masuk tagihan teknisi. Bila mitra sudah mentransfer, catat pembayarannya di invoice web teknisi supaya tidak ditagih dua kali.</small></div>
            <div class="table-responsive text-nowrap">
                <table class="table">
                    <thead><tr><th>Order</th><th>Mitra</th><th class="text-end">Total</th><th>Tanda lama</th><th>Bukti</th></tr></thead>
                    <tbody>
                    @foreach ($orderMitraTransfer as $o)
                        <tr>
                            <td>@can('order.lihat')<a href="{{ route('katalog-order.show', $o->id) }}">{{ $o->kode }}</a>@else{{ $o->kode }}@endcan<br><small class="text-muted">{{ $o->created_at->format('d/m/Y') }}</small></td>
                            <td>{{ $o->nama }}</td><td class="text-end">{{ formatRupiah($o->total) }}</td>
                            <td>{{ $o->status_bayar === 'lunas' ? 'Lunas' : 'Belum dibayar' }}</td><td>{{ $o->bukti_bayar ? 'Ada' : 'Tidak ada' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
