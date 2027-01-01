<?php

use App\Http\Controllers\AdminBerandaController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\HakAksesController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\OperatorBerandaController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PengajuanTransaksiController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// v1.9: katalog online B2B. Dimuat paling awal supaya rute ber-domain menang atas "/" panel.
require __DIR__ . '/katalog.php';

Route::get('/', [LoginController::class, 'showLoginForm'])->name('showLoginForm');


// Route::get('/', function () {
//     return view('auth.login');
// });

// Registrasi publik dimatikan (sebelumnya lewat abort(404) di RegisterController).
Auth::routes(['register' => false]);

// Panel admin: dulu satu grup `role:admin,superadmin`. Sejak v1.7 tiap rute memakai `izin:<kode>`
// (tabel permissions/role_permissions, diatur superadmin di menu Hak Akses). Izin bawaan hasil migration
// = peta lama, jadi admin & superadmin tetap membuka halaman yang sama. Superadmin selalu punya semua izin.
// Catatan urutan: resource "kelola" (berisi /create) didaftarkan SEBELUM "lihat" (berisi /{id}),
// supaya /admin/xxx/create tidak tertangkap rute show.
// Logout otomatis saat diam (public/js/sesi-diam.js). Detak butuh login; habis boleh tanpa login/CSRF.
Route::get('/sesi/detak', [\App\Http\Controllers\SesiController::class, 'detak'])->middleware(['auth', 'akun.web'])->name('sesi.detak');
Route::post('/sesi/habis', [\App\Http\Controllers\SesiController::class, 'habis'])->name('sesi.habis');

