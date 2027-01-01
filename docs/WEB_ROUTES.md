# Rute Web (Panel Admin) — Web Gudang

Rute di [routes/web.php](../routes/web.php) memakai middleware grup `web` (session, cookie terenkripsi,
**CSRF**). Semua form/AJAX `POST`, `PUT`, `PATCH`, `DELETE` wajib menyertakan token CSRF
(`@csrf` di form, atau `_token` / header `X-CSRF-TOKEN` pada AJAX).

> Sejak v1.7 `php artisan route:list` berfungsi (registrasi dimatikan lewat `Auth::routes(['register' => false])`).

---

## 1. Rute publik & autentikasi

| Method | URI | Nama | Handler | Keterangan |
|---|---|---|---|---|
| GET | `/` | `showLoginForm` | `LoginController@showLoginForm` | Jika sudah login: admin/superadmin → `/admin/dashboard`, operator → `/operator/dashboard`; selain itu tampil `auth.login` |
| GET | `/login` | `login` | `LoginController@showLoginForm` | dari `Auth::routes()` |
| POST | `/login` | – | `LoginController@login` | Validasi `email`, `password`; redirect sesuai role (lihat bawah) |
| POST | `/logout` | `logout` | `LoginController@logout` | `Auth::logout()` lalu redirect `/` |
| GET | `/sesi/detak` | `sesi.detak` | `SesiController@detak` | v1.12: `auth` + `akun.web`. Dipanggil `public/js/sesi-diam.js` saat user aktif (≥ 60 detik sekali); JSON `{token, batas}` (token CSRF terbaru) |
| GET | `/cari?q=&jenis=` | `cari.index` | `PencarianController@index` | v1.16.3: `auth` + `akun.web`, tanpa izin khusus; hasil disaring per izin. Tanpa `jenis` = 8 per jenis; dengan `jenis` = 30/halaman |
| GET | `/cari/cepat?q=` | `cari.cepat` | `PencarianController@cepat` | v1.16.3: JSON untuk dropdown kotak cari, 4 per jenis. Batas 240/menit per user (`throttle:cari-panel`) |
| PUT | `/tema` | `tema.update` | `TemaController@update` | v1.16: `auth` + `akun.web`, tanpa izin khusus. Simpan tema milik sendiri: `tema`, `warna` (`#rrggbb`), `kulit`, `sisi`, `menu`, `bar`, `isi` (sebagian boleh), atau `bawaan=true`. JSON `{isi, atribut}`; nilai asing → 422 |
| POST | `/sesi/habis` | `sesi.habis` | `SesiController@habis` | v1.12: logout otomatis saat diam → `/login` + pesan. **Dikecualikan dari CSRF** (token bisa sudah kedaluwarsa; akibat terburuk user keluar dari sesinya sendiri) |
| GET/POST | `/register` | – | – | **Dinonaktifkan** (`register => false`) — 404 |
| GET | `/password/reset` | `password.request` | `ForgotPasswordController@showLinkRequestForm` | Laravel UI standar |
| POST | `/password/email` | `password.email` | `ForgotPasswordController@sendResetLinkEmail` | butuh konfigurasi mail |
| GET | `/password/reset/{token}` | `password.reset` | `ResetPasswordController@showResetForm` | |
| POST | `/password/reset` | `password.update` | `ResetPasswordController@reset` | |
| GET/POST | `/password/confirm` | `password.confirm` | `ConfirmPasswordController` | |

**Redirect setelah login (`POST /login`)**

| Role | Hasil |
|---|---|
| `admin`, `superadmin` | `redirect()->intended('/admin/dashboard')` |
| `operator` | `redirect()->intended('/operator/dashboard')` → sejak v1.7 diteruskan ke halaman pertama yang diizinkan, atau `/profil` (dulu 404) |
| role lain yang punya minimal satu izin (bawaan `staff`) — v1.7 | `redirect()->intended('/operator/dashboard')` → staff ke `/staff` |
| role lain tanpa izin (bawaan `magang`, `mitra`) | kembali ke form login dengan pesan *Permission Denied…*; sejak v1.7 **session dikeluarkan** (dulu tetap login, S9) |
| akun berstatus selain `aktif` (v1.7) | kembali ke form login: *Akun Anda tidak aktif. Hubungi admin gudang.*; tidak login |
| kredensial salah | kembali ke form dengan *The provided credentials do not match our records.* |

---

## 2. Panel admin — middleware `auth` + `izin:<kode>` (v1.7)

Semua rute panel, profil, dan `/staff` juga memakai middleware `akun.web` ([`AkunWebAktif`](../app/Http/Middleware/AkunWebAktif.php)):
session milik akun yang diarsipkan atau role yang izinnya habis dikeluarkan ke `/login`.

Sampai v1.6 seluruh panel berada di satu grup `role:admin,superadmin`. Sejak v1.7 tiap rute memakai
[`IzinMiddleware`](../app/Http/Middleware/IzinMiddleware.php) `izin:<kode>` (lihat [HAK_AKSES.md](HAK_AKSES.md)).
Izin bawaan hasil migration = akses lama (admin & superadmin semua halaman panel; staff `/staff`), dan
superadmin selalu punya semua izin. Belum login → redirect `login`; tanpa izin → **403** "Anda tidak memiliki
akses ke halaman ini." (sama dengan `RoleMiddleware`; sebelum v1.7 redirect ke `/unauthorized` → 404).

