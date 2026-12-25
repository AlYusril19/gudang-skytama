@extends('layouts.app_sneat')

{{-- v1.15: token API finance. Token baru sengaja tidak memakai kelas .alert karena .alert hilang sendiri 3,5 detik --}}
@section('content')
    @if (session('token_baru'))
        <div class="card border border-warning mb-3">
            <div class="card-body">
                <h5 class="mb-1">Token baru</h5>
                <p class="mb-2">Salin sekarang. Token ini tidak akan ditampilkan lagi.</p>
                <div class="input-group">
                    <input type="text" class="form-control font-monospace" id="tokenBaru" value="{{ session('token_baru') }}" aria-label="Token baru" readonly>
                    <button class="btn btn-outline-primary" type="button" onclick="const t = document.getElementById('tokenBaru'); t.select(); navigator.clipboard?.writeText(t.value).then(() => this.textContent = 'Tersalin');">Salin</button>
                </div>
            </div>
        </div>
    @endif
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h5 class="mb-1">Buat token</h5><small class="text-muted">Dipakai web finance untuk membaca tagihan dan pembayaran milik gudang. Token tidak bisa mengubah data.</small></div>
                <div class="card-body">
                    <form action="{{ route('integrasi-finance.store') }}" method="POST">
                        @csrf
                        <div class="mb-2"><label class="form-label" for="ifNama">Nama</label><input type="text" name="nama" id="ifNama" class="form-control" maxlength="100" value="{{ old('nama', 'Web Finance') }}" required></div>
                        <div class="mb-3"><label class="form-label" for="ifIp">IP server finance</label><input type="text" name="ip_diizinkan" id="ifIp" class="form-control" maxlength="500" value="{{ old('ip_diizinkan') }}">
                            <div class="form-text">Pisahkan dengan koma. Kosong berarti semua IP boleh.</div></div>
                        <button class="btn btn-primary">Buat token</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0">Daftar token</h5></div>
                <div class="table-responsive text-nowrap"><table class="table">
                    <thead><tr><th>Nama</th><th>IP</th><th>Terakhir dipakai</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($klien as $k)
                        <tr><td>{{ $k->nama }}</td><td>{{ $k->ip_diizinkan ?: 'Semua' }}</td><td>{{ $k->terakhir_dipakai?->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                            <td><span class="badge bg-label-{{ $k->aktif ? 'success' : 'secondary' }}">{{ $k->aktif ? 'Aktif' : 'Dicabut' }}</span></td>
                            <td>@if ($k->aktif)<form action="{{ route('integrasi-finance.cabut', $k->id) }}" method="POST" onsubmit="return confirm('Cabut token ini? Web finance tidak bisa menarik data sampai diberi token baru.')">@csrf<button class="btn btn-sm btn-outline-danger">Cabut</button></form>@endif</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center py-4">Belum ada token.</td></tr>
                    @endforelse
                    </tbody></table></div>
            </div>
            <div class="card">
                <div class="card-header"><h5 class="mb-0">50 tarikan terakhir</h5></div>
                <div class="table-responsive text-nowrap"><table class="table table-sm">
                    <thead><tr><th>Waktu</th><th>Token</th><th>Data</th><th class="text-end">Baris</th><th>IP</th></tr></thead>
                    <tbody>
                    @forelse ($log as $l)
                        <tr><td>{{ \Illuminate\Support\Carbon::parse($l->created_at)->format('d/m/Y H:i:s') }}</td><td>{{ $klien->firstWhere('id', $l->klien_id)->nama ?? '-' }}</td><td>{{ $l->endpoint }}{{ $l->status_http === 200 ? '' : ' (' . $l->status_http . ')' }}</td><td class="text-end">{{ $l->jumlah_baris }}</td><td>{{ $l->ip }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center py-4">Belum ada tarikan data.</td></tr>
                    @endforelse
                    </tbody></table></div>
            </div>
        </div>
    </div>
@endsection
