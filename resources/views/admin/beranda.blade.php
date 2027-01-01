@extends('layouts.app_sneat')

{{-- Dashboard panel (v1.16.1). Tiap bagian tampil sesuai izin user; datanya disiapkan AdminBerandaController@index + Support/Beranda. --}}
@section('content')
@php
    $u = auth()->user();
    $bisa = fn (string $k) => \App\Support\HakAksesGudang::boleh($u, $k);
    $bulanLalu = $awalBulan->copy()->subMonthNoOverflow();
    $acuan = $bulanLalu->translatedFormat('F');
    $keBulan = fn ($b) => route('dashboard.index', ['bulan' => $b->month, 'tahun' => $b->year]);
    $ringkasRp = fn ($n) => $n >= 1e9 ? rtrim(rtrim(number_format($n / 1e9, 2, ',', '.'), '0'), ',') . ' M'
        : ($n >= 1e6 ? rtrim(rtrim(number_format($n / 1e6, 2, ',', '.'), '0'), ',') . ' jt'
        : ($n >= 1e3 ? rtrim(rtrim(number_format($n / 1e3, 1, ',', '.'), '0'), ',') . ' rb' : (string) (int) $n));
@endphp
<link rel="stylesheet" href="{{ asset('css/beranda.css') }}?v={{ filemtime(public_path('css/beranda.css')) }}" />
<div class="db">
    @include('admin.partials.beranda_kepala')
    @include('admin.partials.beranda_tugas')

    {{-- Ringkasan bulan --}}
    <div class="db-judul-bagian">
        <h2>Ringkasan {{ $awalBulan->translatedFormat('F Y') }}</h2>
        <form action="{{ route('dashboard.index') }}" id="formDateBeranda" method="GET" class="db-bulan">
            <a href="{{ $keBulan($bulanLalu) }}" class="btn btn-icon btn-sm btn-outline-secondary" aria-label="Bulan sebelumnya"><i class="bx bx-chevron-left"></i></a>
            <select name="bulan" id="bulan" class="form-select form-select-sm" aria-label="Bulan">
                @for ($i = 1; $i <= 12; $i++)
                    <option value="{{ $i }}" @selected($bulanDipilih == $i)>{{ \Carbon\Carbon::create(2000, $i, 1)->translatedFormat('F') }}</option>
                @endfor
            </select>
            <select name="tahun" id="tahun" class="form-select form-select-sm" aria-label="Tahun">
                @for ($y = min($tahunDipilih, now()->year - 5); $y <= max($tahunDipilih, now()->year); $y++)
                    <option value="{{ $y }}" @selected($tahunDipilih == $y)>{{ $y }}</option>
                @endfor
            </select>
            @if ($bulanLewat)
                <a href="{{ $keBulan($awalBulan->copy()->addMonthNoOverflow()) }}" class="btn btn-icon btn-sm btn-outline-secondary" aria-label="Bulan berikutnya"><i class="bx bx-chevron-right"></i></a>
            @endif
        </form>
    </div>

    <div class="db-kpi">
        @if ($bisa('penjualan.lihat'))
        <a href="{{ route('penjualan.index') }}" class="card"><div class="card-body">
            <div class="nama"><span>Penjualan</span><i class="bx bx-cart"></i></div>
            <div class="nilai">{{ formatRupiah($penjualanSekarang) }}</div>
            @include('admin.partials.banding_bulan', ['nilai' => $bandingPenjualan, 'kosong' => "$acuan Rp 0"])
        </div></a>
        @endif
        @if ($bisa('pembelian.lihat'))
        <a href="{{ route('pembelian.index') }}" class="card"><div class="card-body">
            <div class="nama"><span>Pembelian</span><i class="bx bx-download"></i></div>
            <div class="nilai">{{ formatRupiah($pembelianSekarang) }}</div>
            @include('admin.partials.banding_bulan', ['nilai' => $bandingPembelian, 'netral' => true, 'kosong' => "$acuan Rp 0"])
        </div></a>
        @endif
        @if ($bisa('barang_keluar.lihat'))
        <a href="{{ route('penjualan.indexBarangKeluar', ['search' => 'perbaikan']) }}" class="card"><div class="card-body">
            <div class="nama"><span>Barang untuk perbaikan</span><i class="bx bx-wrench"></i></div>
            <div class="nilai">{{ formatRupiah($perbaikanSekarang) }}</div>
            @include('admin.partials.banding_bulan', ['nilai' => $bandingPerbaikan, 'netral' => true, 'kosong' => "$acuan Rp 0"])
        </div></a>
        @endif
        {{-- Nilai modal hanya untuk pengelola barang; yang lain cukup jumlah unitnya. --}}
        @if ($bisa('barang.kelola'))
        <a href="{{ route('barang.index', ['status' => 'aktif']) }}" class="card" title="Stok normal × harga beli; rusak, second, dan hilang tidak dihitung"><div class="card-body">
            <div class="nama"><span>Total aset</span>
                @if ($asetTerkunci)
                    <small class="db-redup" title="Angka acuan bulan ini, dikunci {{ $asetTerkunci->dicatat_pada?->format('d/m/Y H:i') }}"><i class="bx bx-lock-alt"></i> Terkunci</small>
                @elseif ($bulanLewat)
                    <small class="text-warning" title="Bulan ini belum dikunci; angkanya memakai stok saat ini"><i class="bx bx-lock-open-alt"></i> Belum dikunci</small>
                @else
                    <small class="db-redup" title="Nilai saat ini; dikunci otomatis awal bulan depan"><i class="bx bx-time-five"></i> Saat ini</small>
                @endif
            </div>
            <div class="nilai">{{ formatRupiah($totalAsset) }}</div>
            @if (is_null($bandingAsset))
                <small class="db-redup">{{ number_format($jumlahStok, 0, ',', '.') }} unit dari {{ $jumlahBarang }} barang</small>
            @else
                @include('admin.partials.banding_bulan', ['nilai' => $bandingAsset])
            @endif
        </div></a>
        @elseif ($bisa('barang.lihat'))
        <a href="{{ route('barang.index', ['status' => 'aktif']) }}" class="card"><div class="card-body">
            <div class="nama"><span>Stok normal</span><i class="bx bx-package"></i></div>
            <div class="nilai">{{ number_format($jumlahStok, 0, ',', '.') }} unit</div>
            <small class="db-redup">dari {{ $jumlahBarang }} barang aktif</small>
        </div></a>
        @endif
        @if ($bisa('stok_kondisi.lihat'))
        <a href="{{ route('stok-kondisi.index') }}" class="card"><div class="card-body">
            <div class="nama"><span>Barang rusak</span><i class="bx bx-error-alt"></i></div>
            <div class="nilai">{{ formatRupiah($totalRusak) }}</div>
            <small class="db-redup">{{ $jumlahRusak }} unit {{ $asetTerkunci ? 'saat dikunci' : 'di gudang saat ini' }}</small>
        </div></a>
        @endif
        @if ($bisa('barang_hilang.lihat'))
        <a href="{{ route('barang-hilang.index') }}" class="card"><div class="card-body">
            <div class="nama"><span>Barang hilang</span><i class="bx bx-search-alt"></i></div>
            <div class="nilai">{{ formatRupiah($totalHilang) }}</div>
            <small class="db-redup">{{ $jumlahHilang }} unit pada {{ $awalBulan->translatedFormat('F') }}</small>
        </div></a>
        @endif
    </div>

    <div class="row g-4">
        {{-- Tren 12 bulan --}}
        @if ($tren)
        <div class="col-xl-8"><div class="card"><div class="card-body">
            <div class="db-judul-bagian">
                <h2>{{ $tren['adaJual'] && $tren['adaBeli'] ? 'Penjualan dan pembelian' : ($tren['adaJual'] ? 'Penjualan' : 'Pembelian') }} 12 bulan</h2>
                @if ($tren['adaJual'] && $tren['adaBeli'])
                <div class="db-legenda db-redup"><span style="--w: var(--db-jual)">Penjualan</span><span style="--w: var(--db-beli)">Pembelian</span></div>
                @endif
            </div>
            @if ($tren['kosong'])
                <div class="db-kosong">Belum ada transaksi dalam 12 bulan ini.</div>
            @else
            <div class="db-grafik mt-4">
                <div class="db-sumbu db-angka" aria-hidden="true">
                    @for ($i = 4; $i >= 0; $i--)<span>{{ $ringkasRp($tren['puncak'] * $i / 4) }}</span>@endfor
                </div>
                <div class="db-batang">
                    @foreach ($tren['bulan'] as $b)
                    <a href="{{ route('dashboard.index', ['bulan' => $b['bulan'], 'tahun' => $b['tahun']]) }}"
                       aria-label="{{ $b['panjang'] }}{{ $tren['adaJual'] ? ', penjualan ' . formatRupiah($b['jual']) : '' }}{{ $tren['adaBeli'] ? ', pembelian ' . formatRupiah($b['beli']) : '' }}">
                        @if ($tren['adaJual'])<i style="--w: var(--db-jual); height: {{ round($b['jual'] / $tren['puncak'] * 100, 2) }}%"></i>@endif
                        @if ($tren['adaBeli'])<i style="--w: var(--db-beli); height: {{ round($b['beli'] / $tren['puncak'] * 100, 2) }}%"></i>@endif
                        <span class="db-tip db-angka"><b>{{ $b['panjang'] }}</b>
                            @if ($tren['adaJual'])<span class="d-block">Penjualan {{ formatRupiah($b['jual']) }}</span>@endif
                            @if ($tren['adaBeli'])<span class="d-block">Pembelian {{ formatRupiah($b['beli']) }}</span>@endif
                        </span>
                    </a>
                    @endforeach
                </div>
                <div class="db-nama-bulan" aria-hidden="true">
                    @foreach ($tren['bulan'] as $b)<span @class(['dipilih' => $loop->last])>{{ $b['label'] }}</span>@endforeach
                </div>
            </div>
            <details class="db-tabel mt-3">
                <summary>Lihat angkanya</summary>
                <div class="table-responsive mt-2"><table class="table table-sm db-angka mb-0">
                    <thead><tr><th>Bulan</th>@if ($tren['adaJual'])<th class="text-end">Penjualan</th>@endif @if ($tren['adaBeli'])<th class="text-end">Pembelian</th>@endif</tr></thead>
                    <tbody>
                    @foreach (array_reverse($tren['bulan']) as $b)
                        <tr><td>{{ $b['panjang'] }}</td>@if ($tren['adaJual'])<td class="text-end">{{ formatRupiah($b['jual']) }}</td>@endif @if ($tren['adaBeli'])<td class="text-end">{{ formatRupiah($b['beli']) }}</td>@endif</tr>
                    @endforeach
                    </tbody>
                </table></div>
            </details>
            @endif
        </div></div></div>
        @endif

        {{-- Barang paling banyak keluar --}}
        @if ($terlaris !== null)
        <div class="col-xl-4"><div class="card"><div class="card-body">
            <h2>Paling banyak keluar</h2>
            <span class="db-redup">Dijual dan dipakai teknisi, {{ $awalBulan->translatedFormat('F Y') }}</span>
            <ul class="db-daftar mt-2">
                @forelse ($terlaris as $b)
                <li><a href="{{ route('barang.show', $b->id) }}" class="baris"><span class="isi">
                    <strong>{{ $b->nama_barang }}</strong>
                    <span class="db-palang"><span style="width: {{ round($b->jumlah / max(1, $terlaris->max('jumlah')) * 100, 1) }}%"></span></span>
                </span><span class="kanan db-angka">{{ number_format($b->jumlah, 0, ',', '.') }} {{ $b->satuan }}</span></a></li>
                @empty
                <li class="db-kosong">Belum ada barang keluar bulan ini.</li>
                @endforelse
            </ul>
        </div></div></div>
        @endif

        @php
            $tampilPengajuan = $pengajuan !== null && ($pengajuan->isNotEmpty() || ! $bisa('transaksi.setujui'));
            $tampilStok = $stokMenipis !== null && $stokMenipis->isNotEmpty();
        @endphp
        @if ($tampilPengajuan || $tampilStok)
        <div class="col-xl-4 db-tumpuk">
        {{-- Pengajuan: antrean untuk penyetuju, milik sendiri untuk pengaju --}}
        @if ($tampilPengajuan)
        <div class="card"><div class="card-body">
            <div class="db-judul-bagian mb-0">
                <h2>{{ $bisa('transaksi.setujui') ? 'Menunggu persetujuan' : 'Pengajuan saya' }}</h2>
                <a href="{{ route('pengajuan.index') }}" class="small">Lihat semua</a>
            </div>
            <ul class="db-daftar mt-2">
                @forelse ($pengajuan as $p)
                <li><a href="{{ route('pengajuan.show', $p->id) }}" class="baris"><span class="isi">
                    <strong>{{ $p->labelJenis() }} #{{ $p->id }}</strong>
                    <span class="db-redup">{{ $bisa('transaksi.setujui') ? ($p->user->name ?? '-') . ' · ' : '' }}{{ $p->created_at->diffForHumans() }}</span>
                </span><span class="kanan db-angka">{{ formatRupiah($p->total) }}<br>
                    @unless ($bisa('transaksi.setujui'))<span class="badge {{ $p->warnaStatus() }}">{{ ucfirst($p->status) }}</span>@endunless
                </span></a></li>
                @empty
                <li class="db-kosong">Belum ada pengajuan.</li>
                @endforelse
            </ul>
        </div></div>
        @endif

        {{-- Stok menipis --}}
        @if ($tampilStok)
        <div class="card"><div class="card-body">
            <div class="db-judul-bagian mb-0">
                <h2>Stok menipis</h2>
                <a href="{{ route('barang.index', ['stok_minimal' => 'stok_minimal']) }}" class="small">Lihat semua</a>
            </div>
            <ul class="db-daftar mt-2">
                @foreach ($stokMenipis as $b)
                <li><a href="{{ route('barang.show', $b->id) }}" class="baris"><span class="isi">
                    <strong>{{ $b->nama_barang }}</strong>
                    <span class="db-redup">Minimal {{ $b->stok_minimal }} {{ $b->kategori->satuan ?? '' }}</span>
                </span><span class="kanan"><span class="badge {{ $b->stok <= 0 ? 'bg-label-danger' : 'bg-label-warning' }}">{{ $b->stok <= 0 ? 'Habis' : 'Sisa ' . $b->stok }}</span></span></a></li>
                @endforeach
            </ul>
        </div></div>
        @endif
        </div>
        @endif

        {{-- Transaksi terbaru --}}
        @if ($transaksiTerbaru !== null)
        <div class="{{ $tampilPengajuan || $tampilStok ? 'col-xl-8' : 'col-12' }}"><div class="card"><div class="card-body">
            <h2>Transaksi terbaru</h2>
            <ul class="db-daftar mt-2">
                @forelse ($transaksiTerbaru as $t)
                <li><a href="{{ $t['url'] }}" class="baris">
                    <span class="avatar avatar-sm flex-shrink-0"><span class="avatar-initial rounded bg-label-secondary"><i class="bx {{ $t['keluar'] ? 'bx-up-arrow-alt' : 'bx-down-arrow-alt' }}"></i></span></span>
                    <span class="isi">
                        <strong>{{ $t['nama'] }}</strong>
                        <span class="db-redup">{{ $t['jenis'] }} · {{ $t['oleh'] }}</span>
                    </span>
                    <span class="kanan db-angka">{{ formatRupiah($t['total']) }}<br><span class="db-redup">{{ \Carbon\Carbon::parse($t['tanggal'])->translatedFormat('j M Y') }}</span></span>
                </a></li>
                @empty
                <li class="db-kosong">Belum ada transaksi.</li>
                @endforelse
            </ul>
        </div></div></div>
        @endif
    </div>
</div>
@endsection

@section('js')
<script>
    document.querySelectorAll('#bulan, #tahun').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });
</script>
@endsection
