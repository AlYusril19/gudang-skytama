@extends('layouts.app_sneat_client')

{{-- Beranda Staff (v1.16.1): pesan, notifikasi, dan pintasan. Pekerjaan & aksi cepat muncul bila role diberi izinnya. --}}
@section('content')
<link rel="stylesheet" href="{{ asset('css/beranda.css') }}?v={{ filemtime(public_path('css/beranda.css')) }}" />
<div class="db">
    @include('admin.partials.beranda_kepala')
    @if ($perluTindakan)
        @include('admin.partials.beranda_tugas')
    @endif

    <div class="db-tugas">
        @foreach ([
            ['bx-chat', 'primary', 'Pesan', $belumPesan ? 'Belum dibaca' : 'Semua sudah dibaca', $belumPesan, route('pesan.index')],
            ['bx-bell', 'info', 'Notifikasi', $belumNotif ? 'Belum dibaca' : 'Semua sudah dibaca', $belumNotif, route('notifikasi.index')],
            ['bx-user', 'secondary', 'Profil saya', 'Data diri, foto, password', '', route('profil.edit')],
            ['bx-book-open', 'success', 'Panduan', 'Cara memakai web gudang', '', route('panduan.index')],
        ] as [$ikon, $warna, $judul, $ket, $jumlah, $url])
        <a href="{{ $url }}">
            <span class="avatar flex-shrink-0"><span class="avatar-initial rounded bg-label-{{ $warna }}"><i class="bx {{ $ikon }}"></i></span></span>
            <span><strong>{{ $judul }}</strong><span class="db-redup">{{ $ket }}</span></span>
            @if ($jumlah)<span class="jumlah db-angka">{{ $jumlah }}</span>@endif
        </a>
        @endforeach
    </div>

    <div class="card"><div class="card-body">
        <h2>Notifikasi terbaru</h2>
        <ul class="db-daftar mt-2">
            @forelse ($notifikasi as $n)
            <li><a href="{{ route('notifikasi.buka', $n->id) }}" class="baris"><span class="isi">
                <strong>{{ $n->data['judul'] ?? 'Notifikasi' }}</strong>
                <span class="db-redup">{{ $n->data['isi'] ?? '' }}</span>
            </span><span class="kanan db-redup">{{ $n->created_at->diffForHumans() }}</span></a></li>
            @empty
            <li class="db-kosong">Belum ada notifikasi.</li>
            @endforelse
        </ul>
    </div></div>
</div>
@endsection
