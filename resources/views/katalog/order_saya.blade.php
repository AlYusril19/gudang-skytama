@extends('layouts.katalog')
@section('judul', 'Order saya')
@section('isi')
    <h1 class="h4 mb-3">Order saya</h1>
    @if ($orders->isEmpty())
        <div class="card"><div class="card-body text-center text-muted py-5">Belum ada order. <a href="{{ route('katalog.index') }}">Mulai belanja</a></div></div>
    @else
        <div class="card"><ul class="list-group list-group-flush">
            @foreach ($orders as $o)
                <a href="{{ route('katalog.order', $o->kode) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3 py-3">
                    <div><b>{{ $o->kode }}</b><div class="small text-muted">{{ $o->created_at->format('d/m/Y H:i') }}, {{ $o->barang_count }} barang<br>{{ \App\Models\KatalogOrder::METODE_BAYAR[$o->metode_bayar] ?? $o->metode_bayar }}</div></div>
                    <div class="text-end"><span class="badge bg-{{ $o->warnaStatus() }}">{{ $o->labelStatus() }}</span><div class="small fw-semibold">{{ formatRupiah($o->total) }}</div></div>
                </a>
            @endforeach
        </ul></div>
        <div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
    @endif
@endsection
