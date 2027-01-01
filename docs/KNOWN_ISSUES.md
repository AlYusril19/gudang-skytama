# Known Issues — Bug & Risiko Web Gudang

Daftar awal dicatat saat menyusun dokumentasi (v1.6.13), status diperbarui per v1.7.0.
**✅ diperbaiki** · **⏳ menunggu persetujuan owner** (mengubah perilaku API untuk teknisi/billing —
lihat [CHANGES_v1.7.md §B](CHANGES_v1.7.md#b-usulan-tahap-1-dan-keputusannya)) · tanpa tanda = **masih terbuka**.

Masih terbuka: S8, B6, B7, B11, B17–B20, B29 (B13 sengaja dibiarkan). Menambah temuan baru: lanjutkan nomor (S10, B18, N…), isi
lokasi `File@method`, dan ubah status saat diperbaiki.
Prioritas: 🔴 tinggi · 🟠 sedang · 🟡 rendah.

## Keamanan

| # | Status | Prio | Lokasi | Temuan | Dampak |
|---|---|---|---|---|---|---|
| S1 | ✅ sebagian | 🔴 | [routes/api.php](../routes/api.php) grup `auth:sanctum` | API tidak memeriksa role. User role apa pun (termasuk `mitra`, `magang`) yang punya token dapat mencatat/menghapus transaksi stok, membaca semua user, dan mengirim pesan Telegram. **v1.7:** akun `mitra` tidak bisa lagi mengubah stok (403). Baca data & Telegram tetap terbuka karena dipakai portal mitra teknisi. | Penyalahgunaan data oleh akun non-staff |
| S2 | ✅ sebagian | 🔴 | `PenjualanController@destroyApi`, `PembelianController@destroyApi` | Tidak ada pengecekan kepemilikan — siapa pun dengan token dapat menghapus transaksi `laporan_id` mana pun dan mengubah stok. **v1.7:** akun `mitra` dan akun tidak aktif ditolak; antar akun internal tetap tanpa cek kepemilikan (admin teknisi membatalkan laporan milik teknisi lain). | Manipulasi stok |
| S3 | ✅ | 🔴 | `SendMessageTelegram@sendPhotoApi` | `file_path` dari request dibaca langsung dari filesystem server (`realpath` + `CURLFile`) lalu dikirim ke `chat_id` pilihan pemanggil. | Pembacaan file sembarang di server (mis. `.env`) dan eksfiltrasi lewat Telegram |
| S4 | ✅ | 🟠 | [routes/web.php](../routes/web.php) `GET /api/barangs` | Endpoint di `web.php` tanpa middleware auth, mengembalikan data barang lengkap termasuk `harga_beli`. **v1.7:** butuh login web atau token (`auth:web,sanctum`). | Kebocoran harga modal ke publik |
| S5 | ✅ | 🟠 | `BarangController@getBarangs*` | `order_by`/`direction` dari query string diteruskan ke `orderBy()` tanpa whitelist. | Error 500 untuk kolom tidak valid; informasi struktur bocor bila `APP_DEBUG=true` |
| S6 | ✅ | 🟠 | `POST /api/login` (v1) | Tidak memeriksa `status` user — user ber-status `arsip` tetap bisa memperoleh token. Setiap login membuat token baru tanpa menghapus yang lama. **v1.7:** token akun tidak aktif ditolak 401 di semua endpoint (middleware `akun.aktif`); teknisi mencabut token saat logout; token menganggur dibersihkan `token:prune-idle`. | Akun nonaktif tetap punya akses; token menumpuk |
| S7 | ✅ | 🟠 | [config/sanctum.php](../config/sanctum.php) | `expiration => null` — token tidak pernah kedaluwarsa. **v1.7:** token tidak dipakai > 60 hari dihapus harian (`token:prune-idle`, butuh cron scheduler). | Token bocor berlaku selamanya |
| S8 |  | 🟡 | [database/seeders/UserAdminSeeder.php](../database/seeders/UserAdminSeeder.php) | Password admin awal sangat lemah. | Wajib diganti setelah seeding di produksi |
| S9 | ✅ | 🟡 | `LoginController@login` | Role yang ditolak (`staff`, `magang`, `mitra`) tetap dalam keadaan login (session tidak di-logout) sehingga bisa membuka rute `role:staff`. | Akses tak terduga ke `/staff`. **v1.7:** role tanpa izin dikeluarkan dari session; staff (punya izin) login normal; akun arsip ditolak login web dan session-nya dikeluarkan ([HAK_AKSES.md §4](HAK_AKSES.md#4-login--halaman-awal)) |

## Bug fungsional

| # | Status | Prio | Lokasi | Temuan | Dampak |
|---|---|---|---|---|---|---|
| B1 | ✅ | 🔴 | `routes/api.php` → `POST /api/auth/logout` | Rute memanggil `LoginApiController@logout`, sedangkan method yang ada bernama `logoutApi`. | Logout API selalu 500 |
| B2 | ✅ | 🟠 | `PenjualanController@storeApi` dan `@store` | Saat stok kurang, fungsi `return` di dalam transaksi tanpa `DB::rollBack()`. | Transaksi menggantung sampai request selesai; header penjualan bisa tertinggal tergantung driver/koneksi |
| B3 | ✅ | 🟠 | `LoginApiController@authLogin` | `last_login_at` di-update via `$user->update()` tetapi tidak ada di `$fillable` `User`. | Kolom `last_login_at` tidak pernah terisi |
| B4 | ✅ | 🟠 | `LoginController` | Operator diarahkan ke `/operator/dashboard`, rute tersebut tidak ada. **v1.7:** rute dibuat; mengarahkan ke halaman pertama yang diizinkan atau `/profil` ([HAK_AKSES.md](HAK_AKSES.md#4-login--halaman-awal)). | Operator mendapat 404 setelah login |
| B5 | ✅ (403) | 🟠 | `RoleMiddleware` | Role tidak cocok diarahkan ke `/unauthorized`, rute tidak ada. | 404 alih-alih pesan akses ditolak |
| B6 |  | 🟠 | `PenjualanController@storeApi` | Detail memakai `harga_beli` untuk kegiatan non-mitra, tetapi `total_harga` header dihitung dari `harga_jual`. | Total header ≠ jumlah detail; laporan "perbaikan" di dashboard memakai harga jual |
| B7 |  | 🟡 | `LoginApiController@me` | Mengembalikan `username`, kolom yang tidak ada di tabel `users`. | Selalu `null` |
| B8 | ✅ | 🟡 | `UserController@store` | `nohp` divalidasi wajib tetapi tidak disimpan. | Nomor HP user baru hilang |
| B9 | ✅ | 🟡 | `Customer::user()` | `belongsTo(User::class)` memakai FK default `user_id`, padahal kolomnya `mitra_id`. | Relasi selalu `null` bila dipakai |
| B10 | ✅ | 🟡 | `BarangController@update` (catch) | `redirect()->route('barang.edit')` tanpa parameter ID. | Error tambahan saat update gagal |
| B11 |  | 🟡 | `BarangController@store` | `kode_barang` = ID terakhir + 1; dua request bersamaan atau ID yang dilewati bisa menghasilkan kode duplikat (kolom unique → error). | Gagal simpan sesekali |
| B12 | ✅ | 🟡 | `RegisterController::__construct` | `abort(404)` di konstruktor (menonaktifkan registrasi) membuat `php artisan route:list` gagal. | Tooling Artisan terganggu |
| B13 | ❌ dibiarkan | 🟡 | `pembelian-destroy` / `pembelian.destroy` | Stok dikurangi tanpa cek; bisa negatif bila barang sudah keluar. | Stok negatif. Sengaja tidak diperbaiki: Cancel laporan teknisi akan gagal ([CHANGES_v1.7.md B9](CHANGES_v1.7.md#b-usulan-tahap-1-dan-keputusannya)) |
| B14 | ✅ | 🟡 | `POST /api/penjualan`, `POST /api/pembelian` | Tidak idempoten; `laporan_id` tidak unique. **v1.7:** sekali per `laporan_id` (isi sama → 200 `duplikat`, isi beda → 409). | Kirim ulang = stok berubah dua kali |
| B15 | ✅ | 🟡 | `PembelianController@edit` | Pesan error menyebut "Data gagal dihapus" pada aksi edit; `destroyApi` pembelian menyebut "penjualan". | Pesan membingungkan |
| B16 | ✅ | 🟡 | `routes/web.php` | `use App\Http\Controllers\Api\StokBarangController;` menunjuk kelas yang tidak ada (tidak dipakai). | Tidak berdampak saat ini |
| B17 |  | 🟡 | `Pembelian::$fillable` | Berisi `status`, kolom yang tidak ada di tabel `pembelian`. | Error SQL bila suatu saat diisi |
| B18 |  | 🟡 | teknisi `LaporanKerjaAdminController` (Accept) | Respons `POST /api/pembelian` (barang kembali) tidak dicek, beda dengan barang keluar. Ditemukan saat v1.8, tidak diubah. | Barang kembali gagal tercatat di gudang tanpa pesan ke admin |
| B19 |  | 🟡 | teknisi form gabung laporan (`laporan_gabung_form`) | v1.8: kondisi barang (rusak/second) hanya bisa dipilih di form laporan biasa; form gabung selalu normal. | Barang rusak dari laporan gabung tercatat normal — admin koreksi lewat mutasi "Tandai rusak" |
| B20 |  | 🟡 | teknisi `KehadiranLaporan::cekStok` | v1.8: baris barang keluar **second** tidak dicek sebelum Accept (master `get-barang-global` hanya punya stok normal); gudang yang menolak dengan 400 bila kurang. | Admin baru tahu stok second kurang saat Accept |
| B21 | ✅ | 🟡 | `AdminBerandaController@index` | Persen naik/turun tampil "0%" naik bila bulan lalu 0 padahal bulan ini ada nilai. **v1.8.1:** tampil "Bulan lalu Rp 0". | Owner membaca tidak ada perubahan |
| B22 | ✅ | 🟡 | `AdminBerandaController@index` | `bulan`/`tahun` tidak divalidasi: `bulan=13` meloncat ke tahun berikutnya, `tahun=abc` error 500. **v1.8.1:** di luar rentang → bulan berjalan. | Angka bulan salah / halaman error |
| B23 | ✅ | 🟡 | Dashboard Total Asset | Aset dihitung dari stok sekarang untuk bulan mana pun, jadi bulan lalu tidak punya acuan tetap. **v1.8.1:** kunci bulanan `aset_bulanan`, aset = stok normal saja. Bulan sebelum v1.8.1 belum punya kunci → tampil nilai saat ini dengan badge "Belum dikunci". | Tidak ada pembanding aset per bulan |
| B24 | ✅ | 🟡 | `admin/beranda.blade.php` (script `#reportChart`) | Kode ApexCharts tidak pernah tampil (elemen `#reportChart` tidak ada, data contoh `[110, 270, …]`). Dashboard memakai kartu angka, bukan grafik. **v1.16.1:** dihapus, diganti grafik 12 bulan dari data asli. | Tidak berdampak |
| B25 | ✅ | 🟠 | Ongkir order katalog mitra (v1.9) | Ongkir tidak masuk `penjualan.total_harga`, jadi tidak ikut tertagih di teknisi (sejak 2026-12-14 ditagih manual). **Diputuskan owner 2026-12-24:** ongkir mitra pada kenyataannya tidak ada, jadi dinonaktifkan (v1.15): order mitra selalu ongkir 0. Ongkir tamu tidak berubah. Cara menghidupkannya lagi: [RANCANGAN_PEMBAYARAN.md §15](RANCANGAN_PEMBAYARAN.md#15-ongkir-mitra-nonaktif). | Tidak ada |
| B26 | ✅ | 🟡 | `Katalog::dipesan` (v1.9) | Order berstatus `baru` menahan stok semu tanpa batas waktu sampai admin konfirmasi/batal. **Diperbaiki 2026-12-14 (permintaan owner):** command `katalog:batal-kedaluwarsa` (`Console/Commands/BatalOrderKatalogKedaluwarsa.php`, jadwal tiap jam) membatalkan order `baru` yang lebih dari `KATALOG_BATAL_HARI` hari (bawaan 3, 0 = nonaktif). Catatan admin diberi "Batal otomatis…"; halaman order pembeli menampilkan batas waktunya. | Stok katalog tertahan order lama |
| B27 | ✅ | 🟡 | Order katalog mitra lama dengan transfer (sebelum v1.15) | Dikhawatirkan ikut ditagih di teknisi padahal sudah dibayar. **Owner memastikan 2026-12-23:** tidak ada order seperti itu. Pilihannya sudah dihapus untuk mitra (v1.15). | Tidak ada |
| B28 | ✅ | 🟡 | teknisi, invoice barang ke customer non-mitra | API customer mengirim semua customer, jadi teknisi masih bisa menagih penjualan yang ditagih di gudang. **Diperbaiki 2026-12-24:** teknisi T4 (`teknisi-by-claude/docs/KEBUTUHAN-WEB-FINANCE.md`) dan field `ditagih_gudang` dari gudang, G1 ([§14](RANCANGAN_PEMBAYARAN.md#14-sisa-pekerjaan-untuk-menunjang-finance)). | Tagihan ganda; jangan buat invoice barang teknisi untuk customer non-mitra |
| B29 |  | 🟡 | `PembelianController@update` | Pemilik transaksi tidak dicek, padahal `edit` mengeceknya. Ditemukan saat v1.15, tidak diubah. | User berizin edit bisa mengubah pembelian milik user lain lewat kiriman langsung |
| B30 | ✅ | 🟠 | `PenjualanController@destroy` | Penjualan yang sudah masuk invoice teknisi masih bisa dihapus dari panel. **Diperbaiki 2026-12-25 (v1.15):** `Support/PemakaianPenjualan` membaca tabel `penjualan` teknisi dan menolak selama tagihannya belum dibatalkan. Sisa celah kecil: invoice dibuat tepat bersamaan dengan penghapusan; teknisi menampilkan peringatannya (T8). | Tidak ada |
| B31 | ✅ | 🟡 | `Support/PemakaianUser` | Tidak memeriksa pencatat pembayaran. **Diperbaiki 2026-12-25 (v1.15):** pencatat/pembatal pembayaran dan pembuat/pencabut token finance ikut diperiksa. | Tidak ada |

Catatan cek v1.8.1 (data clone): penjualan (customer terisi) dan perbaikan (`kegiatan='perbaikan'`, customer kosong)
tidak tumpang-tindih; laporan mitra dengan customer ikut dihitung sebagai penjualan; pemasangan tidak masuk kartu mana pun.

## Konsistensi API

- Format respons tidak seragam (`success` bool vs `status` string, `message` vs `error`) — lihat tabel di
  [API.md §11](API.md#11-format-error). Klien harus menangani tiap endpoint secara khusus.
- ✅ Tambahan v1.7: `send-photo` kini melaporkan kegagalan Telegram.
- `GET` yang tidak menemukan data kadang `404` (`get-user`, `get-penjualan-by-id`) dan kadang `200`
  dengan body kosong (`get-penjualan`, `get-pembelian`, `get-username`).
- Tidak ada paginasi pada endpoint daftar.
- `PUT /api/user/profile-update` menerima file, sehingga klien harus memakai `POST` + `_method=PUT`.

## Ditemukan & diperbaiki di v1.7 (tidak ada di daftar awal)

| # | Lokasi | Temuan |
|---|---|---|
| N1 | Pencarian `penjualan.index`, `indexBarangKeluar`, `pembelian.index`, `indexBarangMasuk` | `orWhere` tanpa grup membatalkan filter halaman → data jenis lain ikut tampil saat mencari. ✅ |
| N2 | `index_barang`, `index_pembelian`, `index_barang_masuk` | Query N+1 (galeri/kategori/user per baris). ✅ |
| N3 | Daftar transaksi | Memuat seluruh riwayat tanpa batas. ✅ paginasi 100/halaman |
| N4 | `AdminBerandaController` | Bulan pembanding salah saat dibuka tanggal 29–31 (overflow `subMonth`). ✅ |
| N5 | `/staff` | Selalu 500: layout memanggil rute `operator.index` yang tidak ada. ✅ |
| N6 | Hapus penjualan | `terjual` tidak berkurang bila `terjual == jumlah`. ✅ |
| N7 | Transaksi stok | Tanpa penguncian baris → update stok bersamaan bisa saling menimpa. ✅ `lockForUpdate` |
| N8 | Data | `laporan_id = 1` tercatat di dua penjualan (#7, #10) — bukti B14. Data lama dibiarkan (perlu dicek manual oleh admin gudang); kiriman baru sudah tidak bisa ganda. ✅ |
| N9 | Hapus penjualan/pembelian (web) | Penolakan karena beda user `return` di dalam transaksi tanpa rollback. ✅ |
| N10 | `CustomerController@destroy` | Hapus customer ikut menghapus semua penjualannya (FK cascade) tanpa mengembalikan stok, dan meninggalkan id yatim di laporan/tagihan teknisi. ✅ hapus hanya bila tidak dipakai; selain itu Arsipkan |
| N11 | `UserController@destroy` | Hapus user ikut menghapus customer miliknya (`mitra_id`), lalu penjualan customer itu, plus semua penjualan/pembelian yang ia catat (FK cascade), tanpa mengembalikan stok, dan id yatim di teknisi. ✅ hapus hanya bila akun belum dipakai di gudang & teknisi; selain itu status Arsip |

