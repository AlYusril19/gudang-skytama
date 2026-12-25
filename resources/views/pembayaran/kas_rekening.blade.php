@extends('layouts.app_sneat')

{{-- v1.15: kas tunai & rekening bank perusahaan --}}
@section('content')
    <div class="card mb-3">
        <div class="card-header"><h5 class="mb-1">Tambah kas atau rekening</h5>
            <small class="text-muted">Hanya kas dan rekening perusahaan untuk transaksi gudang. ShopeePay mini teller tidak dicatat di sini.</small></div>
        <div class="card-body">
            <form action="{{ route('kas-rekening.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-2"><label class="form-label" for="krJenis">Jenis</label>
                    <select name="jenis" id="krJenis" class="form-select"><option value="bank">Rekening bank</option><option value="tunai" @selected(old('jenis') === 'tunai')>Kas tunai</option></select></div>
                <div class="col-md-2"><label class="form-label" for="krNama">Nama</label><input type="text" name="nama" id="krNama" class="form-control" maxlength="100" placeholder="BCA Operasional" value="{{ old('nama') }}" required></div>
                <div class="col-md-2"><label class="form-label" for="krBank">Bank</label><input type="text" name="nama_bank" id="krBank" class="form-control" maxlength="60" placeholder="BCA" value="{{ old('nama_bank') }}" list="daftarBank"></div>
                <div class="col-md-1"><label class="form-label" for="krKode">Kode</label><input type="text" name="kode_bank" id="krKode" class="form-control" maxlength="20" placeholder="bca" value="{{ old('kode_bank') }}"></div>
                <div class="col-md-3"><label class="form-label" for="krNomor">No. rekening</label><input type="text" name="nomor_rekening" id="krNomor" class="form-control" maxlength="40" inputmode="numeric" value="{{ old('nomor_rekening') }}"></div>
                <div class="col-md-2"><label class="form-label" for="krAn">Atas nama</label><input type="text" name="atas_nama" id="krAn" class="form-control" maxlength="100" value="{{ old('atas_nama') }}"></div>
                <div class="col-12"><button class="btn btn-primary">Tambah</button></div>
                <datalist id="daftarBank"><option value="BRI"><option value="BCA"><option value="Mandiri"><option value="Seabank"></datalist>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">Kas & Rekening</h5></div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Nama</th><th>Bank</th><th>Kode</th><th>No. rekening</th><th>Atas nama</th><th>Urutan</th><th>Aktif</th><th></th></tr></thead>
                <tbody>
                @foreach ($daftar as $k)
                    @php($bank = $k->jenis === 'bank')
                    @php($kunci = $k->pembayaran_count > 0)
                    <tr>
                        <td style="min-width:150px"><form action="{{ route('kas-rekening.update', $k->id) }}" method="POST" id="kr{{ $k->id }}">@csrf @method('PUT')<input type="hidden" name="jenis" value="{{ $k->jenis }}"></form>
                            <input form="kr{{ $k->id }}" type="text" name="nama" class="form-control form-control-sm" value="{{ $k->nama }}" maxlength="100" aria-label="Nama" required></td>
                        @if ($bank)
                            <td><input form="kr{{ $k->id }}" type="text" name="nama_bank" class="form-control form-control-sm" value="{{ $k->nama_bank }}" maxlength="60" aria-label="Bank" @readonly($kunci) required></td>
                            <td><input form="kr{{ $k->id }}" type="text" name="kode_bank" class="form-control form-control-sm" value="{{ $k->kode_bank }}" maxlength="20" aria-label="Kode bank"></td>
                            <td style="min-width:150px"><input form="kr{{ $k->id }}" type="text" name="nomor_rekening" class="form-control form-control-sm" value="{{ $k->nomor_rekening }}" maxlength="40" aria-label="Nomor rekening" @readonly($kunci) required></td>
                            <td style="min-width:150px"><input form="kr{{ $k->id }}" type="text" name="atas_nama" class="form-control form-control-sm" value="{{ $k->atas_nama }}" maxlength="100" aria-label="Atas nama" required></td>
                        @else
                            <td colspan="4" class="text-muted">Kas tunai</td>
                        @endif
                        <td><input form="kr{{ $k->id }}" type="number" name="urutan" class="form-control form-control-sm" value="{{ $k->urutan }}" min="0" max="9999" style="width:75px" aria-label="Urutan"></td>
                        <td><input form="kr{{ $k->id }}" type="checkbox" name="aktif" value="1" class="form-check-input" aria-label="Aktif" @checked($k->aktif)></td>
                        <td class="text-nowrap"><button form="kr{{ $k->id }}" class="btn btn-sm btn-outline-primary">Simpan</button>
                            @if (! $kunci)
                                <form action="{{ route('kas-rekening.destroy', $k->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kas/rekening ini?')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" aria-label="Hapus"><i class="bx bx-trash"></i></button></form>
                            @endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
