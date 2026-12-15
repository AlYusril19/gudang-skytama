<?php

use App\Http\Controllers\Katalog\AkunMitraController;
use App\Http\Controllers\Katalog\BelanjaController;
use App\Http\Controllers\Katalog\KeranjangController;
use App\Http\Controllers\Katalog\OrderPembeliController;
use Illuminate\Support\Facades\Route;

/*
| Katalog online B2B (v1.9) — publik, tanpa login (mitra boleh login).
| Dimuat dari web.php SEBELUM rute panel: rute ber-domain harus dicocokkan lebih dulu daripada
| "/" (form login panel) yang berlaku untuk semua host.
*/
$domain = config('katalog.domain');

Route::group(array_filter([
    'domain' => $domain ?: null,
    'prefix' => $domain ? null : config('katalog.prefix', 'katalog'),
    'as' => 'katalog.',
]), function () {
    Route::get('/', [BelanjaController::class, 'index'])->name('index');
    Route::get('/barang/{barang}', [BelanjaController::class, 'show'])->whereNumber('barang')->name('show');

    Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang');
    Route::post('/keranjang', [KeranjangController::class, 'tambah'])->name('keranjang.tambah')->middleware('throttle:katalog-keranjang');
    Route::patch('/keranjang', [KeranjangController::class, 'ubah'])->name('keranjang.ubah');
    Route::delete('/keranjang/{barang}', [KeranjangController::class, 'hapus'])->whereNumber('barang')->name('keranjang.hapus');

    Route::get('/checkout', [OrderPembeliController::class, 'checkout'])->name('checkout');
    Route::post('/checkout', [OrderPembeliController::class, 'simpan'])->name('checkout.simpan')->middleware('throttle:katalog-checkout');

    Route::get('/lacak', [OrderPembeliController::class, 'lacak'])->name('lacak');
    Route::post('/lacak', [OrderPembeliController::class, 'cari'])->name('lacak.cari')->middleware('throttle:katalog-lacak');
    Route::get('/order/{kode}', [OrderPembeliController::class, 'show'])->name('order');
    Route::post('/order/{kode}/bukti', [OrderPembeliController::class, 'bukti'])->name('order.bukti')->middleware('throttle:katalog-bukti');

    Route::get('/masuk', [AkunMitraController::class, 'form'])->name('masuk');
    Route::post('/masuk', [AkunMitraController::class, 'masuk'])->name('masuk.proses')->middleware('throttle:katalog-masuk');
    Route::post('/keluar', [AkunMitraController::class, 'keluar'])->name('keluar');
    Route::get('/order-saya', [AkunMitraController::class, 'orderSaya'])->name('order-saya');
});
