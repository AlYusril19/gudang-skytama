# Panduan Agent AI — Web Gudang

Baca file ini dulu. Isinya cukup untuk mulai mengubah fitur tanpa membaca seluruh kode:
aturan yang tidak boleh dilanggar, peta file, dan cara membuktikan perubahan aman.
Detail ada di [docs/](docs/README.md); peta "fitur → file" ada di [docs/CODE_MAP.md](docs/CODE_MAP.md).

## 1. Sistem ini apa

- Laravel 10, PHP 8.2 (XAMPP, Windows), MySQL, Blade + template Sneat, Sanctum untuk token API.
- Web Gudang = **sumber data utama** untuk user, barang/stok, penjualan (barang keluar), pembelian
  (barang masuk), customer, supplier, dan notifikasi Telegram.
- Dipakai **produksi setiap hari**. Dua web lain mengambil datanya lewat API:

| Web | Folder lokal | Port dev | DB clone | Memakai API gudang untuk |
|---|---|---|---|---|
| Gudang (ini) | `C:\xampp\htdocs\gudang-by-claude` | 8000 | `gudang_skytama_by_claude` | — |
| Teknisi | `C:\xampp\htdocs\teknisi-by-claude` | 8080 | `teknisi_by_claude` | login v1, data barang/user/customer, catat & batalkan stok saat laporan di-Accept/Cancel, Telegram, portal mitra |
| Billing | `C:\xampp\htdocs\billing - by Claude` | 8081 | `by_claude_billing` | `auth/login`, `auth/me`, `auth/logout`, `user/update` (password, biodata, ID Telegram), `user/profile-update` (foto), dan `get-user-mitra` (salin akun mitra yang belum login) |