| Izin | Rute |
|---|---|
| `dashboard.lihat` | `dashboard.*` |
| `barang.lihat` / `barang.kelola` | `barang.index`, `barang.show` / sisanya + `barang.toggleStatus`, `delete-image` |
| `kategori.kelola` | `kategori.*` |
| `pembelian.lihat` / `pembelian.kelola` | `pembelian.index`, `pembelian.show` / sisanya + `pembelian.getHargaBeli` |
| `penjualan.lihat` / `penjualan.kelola` | `penjualan.index`, `penjualan.show`, `penjualan.struk` (+ `pembayaran.lihat`) / sisanya + `/get-harga-jual`, `/get-stok/{id}` |
| `barang_masuk.lihat`, `barang_keluar.lihat` | `pembelian.indexBarangMasuk`, `penjualan.indexBarangKeluar` |
| `customer.kelola`, `supplier.kelola` | `customer.*`, `supplier.*` (`supplier.store` juga dengan `pembelian.kelola`) |
| `user.kelola` | `users.*`, `user.toggleStatus` |
| `setting.kelola` | `setting.*`; halaman index & menu juga butuh `setting.bot` (dicek di controller) |
| `user.hapus`, `customer.hapus` | aksi hapus di `users.destroy` / `customer.destroy` (dicek di controller; bawaan hanya superadmin) |
| `transaksi.hapus_semua` | hapus penjualan/pembelian milik user lain lewat web (dicek di controller; bawaan hanya superadmin) |
| `server.kesehatan` | `GET /admin/kesehatan-server` (`kesehatan-server.index`, hanya-baca; `?online=1` uji koneksi Telegram; bawaan hanya superadmin); `GET /admin/kesehatan-server/pasang-scheduler.sh` (`kesehatan-server.skrip-scheduler`, unduh skrip pemasang cron, v1.11.1) |
| `beranda.staff` | `/staff` |

Resource yang dipecah lihat/kelola didaftarkan dua kali (`except([...])` lalu `only([...])`). Nama rute dan URI
tidak berubah; bagian "kelola" (yang berisi `/create`) didaftarkan dulu agar tidak tertangkap rute `show`.

### 2.1 Resource route

`Route::resource()` membuat 7 rute standar. Nama rute diambil dari segmen terakhir URI.

| Resource URI | Nama | Controller | Aksi yang benar-benar diimplementasikan |
|---|---|---|---|
| `/admin/dashboard` | `dashboard.*` | `AdminBerandaController` | `index` |
| `/admin/users` | `users.*` | `UserController` | `index`, `create`, `store`, `edit`, `update`, `destroy` |
| `/admin/barang` | `barang.*` | `BarangController` | semua 7 |
| `/admin/kategori` | `kategori.*` | `KategoriController` | `index`, `create`, `store`, `edit`, `update`, `destroy` |
| `/admin/pembelian` | `pembelian.*` | `PembelianController` | `index`, `create`, `store`, `edit`, `update`, `destroy` |
| `/admin/penjualan` | `penjualan.*` | `PenjualanController` | `index`, `create`, `store`, `destroy` |
| `/admin/customer` | `customer.*` | `CustomerController` | `index`, `create`, `store`, `edit`, `update`, `destroy`; `PATCH /admin/customer/{id}/arsip` (`customer.arsip`) → `toggleArsip` |
| `/admin/supplier` | `supplier.*` | `SupplierController` | `index`, `create`, `store`, `destroy` |
| `/admin/setting` | `setting.*` | `SettingController` | `index`, `create`, `store` |

Pola 7 rute (contoh `barang`):

| Method | URI | Nama | Aksi |
|---|---|---|---|
| GET | `/admin/barang` | `barang.index` | daftar |
| GET | `/admin/barang/create` | `barang.create` | form tambah |
| POST | `/admin/barang` | `barang.store` | simpan |
| GET | `/admin/barang/{barang}` | `barang.show` | detail |
| GET | `/admin/barang/{barang}/edit` | `barang.edit` | form edit |
| PUT/PATCH | `/admin/barang/{barang}` | `barang.update` | update |
| DELETE | `/admin/barang/{barang}` | `barang.destroy` | hapus |

Aksi yang tidak diimplementasikan (method kosong) mengembalikan halaman kosong `200`.

### 2.2 Rute tambahan

