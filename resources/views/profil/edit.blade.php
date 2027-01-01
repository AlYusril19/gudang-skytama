@extends('layouts.app_sneat')

{{--
  Profil Saya. Tata letak sama dengan profil web Teknisi & Billing: kartu foto + identitas, tab, lalu isi tab
  (?menu=account|notification|security|akses). Klik foto = popup foto besar.
  Semua form tetap memakai route lama (profil.update, profil.password, profil.foto.destroy).
--}}
@section('content')
@php
    $fotoUrl = $user->photo ? \Illuminate\Support\Facades\Storage::url($user->photo) : asset('sneat/assets/img/avatars/1.png');
    $menu = in_array(request('menu'), ['notification', 'security', 'akses'], true) ? request('menu') : 'account';
    $tab = fn (string $kode) => route('profil.edit', ['menu' => $kode]);
@endphp

{{-- pesan sukses & error sudah ditampilkan layout app_sneat --}}
<div class="card mb-4">
    <div class="card-body d-flex flex-column flex-sm-row align-items-center gap-4">
        <button type="button" class="profil-foto-tombol" data-bs-toggle="modal" data-bs-target="#modalFotoProfil" title="Lihat foto profil" aria-label="Lihat foto profil">
            <img src="{{ $fotoUrl }}" alt="Foto profil" class="d-block rounded" height="100" width="100" id="preview-foto">
            <span class="profil-foto-zoom"><i class="bx bx-zoom-in"></i></span>
        </button>
        <div class="flex-grow-1 text-center text-sm-start">
            <h5 class="mb-1">{{ $user->name }}</h5>
            <div class="text-muted small mb-2">{{ $user->email }}</div>
            <span class="badge bg-label-primary text-capitalize">{{ $user->role }}</span>
            <span class="badge bg-label-{{ $user->status === 'aktif' ? 'success' : 'secondary' }} text-capitalize">{{ $user->status }}</span>
        </div>
        <div class="text-center text-sm-end">
            {{-- ganti foto: form kecil ke profil.update (nama & email ikut dikirim karena wajib di validasinya) --}}
            <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data" id="form-foto" class="d-inline">
                @csrf
                @method('PUT')
                <input type="hidden" name="name" value="{{ $user->name }}">
                <input type="hidden" name="email" value="{{ $user->email }}">
                <label for="photo" class="btn btn-primary mb-1" tabindex="0">
                    <i class="bx bx-upload me-1"></i> Ganti foto
                    <input type="file" id="photo" name="photo" accept="image/png,image/jpeg,image/gif" hidden>
                </label>
            </form>
            @if ($user->photo)
                <form method="POST" action="{{ route('profil.foto.destroy') }}" class="d-inline" onsubmit="return confirm('Hapus foto profil?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger mb-1"><i class="bx bx-trash me-1"></i> Hapus foto</button>
                </form>
            @endif
            <div class="small text-muted">JPG, PNG, atau GIF, maks 2 MB.<br class="d-none d-sm-inline"> Foto lama otomatis dihapus.</div>
        </div>
    </div>
</div>

<ul class="nav nav-pills flex-column flex-md-row mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $menu === 'account' ? 'active' : '' }}" href="{{ $tab('account') }}"><i class="bx bx-user me-1"></i> Akun</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $menu === 'notification' ? 'active' : '' }}" href="{{ $tab('notification') }}">
            <i class="bx bx-bell me-1"></i> Notifikasi
            @if (blank($user->id_telegram))
                <span class="badge bg-primary ms-2">New</span>
            @endif
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $menu === 'security' ? 'active' : '' }}" href="{{ $tab('security') }}"><i class="bx bx-lock-alt me-1"></i> Keamanan</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $menu === 'akses' ? 'active' : '' }}" href="{{ $tab('akses') }}"><i class="bx bx-shield-quarter me-1"></i> Akses Saya</a>
    </li>
</ul>

@if ($menu === 'account')
    <div class="card">
        <h5 class="card-header">Data akun</h5>
        <div class="card-body">
            <form method="POST" action="{{ route('profil.update') }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="name">Nama</label>
                        <input type="text" class="form-control" id="name" name="name" maxlength="64" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                        <div class="form-text">Dipakai untuk login di web gudang, teknisi, dan billing.</div>
                    </div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="nohp">No HP</label>
                        <input type="tel" class="form-control" id="nohp" name="nohp" maxlength="13" inputmode="numeric" value="{{ old('nohp', $user->nohp) }}" placeholder="085712345678">
                    </div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="alamat">Alamat</label>
                        <input type="text" class="form-control" id="alamat" name="alamat" maxlength="255" value="{{ old('alamat', $user->alamat) }}" placeholder="RT.05 RW.02 Ds. Kalikatir Kec. Gondang Mojokerto">
                    </div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="tanggal_lahir">Tanggal Lahir</label>
                        <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $user->tanggal_lahir) }}">
                    </div>
                    <div class="mb-3 col-md-6">
                        <span class="form-label d-block">Role / status</span>
                        <span class="badge bg-label-primary">{{ $user->role }}</span>
                        <span class="badge bg-label-{{ $user->status === 'aktif' ? 'success' : 'secondary' }}">{{ $user->status }}</span>
                        <div class="form-text">Role dan status hanya bisa diubah oleh admin.</div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary me-2">Simpan</button>
                    <button type="reset" class="btn btn-outline-secondary">Batal</button>
                </div>
            </form>
        </div>
    </div>