Daftar endpoint per pemakai: [docs/CODE_MAP.md §4](docs/CODE_MAP.md#4-endpoint-api--siapa-pemakainya).

## 2. Aturan wajib (dari owner)

1. **Jangan ubah struktur atau alur yang sudah berjalan.** Perubahan harus kompatibel ke belakang:
   pemanggil yang sah mendapat respons yang sama persis.
2. **Perubahan API yang memaksa teknisi/billing ikut berubah** → tulis dampaknya per aplikasi di
   docs, beri tahu owner, dan **minta persetujuan dulu**. Bila disetujui, perbaiki juga kode
   teknisi/billing, lalu jalankan test suite mereka.
3. Bila sistem lama harus diganti, pertahankan yang lama (jadi arsip, tetap bisa dibaca) dan bangun
   yang baru berdampingan. Hanya bila memang mendesak.
4. **Database:** uji hanya di clone `*_by_claude`. Jangan pernah menyentuh `gudang_skytama` (asli)
   atau DB `billing` asli. Tidak ada perintah destruktif (`migrate:fresh`, `db:wipe`, `TRUNCATE`).
5. Jangan menampilkan atau menyimpan isi `.env`, password, atau token (termasuk di docs dan log).
6. Jangan commit kecuali diminta owner. Jangan ubah migration yang sudah ada; buat migration baru.
7. Jangan menghentikan server dev milik owner (port 8000/8080/8081). Untuk uji paralel pakai port lain
   (mis. 8097) lalu matikan proses yang Anda buat sendiri.

## 2a. Commit & versi (bila owner minta commit)

- Pakai **Semantic Versioning** (semver.org): `MAJOR.MINOR.PATCH`, tanpa "Beta", tanpa angka ke-4.
  - **MAJOR** naik bila ada perubahan besar yang merombak arsitektur atau tidak kompatibel dengan versi lama:
    perombakan total tampilan, respons/kontrak API berubah sehingga web lain wajib ikut diubah, atau alur lama
    dihapus. MINOR dan PATCH kembali ke 0.
  - **MINOR** naik hanya untuk **fitur utama baru** yang berdiri sendiri dan kompatibel ke belakang: modul, menu, atau
    alur kerja yang sebelumnya tidak ada. PATCH kembali ke 0.
  - **PATCH** naik untuk perbaikan bug, peningkatan performa, tambalan keamanan, dokumentasi, dan **pengembangan
    fitur yang sudah ada**: tombol, tampilan, filter, kolom, popup, atau fungsi tambahan yang masih satu alur dengannya.
  - Cara memutuskan: "apakah ini fitur utama baru, atau lanjutan fitur yang sudah ada?" Lanjutan → PATCH, walaupun
    di `CHANGELOG.md` tertulis `### Added`. Ragu → PATCH.
- Pesan commit rilis: `vX.Y.Z: ringkasan singkat` (contoh `v1.12.0: ekspor laporan stok ke Excel`). Isi detail di
  badan commit. Commit kecil yang bukan rilis (mis. hanya docs/aturan) boleh tanpa nomor versi.
- Satu commit rilis = satu nomor versi, tidak dipakai ulang. Bila owner minta push, buat juga tag beranotasi
  `git tag -a vX.Y.Z -m "ringkasan"` dan push tag-nya (`git push <remote> vX.Y.Z`).
- Format lama ("Beta-...", "Version ...", "Version-1.9.10.x", "Billing_v0.1.x") adalah riwayat; jangan diubah.
- Versi terakhir format lama: `Version 1.11.2` → rilis berikutnya mulai `v1.11.3` (perbaikan) atau `v1.12.0` (fitur).
  Samakan nomornya dengan blok `CHANGELOG.md` (`## [x.y.z] - [tanggal]`).
- Push hanya ke remote `skytama` (github gudang-skytama), branch `master`. Jangan sentuh remote `origin`.

## 3. Peta cepat

| Butuh | Lihat |
|---|---|
| Fitur X ada di file mana | [docs/CODE_MAP.md](docs/CODE_MAP.md) |
| Kontrak request/response API | [docs/API.md](docs/API.md) (§3 ringkasan, §11 format error) |
| Rute panel web & AJAX, pencarian, paginasi | [docs/WEB_ROUTES.md](docs/WEB_ROUTES.md) |
| Tabel, kolom, relasi, index | [docs/DATABASE.md](docs/DATABASE.md) |
| Role, izin, login web, profil | [docs/HAK_AKSES.md](docs/HAK_AKSES.md) |
| Alur stok & harga, siklus request | [docs/ARCHITECTURE.md §4–6](docs/ARCHITECTURE.md#6-alur-bisnis-inti) |
| Bug/risiko yang masih terbuka | [docs/KNOWN_ISSUES.md](docs/KNOWN_ISSUES.md) |
| Riwayat keputusan v1.7 & dampak ke teknisi/billing | [docs/CHANGES_v1.7.md](docs/CHANGES_v1.7.md) |
| Katalog online B2B (v1.9): desain, keputusan, deploy | [docs/CHANGES_v1.9.md](docs/CHANGES_v1.9.md) |
| Pesan terenkripsi, diskusi data, lonceng (v1.10): keputusan, batasan enkripsi, deploy | [docs/CHANGES_v1.10.md](docs/CHANGES_v1.10.md) |
| Pembayaran & API finance (v1.15): keputusan, deploy, kontrak | [docs/RANCANGAN_PEMBAYARAN.md](docs/RANCANGAN_PEMBAYARAN.md), [docs/API-FINANCE-V1.md](docs/API-FINANCE-V1.md) |
| Graf kode | `graphify-out/GRAPH_REPORT.md`, `graphify-out/graph.html` (bisa basi; cek file aslinya) |

## 4. Pola yang dipakai di kode (ikuti, jangan buat pola baru)

- **Izin panel web:** middleware `izin:<kode>` (beberapa kode dipisah koma = salah satu cukup).
  Katalog kode di `app/Support/HakAksesGudang.php`; cek di Blade/controller dengan
  `HakAksesGudang::boleh($user, 'kode')`. Superadmin selalu lolos. Izin baru → tambah ke katalog,
  migration baru untuk baris bawaan, lalu `PermissionSeeder` (lihat [CODE_MAP §5](docs/CODE_MAP.md#5-resep-perubahan-umum)).
- **Sesi web:** grup panel memakai `auth` + `akun.web` (akun arsip / tanpa izin dikeluarkan).
- **API:** grup `auth:sanctum` + `akun.aktif` (token akun nonaktif → 401). Endpoint yang mengubah stok
  ditambah `bukan.mitra` (mitra → 403). Format respons tiap endpoint berbeda dan **harus dipertahankan**
  (lihat API.md §11) — jangan "merapikan" format lama.
- **Tulis stok dari API** (`storeApi` penjualan/pembelian): satu kali per `laporan_id`, di dalam
  transaksi, kunci baris barang berurutan id (`Concerns/RecordsOncePerLaporan`). Kiriman ulang isi sama
  → 200 `duplikat:true`; isi beda → 409.
- **Daftar transaksi panel:** `paginate(self::PER_PAGE)->withQueryString()` (100/halaman); pencarian
  `orWhere` selalu dibungkus `where(function…)` supaya filter jenis halaman tidak bocor.
- **Telegram:** token bot disimpan lewat paket `qcod/laravel-settings` (`settings('token_bot')`, menu
  Setting, izin `setting.bot`). Kirim pesan: helper `sendTelegramMessage($pesan, $chatId)` di
  `app/Helpers/helpers.php` atau controller `SendMessageTelegram` (API: `chat_id` dari pemanggil).
- **Katalog online (v1.9):** rute publik di `routes/katalog.php`; login mitra pakai guard `katalog`
  (`Katalog::mitra()`), bukan `auth`. Order tidak memotong stok; stok semu = order `baru`
  (`Katalog::dipesan()`); konfirmasi admin → penjualan biasa lewat `Katalog::catatPenjualan()`.
  Throttle publik pakai limiter bernama (`throttle:katalog-*`), bukan `throttle:x,y`.
- **Diskusi & pesan (v1.10):** komentar pada data lewat `Support/Diskusi` (hak akses = izin melihat datanya,
  daftar di `Diskusi::JENIS`; tambah jenis baru di sana + relasi `komentar()` di model, bukan izin baru; kini barang,
  penjualan, pembelian, pengajuan). Pesan pribadi `Support/PesanPribadi`,
  isi cast `encrypted` → APP_KEY jangan diganti. Notifikasi panel = tabel `notifications` (channel database).
- **Panduan (v1.11):** isi halaman `/panduan` di `config/panduan.php`. Fitur/menu baru → tambah topiknya; siapa yang
  melihat ditentukan `izin`/`izin_semua`/`untuk` (dihitung `Support/Panduan` dari izin yang berlaku), bukan daftar role tetap.
- **Sesi web (v1.12):** logout otomatis saat diam = `public/js/sesi-diam.js` + middleware `SesiDiam` (grup `web`).
  Polling/AJAX berkala yang bukan aksi user → beri header `X-Sesi-Latar: 1`, supaya tidak memperpanjang sesi.
  Layout panel baru wajib memuat `<meta name="csrf-token">` dan skrip `sesi-diam.js` seperti `app_sneat`.
- **Pengajuan operator (v1.13):** operator mengajukan penjualan/pembelian (`Support/Pengajuan`, tabel `pengajuan_transaksi`);
  stok berubah hanya saat disetujui. Pencatatan panel penjualan/pembelian lewat `Support/TransaksiGudang` (dipakai
  `store` admin dan persetujuan) — ubah logika simpan di sana, bukan di controller.
- **Pembayaran (v1.15):** gudang hanya mengurus tagihan miliknya (penjualan non-mitra, order tamu, pembelian supplier); semua
  yang terkait teknisi, termasuk penjualan ke mitra, ditagih di web teknisi. Aturannya hanya di `Support/Pembayaran::queryTagihan`,
  dipakai panel dan API finance. Baris pembayaran tidak diedit/dihapus: salah catat → batal, uang kembali → pengembalian.
  Jalur hapus/batal transaksi baru wajib memanggil `Pembayaran::pastikanTanpaUang()`.
- **Tema tampilan (v1.16):** pilihan per user di `Support/Tema` (tabel `tema_pengguna`), panel `layouts/partials/tema_panel`.
  Warna baru di Blade/CSS panel jangan ditulis langsung; pakai variabel dengan cadangan warna lama, mis.
  `var(--tm-kartu, #fff)`, `var(--tm-teks, #697a8d)`, `var(--tm-garis, #e4e6e8)`, `rgba(var(--tm-u, 105, 108, 255), .14)`, supaya mode
  gelap tetap terbaca. Mengubah CSS Sneat atau `resources/css/tema-tambahan.css` → jalankan `php artisan tema:css`, hasilnya di-commit.
- **Pencarian (v1.16.3):** kotak cari navbar = `Support/Pencarian`. Menu baru → tambah ke `Pencarian::HALAMAN`; jenis data baru →
  `Pencarian::JENIS` + method, dengan izin yang sama seperti halamannya. Jangan tampilkan harga beli di hasil.
- **Penamaan:** bahasa Indonesia untuk method/variabel baru (`kunciBarang`, `halamanAwal`), komentar
  singkat menjelaskan *mengapa*.

## 5. Menjalankan & menguji

```bash
php artisan migrate            # di DB clone saja; aman dijalankan ulang
php artisan db:seed --class=PermissionSeeder   # sinkron katalog izin (idempoten)
php artisan route:list --path=api
php artisan test               # hanya contoh bawaan; uji utama = perbandingan sebelum/sesudah
php artisan token:prune-idle --dry-run
php artisan finance:cek         # cocokkan ringkasan & daftar API finance (hanya baca); --dari= --sampai=
php artisan server:cek          # kesehatan server (ekstensi, paket, migration, scheduler); exit 1 bila gagal
```

Cara membuktikan perubahan aman (dipakai di v1.7):

1. **Sebelum mengubah**, simpan respons semua `GET /api/*` dengan token tiap jenis akun
   (staff, magang, admin, superadmin, operator, mitra, akun arsip) ke file di scratchpad.
2. Ubah kode, ulangi, bandingkan (abaikan `updated_at`). Harus identik kecuali yang memang disengaja.
3. Untuk endpoint tulis, uji di clone lalu kembalikan stok/data seperti semula.
4. Bila menyentuh kontrak API: jalankan test teknisi (`php artisan test` di folder teknisi) dan
   `php artisan test tests/Feature/Auth` di billing.
5. Hapus token uji yang Anda buat. Cek `:8000/api/ping`, `:8000/login`, `:8080/login`, `:8081/login` → 200.

## 6. Setelah mengubah — dokumen yang wajib ikut diperbarui

| Jenis perubahan | Perbarui |
|---|---|
| Endpoint API (baru/berubah) | `docs/API.md` (§3 + bagiannya), `docs/CODE_MAP.md §4`, dan bila pemakai terdampak: catatan dampak per aplikasi + minta izin owner |
| Rute web / izin | `docs/WEB_ROUTES.md`, `docs/HAK_AKSES.md`, `docs/CODE_MAP.md` |
| Tabel/kolom/index | `docs/DATABASE.md` |
| Bug ditemukan/diperbaiki | `docs/KNOWN_ISSUES.md` |
| Rilis | `CHANGELOG.md` (blok `## [x.y.z] - [tanggal]` + `### Added/Fixed/Security`) |
| File/pola baru | baris di `docs/CODE_MAP.md` dan, bila pola, §4 file ini |

Tulis docs dalam bahasa Indonesia, kalimat pendek, sebutkan file + method (`Controller@method`).