| Method | URI | Nama | Handler | Respons |
|---|---|---|---|---|
| POST | `/admin/users/{user}/reset-password` | `users.reset-password` | `UserController@resetPassword` | v1.16.5: `role:superadmin`. JSON `{password}` (tampil sekali, `no-store`); akun sendiri/nonaktif → 422 |
| POST | `/admin/users/toggle-status` | `user.toggleStatus` | `UserController@toggleStatus` | JSON |
| POST | `/admin/barang/toggle-status` | `barang.toggleStatus` | `BarangController@toggleStatus` | JSON |
| DELETE | `/delete-image/{id}` | `delete-image` | `BarangController@deleteImage` | JSON |
| GET | `/admin/barang-masuk` | `pembelian.indexBarangMasuk` | `PembelianController@indexBarangMasuk` | view |
| GET | `/pembelian/getHargaBeli` | `pembelian.getHargaBeli` | `PembelianController@getHargaBeli` | JSON |
| GET | `/admin/barang-keluar` | `penjualan.indexBarangKeluar` | `PenjualanController@indexBarangKeluar` | view |
| POST | `/get-harga-jual` | – | `PenjualanController@getHargaJual` | JSON |
| GET | `/get-stok/{id}` | – | `PenjualanController@getStok` | JSON |
| GET | `/admin/stok-kondisi` | `stok-kondisi.index` | `StokKondisiController@index` (izin `stok_kondisi.lihat`) — v1.8 | view |
| POST | `/admin/stok-kondisi` | `stok-kondisi.store` | `StokKondisiController@store` (izin `stok_kondisi.kelola`) | redirect |
| PUT | `/admin/stok-kondisi/harga/{barang}` | `stok-kondisi.harga` | `StokKondisiController@hargaSecond` (izin `stok_kondisi.kelola`) | redirect |
| DELETE | `/admin/stok-kondisi/{mutasi}` | `stok-kondisi.destroy` | `StokKondisiController@destroy` (izin `stok_kondisi.kelola`; mutasi `hilang` → 404) | redirect |
| GET | `/admin/barang-hilang` | `barang-hilang.index` | `BarangHilangController@index` (izin `barang_hilang.lihat`) — v1.8 | view |
| POST | `/admin/barang-hilang` | `barang-hilang.store` | `BarangHilangController@store` (izin `barang_hilang.kelola`) | redirect |
| DELETE | `/admin/barang-hilang/{mutasi}` | `barang-hilang.destroy` | `BarangHilangController@destroy` (izin `barang_hilang.kelola`; selain `hilang` → 404) | redirect |

> `Route::resource('/admin/users', …)` didaftarkan **sebelum** `/admin/users/toggle-status`. Untuk `POST`
> tidak ada konflik karena resource tidak punya rute `POST /admin/users/{user}`.

### 2.3 Rute staff — middleware `auth` + `izin:beranda.staff` (bawaan: role staff; superadmin juga bisa membuka rutenya, tetapi menunya disembunyikan)

| Method | URI | Handler |
|---|---|---|
| GET | `/staff` (nama `operator.index`) | `OperatorBerandaController@index` → view `operator.beranda` |

Sejak v1.7 staff login web secara normal (punya izin `beranda.staff`) dan langsung diarahkan ke `/staff`.

### 2.4 Hak akses & profil (v1.7)

| Method | URI | Nama | Middleware | Keterangan |
|---|---|---|---|---|
| GET | `/admin/hak-akses` | `hak-akses.index` | `auth`, `role:superadmin` | Matriks izin × role |
| PUT | `/admin/hak-akses` | `hak-akses.update` | `auth`, `role:superadmin` | Body `izin[<role>][]=<kode>`; role yang tidak dikirim = semua izinnya dicabut; `superadmin` & kode tak dikenal ditolak/diabaikan |
| GET | `/profil` | `profil.edit` | `auth` | Profil milik sendiri |
| PUT | `/profil` | `profil.update` | `auth` | multipart: `name`, `email`, `nohp`, `id_telegram`, `alamat`, `tanggal_lahir`, `photo`; `role`/`status` ditolak |
| PUT | `/profil/password` | `profil.password` | `auth` | `password_lama`, `password`, `password_confirmation` |
| DELETE | `/profil/foto` | `profil.foto.destroy` | `auth` | Hapus foto profil |
| GET | `/operator/dashboard` | `operator.dashboard` | `auth` | Redirect ke halaman pertama yang diizinkan, atau `/profil` |

---

### 2.5 Pesan, diskusi, notifikasi (v1.10) — grup `auth` + `akun.web`, tanpa izin khusus

| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET | `/pesan` | `pesan.index` | Daftar percakapan + pilih lawan bicara |
| GET | `/pesan/jumlah` | `pesan.jumlah` | JSON `{pesan, notifikasi}` belum dibaca (badge; throttle 120/menit) |
| POST | `/pesan/mulai/{user}` | `pesan.mulai` | Buat/buka percakapan; lawan harus bisa login web, selain itu 404 |
| GET | `/pesan/{percakapan}` | `pesan.show` | Isi percakapan (200 terakhir), tandai dibaca. Bukan peserta → 404 |
| GET | `/pesan/{percakapan}/baru?setelah=id` | `pesan.baru` | Polling JSON: pesan baru, `dibaca_sampai`, `belum_total` |
| POST | `/pesan/{percakapan}` | `pesan.kirim` | `isi` (maks 2000). JSON bila `Accept: application/json`, selain itu redirect. Lawan nonaktif → 422 |
| GET | `/komentar/{jenis}/{id}` | `komentar.show` | Halaman diskusi. `jenis` ∈ `Diskusi::JENIS` (`barang`, `penjualan`, `pembelian`, `pengajuan` — v1.14); tanpa izin melihat data → 403. Header `Accept: application/json` (popup, v1.14) → JSON `{label, url_data, jumlah, html}` |
| POST | `/komentar/{jenis}/{id}` | `komentar.store` | `isi` (maks 2000), `mention[]` (id user), `privat` (v1.14, opsional). Tag user tanpa akses → error validasi. `privat=1` → tidak disimpan sebagai komentar; `Diskusi::kirimPrivat` mengirim pesan pribadi ke tiap user yang di-tag (wajib ≥1, maks 5) berisi perihal + tautan relatif ke data; 1 penerima → redirect ke `pesan.show`. Mode JSON (popup): komentar biasa → `{label, url_data, jumlah, html, pesan}`; privat → `{redirect, pesan}`; validasi → 422. `komentar.destroy` juga menjawab JSON yang sama bila diminta |
| GET | `/komentar/{jenis}/{id}/pengguna?q=` | `komentar.pengguna` | JSON kandidat @mention (maks 8) |
| DELETE | `/komentar/hapus/{komentar}` | `komentar.destroy` | Hanya penulis (403 untuk orang lain); soft delete |

