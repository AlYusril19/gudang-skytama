@extends('layouts.katalog')
@section('judul', 'Lacak order')
@section('isi')
    <div class="row justify-content-center"><div class="col-md-6 col-lg-5">
        <div class="card"><div class="card-body">
            <h1 class="h4 mb-1">Lacak order</h1>
            <p class="text-muted small">Masukkan kode order dan nomor HP yang dipakai saat checkout.</p>
            <form action="{{ route('katalog.lacak.cari') }}" method="POST">
                @csrf
                <div class="mb-2"><label class="form-label" for="kode">Kode order</label>
                    <input type="text" class="form-control text-uppercase" id="kode" name="kode" maxlength="20" placeholder="SKY-…" required autocapitalize="characters" autocomplete="off" value="{{ old('kode') }}"></div>
                <div class="mb-3"><label class="form-label" for="hp">No HP / WhatsApp</label>
                    <input type="tel" class="form-control" id="hp" name="hp" maxlength="20" required inputmode="tel" autocomplete="tel" value="{{ old('hp') }}"></div>
                <button class="btn btn-primary w-100">Lihat order</button>
            </form>
        </div></div>
    </div></div>
@endsection