@elseif ($menu === 'notification')
    <div class="card">
        <h5 class="card-header">Notifikasi Telegram</h5>
        <div class="card-body">
            <form method="POST" action="{{ route('profil.update') }}">
                @csrf
                @method('PUT')
                {{-- nama & email wajib di profil.update; dikirim apa adanya supaya hanya ID Telegram yang berubah --}}
                <input type="hidden" name="name" value="{{ $user->name }}">
                <input type="hidden" name="email" value="{{ $user->email }}">
                <div class="row g-3">
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="id_telegram">ID Telegram</label>
                        <input type="text" class="form-control" id="id_telegram" name="id_telegram" maxlength="15" value="{{ old('id_telegram', $user->id_telegram) }}" placeholder="1234567890">
                        <div class="form-text">Chat ID angka untuk notifikasi bot (bukan username). ID akun bisa dilihat lewat bot <b>@userinfobot</b>.</div>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary me-2">Simpan</button>
                    <button type="reset" class="btn btn-outline-secondary">Batal</button>
                </div>
            </form>
        </div>
    </div>
@elseif ($menu === 'security')
    <div class="card">
        <h5 class="card-header">Ganti Password</h5>
        <div class="card-body">
            @if (($reset = \App\Support\ResetPassword::terakhir($user->id)) && ! $reset->diganti_pada)
                {{-- bukan .alert: layout menghapus semua .alert setelah beberapa detik --}}
                <div class="bg-label-warning rounded p-3 mb-4" style="color: var(--tm-teks, #566a7f) !important" role="status">Password Anda baru saja direset. Buat password sendiri dulu untuk membuka menu lain. <strong>Password lama</strong> diisi password sementara dari superadmin.</div>
            @endif
            <form method="POST" action="{{ route('profil.password') }}">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="password_lama">Password lama</label>
                        <input type="password" class="form-control" id="password_lama" name="password_lama" autocomplete="current-password" required>
                    </div>
                    <div class="w-100 m-0"></div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="password">Password baru</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password" required>
                        <div class="form-text">Minimal 8 karakter. Berlaku juga untuk login teknisi &amp; billing.</div>
                    </div>
                    <div class="mb-3 col-md-6">
                        <label class="form-label" for="password_confirmation">Ulangi password baru</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary me-2">Ganti Password</button>
                    <button type="reset" class="btn btn-outline-secondary">Batal</button>
                </div>
            </form>
        </div>
    </div>
@else
    <div class="card">
        <h5 class="card-header">Akses Saya</h5>
        <div class="card-body">
            @if ($user->role === 'superadmin')
                Superadmin: semua izin.
            @elseif (empty($izin))
                Belum ada izin halaman untuk role <strong>{{ $user->role }}</strong>.
            @else
                <ul class="mb-0 ps-3">
                    @foreach (\App\Support\HakAksesGudang::IZIN as $grup => $daftar)
                        @foreach ($daftar as $kode => $nama)
                            @if (in_array($kode, $izin, true))
                                <li>{{ $nama }}</li>
                            @endif
                        @endforeach
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
@endif

{{-- Popup foto profil --}}
<div class="modal fade" id="modalFotoProfil" tabindex="-1" aria-labelledby="judulFotoProfil" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="judulFotoProfil">{{ $user->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img src="{{ $fotoUrl }}" alt="Foto profil {{ $user->name }}" class="img-fluid rounded profil-foto-besar">
            </div>
            <div class="modal-footer">
                <label for="photo" class="btn btn-primary mb-0" data-bs-dismiss="modal"><i class="bx bx-upload me-1"></i> Ganti foto</label>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
    .profil-foto-tombol { position: relative; padding: 0; border: 0; background: none; border-radius: .5rem; cursor: zoom-in; }
    .profil-foto-tombol img { object-fit: cover; }
    .profil-foto-zoom { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; border-radius: .5rem;
        background: rgba(0, 0, 0, .35); color: #fff; font-size: 1.75rem; opacity: 0; transition: opacity .15s; }
    .profil-foto-tombol:hover .profil-foto-zoom, .profil-foto-tombol:focus-visible .profil-foto-zoom { opacity: 1; }
    .profil-foto-besar { max-height: 70vh; object-fit: contain; }
</style>

<script>
    // foto dipilih → pratinjau lalu langsung diunggah (form-foto)
    document.getElementById('photo')?.addEventListener('change', function (e) {
        const f = e.target.files && e.target.files[0];
        if (!f) return;
        document.getElementById('preview-foto').src = URL.createObjectURL(f);
        document.getElementById('form-foto').submit();
    });
</script>
@endsection