v1.14: form komentar punya **Tag cepat** (`Diskusi::tagCepat`): pembuat data (`user_id`) lalu admin/superadmin yang
boleh melihat data itu. Pembuat yang tidak punya izin melihat (mis. teknisi/staff pada penjualan dari laporan) tidak
ditawarkan. `penjualan.show` / `pembelian.show` (`PenjualanController@show`, `PembelianController@show`) = detail +
diskusi; sebelum v1.14 halaman ini kosong.
| GET | `/notifikasi` | `notifikasi.index` | Notifikasi milik sendiri, 30/halaman |
| GET | `/notifikasi/{id}/buka` | `notifikasi.buka` | Tandai dibaca + redirect ke path internal di `data.url` |
| POST | `/notifikasi/baca-semua` | `notifikasi.bacaSemua` | Tandai semua dibaca |

Detail & batasan: [CHANGES_v1.10.md](CHANGES_v1.10.md).

### 2.6 Panduan pemakaian (v1.11) — grup `auth` + `akun.web`, tanpa izin khusus

| Method | URI | Nama | Keterangan |
|---|---|---|---|
| GET | `/panduan?role=` | `panduan.index` | Panduan per role, hanya-baca (`PanduanController@index`). `role` = `saya` (bawaan), `semua` (bawaan superadmin), atau kode role. Tab & pencarian disaring di browser; `#topik-<id>` membuka topik |

Isi panduan di `config/panduan.php`. Topik tampil untuk role yang **saat ini** punya izinnya
(`Support/Panduan::berlakuUntukRole`, membaca `HakAksesGudang`), jadi ikut berubah saat centang Hak Akses diubah.
Tombol "Buka halaman" hanya untuk topik yang berlaku bagi user (kecuali halaman katalog publik).

### 2.7 Pengajuan transaksi operator (v1.13) — `PengajuanTransaksiController`

| Method | URI | Nama | Izin | Keterangan |
|---|---|---|---|---|
| GET | `/admin/pengajuan?status=` | `pengajuan.index` | `penjualan.ajukan,pembelian.ajukan,transaksi.setujui` | Penyetuju melihat semua, pengaju hanya miliknya. `status` = `menunggu` (bawaan)/`disetujui`/`ditolak`/`dibatalkan`; 100/halaman |
| GET | `/admin/pengajuan/{id}` | `pengajuan.show` | sama | Detail; pengaju lain → 403 |
| GET | `/admin/pengajuan/{jenis}/baru` | `pengajuan.create` | `{jenis}.ajukan` | `jenis` = `penjualan`/`pembelian`; form sama dengan admin |
| POST | `/admin/pengajuan/{jenis}` | `pengajuan.store` | `{jenis}.ajukan` | Validasi sama dengan `store` admin + `catatan`. Penjualan: stok dicek, stok **tidak** berubah |
| GET/PUT | `/admin/pengajuan/{id}/ubah`, `/admin/pengajuan/{id}` | `pengajuan.edit/update` | pengaju sendiri, status menunggu | |
| POST | `/admin/pengajuan/{id}/batal` | `pengajuan.batal` | pengaju sendiri, status menunggu | |
| POST | `/admin/pengajuan/{id}/setujui` | `pengajuan.setujui` | `transaksi.setujui` | Dicatat lewat `TransaksiGudang` atas nama pengaju (baris dikunci, tidak bisa dobel). Stok kurang → error, tetap menunggu |
| POST | `/admin/pengajuan/{id}/tolak` | `pengajuan.tolak` | `transaksi.setujui` | `alasan_tolak` wajib |

Penyetuju tidak bisa memproses pengajuannya sendiri (kecuali superadmin). Notifikasi lonceng: pengajuan baru → semua
akun aktif ber-izin `transaksi.setujui`; disetujui/ditolak → pengaju. `/get-stok`, `/get-harga-jual`,
`pembelian.getHargaBeli` kini juga boleh dengan izin `*.ajukan`.

### 2.8 Pembayaran, kas, dan integrasi finance (v1.15)

| Method | URL | Nama | Izin | Catatan |
|---|---|---|---|---|
| GET | `/admin/tagihan?jenis=&tampil=&search=` | `tagihan.index` | `pembayaran.lihat` | `jenis` = `penjualan` (bawaan)/`pembelian`; `tampil=semua` termasuk lunas & tidak dicatat; 100/halaman |
| POST | `/admin/pembayaran/{jenis}/{id}` | `pembayaran.store` | + `pembayaran.catat` | `jenis` = `penjualan`/`pembelian`/`order`. Milik teknisi, melebihi sisa, atau kas tidak cocok metode → ditolak |
| POST | `/admin/pembayaran/{pembayaran}/batal` | `pembayaran.batal` | + `pembayaran.batal` | `alasan_batal` wajib |
| GET | `/admin/pembayaran/{pembayaran}/bukti` | `pembayaran.bukti` | `pembayaran.lihat` | Berkas disk `local`, tidak pernah publik |
| GET | `/admin/penjualan/{penjualan}/struk` | `penjualan.struk` | `penjualan.lihat` + `pembayaran.lihat` | v1.16.4, `PenjualanController@struk`, hanya baca. Struk siap cetak, membuka dialog cetak. Selain `lunas` (belum, sebagian, lebih bayar, tidak dicatat, milik teknisi, ongkir order belum diisi) → kembali ke detail dengan pesan |
| GET/POST/PUT/DELETE | `/admin/kas-rekening[/{kas}]` | `kas-rekening.*` | `kas_rekening.kelola` | Yang sudah dipakai: jenis, bank, nomor terkunci dan tidak bisa dihapus |
| GET/POST | `/admin/integrasi-finance`, `/{klien}/cabut` | `integrasi-finance.*` | `role:superadmin` | Token tampil sekali |

