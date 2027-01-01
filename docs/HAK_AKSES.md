# Hak Akses Role & Profil User — Web Gudang (v1.7)

Tanggal: 2026-12-13. Diuji di database clone `gudang_skytama_by_claude`.

**Ringkasnya:** setiap role sekarang punya daftar izin halaman yang bisa dicentang superadmin di menu
**Account Settings → Hak Akses Role** (`/admin/hak-akses`). Izin awal hasil migration sama dengan akses
lama, jadi setelah deploy tidak ada yang kehilangan akses. Setiap user juga punya halaman **Profil Saya**
(`/profil`) untuk mengubah datanya sendiri.

> **API tidak berubah.** Izin ini hanya berlaku untuk halaman web gudang. `routes/api.php` tidak memakai
> izin ini, karena role efektif user di teknisi (tabel `peran_user`) bisa berbeda dari role di gudang
> (contoh: user magang #12 di gudang adalah `magang_admin` di teknisi). Teknisi dan billing **tidak perlu
> diubah**.

---

## 1. Cara kerja

| Bagian | Lokasi |
|---|---|
| Katalog izin, izin bawaan, logika cek | [app/Support/HakAksesGudang.php](../app/Support/HakAksesGudang.php) |
| Middleware rute `izin:kode1,kode2` (cukup salah satu) | [app/Http/Middleware/IzinMiddleware.php](../app/Http/Middleware/IzinMiddleware.php) |
| Middleware `akun.web`: keluarkan session akun nonaktif / role tanpa izin | [app/Http/Middleware/AkunWebAktif.php](../app/Http/Middleware/AkunWebAktif.php) |
| Login web (cek status & izin) | `Auth\LoginController@login` (login API tidak diubah) |
| `@can('kode')` di Blade (lewat `Gate::before`, hanya untuk kode di katalog) | [app/Providers/AuthServiceProvider.php](../app/Providers/AuthServiceProvider.php) |
| Panel superadmin | `HakAksesController`, view `admin/hak-akses.blade.php` |
| Profil | `ProfilController`, view `profil/edit.blade.php` |
| Tabel | `permissions`, `role_permissions` (lihat [DATABASE.md](DATABASE.md#permissions-v17)) |

Aturan:

- Role tetap kolom `users.role`. Tidak ada tabel role baru dan role user tidak diubah.
- `superadmin` **selalu** punya semua izin dan tidak bisa dicabut, supaya tidak ada yang terkunci.
- Panel Hak Akses hanya untuk superadmin (`role:superadmin`). Izin ini tidak bisa didelegasikan.
- Belum login → redirect `/login`; login tetapi tidak punya izin → **403** "Anda tidak memiliki akses ke
  halaman ini." Ini sama dengan perilaku `RoleMiddleware` lama.
- Bila tabel izin belum dimigrasi (kode sudah di-deploy, `migrate` belum jalan), sistem memakai peta bawaan
  di kode. Jadi urutan deploy kode/migrate tidak membuat panel terkunci.
- Peta izin dibaca sekali per request (tanpa cache persisten), jadi perubahan di panel langsung berlaku.

## 2. Katalog izin & bawaan

Kolom "bawaan" = hasil migration = akses lama (`role:admin,superadmin` untuk panel, `role:staff` untuk `/staff`).

| Kode | Rute | admin | operator | staff | mitra | magang |
|---|---|:-:|:-:|:-:|:-:|:-:|
| `dashboard.lihat` | `/admin/dashboard*` | ✔ | | | | |
| `barang.lihat` | `barang.index`, `barang.show` | ✔ | | | | |
| `barang.kelola` | `barang.create/store/edit/update/destroy`, `barang.toggleStatus`, `delete-image` | ✔ | | | | |
| `kategori.kelola` | `/admin/kategori*` | ✔ | | | | |
| `pembelian.lihat` | `pembelian.index`, `pembelian.show` | ✔ | | | | |
| `pembelian.kelola` | `pembelian.create/store/edit/update/destroy`, `pembelian.getHargaBeli` | ✔ | | | | |
| `penjualan.lihat` | `penjualan.index`, `penjualan.show`, `penjualan.struk` (v1.16.4; butuh juga `pembayaran.lihat`) | ✔ | | | | |
| `penjualan.kelola` | `penjualan.create/store/edit/update/destroy`, `/get-harga-jual`, `/get-stok/{id}` | ✔ | | | | |
| `barang_masuk.lihat` | `pembelian.indexBarangMasuk` | ✔ | | | | |
| `barang_keluar.lihat` | `penjualan.indexBarangKeluar` | ✔ | | | | |
| `customer.kelola` | `/admin/customer*` | ✔ | | | | |
| `supplier.kelola` | `/admin/supplier*` (`supplier.store` juga boleh dengan `pembelian.kelola`: tambah supplier cepat dari form pembelian) | ✔ | | | | |
| `user.kelola` | `/admin/users*`, `user.toggleStatus` | ✔ | | | | |
| `user.hapus` | hapus akun di `users.destroy` (dicek di `UserController@destroy`) | | | | | |
| `setting.kelola` | `/admin/setting*` (simpan setting) | ✔ | | | | |
| `setting.bot` | halaman & menu Setting Bot (`SettingController@index`) | | | | | |
| `server.kesehatan` | halaman & menu Kesehatan Server (`KesehatanServerController@index`, v1.8.3) | | | | | |
| `customer.hapus` | hapus di `customer.destroy` (dicek di `CustomerController@destroy`) | | | | | |
| `transaksi.hapus_semua` | hapus penjualan/pembelian yang dicatat user lain (`destroy` web). Tanpa izin ini hanya milik sendiri | | | | | |
| `beranda.staff` | `/staff` | | | ✔ | | |
| `stok_kondisi.lihat` | `stok-kondisi.index` (v1.8) | ✔* | | | | |
| `stok_kondisi.kelola` | `stok-kondisi.store/harga/destroy` (v1.8) | ✔* | | | | |
| `barang_hilang.lihat` | `barang-hilang.index` (v1.8) | ✔* | | | | |
| `barang_hilang.kelola` | `barang-hilang.store/destroy` (v1.8) | ✔* | | | | |
| `order.lihat` | `katalog-order.index/show/bukti` (v1.9) | ✔** | | | | |
| `order.kelola` | `katalog-order.konfirmasi/status/batal/update` (v1.9) | ✔** | | | | |
| `katalog.atur` | `/admin/katalog-setting*` (v1.9) | ✔** | | | | |
| `penjualan.ajukan` | `pengajuan.create/store/edit/update/batal` jenis penjualan, `/get-harga-jual`, `/get-stok/{id}` (v1.13) | | ✔*** | | | |
| `pembelian.ajukan` | `pengajuan.*` jenis pembelian, `pembelian.getHargaBeli` (v1.13) | | ✔*** | | | |
| `transaksi.setujui` | `pengajuan.index/show` semua, `pengajuan.setujui/tolak` (v1.13) | ✔*** | | | | |
| `pembayaran.lihat` | `tagihan.index`, `pembayaran.bukti`, kartu Pembayaran, status bayar di daftar (v1.15) | ✔**** | | | | |
| `pembayaran.catat` | `pembayaran.store` (v1.15; butuh juga `pembayaran.lihat`) | ✔**** | | | | |
| `pembayaran.batal` | `pembayaran.batal` (v1.15; butuh juga `pembayaran.lihat`) | | | | | |
| `kas_rekening.kelola` | `kas-rekening.*` (v1.15) | | | | | |

\* v1.8: diberikan ke admin oleh migration `2026_12_15_000002_add_izin_kondisi_stok` (keputusan owner), bukan lewat
`BAWAAN` (yang tidak boleh diubah).

\*\* v1.9: diberikan ke admin oleh migration `2026_12_17_000002_add_izin_katalog`.

\*\*\* v1.13: migration `2026_12_21_000002_add_izin_pengajuan_transaksi`. Operator juga mendapat `dashboard.lihat`,
`barang.lihat`, `pembelian.lihat`, `penjualan.lihat`, `barang_masuk.lihat`, `barang_keluar.lihat`, `customer.kelola`,
`supplier.kelola`, `stok_kondisi.lihat`, `barang_hilang.lihat`, `order.lihat` (tanpa izin kelola transaksi, barang,
user, setting). Migration hanya menambah; `down()` hanya menghapus tiga izin baru.

\*\*\*\* v1.15: migration `2026_12_23_000002_add_izin_pembayaran`. Yang kosong hanya superadmin.

**Operator & pengajuan (v1.13).** Operator tidak mencatat penjualan/pembelian langsung. Pengajuan disimpan di
`pengajuan_transaksi`; stok baru berubah saat penyetuju (`transaksi.setujui`) menekan Setujui
(`Support/Pengajuan::setujui` → `Support/TransaksiGudang`). Transaksi tercatat atas nama pengaju. Pengaju tidak bisa
menyetujui pengajuannya sendiri, kecuali superadmin. Halaman awal operator = Dashboard (`dashboard.lihat`).

**Mitra di katalog online (v1.9).** Role `mitra` tetap tidak bisa masuk panel. Mitra login di katalog lewat guard
terpisah `katalog` (`Katalog\AkunMitraController@masuk`, email/No HP + password akun yang sama dengan portal mitra
teknisi). Sesi katalog tidak memberi akses panel, dan akun selain mitra ditolak login katalog.

Superadmin: semua (termasuk `/staff`, yang dulu 403 untuk superadmin).

**Tahap 2 (setelah izin owner):** aturan yang dulu ditulis `role == 'superadmin'` di controller kini memakai
izin `user.hapus`, `customer.hapus`, `transaksi.hapus_semua`, `setting.bot`. Bawaannya tidak diberikan ke role
mana pun, jadi tetap hanya superadmin seperti dulu, tetapi kini bisa didelegasikan dari panel. Pesan
penolakan tidak berubah. Ini hanya untuk aksi web; `penjualan-destroy`/`pembelian-destroy` di API tidak
diubah.

Menambah izin baru: tambahkan kode di `HakAksesGudang::IZIN` (dan `BAWAAN` bila perlu), pasang
`->middleware('izin:kode')` di rute, lalu jalankan `php artisan db:seed --class=PermissionSeeder`. Seeder aman
diulang: hanya menambah kode baru (sekaligus memberi ke role bawaan) dan tidak menimpa centang superadmin.

## 3. Menu

Sidebar ada di satu file, `layouts/partials/menu_sidebar.blade.php` (dipakai `app_sneat` dan `app_sneat_client`).
Menu tanpa izin disembunyikan; grup induk dan judul kelompok ikut hilang bila semua isinya tersembunyi.
Logo E-Gudang mengarah ke `HakAksesGudang::halamanAwal()` (cadangan: Profil), bukan selalu Dashboard. Menu baru:

- **Account Settings → Profil Saya** (semua user) dan link profil di dropdown avatar. Avatar memakai foto
  profil user bila ada.
- **Account Settings → Hak Akses Role** (hanya superadmin).
- **Kondisi Stok → Stok Rusak & Second / Barang Hilang** (v1.8; izin `stok_kondisi.lihat` / `barang_hilang.lihat`).
- **Katalog Online → Order Masuk / Setting Katalog / Buka Katalog** (v1.9; izin `order.lihat` / `katalog.atur`).

- **Transaksi → Tagihan Gudang** (`pembayaran.lihat`), **Master Data → Kas & Rekening** (`kas_rekening.kelola`),
  **Pengaturan → Integrasi Finance** (hanya superadmin) — v1.15.

- **Akun → Pesan** (badge belum dibaca) dan **Akun → Notifikasi** (v1.10): semua user yang login web, tanpa izin.
  Ikon pesan + lonceng juga ada di navbar. Diskusi data tidak punya izin sendiri: ikut izin melihat datanya
  (barang → `barang.lihat`, penjualan → `penjualan.lihat`, pembelian → `pembelian.lihat`, pengajuan → pengaju + pemegang
  `transaksi.setujui`; lihat `Support/Diskusi::JENIS`). Sengaja tidak ada izin baru, karena memberi izin ke role
  tanpa akses web (mitra/magang) akan membuat role itu bisa login web.

- **Akun → Panduan** (v1.11, `/panduan`): semua user yang login web, tanpa izin baru (alasan sama). Topik per role
  dihitung dari izin yang sedang berlaku; tab role lain hanya-baca, tombol "Buka halaman" hanya untuk topik yang
  berlaku bagi user. Role tanpa akses panel (bawaan mitra/magang) diberi topik tentang tempat lain (katalog, web teknisi).

- **Beranda Staff** di menu admin hanya untuk role yang **dicentang** `beranda.staff` di panel (bawaan: staff).
  Superadmin tidak melihat menu ini (cek `HakAksesGudang::diberikanKeRole()`, bukan `@can`), walau rute `/staff` tetap bisa ia buka.

**Tombol aksi di dalam halaman** (tahap 2) ikut menyesuaikan izin: Tambah/Edit/Hapus di daftar barang,
kategori, pembelian, penjualan, customer, supplier, dan akun; tombol Hapus akun/customer juga butuh
`user.hapus`/`customer.hapus`; checkbox status/retur barang dan status akun dinonaktifkan tanpa izin kelola.
Rute tetap dijaga middleware, jadi menyembunyikan tombol hanya soal tampilan.

## 4. Login & halaman awal

Form login web (`LoginController@login`) diperbaiki di tahap 2. Login API (`/api/login`,
`/api/auth/login`) **tidak disentuh**.

| Kondisi | Hasil |
|---|---|
| status akun bukan `aktif` (mis. `arsip`; status kosong dianggap aktif, sama seperti API) | ditolak "Akun Anda tidak aktif. Hubungi admin gudang." dan **tidak** login |
| admin/superadmin | `/admin/dashboard` (jangan cabut `dashboard.lihat` dari admin) |
| operator | `/operator/dashboard` → halaman pertama yang diizinkan (`HakAksesGudang::HALAMAN_AWAL`) atau `/profil` (dulu 404, B4) |
| role lain yang punya minimal satu izin (bawaan: **staff**) | `/operator/dashboard` → staff ke `/staff` |
| role lain tanpa izin (bawaan: mitra, magang) | ditolak dengan pesan lama *Permission Denied…* dan **session dikeluarkan** (dulu tetap login, S9) |

Middleware web `akun.web` (`AkunWebAktif`) di semua rute panel/profil/staff mengeluarkan session lama yang
sudah tidak berhak: akun yang diarsipkan saat masih login, atau role yang izinnya habis dicabut. Redirect ke
`/login` dengan pesan. Session id juga diperbarui saat login berhasil (cegah session fixation).

**Logout otomatis saat diam (v1.12).** Sesi web keluar setelah `config('session.batas_diam')` detik tanpa aktivitas
(env `SESSION_BATAS_DIAM`, bawaan 600; 0 = mati). Browser (`public/js/sesi-diam.js`, dipasang di `app_sneat` dan
`app_sneat_client`) menghitung gerak kursor/klik/ketik/gulir/sentuh, sinkron antar-tab lewat localStorage, dan
memberi hitung mundur 30 detik. Middleware `SesiDiam` (grup `web`) jadi pengaman bila tab ditutup: request setelah
batas + 120 detik → logout + `/login` (JSON: 401 `{sesi_habis:true}`). Request dengan header `X-Sesi-Latar` (badge pesan
berkala) tidak memperpanjang sesi. Hanya guard `web`; API (Sanctum) dan katalog mitra (guard `katalog`) tidak terpengaruh.

**Login setelah sesi habis (v1.16).** Halaman login menyimpan token CSRF dari sesi saat dibuka. Bila sesi itu habis atau diganti
tab lain, token tidak cocok dan dulu muncul "Page Expired"; Refresh mengirim ulang token yang sama. Sekarang
`public/js/login-segar.js` mengambil token baru saat tombol Login ditekan. Pengamannya `Support/FormKedaluwarsa`.

Dampak ke staff: sebelumnya staff melihat pesan *Permission Denied* tetapi sebenarnya tetap login dan bisa
membuka `/staff`. Sekarang staff login normal dan langsung masuk `/staff`.

## 5. Profil user (`/profil`)

| Method | URI | Nama | Fungsi |
|---|---|---|---|
| GET | `/profil` | `profil.edit` | Kartu foto + tab `?menu=account` (data akun), `notification` (ID Telegram), `security` (ganti password), `akses` (ringkasan izin). Klik foto = popup foto. Tata letak sama dengan profil teknisi & billing (Des 2026) |
| PUT | `/profil` | `profil.update` | Ubah data + foto (multipart) |
| PUT | `/profil/password` | `profil.password` | Ganti password |
| DELETE | `/profil/foto` | `profil.foto.destroy` | Hapus foto |

**Popup profil rekan (Des 2026):** di daftar akun (`admin/users-index`), klik foto/nama → popup foto besar, nama, role, status, email, no HP (+ link WhatsApp). Partial `admin/partials/profil_rekan.blade.php`, data dari baris tabel (tanpa rute baru). Alamat, tanggal lahir, ID Telegram tidak ditampilkan. Popup yang sama ada di komentar teknisi & billing.

Form tab Notifikasi & tombol Ganti foto mengirim `name`/`email` tersembunyi (wajib di `profil.update`). Setelah simpan, kembali ke tab asal (`ProfilController::kembali`).

Semua butuh login (`auth`) dan hanya mengubah akun yang sedang login. Validasi mengikuti API yang dipakai
teknisi/billing (`UserController@apiUserUpdate`, `@apiUserProfilUpdate`):

| Field | Aturan | Beda dari API |
|---|---|---|
| `name` | required, max 64 | API: nullable |
| `email` | required, email, **unik** | API tidak bisa mengubah email |
| `nohp` | nullable, max 13 | sama |
| `id_telegram` | nullable, max 15 | sama |
| `alamat` | nullable, max 255 | sama |
| `tanggal_lahir` | nullable, date, sebelum hari ini | API: date saja |
| `photo` | nullable, image jpeg/png/jpg/gif, max 2 MB, disimpan `photos/…` di disk `public`, file lama dihapus | **SVG ditolak** (bisa berisi skrip) |
| `role`, `status` | **prohibited**: bila dikirim, seluruh update ditolak dengan pesan | API mengabaikan |
| `password_lama` | **wajib** dan harus benar untuk ganti password | API tidak meminta password lama |
| `password` | required, min 8, confirmed, beda dari password lama | |

Mengganti email atau password di gudang juga berlaku untuk login teknisi & billing, karena keduanya login
lewat API gudang. Token API yang sudah ada **tidak** dicabut saat password diganti (perilaku sama dengan
`PUT /api/user/update`).

### Reset password oleh superadmin (v1.16.5)

`POST /admin/users/{user}/reset-password` (`UserController@resetPassword` → `Support/ResetPassword`), menu titik tiga di Daftar Akun.

- Khusus `role:superadmin`, tidak bisa didelegasikan lewat Hak Akses: siapa pun yang bisa mereset bisa masuk sebagai user itu.
- Password sementara dibuat sistem dan hanya ada di respons itu. Tidak masuk sesi, log, atau database (selain hash).
- Semua token API dicabut, sesi panel gudang & katalog mitra yang dimulai sebelum reset dikeluarkan.
- Panel gudang mengarahkan ke Ganti Password sampai diganti (`AkunWebAktif`). Mengganti lewat teknisi/billing juga dihitung (`User::booted`).
- Akun sendiri dan akun nonaktif ditolak (422). Superadmin yang terkunci: `php artisan user:reset-password <email>` di server.

**Dampak ke teknisi & billing:** kontrak API tidak berubah, kode mereka tidak perlu diubah. Token lama ditolak 401 seperti setelah logout.
Sesi web teknisi yang sedang terbuka tetap tampil sampai habis waktu diamnya, tetapi permintaannya ke gudang ditolak. Teknisi dan billing
tidak memaksa ganti password; user yang tidak punya akses panel gudang (magang, mitra) menggantinya lewat profil di web teknisi.

**Reset lewat email (nanti):** rute bawaan `password/*` sudah ada, tetapi email server belum diatur. Setelah `MAIL_*` di `.env` diisi dan
diuji, tautannya muncul sendiri di halaman login (`ResetPassword::emailSiap`). Sebelum diaktifkan: buat jalur itu juga mencabut token &
sesi lama, rapikan tampilannya, dan pastikan email tiap user benar.

## 6. Hasil uji (database clone)

1. **Migration & seeder**: `2026_12_13_000002_create_permissions_tables` jalan di `gudang_skytama_by_claude`
   (15 izin; admin 14, staff 1). Tahap 2: `PermissionSeeder` menambah 4 izin baru tanpa diberikan ke role
   mana pun → total 19 izin, admin tetap 14, staff 1.
2. **Smoke test web sebelum/sesudah**: 83 kombinasi method+URI lama (+7 baru) (semua method, termasuk POST/PUT/DELETE dengan payload kosong
   atau ID tidak ada, di dalam transaksi yang di-rollback) × 8 akun uji (`guest`, `superadmin`, `admin`,
   `operator`, `staff`, `mitra`, `magang`, admin berstatus arsip). Status HTTP dan tujuan redirect **identik**
   untuk semua rute lama, kecuali `/staff` untuk superadmin (403 → 200, sesuai aturan "superadmin semua
   izin"). Yang lain hanya rute baru: `/admin/hak-akses`, `/profil*`, `/operator/dashboard`.
3. **API GET sebelum/sesudah**: 28 URL × 3 identitas (superadmin, staff, tanpa token) = 84 request. Status dan
   md5 body **identik**.
4. **Uji fitur** (6 tes, 79 asersi, lolos):
   - ubah nama/email/HP/Telegram/alamat/tanggal lahir; email duplikat & batas panjang ditolak;
   - kirim `role=superadmin` / `status` → ditolak, role tidak berubah;
   - upload foto → tersimpan, upload kedua menghapus file lama, SVG ditolak, hapus foto;
   - password lama salah / kosong → ditolak, password tidak berubah; benar → berubah dan bisa login;
   - panel: admin 403; superadmin mencabut `customer.kelola` dari admin → admin 403 di `/admin/customer` dan
     menu Customer hilang; memberi operator `barang.lihat` → operator bisa membuka daftar barang (bukan
     `create`), `/operator/dashboard` → daftar barang; kode izin palsu ditolak; centang untuk superadmin
     diabaikan; API `get-customer` admin tetap 200.
5. **Tahap 2: S9, akun arsip, izin pengganti superadmin, tombol.** Dibandingkan dengan kondisi tahap 1:
   - **API tidak berubah**: GET (84 request) identik, API tulis yang dipakai teknisi identik untuk 7 akun
     (staff, magang, admin, superadmin, operator, mitra, admin arsip): `POST penjualan` (201, ulang = 200
     duplikat), `get-penjualan`, `penjualan-destroy`, `pembelian`, `pembelian-destroy`, `PUT user/update`,
     `PUT user/profile-update`, `GET user`. Mitra tetap 403, arsip tetap 401. Login API `/api/login` dan
     `/api/auth/login` (application billing/teknisi) identik untuk ke-7 akun.
   - **Rute web**: kolom superadmin, admin, operator, staff identik; perbedaan hanya staff yang kini login
     normal (`/` dan `/login` mengarah ke `/operator/dashboard`). Mitra, magang, dan admin arsip kini
     dikeluarkan ke `/login` di semua rute panel/profil (dulu 403 atau bahkan 200 untuk admin arsip).
   - Uji fitur tambahan (total 9 tes, 148 asersi, lolos): staff login → `/staff`; mitra/magang ditolak dan
     tidak login; admin arsip ditolak; admin yang diarsipkan saat login dikeluarkan; admin tanpa
     `user.hapus`/`customer.hapus` tidak bisa menghapus dan tombolnya tersembunyi, setelah diberi izin bisa;
     `transaksi.hapus_semua` mengizinkan hapus penjualan user lain; Setting Bot mengikuti `setting.bot`;
     operator hanya `barang.lihat` tidak melihat tombol Tambah dan checkbox status nonaktif.
   - Teknisi & billing hanya memanggil `/api/*` (dicek dari kode keduanya), tidak ada rute web gudang yang dipakai.
6. Cek tampilan panel & profil di browser (server uji port 8091, sudah dimatikan). Semua akun uji dihapus
   (tes memakai transaksi rollback; akun uji visual dihapus manual).

## 7. Usulan tahap 1 — diterapkan di tahap 2 (disetujui owner 2026-12-13)

Owner menyetujui dengan syarat teknisi (role yang boleh mengubah data lewat API gudang) tidak terganggu.
Semua perubahan hanya di web; API tidak diubah dan hasil ujinya identik (§6 butir 5).

| # | Usulan | Status |
|---|---|---|
| 1 | S9: role yang ditolak di form login dikeluarkan; role yang punya izin boleh login | ✅ (pilihan a) |
| 2 | Tolak login web akun berstatus selain `aktif`, keluarkan session-nya | ✅ |
| 3 | Sembunyikan tombol aksi per izin | ✅ |
| 4 | Aturan khusus superadmin jadi izin (bawaan hanya superadmin) | ✅ |

Catatan sisa (tidak mendesak): `setting.kelola` masih diberikan ke admin (akses rute lama), sehingga admin
bisa menyimpan setting bot lewat form `/admin/setting/create` walau tidak punya menunya. Cabut
`setting.kelola` dari admin di panel bila admin memang tidak perlu.

## 8. Deploy & rollback

1. Backup database. 2. Deploy kode. 3. `php artisan migrate` (membuat 2 tabel + isi bawaan).
4. `php artisan optimize:clear`.

Rollback: kembalikan kode, lalu `php artisan migrate:rollback --step=1` bila ingin membuang tabel izin. Tanpa
rollback migration pun aman, karena kode lama tidak membaca tabel ini.

**Pencarian (v1.16.3):** `/cari` tidak punya izin sendiri. Tiap jenis hasil memakai izin halaman asalnya (`Pencarian::JENIS`), jadi
role yang tidak boleh membuka Pembelian juga tidak melihat pembelian di hasil pencarian.
