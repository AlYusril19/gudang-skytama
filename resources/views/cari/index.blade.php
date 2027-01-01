@extends('layouts.app_sneat')

{{-- v1.16.3: semua hasil pencarian. Tanpa ?jenis = beberapa per jenis; dengan ?jenis = satu jenis berhalaman. --}}
@php
    $pola = implode('|', array_map(fn ($k) => preg_quote(e($k), '/'), $kata));
    // teks di-escape dulu, baru kata yang cocok ditandai (entitas HTML dilewati supaya tidak terpotong)
    $sorot = fn ($t) => $pola === '' ? e($t) : preg_replace('/&(?:#\d+|\w+);(*SKIP)(*F)|(?:' . $pola . ')/iu', '<mark>$0</mark>', e($t));
@endphp

@section('content')
<div class="cari-halaman">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <h4 class="mb-0 me-auto text-break">
            @if ($q === '') Pencarian @elseif ($info) {{ $info[0] }}: “{{ $q }}” @else Hasil untuk “{{ $q }}” @endif
        </h4>
        @if ($jenis)
            <a href="{{ route('cari.index', ['q' => $q]) }}" class="btn btn-outline-secondary btn-sm"><i class="bx bx-arrow-back me-1"></i> Semua jenis</a>
        @endif
    </div>

    @if (! $cukup)
        <div class="card"><div class="card-body text-center py-5">
            <h5>Ketik minimal 2 huruf di kotak cari</h5>
            <p class="text-muted mb-0">Bisa nama atau kode barang, customer, nomor transaksi (#12), nominal, tanggal (13/12/2026), atau nama menu. Beberapa kata boleh digabung, misalnya “budi router”.</p>
        </div></div>
    @elseif ($satu ? $satu->isEmpty() : ! $grup)
        <div class="card"><div class="card-body text-center py-5">
            <h5 class="text-break">Tidak ada hasil untuk “{{ $q }}”</h5>
            <p class="text-muted mb-0">Coba kata yang lebih pendek atau kurangi jumlah katanya. Data yang tidak boleh Anda buka tidak ikut ditampilkan.</p>
        </div></div>
    @else
        @foreach ($satu ? [['jenis' => $jenis, 'label' => $info[0], 'ikon' => $info[1], 'lebih' => false, 'hasil' => $satu->items()]] : $grup as $g)
            <section class="card mb-3" aria-label="{{ $g['label'] }}">
                <div class="card-header d-flex align-items-center justify-content-between py-3">
                    <h6 class="mb-0"><i class="bx {{ $g['ikon'] }} me-1"></i> {{ $g['label'] }}
                        @if ($satu instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)<span class="text-muted fw-normal">{{ number_format($satu->total(), 0, ',', '.') }} hasil</span>@endif
                    </h6>
                    @if ($g['lebih'])<a href="{{ route('cari.index', ['q' => $q, 'jenis' => $g['jenis']]) }}" class="small">Lihat semua</a>@endif
                </div>
                <div class="cari-daftar">
                    @foreach ($g['hasil'] as $h)
                        <a href="{{ $h['url'] }}" class="cari-opsi">
                            <span class="cari-teks">
                                <span class="cari-judul">{!! $sorot($h['judul']) !!}</span>
                                @if ($h['ket'] !== '')<span class="cari-ket">{!! $sorot($h['ket']) !!}</span>@endif
                            </span>
                            @if ($h['lencana'])<span class="badge bg-label-{{ $h['warna'] }}">{{ $h['lencana'] }}</span>@endif
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
        @if ($satu){{ $satu->links($satu instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? 'pagination::bootstrap-5' : 'pagination::simple-bootstrap-5') }}@endif
    @endif
</div>
@endsection