Hapus penjualan/pembelian, batal order, dan hapus supplier ditolak selama masih ada uang tercatat.

## 3. Endpoint AJAX internal (dipakai view Blade)

Semua butuh session login dengan izin terkait (lihat §2) dan token CSRF untuk method non-GET.

### `GET /admin/barang?segar=1` (v1.16.2)
Pembaruan otomatis Daftar Barang, dipanggil `public/js/barang-live.js` tiap 5 detik selama tab terlihat. Izin `barang.lihat`, filter
(`search`, `kategori`, `status`, `stok_minimal`, `order_by`, `direction`) sama dengan halaman. `BarangController@index` → `segar`.

| Tambahan query | Respons |
|---|---|
| `sidik=<sidik terakhir>`, tidak ada perubahan | `{"sama": true}` |
| `sidik` berbeda / kosong | `{"sidik", "baris": [[id, sidik_baris], …] sesuai urutan tampil, "jumlah": {semua, aktif, arsip, restok, tampil}}` |
| `ambil=1,2` (maks. 200) | `{"html": {"1": "<tr>…"}}`; hanya barang yang lolos filter |

Kolom baru yang tampil di baris → tambahkan juga ke `Barang::sidikDaftar()`, kalau tidak perubahannya tidak ikut tampil otomatis.
Header `X-Sesi-Latar: 1`, jadi tidak memperpanjang sesi.

### `POST /admin/barang/toggle-status`
Dipakai di Daftar Barang ([barang-live.js](../public/js/barang-live.js)).

| Field | Keterangan |
|---|---|
| `id` | ID barang |
| `status` | `aktif`/`arsip`. Jika diisi → ubah status |
| `retur` | `0`/`1`. Dipakai hanya jika `status` kosong |

Respons: `{"success": true, "message": "Status barang berhasil diubah"}` atau
`{"success": false, "message": "Terjadi kesalahan saat mengubah status barang."}` (HTTP 200).

### `POST /admin/users/toggle-status`
Body `id`, `status` (`aktif`/`arsip`). Respons `{"success": true, "message": "Status User berhasil diubah"}`.

### `DELETE /delete-image/{id}`
Menghapus 1 gambar galeri (file di disk `public` + baris `galeri`). Dipakai di
[edit_barang.blade.php](../resources/views/barang/edit_barang.blade.php) via `fetch` dengan header
`X-CSRF-TOKEN`. Respons `{"success": true}` atau `404 {"success": false, "message": "Gambar tidak ditemukan"}`.

### `GET /pembelian/getHargaBeli?id={barang_id}`
`{"harga_beli": "3000"}` atau `404 {"error": "Barang tidak ditemukan"}`. Mengisi otomatis harga beli
di form pembelian.

### `GET /get-stok/{id}`
`{"stok": 120}` atau `404 {"error": "Barang tidak ditemukan"}`. Menampilkan stok tersedia di form penjualan.
v1.8: `?kondisi=second` mengembalikan stok second di key yang sama (`stok`); tanpa query = stok normal seperti dulu.

### `POST /get-harga-jual`
Body `barang_id`, `jumlah`, opsional `kondisi` (v1.8; `second` memakai `harga_second`). Respons `{"total_harga": "Rp 45.000"}` (sudah diformat `formatRupiah`)
atau `404 {"harga_jual": "Rp 0"}`.

---

## 4. Endpoint JSON di web.php

| Method | URI | Handler | Auth |
|---|---|---|---|
| GET | `/api/barangs` | `BarangController@getBarangs` | `auth:web,sanctum` (sejak v1.7; dulu **tidak ada**, harga modal terbuka publik) |

Rute ini berada di `web.php` (grup `web`, tanpa prefix `api`, tanpa throttle API) sehingga URI-nya
kebetulan sama dengan pola API. Perilakunya identik dengan `GET /api/get-barang` (barang non-arsip +
kategori + galeri, mendukung `search`, `order_by`, `direction`) dan menyertakan `harga_beli`.
Sebelum v1.7 rute ini **dapat diakses tanpa login**; kini butuh sesi login gudang atau header
`Authorization: Bearer` (tanpa login: 401 untuk JSON, redirect ke `/login` untuk browser).
Lihat [KNOWN_ISSUES.md](KNOWN_ISSUES.md).

---

## 5. Pencarian & paginasi (v1.7)

**Sejak v1.16.3** kotak cari di navbar mencari semua isi panel (`Support/Pencarian`): hasil muncul saat mengetik, Enter membuka `/cari`.
Semua kata harus cocok, boleh di kolom berbeda. Hasil mengikuti izin user. Harga beli tidak dicari dan tidak ditampilkan. Isi pesan
pribadi tidak bisa dicari karena terenkripsi; yang dicari nama lawan bicaranya.

Saring per halaman tetap ada: `?search=` ke `$route` milik halaman aktif, lewat baris "Saring daftar di halaman ini" di dropdown.

