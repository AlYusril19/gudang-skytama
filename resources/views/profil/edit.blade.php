@extends('layouts.app_sneat')

@section('content')
@php
    $fotoUrl = $user->photo ? \Illuminate\Support\Facades\Storage::url($user->photo) : asset('sneat/assets/img/avatars/1.png');
@endphp
<div class="row">
    <div class="col-xl-8">
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0">Profil Saya</h5>
                <small class="text-muted">Data akun milik Anda sendiri</small>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="d-flex align-items-start gap-4 mb-4">
                        <img src="{{ $fotoUrl }}" alt="Foto profil" class="d-block rounded" height="100" width="100" style="object-fit: cover" id="preview-foto">
                        <div>
                            <label for="photo" class="form-label">Foto profil</label>
                            <input type="file" class="form-control" id="photo" name="photo" accept="image/png,image/jpeg,image/gif">
                            <div class="form-text">JPG, PNG, atau GIF, maks 2 MB. Foto lama otomatis dihapus.</div>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="name">Nama</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="name" name="name" maxlength="64" value="{{ old('name', $user->name) }}" required>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="email">Email</label>
                        <div class="col-sm-9">
                            <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                            <div class="form-text">Dipakai untuk login di web gudang, teknisi, dan billing.</div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="nohp">No HP</label>
                        <div class="col-sm-9">
                            <input type="tel" class="form-control" id="nohp" name="nohp" maxlength="13" inputmode="numeric" value="{{ old('nohp', $user->nohp) }}" placeholder="085712345678">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="id_telegram">ID Telegram</label>
                        <div class="col-sm-9">
                            <input type="text" class="form-control" id="id_telegram" name="id_telegram" maxlength="15" value="{{ old('id_telegram', $user->id_telegram) }}">
                            <div class="form-text">Chat ID angka untuk notifikasi bot (bukan username).</div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="tanggal_lahir">Tanggal lahir</label>
                        <div class="col-sm-9">
                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="{{ old('tanggal_lahir', $user->tanggal_lahir) }}">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-sm-3 col-form-label" for="alamat">Alamat</label>
                        <div class="col-sm-9">
                            <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="255">{{ old('alamat', $user->alamat) }}</textarea>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <span class="col-sm-3 col-form-label">Role / status</span>
                        <div class="col-sm-9 pt-2">
                            <span class="badge bg-label-primary">{{ $user->role }}</span>
                            <span class="badge bg-label-{{ $user->status === 'aktif' ? 'success' : 'secondary' }}">{{ $user->status }}</span>
                            <div class="form-text">Role dan status hanya bisa diubah oleh admin.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Profil</button>
                </form>

                @if ($user->photo)
                    <form method="POST" action="{{ route('profil.foto.destroy') }}" class="mt-3" onsubmit="return confirm('Hapus foto profil?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus Foto</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Ganti Password</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('profil.password') }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="password_lama">Password lama</label>
                        <input type="password" class="form-control" id="password_lama" name="password_lama" autocomplete="current-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password baru</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password" required>
                        <div class="form-text">Minimal 8 karakter. Berlaku juga untuk login teknisi &amp; billing.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirmation">Ulangi password baru</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-warning">Ganti Password</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Akses Saya</h5>
            </div>
            <div class="card-body small">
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
    </div>
</div>

<script>
    document.getElementById('photo')?.addEventListener('change', function (e) {
        const f = e.target.files && e.target.files[0];
        if (f) document.getElementById('preview-foto').src = URL.createObjectURL(f);
    });
</script>
@endsection
