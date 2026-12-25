@extends('layouts.app_sneat')

{{-- v1.9: order dari katalog online --}}
@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">Order Katalog</h5>
            <form method="GET" action="{{ route('katalog-order.index') }}" class="d-flex gap-2">
                @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <input type="text" name="search" class="form-control" placeholder="Cari kode / nama / perusahaan / HP" value="{{ $search }}">
                <button class="btn btn-outline-primary" type="submit">Cari</button>
            </form>
        </div>
        <div class="px-3">
            <ul class="nav nav-pills flex-wrap gap-1 mb-2">
                <li class="nav-item"><a class="nav-link {{ $status ? '' : 'active' }}" href="{{ route('katalog-order.index', array_filter(['search' => $search])) }}">Semua</a></li>
                @foreach (\App\Models\KatalogOrder::STATUS as $kode => $label)
                    <li class="nav-item"><a class="nav-link {{ $status === $kode ? 'active' : '' }}" href="{{ route('katalog-order.index', array_filter(['status' => $kode, 'search' => $search])) }}">
                        {{ $label }} <span class="badge bg-label-{{ \App\Models\KatalogOrder::WARNA[$kode] }} ms-1">{{ $jumlahStatus[$kode] ?? 0 }}</span></a></li>
                @endforeach
            </ul>
        </div>
        <div class="text-nowrap table-responsive ms-2 me-2">
            <table class="table table-hover">
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Pembeli</th><th>Barang</th><th>Total</th><th>Bayar</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td><a href="{{ route('katalog-order.show', $o->id) }}" class="fw-semibold">{{ $o->kode }}</a></td>
                        <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $o->nama }}@if ($o->perusahaan)<br><small class="text-muted">{{ $o->perusahaan }}</small>@endif
                            <br><span class="badge bg-label-{{ $o->user_id ? 'primary' : 'secondary' }}">{{ $o->user_id ? 'Mitra' : 'Tamu' }}</span></td>
                        <td>{{ $o->barang_count }}</td>
                        <td>{{ formatRupiah($o->total) }}@if ($o->ongkir === null && ! $o->user_id)<br><small class="text-warning">+ ongkir belum diisi</small>@endif</td>
                        <td>@if ($o->user_id || $o->metode_bayar === 'tempo')<span class="badge bg-label-info">Di web teknisi</span>
                            @elseif ($o->status_bayar === 'lunas')<span class="badge bg-label-success">Lunas</span>
                            @else<span class="badge bg-label-warning">Belum</span>@if ($o->bukti_bayar) <i class="bx bx-paperclip" title="Ada bukti transfer"></i>@endif
                            @endif</td>
                        <td><span class="badge bg-{{ $o->warnaStatus() }}">{{ $o->labelStatus() }}</span></td>
                        <td><a href="{{ route('katalog-order.show', $o->id) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada order.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $orders->links() }}</div>
    </div>
@endsection