| Halaman | Kolom yang dicari | Paginasi |
|---|---|---|
| Barang | nama barang, kode barang (+ filter status, kategori, stok minimal) | – |
| Penjualan | nama customer, nama user, tanggal | 100/halaman |
| Barang Keluar | nama teknisi, kegiatan, tanggal, ID laporan (persis) | 100/halaman |
| Pembelian | nama supplier, nama user, tanggal | 100/halaman |
| Barang Masuk | nama teknisi, kegiatan, tanggal, ID laporan (persis) | 100/halaman |
| User | nama, email, no HP (+ filter status, role) | – |
| Customer | nama, HP | – |
| Supplier | nama | – |
| Kategori | nama kategori | – |

Pencarian selalu dibatasi pada jenis data halaman tersebut (sebelum v1.7 pencarian di Penjualan/Pembelian
bisa ikut menampilkan transaksi kegiatan teknisi, dan sebaliknya). Link paginasi membawa parameter
pencarian (`withQueryString`) dan nomor urut berlanjut antarhalaman.

## 6. Perilaku fitur di panel

### Barang (`BarangController`)
- **index** — filter query: `search`, `status` (`aktif`/`arsip`), `kategori` (ID), `stok_minimal`
  (flag; barang dengan `stok <= stok_minimal`, bukan "second", bukan arsip), plus `order_by`/`direction`.
  Urutan: aktif dulu → `populer` desc → `order_by`.
- **store** — `kode_barang` otomatis `K-` + (ID terakhir + 1) 3 digit. Field `harga_jual` di form adalah
  **persentase margin**: `harga_jual = (1 + persen/100) × harga_beli`. Upload multi gambar `gambar[]`
  (maks 5 MB/berkas) ke `storage/app/public/gambar_barang`.
- **edit/update** — form menampilkan persen margin saat ini; update menyimpan `harga_lama` = harga jual
  sebelumnya, menghitung ulang `harga_jual` dari persen, dan menyimpan flag `retur`.
- **destroy** — ditolak bila barang sudah dipakai di penjualan/pembelian; jika tidak, hapus gambar & data.

### Penjualan (`PenjualanController`)
- **index** — penjualan ke customer (`customer_id` terisi). Cari berdasarkan nama customer, nama user, tanggal.
- **indexBarangKeluar** — barang keluar dari kegiatan teknisi (`customer_id` null, `kegiatan` terisi).
- **store** — `customer_id`, `barang_ids[]`, `jumlah[]`, `tanggal_penjualan`. Cek stok, simpan detail
  dengan `harga_jual` barang, stok berkurang, `terjual` dan `populer` naik. Sejak v1.13 isinya di
  `Support/TransaksiGudang::catatPenjualan` (dipakai juga saat menyetujui pengajuan operator).
- **destroy** — hanya pencatat atau superadmin. Stok dikembalikan.

### Pembelian (`PembelianController`)
- **index** — pembelian dari supplier (`kegiatan` null). **indexBarangMasuk** — barang masuk dari kegiatan.
- **store/update** — `supplier_id`, `barang_ids[]`, `jumlah[]`, `harga_beli[]`, `tanggal_pembelian`.
  Untuk tiap barang: margin lama dipertahankan → `harga_jual = harga_beli_baru × (harga_jual_lama / harga_beli_lama)`;
  `harga_beli` barang diperbarui; stok bertambah.
- **edit** — hanya pencatat. **destroy** — hanya pencatat atau superadmin; stok dikurangi kembali.

### User (`UserController`)
- **index** — filter `status` (default `aktif`) dan `role`; default menyembunyikan `magang` & `mitra`.
- **store** — role yang boleh dibuat: `admin`, `operator`, `staff`, `mitra`, `magang`
  (superadmin tidak bisa dibuat dari panel). `nohp` wajib dan tersimpan (sejak v1.7).
- **update** — hanya mengubah `role`.
- **destroy** — izin `user.hapus` (bawaan hanya superadmin). Sejak v1.7 hanya untuk akun yang **belum dipakai**:
  tidak punya penjualan/pembelian/customer/absensi di gudang, tidak tercatat di tabel `users` teknisi, dan id-nya
  tidak ada di kolom teknisi `user_id`, `teknisi_id`, `mitra_id`, `pengirim_id`, atau kolom angka `*_oleh`
  (`App\Support\PemakaianUser`). Bila dipakai: ditolak dengan rincian, sarankan status Arsip. Tidak bisa menghapus
  akun sendiri. Token API akun yang dihapus ikut dibersihkan.

### Customer, Supplier, Kategori
- Customer: `nama` unik, `hp`, `mitra_id` (pilihan hanya user `mitra` aktif + yang sedang terpilih).
  - **Arsipkan / Aktifkan** (`PATCH /admin/customer/{id}/arsip`, `customer.arsip`, izin `customer.kelola`): customer arsip
    tetap tampil di daftar (badge Arsip, di bawah) dan di riwayat, tetapi tidak muncul di pilihan customer form penjualan
    gudang maupun select di teknisi. Simpan penjualan web ke customer arsip ditolak validasi. API `penjualan` dari teknisi
    tidak dibatasi (laporan lama tetap bisa di-Accept).
  - **Hapus permanen** (izin `customer.hapus`): hanya bila customer tidak punya penjualan, tidak terhubung ke akun mitra,
    dan tidak dipakai di DB teknisi (`laporan_kerja`, `penagihan`, `pembayaran`, `biaya`, `booking_mitra`). DB teknisi
    dibaca lewat koneksi `teknisi` (env `TEKNISI_DB_DATABASE`); bila belum diatur/gagal, hapus ditolak. Pesan menyebut
    alasannya dan menyarankan Arsipkan.
