@extends('layouts.app_sneat')

{{-- v1.13: detail pengajuan + tombol setujui/tolak (penyetuju) atau ubah/batal (pengaju) --}}
@section('content')
    @php($label = ['menunggu' => 'Menunggu persetujuan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'])
    @php($penjualan = $pengajuan->jenis === 'penjualan')
    <div class="mb-3"><a href="{{ route('pengajuan.index', ['status' => $pengajuan->status]) }}"><i class="bx bx-chevron-left"></i> Kembali ke daftar</a></div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h5 class="mb-1">Pengajuan {{ $pengajuan->labelJenis() }} #{{ $pengajuan->id }}</h5>
                        <small class="text-muted">Diajukan {{ $pengajuan->user->name ?? '-' }} · {{ $pengajuan->created_at->format('d/m/Y H:i') }}</small>
                    </div>
                    <span class="badge {{ $pengajuan->warnaStatus() }} fs-6">{{ $label[$pengajuan->status] ?? $pengajuan->status }}</span>
                </div>
                <div class="card-body">
                    <dl class="row mb-3">
                        <dt class="col-sm-4">{{ $penjualan ? 'Customer' : 'Supplier' }}</dt><dd class="col-sm-8">{{ $pihak ?? '(sudah dihapus)' }}</dd>
                        <dt class="col-sm-4">Tanggal {{ strtolower($pengajuan->labelJenis()) }}</dt><dd class="col-sm-8">{{ $d['tanggal'] ?? '-' }}</dd>
                        @if ($pengajuan->catatan)
                        <dt class="col-sm-4">Catatan pengaju</dt><dd class="col-sm-8" style="white-space: pre-line">{{ $pengajuan->catatan }}</dd>
                        @endif
                    </dl>

                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Barang</th><th class="text-end">Jumlah</th>
                                @if ($penjualan)<th class="text-end">Stok sekarang</th>@endif
                                <th class="text-end">{{ $penjualan ? 'Harga jual' : 'Harga beli' }}</th><th class="text-end">Subtotal</th></tr></thead>
                            <tbody>
                            @foreach ($d['barang'] as $b)
                                @php($brg = $barang[$b['barang_id']] ?? null)
                                @php($harga = $penjualan ? ($brg ? \App\Support\KondisiStok::hargaJual($brg, $b['kondisi']) : 0) : $b['harga_beli'])
                                @php($stok = $penjualan && $brg ? $brg->{\App\Support\KondisiStok::kolom($b['kondisi'])} : null)
                                <tr>
                                    <td>{{ $brg->nama_barang ?? 'Barang #' . $b['barang_id'] . ' (sudah dihapus)' }}
                                        @if ($penjualan && $b['kondisi'] !== 'normal')<span class="badge bg-label-info">{{ \App\Support\KondisiStok::label($b['kondisi']) }}</span>@endif</td>
                                    <td class="text-end">{{ $b['jumlah'] }}</td>
                                    @if ($penjualan)
                                    <td class="text-end {{ $pengajuan->menunggu() && $stok !== null && $stok < $b['jumlah'] ? 'text-danger fw-semibold' : '' }}">{{ $stok ?? '-' }}</td>
                                    @endif
                                    <td class="text-end">{{ formatRupiah($harga) }}</td>
                                    <td class="text-end">{{ formatRupiah($harga * $b['jumlah']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot><tr><th colspan="{{ $penjualan ? 4 : 3 }}" class="text-end">{{ $pengajuan->menunggu() ? 'Perkiraan total' : 'Total' }}</th><th class="text-end">{{ formatRupiah($pengajuan->total) }}</th></tr></tfoot>
                        </table>
                    </div>
                    @if ($pengajuan->menunggu() && $penjualan)
                        <small class="text-muted">Harga mengikuti harga jual saat disetujui.</small>
                    @endif
                    @if ($pengajuan->menunggu() && ! $penjualan)
                        <small class="text-muted">Saat disetujui, harga beli barang diperbarui dan harga jual ikut menyesuaikan margin lama (sama seperti input pembelian admin).</small>
                    @endif
                </div>
            </div>

            {{-- v1.14: diskusi pengaju ↔ penyetuju (hanya mereka yang bisa membuka pengajuan ini) --}}
            <div class="card mt-3">
                @php($utas = \App\Support\Diskusi::utas($pengajuan))
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bx bx-message-rounded-dots me-1"></i> Diskusi</h5>
                    <span class="badge rounded-pill bg-label-primary">{{ $utas->whereNull('deleted_at')->count() }} komentar</span>
                </div>
                <div class="card-body">
                    @include('komentar._utas', ['subjek' => $pengajuan, 'utas' => $utas, 'jenis' => 'pengajuan'])
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if ($pengajuan->status === 'disetujui')
                <div class="alert alert-success">
                    Disetujui {{ $pengajuan->pemroses->name ?? '-' }} pada {{ $pengajuan->diproses_pada?->format('d/m/Y H:i') }}.
                    Sudah tercatat sebagai {{ strtolower($pengajuan->labelJenis()) }} #{{ $pengajuan->transaksi_id }}.
                    @can($pengajuan->jenis . '.lihat')
                    <div class="mt-2"><a href="{{ route($pengajuan->jenis . '.index') }}" class="alert-link">Lihat daftar {{ strtolower($pengajuan->labelJenis()) }}</a></div>
                    @endcan
                </div>
            @elseif ($pengajuan->status === 'ditolak')
                <div class="alert alert-danger">
                    Ditolak {{ $pengajuan->pemroses->name ?? '-' }} pada {{ $pengajuan->diproses_pada?->format('d/m/Y H:i') }}.
                    <div class="mt-1" style="white-space: pre-line"><strong>Alasan:</strong> {{ $pengajuan->alasan_tolak }}</div>
                </div>
            @elseif ($pengajuan->status === 'dibatalkan')
                <div class="alert alert-secondary">Dibatalkan pengaju pada {{ $pengajuan->diproses_pada?->format('d/m/Y H:i') }}.</div>
            @endif

            @if ($bolehProses)
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="mb-2">Tinjau pengajuan</h6>
                        @if ($peringatanStok)
                            <div class="alert alert-warning py-2 small">{{ $peringatanStok }}. Pengajuan belum bisa disetujui sampai stok cukup.</div>
                        @endif
                        <form method="POST" action="{{ route('pengajuan.setujui', $pengajuan->id) }}" onsubmit="this.querySelector('button').disabled = true;">
                            @csrf
                            <button type="submit" class="btn btn-success w-100" @disabled($peringatanStok)>
                                <i class="bx bx-check me-1"></i> Setujui &amp; catat {{ strtolower($pengajuan->labelJenis()) }}
                            </button>
                        </form>
                        <hr>
                        <form method="POST" action="{{ route('pengajuan.tolak', $pengajuan->id) }}">
                            @csrf
                            <label for="alasan_tolak" class="form-label">Alasan penolakan</label>
                            <textarea name="alasan_tolak" id="alasan_tolak" rows="2" maxlength="1000" class="form-control @error('alasan_tolak') is-invalid @enderror" required>{{ old('alasan_tolak') }}</textarea>
                            @error('alasan_tolak')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <button type="submit" class="btn btn-outline-danger w-100 mt-2"><i class="bx bx-x me-1"></i> Tolak</button>
                        </form>
                    </div>
                </div>
            @elseif ($pengajuan->menunggu() && \App\Support\Pengajuan::bolehSetujui(auth()->user()) && $pengajuan->user_id === auth()->id())
                <div class="alert alert-info">Pengajuan Anda sendiri harus disetujui admin lain.</div>
            @endif

            @if ($milikSendiri)
                <div class="card">
                    <div class="card-body">
                        <p class="small text-muted mb-2">Menunggu persetujuan admin. Anda masih bisa mengubah atau membatalkannya.</p>
                        <a href="{{ route('pengajuan.edit', $pengajuan->id) }}" class="btn btn-outline-primary w-100 mb-2"><i class="bx bx-edit-alt me-1"></i> Ubah pengajuan</a>
                        <form method="POST" action="{{ route('pengajuan.batal', $pengajuan->id) }}" onsubmit="return confirm('Batalkan pengajuan ini?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary w-100">Batalkan pengajuan</button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
