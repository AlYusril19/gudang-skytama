<?php

use App\Http\Controllers\Auth\LoginApiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\SendMessageTelegram;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware(['auth:sanctum', 'akun.aktif'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('/login', [LoginController::class, 'apiLogin']);

// V2
Route::prefix('auth')->group(function () {

    Route::post('/login', [LoginApiController::class, 'authLogin']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/me', [LoginApiController::class, 'me'])->middleware('akun.aktif');

        // Tanpa cek status: akun yang baru dinonaktifkan tetap bisa mencabut tokennya sendiri.
        Route::post('/logout', [LoginApiController::class, 'logoutApi']);

    });

});

// Route::middleware('auth:sanctum')->put('/user/update', [UserController::class, 'apiUpdate']);

// akun.aktif: token akun nonaktif ditolak 401. bukan.mitra: akun mitra tidak boleh mengubah stok (403).
Route::group(['middleware' => ['auth:sanctum', 'akun.aktif']], function () {
    Route::get('/get-barang', [BarangController::class, 'getBarangs']);
    Route::get('/get-barang-global', [BarangController::class, 'getBarangsGlobal']);
    Route::get('/get-barang-kembali', [BarangController::class, 'getBarangsKembali']);
    Route::get('/get-barang-second', [BarangController::class, 'getBarangsSecondApi']); // v1.8: stok second untuk teknisi
    Route::get('/get-customer', [CustomerController::class, 'getCustomers']);
    Route::get('/get-user-admin', [UserController::class, 'apiUserAdmin']);
    Route::get('/get-user/{id}', [UserController::class, 'apiUser']);
    Route::put('/user/update', [UserController::class, 'apiUserUpdate']);
    Route::put('/user/profile-update', [UserController::class, 'apiUserProfilUpdate']);
    Route::get('/get-teknisi/{id}', [UserController::class, 'apiTeknisi']);
    Route::get('/get-helper/{id}', [UserController::class, 'apiHelper']);
    Route::get('/get-username/{name}', [UserController::class, 'apiUsername']);
    Route::post('/penjualan', [PenjualanController::class, 'storeApi'])->middleware('bukan.mitra');
    Route::post('/penjualan-destroy', [PenjualanController::class, 'destroyApi'])->middleware('bukan.mitra');
    Route::get('/get-penjualan/{id}', [PenjualanController::class, 'getPenjualanApi']);
    Route::get('/get-penjualan-by-id/{id}', [PenjualanController::class, 'getPenjualanApiById']);
    Route::get('/get-penjualan-mitra/{id}', [PenjualanController::class, 'getPenjualanMitraApi']);
    Route::post('/pembelian', [PembelianController::class, 'storeApi'])->middleware('bukan.mitra');
    Route::post('/pembelian-destroy', [PembelianController::class, 'destroyApi'])->middleware('bukan.mitra');
    Route::post('/send-message', [SendMessageTelegram::class, 'sendMessageApi']);
    Route::post('/send-photo', [SendMessageTelegram::class, 'sendPhotoApi']);
    Route::get('/get-pembelian/{id}', [PembelianController::class, 'getPembelianApi']);

    // Tambahan v1.7 (baru, tidak mengubah endpoint lama) — lihat docs/API.md §14
    Route::get('/get-barang/{id}', [BarangController::class, 'getBarangById'])->whereNumber('id');
    Route::get('/get-stok-minim', [BarangController::class, 'getStokMinim']);
    Route::get('/get-kategori', [KategoriController::class, 'getKategoris']);
    Route::get('/get-supplier', [SupplierController::class, 'getSuppliers']);
    Route::get('/get-penjualan-by-ids', [PenjualanController::class, 'getPenjualanApiByIds']);

    // v1.9.2: daftar akun mitra supaya teknisi/billing bisa mengelola mitra yang belum pernah login (docs/API.md §7.9)
    Route::get('/get-user-mitra', [UserController::class, 'apiUserMitra'])->middleware('bukan.mitra');
});

// v1.15: API baca untuk web finance (docs/API-FINANCE-V1.md). Token klien khusus, bukan token login user.
Route::prefix('finance/v1')->withoutMiddleware('throttle:api')->controller(\App\Http\Controllers\Api\FinanceController::class)->group(function () {
    Route::middleware(['token.finance', 'throttle:finance'])->group(function () {
        Route::get('/tagihan/{jenis}', 'tagihan')->whereIn('jenis', ['penjualan', 'pembelian']);
        Route::get('/tagihan/{jenis}/aktif', 'tagihanAktif')->whereIn('jenis', ['penjualan', 'pembelian']);
        Route::get('/uang-{arah}', 'uang')->whereIn('arah', ['masuk', 'keluar']);
        Route::get('/uang-{arah}/{id}', 'uangSatu')->whereIn('arah', ['masuk', 'keluar'])->whereNumber('id');
        Route::get('/rekening', 'rekening');
        Route::get('/ringkasan', 'ringkasan');
    });
    Route::get('/berkas/{pembayaran}', 'berkas')->whereNumber('pembayaran')->middleware(['signed', 'throttle:60,1'])->name('finance.berkas');
});

// Cek koneksi dari aplikasi lain (teknisi/billing), tanpa token dan tanpa data sensitif.
Route::get('/ping', fn () => response()->json(['success' => true, 'app' => 'gudang', 'time' => now()->toIso8601String()]));
    Route::get('/public-barang', [BarangController::class, 'getBarangsPublic']);
    // Route::get('/get-username/{name}', [UserController::class, 'apiUsername']);
