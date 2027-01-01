# Peta Kode — Web Gudang (Beta-v1.7.0)

Untuk agent AI dan developer: cari fitur di tabel, buka hanya file yang disebut. Semua path relatif
dari root repo. Kontrak detail ada di dokumen yang ditautkan; file ini hanya peta.

Terakhir dicocokkan dengan kode: 2026-12-13. Bila menambah/memindah file, perbarui baris di sini.

## Daftar isi

1. [Struktur folder](#1-struktur-folder)
2. [Fitur panel web → file](#2-fitur-panel-web--file)
3. [Komponen lintas fitur](#3-komponen-lintas-fitur)
4. [Endpoint API → siapa pemakainya](#4-endpoint-api--siapa-pemakainya)
5. [Resep perubahan umum](#5-resep-perubahan-umum)
6. [Jebakan yang sudah diketahui](#6-jebakan-yang-sudah-diketahui)

## 1. Struktur folder

```
app/
  Console/Commands/PruneIdleTokens.php   token:prune-idle (jadwal 02:30 di Console/Kernel.php)
  Console/Commands/KunciAsetBulanan.php  aset:kunci (jadwal harian 00:05, sekali per periode)
  Console/Commands/BatalOrderKatalogKedaluwarsa.php  katalog:batal-kedaluwarsa (jadwal tiap jam)
  Console/Commands/CekFinance.php        finance:cek [--dari= --sampai=] (ringkasan vs daftar API finance, hanya baca; exit 1 bila berbeda)
  Console/Commands/CekServer.php         server:cek [--online] (kesehatan server; exit 1 bila ada yang gagal)
  Helpers/helpers.php                    formatRupiah(), sendTelegramMessage()  (autoload composer "files")
  Http/Controllers/                      satu controller per fitur; method *Api = endpoint API
  Http/Controllers/Auth/                 LoginController (web + /api/login v1), LoginApiController (/api/auth/*)
  Http/Controllers/Concerns/             RecordsOncePerLaporan (kunci stok + cek kiriman ulang)
  Http/Middleware/                       izin, akun.web, akun.aktif, bukan.mitra, role
  Models/                                Eloquent; nama tabel tunggal (barang, penjualan, …)
  Support/HakAksesGudang.php             katalog izin, peta bawaan, cek izin, halaman awal
config/sanctum.php                       prune_idle_days (env SANCTUM_PRUNE_IDLE_DAYS, default 60)
config/panduan.php                       isi halaman Panduan (role, kategori, topik + langkah/tips/izin) v1.11
database/migrations/                     2026_12_13_* = tambahan v1.7 (index, permissions)
database/seeders/PermissionSeeder.php    sinkron katalog izin (idempoten)
resources/views/                         Blade Sneat; layouts/partials/menu_sidebar.blade.php = sidebar semua role
routes/web.php                           panel (grup auth + akun.web, tiap rute izin:<kode>)
routes/api.php                           API (auth:sanctum + akun.aktif)
routes/katalog.php                       katalog online publik v1.9 (domain/prefix dari config/katalog.php)
docs/                                    dokumentasi (mulai dari README.md)
graphify-out/                            graf kode hasil graphify (bisa basi)
```

## 2. Fitur panel web → file

Kolom **Izin** = kode di middleware `izin:`; superadmin selalu lolos.

| Fitur | Rute (nama) | Controller | View | Model / tabel | Izin |
|---|---|---|---|---|---|
| Login / logout web | `/`, `/login`, `/logout` | `Auth\LoginController@showLoginForm/login/logout` | `auth/login` | `users` | — |
| Halaman awal setelah login | `/operator/dashboard` (`operator.dashboard`) | `ProfilController@halamanAwal` → `HakAksesGudang::halamanAwal()` | — | — | login |
| Dashboard admin | `/admin/dashboard` (`dashboard.*`) | `AdminBerandaController@index` (aset/rusak/hilang lewat `Support/AsetGudang`; bagian lain per izin lewat `Support/Beranda`) | `admin/beranda`, `admin/partials/banding_bulan`, `beranda_kepala`, `beranda_tugas`; `public/css/beranda.css` | barang, penjualan, pembelian, `MutasiStok`, `AsetBulanan` | `dashboard.lihat` |
| Barang | `/admin/barang` (`barang.*`), `barang.toggleStatus`, `delete-image` | `BarangController` | `barang/index_barang` (baris: `partials/baris_barang`; pembaruan otomatis: `public/js/barang-live.js`, `public/css/daftar-barang.css`), `create_barang`, `edit_barang`, `show_barang` | `Barang`, `Galeri`, `Kategori` | `barang.lihat` / `barang.kelola` |
| Kategori | `/admin/kategori` (`kategori.*`) | `KategoriController` | `barang/*_kategori_barang` | `Kategori` | `kategori.kelola` |
| Pembelian (dari supplier) | `/admin/pembelian` (`pembelian.*`), `pembelian.getHargaBeli` | `PembelianController@index/show/create/store/edit/update/destroy` | `pembelian/index_pembelian`, `show_pembelian` (v1.14, + diskusi), `create_pembelian`, `edit_pembelian` | `Pembelian`, `PembelianBarang` | `pembelian.lihat` / `pembelian.kelola` |
| Barang Masuk (dari teknisi) | `/admin/barang-masuk` (`pembelian.indexBarangMasuk`) | `PembelianController@indexBarangMasuk` | `pembelian/index_barang_masuk` | `pembelian` dengan `kegiatan` terisi | `barang_masuk.lihat` |
| Penjualan (ke customer) | `/admin/penjualan` (`penjualan.*`), `/get-harga-jual`, `/get-stok/{id}` | `PenjualanController@index/show/create/store/destroy/getHargaJual/getStok` (store → `Support/TransaksiGudang::catatPenjualan`) | `penjualan/index_penjualan`, `show_penjualan` (v1.14, + diskusi), `create_penjualan` | `Penjualan`, `PenjualanBarang` | `penjualan.lihat` / `penjualan.kelola` |
| Pengajuan transaksi operator (v1.13) | `/admin/pengajuan` (`pengajuan.index/show/create/store/edit/update/batal/setujui/tolak`) | `PengajuanTransaksiController` → `Support/Pengajuan` (alur) → `Support/TransaksiGudang` (catat, sama dengan input admin) | `pengajuan/index`, `pengajuan/show`; form = `penjualan/create_penjualan`, `pembelian/create_pembelian` (variabel `formAksi`, `barisAwal`) | `PengajuanTransaksi` (`pengajuan_transaksi`), `Notifications/PengajuanTransaksiNotif` | `penjualan.ajukan` / `pembelian.ajukan` / `transaksi.setujui` |
| Barang Keluar (dari teknisi) | `/admin/barang-keluar` (`penjualan.indexBarangKeluar`) | `PenjualanController@indexBarangKeluar` | `penjualan/index_barang_keluar` | `penjualan` dengan `customer_id` null | `barang_keluar.lihat` |
| Stok Rusak & Second (v1.8) | `/admin/stok-kondisi` (`stok-kondisi.index/store/harga/destroy`) | `StokKondisiController` (mutasi lewat `Support/KondisiStok`) | `barang/index_stok_kondisi` | `Barang` (`stok_second`, `stok_rusak`, `harga_second`), `MutasiStok` | `stok_kondisi.lihat` / `stok_kondisi.kelola` |
| Barang Hilang (v1.8) | `/admin/barang-hilang` (`barang-hilang.index/store/destroy`) | `BarangHilangController` (turunan `StokKondisiController`) | `barang/index_barang_hilang` | `MutasiStok` jenis `hilang` | `barang_hilang.lihat` / `barang_hilang.kelola` |
| Customer | `/admin/customer` (`customer.*`), `customer.arsip` | `CustomerController` (+`toggleArsip`); cek hapus `Support/PemakaianCustomer` | `admin/customer_*` | `Customer` (`mitra_id` → users, `status` aktif/arsip, scope `aktif()`) | `customer.kelola` (+`customer.hapus`) |
| Supplier | `/admin/supplier` (`supplier.*`) | `SupplierController` | `admin/supplier_*` | `Supplier` | `supplier.kelola` (store juga `pembelian.kelola`) |
| Akun user | `/admin/users` (`users.*`), `user.toggleStatus` | `UserController@index…destroy/toggleStatus`; cek hapus `Support/PemakaianUser` | `admin/users-index`, `user-create`, `user-edit` | `User` | `user.kelola` (+`user.hapus`) |
| Setting bot Telegram | `/admin/setting` (`setting.*`) | `SettingController` | `admin/setting_bot_telegram` | paket `qcod/laravel-settings` | `setting.kelola` + `setting.bot` |
| Kesehatan server | `/admin/kesehatan-server` (`kesehatan-server.index`), `/admin/kesehatan-server/pasang-scheduler.sh`, `php artisan server:cek` | `KesehatanServerController@index/skripScheduler`, `Console/Commands/CekServer`; semua cek di `Support/KesehatanServer` (detak scheduler: cache `kesehatan:detak_scheduler` tiap menit dari `Console/Kernel.php`; `statusScheduler()`); popup Panduan server: `Support/PanduanServer` + `Support/PanduanCron` (sama dengan teknisi & billing, beda namespace) | `admin/kesehatan-server`, `admin/partials/panduan-server(-kode)` | — (hanya-baca) | `server.kesehatan` |
| Hak akses role | `/admin/hak-akses` (`hak-akses.index/update`) | `HakAksesController` | `admin/hak-akses` | `permissions`, `role_permissions` | `role:superadmin` saja |
| Profil sendiri | `/profil`, `/profil/password`, `/profil/foto` (`profil.*`) | `ProfilController` | `profil/edit` | `User` | login |
| Order katalog online (v1.9) | `/admin/order` (`katalog-order.*`) | `KatalogOrderController` (konfirmasi lewat `Support/Katalog::catatPenjualan`) | `katalog_admin/order_index`, `order_show` | `KatalogOrder`, `KatalogOrderBarang` → `Penjualan` | `order.lihat` / `order.kelola` |
| Pembayaran & Tagihan Gudang (v1.15) | `/admin/tagihan` (`tagihan.index`), `/admin/pembayaran/*` (`pembayaran.store/batal/bukti`) | `PembayaranController` → `Support/Pembayaran` | `pembayaran/_kartu` (dipakai detail penjualan, pembelian, order), `pembayaran/tagihan` | `PembayaranTransaksi`, `KasRekening` | `pembayaran.lihat` / `.catat` / `.batal` |
| Cetak struk penjualan lunas (v1.16.4) | `/admin/penjualan/{id}/struk` (`penjualan.struk`) | `PenjualanController@struk`; syarat cetak `Support/Pembayaran::alasanTanpaStruk` (dipakai tombol dan server) | `penjualan/struk` (berdiri sendiri, tanpa tema panel); tombol di `penjualan/index_penjualan` dan `pembayaran/_kartu`; nama toko `config('katalog.nama_toko')`, WA dari Setting Katalog | `Penjualan`, `PembayaranTransaksi` | `penjualan.lihat` + `pembayaran.lihat` |
| Kas & Rekening (v1.15) | `/admin/kas-rekening` (`kas-rekening.*`) | `KasRekeningController` | `pembayaran/kas_rekening` | `KasRekening` | `kas_rekening.kelola` |
| Integrasi Finance (v1.15) | `/admin/integrasi-finance` (`integrasi-finance.*`) | `IntegrasiFinanceController` | `admin/integrasi_finance` | `KlienFinance` | `role:superadmin` |
| Setting katalog (v1.9) | `/admin/katalog-setting` (`katalog-setting.*`) | `KatalogSettingController` | `katalog_admin/setting` | `KatalogOngkirZona`, `KatalogDiskonMitra`, settings `katalog_*` | `katalog.atur` |
| Pesan pribadi (v1.10) | `/pesan` (`pesan.*`) | `PesanController` → `Support/PesanPribadi` | `pesan/index`, `pesan/_avatar` | `PesanPercakapan`, `Pesan` (isi `encrypted`) | login web (peserta saja) |
| Diskusi data (v1.10) | `/komentar/{jenis}/{id}` (`komentar.*`) | `KomentarController` → `Support/Diskusi` | `komentar/_tombol` (tombol diskusi di kolom Aksi) + `komentar/_modal` (popup, muat/kirim lewat JSON) + `_gaya_tabel`, dipakai daftar penjualan/pembelian/pengajuan (controller eager-load `komentar.user`) dan daftar barang — v1.14; `komentar/_aset` = gaya + skrip `window.Diskusi.siapkan()`, `komentar/_utas` (di-include `barang/show_barang`, `penjualan/show_penjualan`, `pembelian/show_pembelian`, `pengajuan/show` — v1.14), `komentar/show` | `Komentar`, `komentar_mention` | izin melihat data (`Diskusi::JENIS`) |
| Panduan pemakaian (v1.11) | `/panduan` (`panduan.index`) | `PanduanController@index` → `Support/Panduan` | `panduan/index` (search, tab role, accordion; JS di view) | — (isi di `config/panduan.php`) | login web |
| Cari semua isi panel (v1.16.3) | `GET /cari`, `/cari/cepat` | `PencarianController` → `Support/Pencarian` | `layouts/partials/cari_global`, `cari/index`; `public/js/cari-global.js`, `public/css/tampilan.css` | semua tabel data (hanya baca) | — (disaring per izin tiap jenis) |
| Atur Tampilan / tema per user (v1.16) | `PUT /tema` (`tema.update`) | `TemaController@update` → `Support/Tema` | `layouts/partials/tema_kepala` (CSS di `<head>`), `tema_panel` (panel); `public/js/tema.js`, `public/css/tampilan.css` | tabel `tema_pengguna` | — (login web, milik sendiri) |
| Notifikasi lonceng (v1.10) | `/notifikasi` (`notifikasi.*`) | `NotifikasiController`; kirim di `Diskusi::beriTahu` | `notifikasi/index`, `layouts/partials/navbar_notifikasi` | `notifications`, `Notifications/KomentarBaru` | login web |
| Beranda staff | `/staff` (`operator.index`) | `OperatorBerandaController@index` → `Support/Beranda` | `operator/beranda` (partial sama dengan dashboard) | — | `beranda.staff` |

Hapus penjualan/pembelian milik user lain butuh `transaksi.hapus_semua`.

**Katalog online publik (v1.9)** — `routes/katalog.php` (dimuat paling awal dari `web.php`), domain `KATALOG_DOMAIN`
atau prefix `/katalog` (`config/katalog.php`). Controller di `Http/Controllers/Katalog/`: `BelanjaController`
(daftar/detail), `KeranjangController` (keranjang session), `OrderPembeliController` (checkout, lacak, order, bukti),
`AkunMitraController` (login mitra guard `katalog`, Order saya). View `resources/views/katalog/*`, layout
`layouts/katalog`. Limiter bernama `katalog-*` di `RouteServiceProvider`. Detail: [WEB_ROUTES.md §7](WEB_ROUTES.md#7-katalog-online-v19),
[CHANGES_v1.9.md](CHANGES_v1.9.md).
Detail perilaku tiap fitur: [WEB_ROUTES.md §6](WEB_ROUTES.md#6-perilaku-fitur-di-panel).

## 3. Komponen lintas fitur

| Komponen | File | Dipakai untuk |
|---|---|---|
| `izin:<kode,…>` | `Http/Middleware/IzinMiddleware.php` | Rute panel web. Salah satu kode cukup. Belum login → `/login`, ditolak → 403. Jangan dipasang di api.php |
| `akun.web` | `Http/Middleware/AkunWebAktif.php` | Grup panel: keluarkan sesi akun arsip atau tanpa izin web |
| `SesiDiam` | `Http/Middleware/SesiDiam.php` + `public/js/sesi-diam.js` + `SesiController` | v1.12: logout otomatis saat diam (grup `web`, `session.batas_diam`). JS: hitung diam, peringatan 30 dtk, sinkron antar-tab, detak + token CSRF, pemberitahuan 401/419 untuk AJAX/fetch. Request latar (polling) → kirim header `X-Sesi-Latar` agar tidak dihitung aktivitas |
| Form kedaluwarsa (419) | `Support/FormKedaluwarsa.php` (dipasang di `Exceptions/Handler.php`) + `public/js/login-segar.js` | v1.16: form biasa dengan token CSRF lama dialihkan (tamu → login, sudah login → form asal + isian, katalog → halaman katalog asal). AJAX/fetch tetap 419. Form login baru → beri atribut `data-login-segar` dan muat skripnya |
| `akun.aktif` | `Http/Middleware/EnsureAccountActive.php` | API: token akun dengan `status` ≠ `aktif` → 401 |
| `bukan.mitra` | `Http/Middleware/DenyMitraWrite.php` | API tulis stok: role `mitra` → 403 |
| `role:<role,…>` | `Http/Middleware/RoleMiddleware.php` | Pola lama; kini hanya `/admin/hak-akses` |
| `HakAksesGudang` | `Support/HakAksesGudang.php` | `IZIN` (katalog), `BAWAAN` (peta awal, jangan diubah), `boleh()`, `diberikanKeRole()` (izin yang dicentang saja, tanpa jalur superadmin — untuk menu khusus role), `bolehMasukWeb()`, `akunAktif()`, `halamanAwal()`, `simpan()`, `sinkronKatalog()` |
| `DataTeknisi` | `Support/DataTeknisi.php` | Baca DB teknisi (koneksi `teknisi`, env `TEKNISI_DB_DATABASE`); tidak diatur/gagal = alasan penolakan. `pemakaianKolom()` mencari kolom berisi id di semua tabel teknisi |
| `PemakaianCustomer` | `Support/PemakaianCustomer.php` | Alasan customer tidak boleh dihapus: penjualan, akun mitra, 5 tabel teknisi |
| `PemakaianPenjualan` | `Support/PemakaianPenjualan.php` | v1.15: alasan penjualan tidak boleh dihapus dari panel: masih ada di tagihan teknisi (tabel `penjualan` teknisi) |
| `ResetPassword` | `Support/ResetPassword.php` | v1.16.5: `reset()` (password sementara, cabut token, catat), `terakhir()`/`sesiUsang()` dipakai `AkunWebAktif` & `Katalog::mitra()`, `emailSiap()` untuk halaman login. Popup `admin/partials/reset_password`; perintah `user:reset-password` |
| `PemakaianUser` | `Support/PemakaianUser.php` | Alasan user tidak boleh dihapus: penjualan/pembelian/customer/absensi gudang, pencatat pembayaran & token finance (v1.15), `users` cermin teknisi, kolom teknisi `user_id`/`teknisi_id`/`mitra_id`/`pengirim_id`/`*_oleh` |
| `RecordsOncePerLaporan` | `Http/Controllers/Concerns/RecordsOncePerLaporan.php` | `kunciBarang()` (lock baris barang urut id), `isiSama()` (bandingkan jumlah per barang + kondisi, v1.8) |
| `KondisiStok` | `Support/KondisiStok.php` | v1.8: kondisi `normal`/`second`/`rusak` → kolom stok (`kolom()`), `normalisasi()` (kosong = normal), `hargaJual()` (harga second), katalog `JENIS` mutasi, `catat()` / `batalkan()` mutasi dengan cek stok asal |
| Sidebar menu | `resources/views/layouts/partials/menu_sidebar.blade.php` | Satu menu untuk semua role, di-`@include` oleh `app_sneat` dan `app_sneat_client`. Kelompok: Gudang, Transaksi, Master Data, Pengaturan, Akun; item & judul kelompok disembunyikan per izin. Menu baru → tambah di sini saja |
| Layout staff | `resources/views/layouts/app_sneat_client.blade.php` | Halaman `/staff` (sidebar sama dengan layout utama) |
| Helper | `app/Helpers/helpers.php` | `formatRupiah()`, `sendTelegramMessage()` |
| Pembersih token | `Console/Commands/PruneIdleTokens.php` | `token:prune-idle {--days=} {--dry-run}` |
| Isi dashboard | `Support/Beranda.php` | v1.16.1: `aksiCepat()`, `perluTindakan()`, `tren()`, `barangTerlaris()`, `stokMenipis()`, `transaksiTerbaru()`, `pengajuan()`; semua menurut izin user. Bagian baru → tambah di sini + `admin/beranda`, daftar izinnya di WEB_ROUTES |
| Aset & kerugian | `Support/AsetGudang.php` | v1.8.1: `hitung($awalBulan)` (aset stok normal, rusak, hilang bulan itu), `kunci($awalBulan)` (simpan ke `aset_bulanan` bila belum ada) |
| Katalog | `Support/Katalog.php` | v1.9: `mitra()` (guard `katalog`), `dipesan()` (stok semu = order baru), `tersedia()`, `labelStok()`, `diskonUntuk()`/`harga()`, `buatKode()`, `normalisasiHp()`, `linkWa()`, `kabariAdmin()` (Telegram), `catatPenjualan()` (order → penjualan, kunci barang) |
| Pembayaran | `Support/Pembayaran.php` | v1.15: `queryTagihan()` = satu-satunya aturan transaksi milik gudang (dipakai panel dan API), `untuk()`/`untukBanyak()` (ringkasan; null = ditagih teknisi), `alasanTanpaStruk()`, `catat()`, `batalkan()`, `hubungkanOrder()`, `pastikanTanpaUang()` (jaga hapus/batal), `sinkron()`. Ditolak → `Exceptions/PembayaranDitolak` |
| API finance | `Support/ApiFinance.php`, `Middleware/TokenFinance.php` | v1.15: bentuk data + kursor, `ringkasan()`; token klien, IP, HTTPS |
| Diskusi | `Support/Diskusi.php` | v1.10: `JENIS` (data yang bisa didiskusikan + izin melihatnya), `petaMorph()` (dipasang di `AppServiceProvider`), `bolehLihat()`, `idPelihat()`, `utas()`, `kirim()` (mention + notifikasi + Telegram), `hapus()`, `kandidatMention()`; v1.14: `tagCepat()` (pembuat + admin), `kirimPrivat()` (lanjut ke pesan pribadi), `akses` per baris di `JENIS`, `lupakanMemo()` (test) |
| Panduan | `Support/Panduan.php` | v1.11: `roleBisaPanel()`, `berlakuUntukRole()` (izin / izin_semua / untuk), `teks()` (`**tebal**` → `<strong>`, sisanya di-escape), `susun()` (topik per kategori + role + tautan) |
| Pencarian | `Support/Pencarian.php` | v1.16.3: `JENIS` (jenis data + izinnya; satu method per jenis), `HALAMAN` (menu & aksi), `semua()` untuk dropdown, `satu()` berhalaman. Kata yang jarang dibatasi daftar id (maks 1000; di atas itu MariaDB sangat lambat), kata umum disaring per baris dari yang terbaru |
| Tema | `Support/Tema.php` | v1.16: `BAWAAN`, `PILIHAN`, `milik()` (memo per request, aman bila tabel belum ada), `simpan()`, `html()` (atribut `<html>`), `turunan()` (warna dijaga tetap terbaca). `Console/Commands/BuatTemaCss` (`tema:css`) membuat `public/css/tema.css` dari CSS Sneat + `resources/css/tema-tambahan.css`; jangan edit `tema.css` langsung |
| PesanPribadi | `Support/PesanPribadi.php` | v1.10: `kontak()`, `bolehDihubungi()`, `percakapan()`, `badge()` (memo per request, aman bila tabel belum ada), `daftar()`, `kirim()`, `tandaiDibaca()`, `format()`; v1.14: `isiHtml()` (escape lalu tautan panel relatif `/admin/…`, `/komentar/…` jadi link; JS `isiTeks` di `pesan/index` sama) |
| Navbar pesan & lonceng | `resources/views/layouts/partials/navbar_notifikasi.blade.php` | v1.10: di-`@include` kedua layout sebelum dropdown avatar; badge diperbarui tiap 60 detik |
| Kunci aset bulanan | `Console/Commands/KunciAsetBulanan.php` | `aset:kunci {--periode=YYYY-MM} {--dry-run}`; default bulan lalu; idempoten |
| Batal otomatis order katalog | `Console/Commands/BatalOrderKatalogKedaluwarsa.php` | `katalog:batal-kedaluwarsa {--hari=} {--dry-run}`; hanya status `baru` lebih dari `config('katalog.batal_otomatis_hari')` (bawaan 3); UPDATE bersyarat status=baru supaya tidak bentrok dengan konfirmasi admin |

Alur bisnis (stok, harga, pemisahan jenis transaksi, Telegram):
[ARCHITECTURE.md §6](ARCHITECTURE.md#6-alur-bisnis-inti). Siklus request & role:
[ARCHITECTURE.md §4–5](ARCHITECTURE.md#4-siklus-request).

## 4. Endpoint API → siapa pemakainya

Hasil `grep` kode teknisi dan billing (2026-12-13). Endpoint yang dipakai pemakai **harus tetap
memberi respons yang sama**. Kontrak lengkap: [API.md](API.md).

| Endpoint | Controller@method | Teknisi | Billing | Catatan |
|---|---|:-:|:-:|---|
| `POST /api/login` (v1) | `Auth\LoginController@apiLogin` | ✓ | | login utama teknisi |
| `POST /api/auth/login` | `Auth\LoginApiController@authLogin` | | ✓ | `application=billing`; aplikasi Finance memakai `application=finance` (sejak v1.8.2, token terpisah) |
| `GET /api/auth/me` | `LoginApiController@me` | | ✓ | billing cek status tiap 5 menit (cache) |
| `POST /api/auth/logout` | `LoginApiController@logoutApi` | ✓ | ✓ | tanpa `akun.aktif` (akun nonaktif tetap bisa cabut token) |
| `GET /api/user` | closure | ✓ | | |
| `PUT /api/user/update` | `UserController@apiUserUpdate` | ✓ | ✓ | termasuk ganti password |
| `PUT /api/user/profile-update` | `UserController@apiUserProfilUpdate` | ✓ | ✓ | file → klien pakai POST + `_method=PUT`; billing sejak Des 2026 (ganti foto dari Profil Saya, JPEG 600 px) |
| `GET /api/get-user/{id}`, `/get-user-admin`, `/get-username/{name}` | `UserController@apiUser/apiUserAdmin/apiUsername` | ✓ | | |
| `GET /api/get-teknisi/{id}`, `/get-helper/{id}` | `UserController@apiTeknisi/apiHelper` | ✓ | | |
| `GET /api/get-user-mitra` | `UserController@apiUserMitra` | ✓ | ✓ | v1.9.2; `bukan.mitra`; mengisi salinan user lokal dengan akun mitra yang belum pernah login (teknisi `UserMirror::syncMitra`, billing `ApiAuthService::syncMitraAccounts`) |
| `GET /api/get-customer` | `CustomerController@getCustomers` | ✓ | | paling sering dipanggil; semua customer + field `status` (arsip disaring di select teknisi via `pelangganDipilih()`) |
| `GET /api/get-barang`, `/get-barang-global`, `/get-barang-kembali` | `BarangController@getBarangs*` | ✓ | | |
| `GET /api/get-barang-second` | `BarangController@getBarangsSecondApi` | (siap pakai) | | v1.8; teknisi belum memanggilnya (stok second dicek gudang saat `POST /api/penjualan`) |
| `POST /api/penjualan`, `/penjualan-destroy` | `PenjualanController@storeApi/destroyApi` | ✓ | | Accept/Cancel laporan; `bukan.mitra`; idempoten per `laporan_id` |
| `POST /api/pembelian`, `/pembelian-destroy` | `PembelianController@storeApi/destroyApi` | ✓ | | sama seperti penjualan; v1.8 `barang.*.kondisi` opsional (teknisi mengirim hanya bila saklar `GUDANG_KONDISI_BARANG` aktif) |
| `GET /api/get-penjualan/{laporan_id}`, `/get-penjualan-by-id/{id}`, `/get-penjualan-mitra/{id}` | `PenjualanController@getPenjualanApi*/getPenjualanMitraApi` | ✓ | | portal mitra memakai token mitra |
| `GET /api/get-penjualan-by-ids?ids=` | `PenjualanController@getPenjualanApiByIds` | ✓ | | batch (v1.7); teknisi `App\Services\PenjualanGudang` fallback ke by-id |
| `GET /api/get-pembelian/{laporan_id}` | `PembelianController@getPembelianApi` | ✓ | | |
| `POST /api/send-message`, `/send-photo` | `SendMessageTelegram@sendMessageApi/sendPhotoApi` | ✓ | | mitra boleh |
| `GET /api/get-barang/{id}`, `/get-stok-minim`, `/get-kategori`, `/get-supplier` | `BarangController`, `KategoriController`, `SupplierController` | | | baru v1.7, belum dipakai |
| `GET /api/public-barang`, `/api/ping` | `BarangController@getBarangsPublic`, closure | | | publik |
| `GET /api/barangs` (di web.php) | `BarangController@getBarangs` | | | `auth:web,sanctum` |
| `GET /api/finance/v1/*` | `Api\FinanceController` | | | v1.15; untuk web finance (belum dibuat). Token sendiri (`KlienFinance`), bukan Sanctum. [API-FINANCE-V1.md](API-FINANCE-V1.md) |

Di sisi pemakai: teknisi memanggil lewat `ApiResponse` (`app/Helpers/helpers.php`), base URL
`config('api.base_url')` = env `APP_URL_API`; billing lewat `App\Services\Auth\ApiAuthService`.
Peran efektif di teknisi diambil dari tabel `peran_user` teknisi, bisa beda dari role gudang
(mis. `magang` gudang = `magang_admin` di teknisi yang menyetujui laporan) — karena itu API tidak
membatasi role selain memblok tulis stok oleh `mitra`.

## 5. Resep perubahan umum

**Menambah endpoint API baru**
1. Method baru di controller fiturnya (akhiran `Api` atau `get…`), jangan ubah method lama.
2. Daftarkan di grup `['auth:sanctum','akun.aktif']` di `routes/api.php`; tambah `bukan.mitra` bila
   mengubah stok/data.
3. Tulis di `docs/API.md` (§3 tabel + bagian baru) dan baris di §4 file ini.

**Mengubah respons endpoint yang sudah dipakai** → anggap memecah teknisi/billing. Tambah field boleh
(klien mengabaikan field tak dikenal); mengganti/menghapus field, status code, atau aturan akses butuh
izin owner dan perubahan di pemakai. Catat dampak per aplikasi seperti di `CHANGES_v1.7.md §C`.

**Menambah izin / halaman panel**
1. Tambah kode di `HakAksesGudang::IZIN` (grup yang cocok). Jangan ubah `BAWAAN`.
2. Bila role tertentu harus langsung punya izin itu: migration baru yang menyisipkan baris
   `role_permissions` (jangan edit `2026_12_13_000002`).
3. Pasang `->middleware('izin:kode')` di rute; sembunyikan tombol/menu dengan
   `@if (\App\Support\HakAksesGudang::boleh(auth()->user(), 'kode'))`.
4. Jalankan `php artisan db:seed --class=PermissionSeeder`; perbarui `HAK_AKSES.md §2`.

**Menambah/mengubah panduan** (halaman `/panduan`)
1. Tambah blok di `config/panduan.php` → `topik` (`id` unik, `kategori`, `judul`, `langkah`, opsional `tips`, `awas`,
   `kata_kunci`, `rute`). Siapa yang melihat: `izin` (salah satu), `izin_semua`, atau `untuk` (role); kosong = semua
   role yang bisa masuk panel. Jangan tulis role tetap bila bisa memakai izin.
2. Fitur/menu baru → tambah topiknya juga, supaya panduan tidak basi. `php artisan config:clear` bila config di-cache.

**Mengubah logika stok** (`store`, `destroy`, `storeApi`, `destroyApi` penjualan/pembelian)
- Selalu di dalam `DB::beginTransaction()`; setiap `return` error di tengah harus `DB::rollBack()`.
- Kunci barang dulu (`kunciBarang`) sebelum membaca stok; urutan kunci berdasarkan id (hindari deadlock).
- Cocokkan tabel dampak di [ARCHITECTURE.md §6.1](ARCHITECTURE.md#61-stok) dan perbarui bila berubah.

**Menambah kolom/tabel** → migration baru (nama `YYYY_MM_DD_HHMMSS_*`), tambahkan ke `$fillable`
model, perbarui `DATABASE.md`. Kolom baru harus nullable/berdefault agar teknisi tidak terganggu.

**Mengubah pencarian/daftar panel** → lihat [WEB_ROUTES.md §5](WEB_ROUTES.md#5-pencarian--paginasi-v17);
bungkus `orWhere` dalam closure, eager-load relasi (`with()`), pakai `PER_PAGE`.

**Menu atau jenis data baru** → tambahkan juga ke pencarian: menu di `Pencarian::HALAMAN`, data di `Pencarian::JENIS` + method-nya,
dengan izin yang sama seperti halamannya. `PencarianTest` gagal bila ada menu sidebar yang belum terdaftar.

## 6. Jebakan yang sudah diketahui

- Format respons API tidak seragam (`success` vs `status`, `message` vs `error`) — disengaja dipertahankan.
- Rute resource "kelola" harus didaftarkan **sebelum** "lihat" di `web.php`, supaya `/create` tidak
  tertangkap rute `show`.
- `Customer` terhubung ke user lewat `mitra_id`, bukan `user_id`.
- FK ber-`ON DELETE CASCADE`: hapus customer → penjualannya ikut terhapus; hapus user → customer-nya, penjualan &
  pembelian yang ia catat ikut terhapus. Semua tanpa mengembalikan stok. Karena itu hapus customer/user lewat
  `PemakaianCustomer`/`PemakaianUser`; jangan menambah hapus permanen lain tanpa cek pemakaian serupa.
- Pilihan customer di form: pakai `Customer::aktif()`, bukan `Customer::all()`.
- `users` tidak punya kolom `username`; `LoginApiController@me` tetap mengirim `username: null` (B7).
- Tabel `absensi`/`absensi_logs` hanya punya model; tidak ada controller/rute di gudang.
- `kode_barang` dibuat dari ID terakhir + 1 (B11) — bisa bentrok bila dua tambah barang bersamaan.
- Admin punya `setting.kelola` tetapi tidak `setting.bot` (lihat HAK_AKSES.md).
- Bug terbuka lain: [KNOWN_ISSUES.md](KNOWN_ISSUES.md) (yang tanpa ✅).