- Supplier: `nama` unik; `store` membalas JSON bila dipanggil via AJAX (tambah supplier cepat dari form pembelian).
- Kategori: `nama_kategori` unik, `satuan`. Tidak bisa dihapus bila masih dipakai barang.

### Setting (`SettingController`)
- **index** hanya superadmin. Form berisi `token_bot` dan `test_chat`.
- **store** — bila ada `test_chat`, kirim pesan uji "Test Pesan Web Gudang Skytama" via helper
  `sendTelegramMessage()`; lalu semua input (kecuali `_token`) disimpan ke `settings()`.

### Dashboard (`AdminBerandaController@index`)
Query `bulan`, `tahun` (default bulan berjalan). Menghitung untuk bulan terpilih vs bulan sebelumnya:

| Metrik | Sumber |
|---|---|
| Pembelian | `SUM(pembelian.total_harga)` dengan `kegiatan IS NULL` |
| Penjualan | `SUM(penjualan.total_harga)` dengan `customer_id IS NOT NULL` |
| Perbaikan | `SUM(penjualan.total_harga)` dengan `kegiatan = 'perbaikan'` |
| Total aset | `Σ harga_beli × stok` barang aktif — **v1.8.1: stok normal saja** (rusak/second/hilang tidak dihitung). Bulan yang sudah lewat memakai angka terkunci `aset_bulanan` bila ada (badge "Terkunci"); bulan berjalan = live. Persen = vs aset terkunci bulan sebelumnya |
| Barang rusak (v1.8.1) | `Σ harga_beli × stok_rusak` semua barang (kerugian yang masih di gudang); bulan terkunci = angka saat dikunci |
| Barang hilang (v1.8.1) | `Σ jumlah × harga_beli` `mutasi_stok` jenis `hilang` pada bulan terpilih; bulan terkunci = angka saat dikunci |

Persentase perbandingan = `(sekarang − sebelumnya) / sebelumnya × 100` (`AdminBerandaController::persen`).
Bulan sebelumnya 0 tapi sekarang ada nilai → tampil "Bulan lalu Rp 0" (dulu "0%" naik, menyesatkan); dua-duanya 0 → 0%.
`bulan`/`tahun` di luar rentang (bulan bukan 1–12, tahun < 2000 atau > tahun depan) → kembali ke bulan berjalan (dulu
bulan=13 meloncat ke Januari tahun berikutnya, tahun teks → error 500). Persen bulan berjalan membandingkan bulan
yang belum selesai dengan bulan lalu penuh — wajar bila awal bulan terlihat turun.
Partial persen: `admin/partials/banding_bulan.blade.php` (`netral` = tanpa warna baik/buruk, untuk pembelian & perbaikan).

**Isi per izin (v1.16.1, `Support/Beranda`).** Mengikuti izin, bukan nama role; bagian tanpa izin tidak dihitung.

| Bagian | Izin |
|---|---|
| Aksi cepat | `penjualan.kelola` / `penjualan.ajukan`, `pembelian.kelola` / `pembelian.ajukan`, `barang.kelola` / `barang.lihat` |
| Perlu ditindaklanjuti (hanya yang jumlahnya > 0) | pengajuan menunggu: `transaksi.setujui`; pengajuan sendiri ditolak 7 hari / menunggu: `*.ajukan`; order baru & siap kirim: `order.lihat`; stok menipis: `barang.lihat`; tagihan: `pembayaran.lihat`; scheduler mati: `server.kesehatan` |
| Kartu Penjualan / Pembelian / Perbaikan | `penjualan.lihat` / `pembelian.lihat` / `barang_keluar.lihat` |
| Kartu Total aset (Rp) | `barang.kelola`; tanpa itu tetapi punya `barang.lihat` → kartu **Stok normal** (unit, tanpa nilai modal) |
| Kartu Barang rusak / hilang | `stok_kondisi.lihat` / `barang_hilang.lihat` |
| Grafik 12 bulan sampai bulan terpilih | seri penjualan: `penjualan.lihat`; seri pembelian: `pembelian.lihat` (syarat sama dengan kartunya) |
| Paling banyak keluar, Stok menipis | `barang.lihat` |
| Pengajuan | penyetuju: antrean menunggu (disembunyikan bila kosong); pengaju: miliknya sendiri |
| Transaksi terbaru | gabungan jenis yang boleh dilihat |

`/staff` (`OperatorBerandaController@index`): pesan & notifikasi belum dibaca, pintasan profil/panduan, notifikasi terbaru; aksi cepat
dan pekerjaan menunggu ikut muncul bila superadmin memberi izinnya ke role itu.

### Kondisi stok & barang hilang (v1.8, `StokKondisiController`, `BarangHilangController`)
- Menu **Kondisi Stok** → *Stok Rusak & Second* dan *Barang Hilang*.
- Stok Rusak & Second: daftar barang yang punya stok second/rusak (centang "Semua barang" atau cari untuk barang
  lain), form mutasi, harga second per barang, riwayat mutasi. Jenis mutasi (`KondisiStok::JENIS`): tambah second,
  rusak diperbaiki → second, tandai rusak (dari normal), afkir rusak, kurangi second. Stok asal dicek; kurang → pesan error.
