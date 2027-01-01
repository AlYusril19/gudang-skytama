@extends('layouts.katalog')
@section('judul', 'Masuk mitra')
@section('isi')
    <div class="row justify-content-center"><div class="col-md-6 col-lg-4">
        <div class="card"><div class="card-body">
            <h1 class="h4 mb-1">Masuk mitra</h1>
            <p class="text-muted small">Gunakan akun yang sama dengan portal mitra Skytama. Mitra mendapat harga khusus dan bisa bayar nanti.</p>
            <form action="{{ route('katalog.masuk.proses') }}" method="POST" data-login-segar>
                @csrf
                <div class="mb-2"><label class="form-label" for="login">Email atau No HP</label>
                    <input type="text" class="form-control" id="login" name="login" required autocomplete="username" autocapitalize="none" value="{{ old('login') }}"></div>
                <div class="mb-2"><label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password"></div>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="ingat" value="1" id="ingat">
                    <label class="form-check-label" for="ingat">Ingat saya</label></div>
                <button class="btn btn-primary w-100">Masuk</button>
            </form>
            <p class="small text-muted mt-3 mb-0 text-center">Bukan mitra? Anda tetap bisa <a href="{{ route('katalog.index') }}">belanja tanpa daftar</a>.</p>
        </div></div>
    </div></div>
    <script src="{{ asset('js/login-segar.js') }}?v=1"></script>
@endsection
