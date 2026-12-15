@extends('layouts.app_sneat')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-1">Hak Akses Role</h5>
                <small class="text-muted">
                    Centang halaman yang boleh dibuka tiap role di web gudang. Superadmin selalu punya semua izin.
                    Pengaturan ini <strong>tidak</strong> memengaruhi API yang dipakai web teknisi &amp; billing.
                </small>
            </div>
            <div class="card-body">
                @unless ($tabelSiap)
                    <div class="alert alert-warning">
                        Tabel izin belum dimigrasi; yang berlaku sekarang adalah akses bawaan. Jalankan
                        <code>php artisan migrate</code> agar pengaturan bisa disimpan.
                    </div>
                @endunless

                <div class="alert alert-info small mb-3">
                    <ul class="mb-0 ps-3">
                        <li>Login web: admin, superadmin, operator selalu boleh; role lain boleh login bila punya
                            minimal satu izin (bawaan: staff → Beranda Staff). Role tanpa izin ditolak, dan akun
                            berstatus arsip selalu ditolak.</li>
                        <li>Admin diarahkan ke Dashboard setelah login (jangan cabut izin Dashboard dari admin);
                            role lain ke halaman pertama yang diizinkan, atau ke Profil.</li>
                        <li>Izin di grup <em>Hapus data</em>, <em>Hapus akun user</em>, dan <em>Setting Bot</em> dulu
                            khusus superadmin; bawaannya tetap tidak diberikan ke role lain.</li>
                    </ul>
                </div>

                <form method="POST" action="{{ route('hak-akses.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width: 280px">Izin</th>
                                    <th class="text-center">superadmin</th>
                                    @foreach ($roles as $role)
                                        <th class="text-center">
                                            {{ $role }}
                                            <div class="small text-muted fw-normal">{{ $jumlahUser[$role] ?? 0 }} user</div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($katalog as $grup => $daftar)
                                    <tr class="table-secondary">
                                        <td colspan="{{ count($roles) + 2 }}" class="fw-semibold small text-uppercase">{{ $grup }}</td>
                                    </tr>
                                    @foreach ($daftar as $kode => $nama)
                                        <tr>
                                            <td>
                                                {{ $nama }}
                                                <div><code class="small">{{ $kode }}</code></div>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input" checked disabled title="Superadmin selalu punya semua izin">
                                            </td>
                                            @foreach ($roles as $role)
                                                @php($bawaanRole = in_array($kode, $bawaan[$role] ?? [], true))
                                                <td class="text-center">
                                                    <input type="checkbox" class="form-check-input"
                                                        name="izin[{{ $role }}][]" value="{{ $kode }}"
                                                        id="izin-{{ $role }}-{{ $kode }}"
                                                        aria-label="{{ $role }}: {{ $nama }}"
                                                        @checked(in_array($kode, $izinRole[$role] ?? [], true))
                                                        @disabled(! $tabelSiap)>
                                                    @if ($bawaanRole)
                                                        <div class="small text-muted" title="Akses lama (bawaan)">bawaan</div>
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary" @disabled(! $tabelSiap)>Simpan Hak Akses</button>
                        <a href="{{ route('hak-akses.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
