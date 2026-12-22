@extends('layouts.app_sneat')

{{-- v1.13: pengajuan penjualan/pembelian operator --}}
@section('content')
    @php($label = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'])
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5 class="mb-0">{{ $semua ? 'Persetujuan Transaksi' : 'Pengajuan Saya' }}</h5>
                <small class="text-muted">
                    {{ $semua ? 'Pengajuan penjualan & pembelian dari operator. Stok baru berubah setelah disetujui.' : 'Stok baru berubah setelah pengajuan disetujui admin.' }}
                </small>
            </div>
            <div class="d-flex gap-2">
                @can('penjualan.ajukan')
                <a href="{{ route('pengajuan.create', 'penjualan') }}" class="btn btn-primary">Ajukan Penjualan</a>
                @endcan
                @can('pembelian.ajukan')
                <a href="{{ route('pengajuan.create', 'pembelian') }}" class="btn btn-outline-primary">Ajukan Pembelian</a>
                @endcan
            </div>
        </div>
        <div class="px-3">
            <ul class="nav nav-pills flex-wrap gap-1 mb-2">
                @foreach ($label as $kode => $teks)
                    <li class="nav-item"><a class="nav-link {{ $status === $kode ? 'active' : '' }}" href="{{ route('pengajuan.index', ['status' => $kode]) }}">
                        {{ $teks }} <span class="badge {{ $status === $kode ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $jumlahPerStatus[$kode] ?? 0 }}</span></a></li>
                @endforeach
            </ul>
        </div>
        {{-- v1.14: pola tabel sama dengan Penjualan/Pembelian (kolom Diskusi, aksi ikon) --}}
        <div class="table-responsive text-nowrap">
            <table class="table table-hover tabel-transaksi">
                <thead><tr><th>No.</th><th>Customer / Supplier</th><th class="d-none d-lg-table-cell">Diajukan</th><th class="text-end">Total</th><th>{{ $status === 'menunggu' ? 'Status' : 'Diproses' }}</th><th class="text-center">Aksi</th></tr></thead>
                <tbody class="table-border-bottom-0">
                @forelse ($pengajuan as $p)
                    @php($detail = route('pengajuan.show', $p->id))
                    <tr>
                        <td>
                            <a href="{{ $detail }}" class="fw-semibold">#{{ $p->id }}</a><br>
                            <span class="badge {{ $p->jenis === 'penjualan' ? 'bg-label-primary' : 'bg-label-info' }}">{{ $p->labelJenis() }}</span>
                        </td>
                        <td>
                            <span class="fw-semibold text-body">{{ $p->jenis === 'penjualan' ? ($namaCustomer[$p->data['customer_id'] ?? 0] ?? '-') : ($namaSupplier[$p->data['supplier_id'] ?? 0] ?? '-') }}</span><br>
                            <small class="text-muted">{{ count($p->data['barang'] ?? []) }} barang · tgl {{ $p->data['tanggal'] ?? '-' }}</small>
                        </td>
                        <td class="d-none d-lg-table-cell">{{ $p->user->name ?? '-' }}<br><small class="text-muted">{{ $p->created_at->format('d/m/Y H:i') }}</small></td>
                        <td class="text-end fw-semibold">{{ formatRupiah($p->total) }}</td>
                        <td>
                            <span class="badge {{ $p->warnaStatus() }}">{{ $label[$p->status] ?? $p->status }}</span>
                            @if ($p->diproses_pada && $p->pemroses)<br><small class="text-muted">{{ $p->pemroses->name }}, {{ $p->diproses_pada->format('d/m H:i') }}</small>@endif
                        </td>
                        <td class="text-center">
                          <div class="aksi-grup">
                            @include('komentar._tombol', ['jenis' => 'pengajuan', 'subjek' => $p, 'komentar' => $p->komentar, 'detail' => $detail])
                            @if ($semua && $p->menunggu())
                                <a href="{{ $detail }}" class="btn btn-sm btn-primary">Tinjau</a>
                            @else
                                <a href="{{ $detail }}" class="aksi-btn aksi-detail" data-bs-toggle="tooltip" title="Lihat detail" aria-label="Detail pengajuan #{{ $p->id }}"><i class="bx bx-show"></i></a>
                            @endif
                          </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">Tidak ada pengajuan dengan status {{ strtolower($label[$status]) }}.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">Menampilkan {{ $pengajuan->firstItem() ?? 0 }}–{{ $pengajuan->lastItem() ?? 0 }} dari {{ $pengajuan->total() }} pengajuan</small>
            {{ $pengajuan->links() }}
        </div>
    </div>
    @include('komentar._modal')
@endsection
