@extends('layouts.app_sneat')

@section('content')
@php
    $warna = ['ok' => 'success', 'peringatan' => 'warning', 'gagal' => 'danger', 'info' => 'secondary'];
    $label = ['ok' => 'OK', 'peringatan' => 'Perlu dicek', 'gagal' => 'Gagal', 'info' => 'Info'];
@endphp
<div class="row">
    <div class="col-12">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                <div>
                    <h5 class="mb-1">Kesehatan Server</h5>
                    <small class="text-muted">
                        Pemeriksaan kebutuhan server agar web gudang berjalan lancar. Halaman ini hanya membaca,
                        tidak mengubah apa pun. Diperiksa {{ now()->format('d-m-Y H:i') }}.
                    </small>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if ($panduan)
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalPanduanServer">
                            <i class="bx bx-book-open"></i> Panduan server
                        </button>
                    @endif
                    <a href="{{ route('kesehatan-server.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bx bx-refresh"></i> Periksa ulang
                    </a>
                    <a href="{{ route('kesehatan-server.index', ['online' => 1]) }}" class="btn btn-sm btn-outline-primary"
                       title="Uji koneksi keluar ke api.telegram.org (butuh beberapa detik)">
                        <i class="bx bx-wifi"></i> Cek online
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-3 mb-2">
                    <span class="badge bg-label-success fs-6">{{ $ringkas['ok'] }} OK</span>
                    <span class="badge bg-label-warning fs-6">{{ $ringkas['peringatan'] }} perlu dicek</span>
                    <span class="badge bg-label-danger fs-6">{{ $ringkas['gagal'] }} gagal</span>
                </div>
                @if ($ringkas['gagal'] === 0 && $ringkas['peringatan'] === 0)
                    <div class="alert alert-success mb-0">Semua pemeriksaan lulus.</div>
                @elseif ($ringkas['gagal'] > 0)
                    <div class="alert alert-danger mb-0">Ada {{ $ringkas['gagal'] }} hal yang harus diperbaiki agar web berjalan normal. Lihat kolom <strong>Yang perlu dilakukan</strong>.</div>
                @endif
                @if (app()->environment('production') && ! $https)
                    <div class="alert alert-warning mt-2 mb-0">Halaman ini dibuka tanpa HTTPS. Pasang sertifikat SSL agar login dan token API tidak terkirim terbuka.</div>
                @endif
            </div>
        </div>

        {{-- Arahan scheduler hanya muncul selama scheduler belum berjalan; panduan lengkap tetap ada di popup --}}
        @unless ($scheduler[0])
            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" data-arahan-scheduler>
                <div>
                    <strong><i class="bx bx-time-five"></i> Scheduler belum berjalan</strong> ({{ $scheduler[1] }}).
                    Pasang cron <code>schedule:run</code> tiap menit di server, cukup sekali.
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('kesehatan-server.skrip-scheduler') }}" class="btn btn-sm btn-warning"><i class="bx bx-download"></i> Unduh pasang-scheduler.sh</a>
                    @if ($panduan)
                        <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalPanduanServer" data-tab="scheduler">Cara pasang</button>
                    @endif
                </div>
            </div>
        @endunless

        @foreach ($grup as $nama => $baris)
            <div class="card mb-4">
                <h6 class="card-header">{{ $nama }}</h6>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th style="width: 22%">Pemeriksaan</th>
                                <th style="width: 12%">Status</th>
                                <th>Hasil</th>
                                <th style="width: 36%">Yang perlu dilakukan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($baris as $h)
                                <tr>
                                    <td>{{ $h['nama'] }}</td>
                                    <td><span class="badge bg-label-{{ $warna[$h['status']] }}">{{ $label[$h['status']] }}</span></td>
                                    <td class="text-wrap">{{ $h['pesan'] }}</td>
                                    <td class="text-wrap small">{{ $h['saran'] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach

        <div class="card mb-4">
            <div class="card-body small text-muted">
                Perintah yang sama dari terminal server: <code>php artisan server:cek</code>
                (tambah <code>--online</code> untuk uji koneksi Telegram). Hasil terminal memakai php.ini CLI,
                yang bisa berbeda dengan PHP web server.
            </div>
        </div>
    </div>
</div>

@includeWhen($panduan, 'admin.partials.panduan-server', [
    'schedulerJalan' => $scheduler[0],
    'schedulerKet' => $scheduler[1],
    'urlSkrip' => route('kesehatan-server.skrip-scheduler'),
])
@endsection