- Barang Hilang: catat barang, stok asal (normal/second/rusak), jumlah, tanggal, keterangan → stok asal berkurang.
  Daftar bisa dicari (barang/user/keterangan) dan difilter tanggal; menampilkan total kerugian (`harga_beli × jumlah`).
- Hapus mutasi/hilang mengembalikan stok. Mutasi milik user lain hanya bisa dihapus dengan `transaksi.hapus_semua`.
- Form **Penjualan**: pilih kondisi Normal/Second per barang (`kondisi[]` sejajar `barang_ids[]`); second memakai
  `harga_second` (kosong = harga jual). Daftar Penjualan, Barang Masuk, Barang Keluar menampilkan badge kondisi selain normal.

## 7. Katalog online (v1.9)

Detail desain & keputusan: [CHANGES_v1.9.md](CHANGES_v1.9.md).

### 7.1 Rute publik — `routes/katalog.php` (nama `katalog.*`)

Domain `KATALOG_DOMAIN` (root `/`), atau prefix `/katalog` bila kosong. Tanpa `auth`; login mitra memakai guard `katalog`.

| Method | Path | Nama | Controller@method | Catatan |
|---|---|---|---|---|
| GET | `/` | `katalog.index` | `Katalog\BelanjaController@index` | `cari`, `kategori`, `urut` (populer/terbaru/termurah/termahal/nama), 24/halaman |
| GET | `/barang/{id}` | `katalog.show` | `Katalog\BelanjaController@show` | barang arsip 404 |
| GET/POST/PATCH | `/keranjang` | `katalog.keranjang(.tambah/.ubah)` | `Katalog\KeranjangController@index/tambah/ubah` | session; tambah dibatasi stok tersedia; `beli=1` langsung ke keranjang, `lanjut=1` ke checkout |
| DELETE | `/keranjang/{barang}` | `katalog.keranjang.hapus` | `KeranjangController@hapus` | |
| GET/POST | `/checkout` | `katalog.checkout(.simpan)` | `Katalog\OrderPembeliController@checkout/simpan` | honeypot `website`; limiter `katalog-checkout` 5/10 menit/IP |
| GET/POST | `/lacak` | `katalog.lacak(.cari)` | `OrderPembeliController@lacak/cari` | kode + HP |
| GET | `/order/{kode}` | `katalog.order` | `OrderPembeliController@show` | hanya sesi pembuat/pelacak atau mitra pemilik |
| POST | `/order/{kode}/bukti` | `katalog.order.bukti` | `OrderPembeliController@bukti` | jpg/png/pdf ≤ 2 MB, disk `local` |
| GET/POST | `/masuk` | `katalog.masuk(.proses)` | `Katalog\AkunMitraController@form/masuk` | email/No HP; hanya role mitra aktif |
| POST | `/keluar` | `katalog.keluar` | `AkunMitraController@keluar` | hanya guard katalog |
| GET | `/order-saya` | `katalog.order-saya` | `AkunMitraController@orderSaya` | mitra login |

### 7.2 Rute panel (grup `auth` + `akun.web`)

| Method | Path | Nama | Controller@method | Izin |
|---|---|---|---|---|
| GET | `/admin/order` | `katalog-order.index` | `KatalogOrderController@index` | `order.lihat` |
| GET | `/admin/order/{order}` | `katalog-order.show` | `@show` | `order.lihat` |
| GET | `/admin/order/{order}/bukti` | `katalog-order.bukti` | `@bukti` | `order.lihat` |
| POST | `/admin/order/{order}/konfirmasi` | `katalog-order.konfirmasi` | `@konfirmasi` | `order.kelola` |
| POST | `/admin/order/{order}/status` | `katalog-order.status` | `@status` (`ke` = dikirim/selesai) | `order.kelola` |
| POST | `/admin/order/{order}/batal` | `katalog-order.batal` | `@batal` | `order.kelola` |
| PUT | `/admin/order/{order}` | `katalog-order.update` | `@update` (ongkir hanya order tamu, catatan; status bayar mengikuti pembayaran sejak v1.15) | `order.kelola` |
| GET/PUT | `/admin/katalog-setting` | `katalog-setting.index/simpan` | `KatalogSettingController@index/simpan` | `katalog.atur` |
| PUT | `/admin/katalog-setting/diskon-mitra` | `katalog-setting.diskon` | `@diskonMitra` | `katalog.atur` |
| POST/PUT/DELETE | `/admin/katalog-setting/zona[/{zona}]` | `katalog-setting.zona.*` | `@zonaSimpan/zonaUbah/zonaHapus` | `katalog.atur` |

### 7.3 Perilaku

- Daftar order: tab per status + jumlah, cari kode/nama/perusahaan/HP (dibungkus `where(function…)`), 100/halaman.
- Detail order baru: kolom stok gudang & "dipesan lain"; form konfirmasi (customer lama/baru, jumlah per barang,
  ongkir). Konfirmasi = penjualan biasa (`Katalog::catatPenjualan`), status `dikonfirmasi`.
- Cara bayar (v1.15): mitra selalu `tempo` (tagihan bulanan di teknisi), tamu selalu `transfer`; pilihan lain ditolak server.
  Order tamu yang sudah dibayar tidak bisa dikonfirmasi ke customer mitra.
- Alur status: baru → dikonfirmasi → dikirim → selesai; batal dari baru, atau setelah penjualannya dihapus.
- Menu sidebar **Katalog Online** (Order Masuk dengan badge jumlah order baru, Setting Katalog, Buka Katalog).

