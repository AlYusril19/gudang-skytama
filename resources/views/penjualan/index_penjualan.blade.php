@extends('layouts.app_sneat')

@section('content')
    <div class="card">
        {{-- <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Barang Keluar</h5>
            @if (auth()->user()->can('penjualan.kelola'))
            <a href="{{ route('penjualan.create') }}" class="btn btn-primary mb-0">Barang Keluar</a>
            @endif
        </div> --}}
        {{-- v1.14: header — judul + jumlah di kiri; filter pencarian aktif + tombol utama rata kanan.
             Pencarian diketik di kolom cari navbar (form lama tersembunyi dihapus: ikut jadi elemen flex dan menggeser tombol). --}}
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-3 border-bottom">
            <div class="me-auto">
                <h5 class="mb-0">Daftar Penjualan</h5>
                <small class="text-muted">{{ number_format($penjualan->total(), 0, ',', '.') }} transaksi</small>
            </div>
            @if (request('search'))
                <a href="{{ route('penjualan.index') }}" class="chip-filter" title="Hapus pencarian">
                    <i class="bx bx-search"></i> “{{ \Illuminate\Support\Str::limit(request('search'), 30) }}” <i class="bx bx-x"></i>
                </a>
            @endif
            @if (auth()->user()->can('penjualan.kelola'))
            <a href="{{ route('penjualan.create') }}" class="btn btn-primary"><i class="bx bx-plus me-1"></i> Tambah Penjualan</a>
            @elseif (auth()->user()->can('penjualan.ajukan'))
            {{-- v1.13: operator mengajukan; stok berubah setelah disetujui admin --}}
            <a href="{{ route('pengajuan.create', 'penjualan') }}" class="btn btn-primary"><i class="bx bx-send me-1"></i> Ajukan Penjualan</a>
            @endif
        </div>
        {{-- v1.14: tabel gaya Sneat — Aksi = [diskusi (popup)] [detail] [menu] dalam satu rangkaian --}}
        @php($bolehKelola = auth()->user()->can('penjualan.kelola'))
        <div class="table-responsive text-nowrap">
            <table class="table table-hover tabel-transaksi">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Customer</th>
                        <th class="d-none d-sm-table-cell">Tanggal</th>
                        <th class="d-none d-md-table-cell">Barang</th>
                        <th class="text-end">Total</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="table-border-bottom-0">
                    @forelse ($penjualan as $p)
                        @php($detail = route('penjualan.show', $p->id))
                        @php($items = $p->penjualanBarang)
                        <tr>
                            <td><a href="{{ $detail }}" class="fw-semibold">#{{ $p->id }}</a><small class="d-block d-sm-none text-muted">{{ \Illuminate\Support\Carbon::parse($p->tanggal_penjualan)->translatedFormat('d M') }}</small></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar avatar-sm flex-shrink-0">
                                        <span class="avatar-initial rounded-circle bg-label-{{ ['primary','success','info','warning','danger'][($p->customer_id ?? 0) % 5] }}">{{ mb_strtoupper(mb_substr(trim($p->customer->nama ?? '?'), 0, 1)) }}</span>
                                    </div>
                                    <div class="d-flex flex-column">
                                        <span class="fw-semibold text-body">{{ $p->customer->nama ?? '-' }}</span>
                                        <small class="text-muted">oleh {{ $p->user->name ?? '-' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="d-none d-sm-table-cell">{{ \Illuminate\Support\Carbon::parse($p->tanggal_penjualan)->translatedFormat('d M Y') }}</td>
                            <td class="d-none d-md-table-cell">
                                @if ($items->isNotEmpty())
                                    @php($pertama = $items->first())
                                    <span class="d-inline-block text-truncate align-middle nama-barang">{{ $pertama->barang->nama_barang ?? 'Barang #' . $pertama->barang_id }}</span>
                                    <span class="text-muted small">× {{ $pertama->jumlah }}</span>
                                    @if ($items->count() > 1)
                                        <span class="badge-lainnya ms-1" data-bs-toggle="tooltip"
                                              title="{{ $items->skip(1)->map(fn ($b) => ($b->barang->nama_barang ?? 'Barang #' . $b->barang_id) . ' ×' . $b->jumlah)->implode(', ') }}">+{{ $items->count() - 1 }} lainnya</span>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end fw-semibold">{{ formatRupiah($p->total_harga) }}
                                @if ($bayar !== null)
                                    @php([$labelBayar, $warnaBayar] = isset($bayar[$p->id]) ? \App\Support\Pembayaran::STATUS[$bayar[$p->id]['status']] : ['Di web teknisi', 'secondary'])
                                    <br><span class="badge bg-label-{{ $warnaBayar }}">{{ $labelBayar }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                              <div class="aksi-grup">
                                @include('komentar._tombol', ['jenis' => 'penjualan', 'subjek' => $p, 'komentar' => $p->komentar, 'detail' => $detail])
                                <a href="{{ $detail }}" class="aksi-btn aksi-detail" data-bs-toggle="tooltip" title="Lihat detail" aria-label="Detail penjualan #{{ $p->id }}"><i class="bx bx-show"></i></a>
                                @if ($bayar !== null && ! \App\Support\Pembayaran::alasanTanpaStruk($bayar[$p->id] ?? null))
                                <a href="{{ route('penjualan.struk', $p->id) }}" target="_blank" rel="noopener" class="aksi-btn" data-bs-toggle="tooltip" title="Cetak struk" aria-label="Cetak struk penjualan #{{ $p->id }}"><i class="bx bx-printer"></i></a>
                                @endif
                                @if ($bolehKelola)
                                <div class="dropdown">
                                    <button type="button" class="aksi-btn dropdown-toggle hide-arrow" data-bs-toggle="dropdown" aria-label="Aksi lain #{{ $p->id }}">
                                        <i class="bx bx-dots-vertical-rounded"></i>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <form action="{{ route('penjualan.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Hapus penjualan #{{ $p->id }}? Data yang dihapus tidak bisa dikembalikan.');">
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
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                @if (request('search'))
                                    <div class="mb-1">Tidak ada penjualan untuk pencarian <b>“{{ request('search') }}”</b>.</div>
                                    <a href="{{ route('penjualan.index') }}">Hapus pencarian</a>
                                @else
                                    <div class="text-muted">Belum ada penjualan. Data yang dicatat akan tampil di sini.</div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">Menampilkan {{ $penjualan->firstItem() ?? 0 }}–{{ $penjualan->lastItem() ?? 0 }} dari {{ $penjualan->total() }} penjualan</small>
            {{ $penjualan->links() }}
        </div>
    </div>
    @include('komentar._modal')
    <hr class="my-12">
@endsection