Route::group(['middleware' => ['auth', 'akun.web']], function () {
    // Route::get('/admin/dashboard', [AdminBerandaController::class, 'index'])->name('admin.index');
    Route::resource('/admin/dashboard', AdminBerandaController::class)->middleware('izin:dashboard.lihat');

    Route::resource('/admin/users', UserController::class)->middleware('izin:user.kelola');
    Route::post('/admin/users/toggle-status', [UserController::class, 'toggleStatus'])->name('user.toggleStatus')->middleware('izin:user.kelola');

    // v1.16.5: khusus superadmin, tidak bisa didelegasikan (siapa pun yang bisa mereset bisa masuk sebagai user itu)
    Route::post('/admin/users/{user}/reset-password', [UserController::class, 'resetPassword'])->whereNumber('user')->name('users.reset-password')->middleware('role:superadmin');

    Route::resource('/admin/barang', BarangController::class)->except(['index', 'show'])->middleware('izin:barang.kelola');
    Route::resource('/admin/barang', BarangController::class)->only(['index', 'show'])->middleware('izin:barang.lihat');
    Route::post('/admin/barang/toggle-status', [BarangController::class, 'toggleStatus'])->name('barang.toggleStatus')->middleware('izin:barang.kelola');
    Route::delete('/delete-image/{id}', [BarangController::class, 'deleteImage'])->name('delete-image')->middleware('izin:barang.kelola');

    Route::resource('/admin/kategori', KategoriController::class)->middleware('izin:kategori.kelola');

    Route::resource('/admin/pembelian', PembelianController::class)->except(['index', 'show'])->middleware('izin:pembelian.kelola');
    Route::resource('/admin/pembelian', PembelianController::class)->only(['index', 'show'])->middleware('izin:pembelian.lihat');
    Route::get('/admin/barang-masuk', [PembelianController::class, 'indexBarangMasuk'])->name('pembelian.indexBarangMasuk')->middleware('izin:barang_masuk.lihat');
    Route::get('/pembelian/getHargaBeli', [PembelianController::class, 'getHargaBeli'])->name('pembelian.getHargaBeli')->middleware('izin:pembelian.kelola,pembelian.ajukan');

    Route::resource('/admin/penjualan', PenjualanController::class)->except(['index', 'show'])->middleware('izin:penjualan.kelola');
    Route::resource('/admin/penjualan', PenjualanController::class)->only(['index', 'show'])->middleware('izin:penjualan.lihat');
    Route::get('/admin/penjualan/{penjualan}/struk', [PenjualanController::class, 'struk'])->whereNumber('penjualan')->name('penjualan.struk')->middleware(['izin:penjualan.lihat', 'izin:pembayaran.lihat']);
    Route::get('/admin/barang-keluar', [PenjualanController::class, 'indexBarangKeluar'])->name('penjualan.indexBarangKeluar')->middleware('izin:barang_keluar.lihat');
    Route::post('/get-harga-jual', [PenjualanController::class, 'getHargaJual'])->middleware('izin:penjualan.kelola,penjualan.ajukan');
    Route::get('/get-stok/{id}', [PenjualanController::class, 'getStok'])->middleware('izin:penjualan.kelola,penjualan.ajukan');

    // v1.13: pengajuan penjualan/pembelian operator → disetujui admin (izin per jenis dicek di controller)
    Route::prefix('/admin/pengajuan')->name('pengajuan.')->controller(PengajuanTransaksiController::class)->group(function () {
        Route::middleware('izin:penjualan.ajukan,pembelian.ajukan,transaksi.setujui')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{pengajuan}', 'show')->name('show')->whereNumber('pengajuan');
        });
        Route::middleware('izin:penjualan.ajukan,pembelian.ajukan')->group(function () {
            Route::get('/{jenis}/baru', 'create')->name('create')->whereIn('jenis', ['penjualan', 'pembelian']);
            Route::post('/{jenis}', 'store')->name('store')->whereIn('jenis', ['penjualan', 'pembelian']);
            Route::get('/{pengajuan}/ubah', 'edit')->name('edit')->whereNumber('pengajuan');
            Route::put('/{pengajuan}', 'update')->name('update')->whereNumber('pengajuan');
            Route::post('/{pengajuan}/batal', 'batal')->name('batal')->whereNumber('pengajuan');
        });
        Route::middleware('izin:transaksi.setujui')->group(function () {
            Route::post('/{pengajuan}/setujui', 'setujui')->name('setujui')->whereNumber('pengajuan');
            Route::post('/{pengajuan}/tolak', 'tolak')->name('tolak')->whereNumber('pengajuan');
        });
    });

    // v1.15: pembayaran & tagihan milik gudang (mitra & laporan teknisi ditagih di web teknisi)
    Route::controller(\App\Http\Controllers\PembayaranController::class)->middleware('izin:pembayaran.lihat')->group(function () {
        Route::get('/admin/tagihan', 'tagihan')->name('tagihan.index');
        Route::get('/admin/pembayaran/{pembayaran}/bukti', 'bukti')->whereNumber('pembayaran')->name('pembayaran.bukti');
        Route::post('/admin/pembayaran/{jenis}/{id}', 'store')->whereIn('jenis', ['penjualan', 'pembelian', 'order'])->whereNumber('id')->name('pembayaran.store')->middleware('izin:pembayaran.catat');
        Route::post('/admin/pembayaran/{pembayaran}/batal', 'batal')->whereNumber('pembayaran')->name('pembayaran.batal')->middleware('izin:pembayaran.batal');
    });
    Route::resource('/admin/kas-rekening', \App\Http\Controllers\KasRekeningController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['kas-rekening' => 'kas'])->middleware('izin:kas_rekening.kelola');

    // v1.8: stok rusak & second, barang hilang (panel gudang saja)
    Route::post('/admin/stok-kondisi', [\App\Http\Controllers\StokKondisiController::class, 'store'])->name('stok-kondisi.store')->middleware('izin:stok_kondisi.kelola');
    Route::put('/admin/stok-kondisi/harga/{barang}', [\App\Http\Controllers\StokKondisiController::class, 'hargaSecond'])->name('stok-kondisi.harga')->middleware('izin:stok_kondisi.kelola');
    Route::delete('/admin/stok-kondisi/{mutasi}', [\App\Http\Controllers\StokKondisiController::class, 'destroy'])->name('stok-kondisi.destroy')->middleware('izin:stok_kondisi.kelola');
    Route::get('/admin/stok-kondisi', [\App\Http\Controllers\StokKondisiController::class, 'index'])->name('stok-kondisi.index')->middleware('izin:stok_kondisi.lihat');
    Route::post('/admin/barang-hilang', [\App\Http\Controllers\BarangHilangController::class, 'store'])->name('barang-hilang.store')->middleware('izin:barang_hilang.kelola');
    Route::delete('/admin/barang-hilang/{mutasi}', [\App\Http\Controllers\BarangHilangController::class, 'destroy'])->name('barang-hilang.destroy')->middleware('izin:barang_hilang.kelola');
    Route::get('/admin/barang-hilang', [\App\Http\Controllers\BarangHilangController::class, 'index'])->name('barang-hilang.index')->middleware('izin:barang_hilang.lihat');

    Route::resource('/admin/customer', CustomerController::class)->middleware('izin:customer.kelola');
    Route::patch('/admin/customer/{customer}/arsip', [CustomerController::class, 'toggleArsip'])->name('customer.arsip')->middleware('izin:customer.kelola');

    // supplier.store juga dipanggil AJAX "tambah supplier cepat" dari form pembelian.
    Route::resource('/admin/supplier', SupplierController::class)->except(['store'])->middleware('izin:supplier.kelola');
    Route::resource('/admin/supplier', SupplierController::class)->only(['store'])->middleware('izin:supplier.kelola,pembelian.kelola');
    Route::resource('/admin/setting', SettingController::class)->middleware('izin:setting.kelola');

    // v1.9: order dari katalog online + pengaturan katalog (ongkir, rekening, diskon mitra).
    Route::get('/admin/order', [\App\Http\Controllers\KatalogOrderController::class, 'index'])->name('katalog-order.index')->middleware('izin:order.lihat');
    Route::get('/admin/order/{order}', [\App\Http\Controllers\KatalogOrderController::class, 'show'])->whereNumber('order')->name('katalog-order.show')->middleware('izin:order.lihat');
    Route::get('/admin/order/{order}/bukti', [\App\Http\Controllers\KatalogOrderController::class, 'bukti'])->whereNumber('order')->name('katalog-order.bukti')->middleware('izin:order.lihat');
    Route::post('/admin/order/{order}/konfirmasi', [\App\Http\Controllers\KatalogOrderController::class, 'konfirmasi'])->whereNumber('order')->name('katalog-order.konfirmasi')->middleware('izin:order.kelola');
    Route::post('/admin/order/{order}/status', [\App\Http\Controllers\KatalogOrderController::class, 'status'])->whereNumber('order')->name('katalog-order.status')->middleware('izin:order.kelola');
    Route::post('/admin/order/{order}/batal', [\App\Http\Controllers\KatalogOrderController::class, 'batal'])->whereNumber('order')->name('katalog-order.batal')->middleware('izin:order.kelola');
    Route::put('/admin/order/{order}', [\App\Http\Controllers\KatalogOrderController::class, 'update'])->whereNumber('order')->name('katalog-order.update')->middleware('izin:order.kelola');
    Route::get('/admin/katalog-setting', [\App\Http\Controllers\KatalogSettingController::class, 'index'])->name('katalog-setting.index')->middleware('izin:katalog.atur');
    Route::put('/admin/katalog-setting', [\App\Http\Controllers\KatalogSettingController::class, 'simpan'])->name('katalog-setting.simpan')->middleware('izin:katalog.atur');
    Route::put('/admin/katalog-setting/diskon-mitra', [\App\Http\Controllers\KatalogSettingController::class, 'diskonMitra'])->name('katalog-setting.diskon')->middleware('izin:katalog.atur');
    Route::post('/admin/katalog-setting/zona', [\App\Http\Controllers\KatalogSettingController::class, 'zonaSimpan'])->name('katalog-setting.zona.store')->middleware('izin:katalog.atur');
    Route::put('/admin/katalog-setting/zona/{zona}', [\App\Http\Controllers\KatalogSettingController::class, 'zonaUbah'])->whereNumber('zona')->name('katalog-setting.zona.update')->middleware('izin:katalog.atur');
    Route::delete('/admin/katalog-setting/zona/{zona}', [\App\Http\Controllers\KatalogSettingController::class, 'zonaHapus'])->whereNumber('zona')->name('katalog-setting.zona.destroy')->middleware('izin:katalog.atur');

    // Pengaturan izin per role: khusus superadmin (tidak bisa didelegasikan, supaya tidak ada yang terkunci).
    Route::get('/admin/hak-akses', [HakAksesController::class, 'index'])->name('hak-akses.index')->middleware('role:superadmin');
    Route::put('/admin/hak-akses', [HakAksesController::class, 'update'])->name('hak-akses.update')->middleware('role:superadmin');
    // v1.15: token API untuk web finance, khusus superadmin.
    Route::controller(\App\Http\Controllers\IntegrasiFinanceController::class)->middleware('role:superadmin')->group(function () {
        Route::get('/admin/integrasi-finance', 'index')->name('integrasi-finance.index');
        Route::post('/admin/integrasi-finance', 'store')->name('integrasi-finance.store');
        Route::post('/admin/integrasi-finance/{klien}/cabut', 'cabut')->whereNumber('klien')->name('integrasi-finance.cabut');
    });
    // Kesehatan server: hanya-baca; bawaan hanya superadmin (izin server.kesehatan tidak diberikan ke role lain).
    Route::get('/admin/kesehatan-server', [\App\Http\Controllers\KesehatanServerController::class, 'index'])->name('kesehatan-server.index')->middleware('izin:server.kesehatan');
    Route::get('/admin/kesehatan-server/pasang-scheduler.sh', [\App\Http\Controllers\KesehatanServerController::class, 'skripScheduler'])->name('kesehatan-server.skrip-scheduler')->middleware('izin:server.kesehatan');

    // Profil milik sendiri: semua user yang login web gudang.
    // v1.16: tema tampilan milik user sendiri (panel Atur Tampilan), tanpa izin khusus
    Route::put('/tema', [\App\Http\Controllers\TemaController::class, 'update'])->name('tema.update');
    // v1.16.3: pencarian semua isi panel; hasil disaring per izin di Support/Pencarian
    Route::get('/cari', [\App\Http\Controllers\PencarianController::class, 'index'])->middleware('throttle:cari-panel')->name('cari.index');
    Route::get('/cari/cepat', [\App\Http\Controllers\PencarianController::class, 'cepat'])->middleware('throttle:cari-panel')->name('cari.cepat');
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');
    Route::delete('/profil/foto', [ProfilController::class, 'destroyFoto'])->name('profil.foto.destroy');

    // v1.10 Pesan pribadi 1-lawan-1 (isi terenkripsi): semua user yang login web gudang, tanpa izin khusus.
    // Percakapan orang lain → 404 (dicek di PesanController).
    Route::prefix('pesan')->name('pesan.')->controller(\App\Http\Controllers\PesanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('jumlah', 'jumlah')->middleware('throttle:120,1')->name('jumlah');
        Route::post('mulai/{user}', 'mulai')->whereNumber('user')->middleware('throttle:30,1')->name('mulai');
        Route::whereNumber('percakapan')->group(function () {
            Route::get('{percakapan}', 'show')->name('show');
            Route::get('{percakapan}/baru', 'baru')->middleware('throttle:240,1')->name('baru');
            Route::post('{percakapan}', 'kirim')->middleware('throttle:60,1')->name('kirim');
        });
    });

    // v1.10 Diskusi terbuka + @mention pada data kerja. Hak akses = hak melihat datanya
    // (App\Support\Diskusi::JENIS, dicek di KomentarController), bukan izin tersendiri.
    Route::prefix('komentar')->name('komentar.')->controller(\App\Http\Controllers\KomentarController::class)->group(function () {
        Route::delete('hapus/{komentar}', 'destroy')->whereNumber('komentar')->middleware('throttle:30,1')->name('destroy');
        Route::whereIn('jenis', array_keys(\App\Support\Diskusi::JENIS))->whereNumber('id')->group(function () {
            Route::get('{jenis}/{id}', 'show')->name('show');
            Route::post('{jenis}/{id}', 'store')->middleware('throttle:30,1')->name('store');
            Route::get('{jenis}/{id}/pengguna', 'pengguna')->middleware('throttle:120,1')->name('pengguna');
        });
    });

    // v1.10 Lonceng notifikasi milik sendiri.
    Route::get('/notifikasi', [\App\Http\Controllers\NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{id}/buka', [\App\Http\Controllers\NotifikasiController::class, 'buka'])->name('notifikasi.buka');
    Route::post('/notifikasi/baca-semua', [\App\Http\Controllers\NotifikasiController::class, 'bacaSemua'])->name('notifikasi.bacaSemua');

    // v1.11 Panduan pemakaian per role: semua user yang login web gudang, hanya-baca, tanpa izin khusus.
    Route::get('/panduan', [\App\Http\Controllers\PanduanController::class, 'index'])->name('panduan.index');

    // Tujuan login operator (LoginController). Dulu rute ini tidak ada → 404.
    // Kini diarahkan ke halaman pertama yang diizinkan, atau ke profil bila belum punya izin apa pun.
    Route::get('/operator/dashboard', [ProfilController::class, 'halamanAwal'])->name('operator.dashboard');
});

Route::group(['middleware' => ['auth', 'akun.web', 'izin:beranda.staff']], function () {
    // Route untuk staff (bawaan: role staff)
    Route::get('/staff', [OperatorBerandaController::class, 'index'])->name('operator.index'); // nama dipakai layouts/app_sneat_client
});

// Dulu publik dan memuat harga_beli. Kini butuh login web gudang atau token API (katalog publik: /api/public-barang).
Route::get('/api/barangs', [BarangController::class, 'getBarangs'])->middleware('auth:web,sanctum');