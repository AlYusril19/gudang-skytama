@extends('layouts.app_sneat')

{{-- v1.9: pengaturan katalog online --}}
@section('content')
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0">Info toko & notifikasi</h5></div>
                <div class="card-body">
                    <p class="small text-muted">Katalog: <a href="{{ route('katalog.index') }}" target="_blank">{{ route('katalog.index') }}</a></p>
                    <form action="{{ route('katalog-setting.simpan') }}" method="POST">
                        @csrf @method('PUT')
                        <div class="mb-2"><label class="form-label" for="katalog_rekening">Rekening transfer (tampil ke pembeli)</label>
                            <textarea name="katalog_rekening" id="katalog_rekening" rows="3" class="form-control" placeholder="BCA 1234567890 a.n. PT Skytama">{{ old('katalog_rekening', $setting['katalog_rekening']) }}</textarea></div>
                        <div class="mb-2"><label class="form-label" for="katalog_wa">No WhatsApp admin</label>
                            <input type="text" name="katalog_wa" id="katalog_wa" class="form-control" placeholder="08…" value="{{ old('katalog_wa', $setting['katalog_wa']) }}"></div>
                        <div class="mb-2"><label class="form-label" for="katalog_chat_id">Chat ID Telegram notifikasi order</label>
                            <input type="text" name="katalog_chat_id" id="katalog_chat_id" class="form-control" placeholder="pisahkan dengan koma bila lebih dari satu" value="{{ old('katalog_chat_id', $setting['katalog_chat_id']) }}">
                            <div class="form-text">Memakai token bot di menu Setting Bot.</div></div>
                        <div class="mb-3"><label class="form-label" for="katalog_diskon_mitra">Diskon global mitra (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="katalog_diskon_mitra" id="katalog_diskon_mitra" class="form-control" value="{{ old('katalog_diskon_mitra', $setting['katalog_diskon_mitra'] ?? 0) }}">
                            <div class="form-text">0 = mitra membayar harga jual biasa. Bisa ditimpa per mitra di tabel samping.</div></div>
                        <button class="btn btn-primary">Simpan</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header"><h5 class="mb-0">Zona ongkir</h5></div>
                <div class="card-body">
                    <p class="small text-muted">Pembeli dari kota yang tidak terdaftar tetap bisa order; ongkirnya diisi admin di detail order. Tarif hanya berlaku untuk tamu; order mitra tanpa ongkir.</p>
                    <form action="{{ route('katalog-setting.zona.store') }}" method="POST" class="row g-2 align-items-end mb-3">
                        @csrf
                        <div class="col-md-3"><label class="form-label">Kota / zona</label><input type="text" name="nama" class="form-control" maxlength="100" required></div>
                        <div class="col-md-2"><label class="form-label">Tarif kurir</label><input type="number" name="tarif" class="form-control" min="0" value="0" required></div>
                        <div class="col-md-2"><label class="form-label">Estimasi</label><input type="text" name="estimasi" class="form-control" maxlength="50" placeholder="1-2 hari"></div>
                        <div class="col-md-2"><label class="form-label">Tarif mandiri</label><input type="number" name="tarif_mandiri" class="form-control" min="0" value="0"></div>
                        <div class="col-md-3">
                            <div class="form-check"><input type="checkbox" name="kirim_mandiri" value="1" class="form-check-input" id="km_baru"><label class="form-check-label" for="km_baru">Kirim mandiri</label></div>
                            <input type="hidden" name="aktif" value="1">
                            <button class="btn btn-primary btn-sm mt-1">Tambah</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Zona</th><th>Tarif kurir</th><th>Estimasi</th><th>Mandiri</th><th>Tarif mandiri</th><th>Aktif</th><th></th></tr></thead>
                            <tbody>
                            @forelse ($zonas as $z)
                                <tr>
                                    <form action="{{ route('katalog-setting.zona.update', $z->id) }}" method="POST" id="zona{{ $z->id }}">@csrf @method('PUT')</form>
                                    <td><input form="zona{{ $z->id }}" type="text" name="nama" class="form-control form-control-sm" value="{{ $z->nama }}" required></td>
                                    <td><input form="zona{{ $z->id }}" type="number" name="tarif" class="form-control form-control-sm" min="0" value="{{ (int) $z->tarif }}" style="width:110px" required></td>
                                    <td><input form="zona{{ $z->id }}" type="text" name="estimasi" class="form-control form-control-sm" value="{{ $z->estimasi }}" style="width:100px"></td>
                                    <td><input form="zona{{ $z->id }}" type="checkbox" name="kirim_mandiri" value="1" class="form-check-input" @checked($z->kirim_mandiri)></td>
                                    <td><input form="zona{{ $z->id }}" type="number" name="tarif_mandiri" class="form-control form-control-sm" min="0" value="{{ (int) $z->tarif_mandiri }}" style="width:110px"></td>
                                    <td><input form="zona{{ $z->id }}" type="checkbox" name="aktif" value="1" class="form-check-input" @checked($z->aktif)></td>
                                    <td class="text-nowrap">
                                        <button form="zona{{ $z->id }}" class="btn btn-sm btn-outline-primary">Simpan</button>
                                        <form action="{{ route('katalog-setting.zona.destroy', $z->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus zona {{ $z->nama }}?')">@csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="bx bx-trash"></i></button></form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Belum ada zona.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">Diskon per mitra</h5></div>
                <div class="card-body">
                    <p class="small text-muted">Kosongkan untuk mengikuti diskon global ({{ (float) ($setting['katalog_diskon_mitra'] ?? 0) }}%). Isi 0 bila mitra tertentu tidak mendapat potongan.</p>
                    <form action="{{ route('katalog-setting.diskon') }}" method="POST">
                        @csrf @method('PUT')
                        <div class="table-responsive" style="max-height:420px">
                            <table class="table table-sm align-middle">
                                <thead><tr><th>Mitra</th><th>Email</th><th style="width:140px">Diskon (%)</th></tr></thead>
                                <tbody>
                                @forelse ($mitras as $m)
                                    <tr class="{{ $m->status !== 'aktif' ? 'text-muted' : '' }}">
                                        <td>{{ $m->name }}@if ($m->status !== 'aktif') <span class="badge bg-label-secondary">arsip</span>@endif</td>
                                        <td>{{ $m->email }}</td>
                                        <td><input type="number" step="0.01" min="0" max="100" name="diskon[{{ $m->id }}]" class="form-control form-control-sm"
                                                   value="{{ isset($diskonKhusus[$m->id]) ? (float) $diskonKhusus[$m->id] : '' }}" placeholder="global"></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted">Belum ada akun mitra.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        <button class="btn btn-primary btn-sm">Simpan diskon mitra</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
