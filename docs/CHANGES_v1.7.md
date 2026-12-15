# Perubahan Beta-v1.7.0 (gudang, teknisi, billing)

> Dokumen riwayat: alasan, keputusan owner, dan hasil uji v1.7. Untuk kondisi kode saat ini pakai
> [CODE_MAP.md](CODE_MAP.md), [API.md](API.md), dan [HAK_AKSES.md](HAK_AKSES.md).

Tanggal: 2026-12-13. Diuji di database clone `gudang_skytama_by_claude` (bukan `gudang_skytama`).

Aplikasi yang mengambil data dari API gudang dan sudah diperiksa kodenya:

| Aplikasi | Port | Endpoint gudang yang dipakai |
|---|---|---|
| **Web teknisi** (`teknisi`, `teknisi-by-claude`) | 8080 | `POST /api/login`, `get-barang`, `get-barang-global`, `get-barang-kembali`, `get-customer`, `get-user/{id}`, `get-user-admin`, `get-teknisi/{id}`, `get-helper/{id}`, `get-username/{name}`, `penjualan`, `penjualan-destroy`, `get-penjualan/{id}`, `get-penjualan-by-id/{id}`, `get-penjualan-mitra/{id}`, `pembelian`, `pembelian-destroy`, `get-pembelian/{id}`, `send-message`, `send-photo`, `user/update`, `user/profile-update`, `user` |
| **Web billing** (`billing`, `billing - by Claude`) | 8081 | `POST /api/auth/login` (`application=billing`), `GET /api/auth/me`, `POST /api/auth/logout`, `PUT /api/user/update` |

---

## A. Sudah diterapkan — **tidak perlu update** di teknisi maupun billing

Semua endpoint GET lama dibandingkan sebelum/sesudah perubahan (20 request, termasuk `search`,
`order_by`, `laporan_id`, mitra): **respons identik byte-per-byte**.

### Bug yang diperbaiki
| # | Perbaikan | Dampak ke aplikasi lain |
|---|---|---|
| 1 | `POST /api/auth/logout` dulu selalu 500 (rute memanggil method yang tidak ada). Sekarang 200 dan token benar-benar dicabut. | **Billing** memanggil endpoint ini saat logout (dibungkus `rescue`) — kini token billing ikut dicabut di gudang. Positif, tanpa perubahan kode billing. |
| 2 | Stok kurang di `POST /api/penjualan` & form penjualan: transaksi kini di-`rollBack()` (dulu dibiarkan menggantung). | Respons tetap 400 dengan pesan sama. |
| 3 | Stok dikunci (`lockForUpdate`) saat transaksi masuk/keluar → dua transaksi bersamaan tidak lagi saling menimpa stok. | Tidak ada. |
| 4 | `terjual` saat hapus penjualan: dulu tidak berkurang jika `terjual == jumlah`; kini `max(0, terjual − jumlah)`. | Tidak ada. |
| 5 | `last_login_at` kini benar-benar tersimpan saat `POST /api/auth/login`. | Tidak ada (kolom tidak dikirim di respons). |
| 6 | `order_by` tidak valid di API barang dulu 500; kini memakai default `nama_barang` (whitelist kolom). | Tidak ada (teknisi tidak mengirim `order_by`). |
| 7 | Halaman `/staff` selalu 500 (rute `operator.index` tidak ada) — rute diberi nama. | Tidak ada. |
| 8 | Role tidak sesuai di panel dulu diarahkan ke `/unauthorized` (404); kini halaman 403. | Tidak ada. |
| 9 | Error saat update barang dulu memicu error kedua (`route('barang.edit')` tanpa ID). | Tidak ada. |
| 10 | Tambah user dari panel: `nohp` kini tersimpan. | Tidak ada. |
| 11 | Relasi `Customer::user()` memakai `mitra_id`. | Tidak ada. |
| 12 | Dashboard: perbandingan "bulan sebelumnya" salah bulan bila dibuka tanggal 29–31. | Tidak ada. |
| 13 | `php artisan route:list` dulu crash; registrasi kini dimatikan lewat `Auth::routes(['register' => false])` (tetap 404). | Tidak ada. |
| 14 | Pencarian penjualan/pembelian/barang keluar/barang masuk: `orWhere` dulu membatalkan filter halaman sehingga data jenis lain ikut muncul. Kini dikelompokkan dengan benar. | Tidak ada. |

### Keamanan
| # | Perbaikan | Dampak |
|---|---|---|
| S1 | `POST /api/send-photo` hanya menerima file **gambar** (jpg/jpeg/png/gif/webp) yang ada di server. Dulu `file_path=.env` bisa membaca file sensitif dan mengirimnya ke Telegram. Kini juga mengembalikan 400 bila Telegram menolak. | **Teknisi** hanya mengirim path foto bukti bayar (`storage_path(...)`), jadi tetap berfungsi. Teknisi tidak membaca respons endpoint ini. |
| S2 | Pesan 404 `pembelian-destroy` diperbaiki menjadi "Data pembelian tidak ditemukan." | Teknisi hanya memeriksa `->failed()`, tidak membaca pesan. |

### Kecepatan
| # | Perubahan | Hasil |
|---|---|---|
| P1 | Halaman Barang: eager load `kategori` + `galeri`. | Dari `2 × jumlah barang + 2` query menjadi **3 query** tetap. |
| P2 | Halaman Pembelian & Barang Masuk: eager load `user`. | Hilang N+1 per baris. |
| P3 | Daftar Penjualan, Barang Keluar, Pembelian, Barang Masuk: **paginasi 100 baris/halaman** (nomor urut tetap berlanjut antarhalaman, pencarian ikut terbawa). | Halaman tidak lagi memuat seluruh riwayat sekaligus. |
| P4 | Dashboard: total aset dihitung di SQL; filter bulan memakai rentang tanggal (bisa memakai index). | Tidak memuat semua barang ke memori. |
| P5 | Migrasi index baru `2026_12_13_000001_add_performance_indexes`: `penjualan(laporan_id)`, `penjualan(tanggal_penjualan)`, `pembelian(laporan_id)`, `pembelian(tanggal_pembelian)`, `barang(status)`, `users(role,status)`. | Mempercepat `get-penjualan/{laporan_id}`, `*-destroy`, `get-teknisi`, `get-helper`, `get-user-admin`, daftar & dashboard. Hanya menambah index. |

### Search
- Kotak search di navbar kini bekerja di halaman **User** (nama/email/HP), **Customer** (nama/HP),
  **Supplier**, dan **Kategori** — sebelumnya selalu melompat ke halaman barang.
- Halaman Barang: pencarian juga mencocokkan **kode barang** (`K-001`).
- Barang Keluar / Barang Masuk: bisa mencari berdasarkan **nama teknisi**, kegiatan, tanggal, atau **ID laporan**.
- Input search di-`trim` (spasi di awal/akhir tidak lagi membuat hasil kosong).

### Kode yang diringkas (perilaku sama)
- `BarangController`: tiga query API barang memakai satu helper + whitelist sorting.
- `PenjualanController`: logika hapus + kembalikan stok (web & API) jadi satu method.
- `PembelianController`: logika simpan detail (store & update) dan tarik stok (update, destroy, destroyApi) jadi satu method.
- `UserController`: daftar role (dulu ditulis 4×) jadi konstanta; `apiTeknisi`/`apiHelper` memakai satu helper.

### API baru (opsional dipakai; endpoint lama tidak berubah)
Lihat [API.md §14](API.md#14-api-tambahan-v17).

| Endpoint | Fungsi |
|---|---|
| `GET /api/get-barang/{id}` | Satu barang + kategori + galeri |
| `GET /api/get-stok-minim` | Barang aktif dengan stok ≤ stok minimal |
| `GET /api/get-kategori` | Daftar kategori + satuan |
| `GET /api/get-supplier` | Daftar supplier |
| `GET /api/get-penjualan-by-ids?ids=1,2,3` | Banyak penjualan sekaligus (maks 200 ID) |
| `GET /api/ping` | Cek koneksi tanpa token |

### Deploy ke produksi
Lihat [§E Urutan deploy](#e-urutan-deploy--rollback) (berlaku untuk bagian A dan C).

---

## B. Usulan tahap 1 dan keputusannya

Setelah owner mengizinkan perubahan API demi keamanan (asal web yang berjalan tidak rusak dan alurnya
tetap), tiap usulan diputuskan begini. Tidak ada yang perlu dijalankan sebagai "dua sistem": semua
perubahan tetap di endpoint lama dan respons untuk pemakaian sah tidak berubah.

| # | Usulan | Keputusan | Alasan |
|---|---|---|---|
| B1 | Batasi API per role | ✅ **Sebagian** → C1 | Hanya akun `mitra` yang dilarang mengubah stok. Membatasi role lain akan memutus approval: role efektif di teknisi bisa berbeda dari role gudang (contoh nyata: user `magang` #12 menjadi `magang_admin` di teknisi). Baca data & Telegram tetap terbuka karena dipakai portal mitra. |
| B2 | Tolak `laporan_id` ganda | ✅ → C2, dengan cara yang lebih aman | Kiriman ulang dengan isi sama dibalas **200 sukses** (bukan 409), jadi alur teknisi tidak berubah. Hanya isi berbeda yang 409. |
| B3 | Masa berlaku token | ✅ diganti → C4 | `expiration` tetap `null` (kalau diisi, token aplikasi mobile billing ikut mati). Sebagai gantinya token yang **tidak dipakai** > 60 hari dihapus. |
| B4 | Login v1 tolak akun nonaktif | ✅ diganti → C3 | Login v1 tidak diubah (teknisi butuh respons lama untuk pesan "akun nonaktif"). Yang ditolak adalah **token** akun nonaktif di semua endpoint. |
| B5 | Lindungi `/api/barangs` | ✅ → C5 | Tidak dipakai teknisi/billing/landing. Tetap ada untuk yang login. |
| B6 | Teknisi pakai `get-penjualan-by-ids` | ✅ → C6 | Dengan cadangan ke cara lama bila gudang belum v1.7. |
| B7 | Seragamkan format respons | ❌ Tidak dikerjakan | Mengubah format = teknisi & billing harus menyesuaikan. Tidak mendesak; layak hanya bila suatu saat dibuat `/api/v2`. |
| B8 | Paginasi API daftar | ❌ Tidak dikerjakan | Teknisi membaca respons sebagai array penuh. Data masih kecil (barang & customer puluhan baris). |
| B9 | Cegah stok negatif di `pembelian-destroy` | ❌ Tidak dikerjakan | Akan membuat Cancel laporan di teknisi gagal untuk non-superadmin (alur berubah). Stok negatif justru menandai barang kembali yang sudah terpakai lagi; biarkan terlihat. |

---

## C. Diterapkan tahap 2 (setelah izin owner)

| # | Perubahan | Di mana | Dampak ke teknisi | Dampak ke billing |
|---|---|---|---|---|
| C1 | Akun `mitra` ditolak **403** di `POST /api/penjualan`, `penjualan-destroy`, `pembelian`, `pembelian-destroy` (middleware `bukan.mitra`). | gudang `routes/api.php`, `DenyMitraWrite` | Tidak ada: hanya Accept/Cancel di panel admin yang memanggilnya, dengan token akun internal. Portal mitra hanya membaca. | Tidak ada (tidak memakai endpoint ini). |
| C2 | `POST /api/penjualan` & `/api/pembelian` **sekali per `laporan_id`**: isi sama → 200 `duplikat: true` tanpa mengubah stok; isi beda → 409. Baris barang dikunci urut id sehingga dua request bersamaan tetap tercatat sekali. | gudang `PenjualanController`, `PembelianController`, `RecordsOncePerLaporan` | Tidak perlu diubah: teknisi hanya memeriksa `failed()`. Accept ganda kini tidak memotong stok dua kali. Bila 409 muncul, teknisi menampilkan pesan gudang seperti error stok. | Tidak ada. |
| C3 | Token milik akun **tidak aktif** ditolak **401** `Akun tidak aktif.` di semua endpoint ber-token, kecuali `auth/logout` (middleware `akun.aktif`). | gudang `routes/api.php`, `EnsureAccountActive` | Tidak perlu diubah: teknisi sudah menolak akun nonaktif saat login dan memutus sesinya (`TolakAkunNonaktif`). Bedanya, akun yang dinonaktifkan saat sedang login langsung tidak bisa mengubah data gudang (dulu baru terputus ≤ 5 menit kemudian). | Tidak perlu diubah: `auth/me` sudah dicek `status`; 401 diperlakukan sama seperti token tidak valid. |
| C4 | Perintah `php artisan token:prune-idle` (+ `--dry-run`, `--days=`) dijadwalkan 02:30 setiap hari; batas `SANCTUM_PRUNE_IDLE_DAYS` (default 60). | gudang `PruneIdleTokens`, `config/sanctum.php`, `app/Console/Kernel.php` | Tidak ada: sesi teknisi berakhir jauh sebelum 60 hari. | Pengguna aplikasi mobile yang **tidak membuka aplikasi > 60 hari** harus login ulang. |
| C5 | `GET /api/barangs` butuh login web gudang atau token (`auth:web,sanctum`). | gudang `routes/web.php` | Tidak ada (tidak dipakai). | Tidak ada (tidak dipakai, termasuk landing). |
| C6 | Halaman penagihan memakai `GET /api/get-penjualan-by-ids` (1 request per 200 penjualan, dulu 1 request per penjualan) dan cek "sudah ditagih" sekali query. Bila endpoint belum ada / gagal → otomatis cara lama per id. | **teknisi** `App\Services\PenjualanGudang`, `PenagihanController@show`, `PenagihanMitraController@showBarang` | Perubahan kode teknisi (Beta 1.9.9.20, dicatat di `teknisi-by-claude/docs/DOKUMENTASI.md` §8.1). Tampilan identik. | – |
| C7 | Logout / sesi berakhir di teknisi mencabut token gudangnya (`POST /api/auth/logout`, batas 2+3 detik, gagal diabaikan). | **teknisi** `LoginController::clearSession` | Perubahan kode teknisi. Bila gudang mati, logout tetap selesai (diuji ±2 detik). | – |

**Billing tidak perlu diubah.** Diuji langsung terhadap gudang baru: token admin & mitra aktif diterima,
akun `arsip` ditolak, `revokeToken` menghapus token (termasuk milik akun nonaktif). Test auth billing: 31 lolos.

### Hasil uji tahap 2 (database clone)

- 20 endpoint GET lama dengan token staff aktif: identik dengan versi 1.6.13.
- Akun `arsip`: `get-barang`, `auth/me`, `user`, `penjualan` → 401; `auth/logout` → 200 dan tokennya terhapus.
- Akun `mitra`: 4 endpoint stok → 403; `get-customer`, `get-user-admin`, `get-user/{id}`, `get-penjualan-mitra`,
  `get-penjualan-by-id`, `get-penjualan`, `auth/me` → 200.
- `laporan_id` sama: kirim ulang → 200 `duplikat` (stok tetap); urutan barang beda → 200; jumlah beda → 409;
  Cancel lalu Accept ulang → 201. Pembelian sama. **Dua request bersamaan** (dua server PHP) 3 ronde: selalu
  satu 201 + satu 200, satu catatan, stok terpotong sekali.
- `/api/barangs` tanpa login → 401 (JSON) / 302 ke `/login`; dengan token → 200 identik.
- `token:prune-idle --dry-run`: 54 dari 269 token di clone tidak dipakai > 60 hari.
- Teknisi: halaman penagihan admin (3 kombinasi customer/bulan) HTML identik sebelum/sesudah; hasil batch =
  hasil loop lama (termasuk id yang tidak ada); cadangan saat batch 404 / koneksi putus = hasil loop lama;
  `show-barang` portal mitra identik; logout mencabut token (200 → 401). Test suite teknisi: **191 lolos**.

### Catatan untuk owner

- **Jangan beri role panel admin di teknisi kepada akun yang di gudang ber-role `mitra`.** Akun seperti itu
  tidak akan bisa Accept/Cancel laporan (403). Saat ini tidak ada akun seperti itu.
- Data lama `laporan_id = 1` (penjualan #7 dan #10, isi sama, selisih ±11 jam) kemungkinan stok terpotong dua
  kali. Tidak saya ubah; cek fisik barang #1 dan #2 lalu hapus salah satu di panel gudang bila memang ganda.
- Yang masih terbuka (tidak mendesak): baca data user & harga barang lewat token mitra, `user/update` mengganti
  password tanpa password lama (billing sudah memverifikasi sendiri), cek kepemilikan saat Cancel antar akun internal.

---

## D. Hak akses role & profil user (web gudang saja) — **tidak perlu update** di teknisi maupun billing

Detail lengkap, hasil uji, dan usulan: [HAK_AKSES.md](HAK_AKSES.md).

- Izin per role untuk tiap halaman panel (tabel baru `permissions`, `role_permissions`), diatur superadmin di
  **Account Settings → Hak Akses Role**. Izin bawaan = akses lama; superadmin selalu semua izin.
- Rute web memakai `izin:<kode>` menggantikan `role:admin,superadmin` / `role:staff`; menu disembunyikan sesuai izin.
- Halaman **Profil Saya** (`/profil`): ubah nama, email (unik), HP, ID Telegram, alamat, tanggal lahir, foto
  (file lama dihapus), dan password (wajib password lama). Role & status tidak bisa diubah sendiri.
- `/operator/dashboard` kini ada (dulu 404): ke halaman pertama yang diizinkan atau ke profil.
- **API tidak berubah**: 84 request GET API identik (status + isi) sebelum/sesudah. Izin web tidak dipakai di
  `routes/api.php` karena role efektif di teknisi bisa berbeda (`peran_user`).
- Status HTTP 83 kombinasi rute web lama × 8 jenis akun identik sebelum/sesudah, kecuali superadmin kini bisa
  membuka `/staff` (dulu 403).
- Ganti email/password lewat profil gudang otomatis berlaku untuk login teknisi & billing (login lewat API gudang).

**Tahap 2 (disetujui owner, syarat: teknisi tidak terganggu)**, semuanya di web gudang saja:

- Login web: akun arsip ditolak; role tanpa izin dikeluarkan dari session (S9); staff login normal ke `/staff`.
  Session lama yang tidak berhak lagi dikeluarkan (middleware `akun.web`).
- Aturan khusus superadmin di controller jadi izin `user.hapus`, `customer.hapus`, `transaksi.hapus_semua`,
  `setting.bot` (bawaan tetap hanya superadmin).
- Tombol Tambah/Edit/Hapus dan checkbox status disembunyikan/dinonaktifkan sesuai izin.
- Bukti teknisi tidak terganggu: API GET, API tulis (`penjualan`, `pembelian`, `*-destroy`, `user/update`,
  `user/profile-update`) per role, dan login API (`/api/login`, `/api/auth/login`) **identik** sebelum/sesudah.
  Detail: [HAK_AKSES.md §6–7](HAK_AKSES.md#6-hasil-uji-database-clone).

---

## F. Arsip customer & hapus aman (2026-12-14)

**Gudang:** kolom `customers.status` (`aktif`/`arsip`, migrasi aditif). Menu Customer punya aksi Arsipkan/Aktifkan.
Hapus permanen hanya untuk customer yang belum dipakai di mana pun; sebelumnya hapus customer ikut menghapus
penjualannya (FK cascade) tanpa mengembalikan stok. Pemakaian di teknisi dibaca langsung dari DB teknisi (hanya-baca,
env `TEKNISI_DB_DATABASE`); tanpa env itu hapus selalu ditolak (aman). Form penjualan hanya menawarkan customer aktif.

**API:** `GET /api/get-customer` tetap mengembalikan semua customer, hanya bertambah field `status`. Endpoint lain tidak berubah.

**Teknisi (perlu deploy agar arsip tersembunyi di select teknisi):** helper `pelangganDipilih()`; customer arsip
disembunyikan di select form laporan kerja, filter mitra daftar laporan admin, tambah biaya, booking mitra (admin &
portal mitra). Nilai yang sudah terpilih di data lama tetap tampil. Tanpa deploy teknisi, semuanya tetap jalan; customer
arsip hanya masih terlihat di select teknisi. **Billing:** tidak terdampak.

**Hapus user** memakai aturan yang sama (`PemakaianUser`): hanya akun yang belum dipakai di gudang (penjualan, pembelian,
customer, absensi) maupun teknisi (tabel `users` cermin, kolom `user_id`, `teknisi_id`, `mitra_id`, `pengirim_id`,
`*_oleh` di semua tabel). Sebelumnya hapus user ikut menghapus transaksi & customer-nya (FK cascade). Akun sendiri tidak
bisa dihapus; token API akun yang dihapus dibersihkan. Akun yang dipakai cukup di-Arsip (sudah ada). Teknisi tidak perlu deploy.

Uji: hapus customer yang dipakai ditolak dengan alasan rinci (penjualan, akun mitra, laporan/tagihan/pembayaran/biaya/
booking teknisi) dan penjualan tidak berkurang; customer tanpa kaitan terhapus; env kosong → ditolak; arsip → hilang dari
form penjualan gudang & select teknisi, tetap di API dan riwayat; aktifkan lagi kembali normal. Hapus user: staff #2 dan mitra #3
ditolak dengan rincian (termasuk kolom `*_oleh` teknisi), akun baru tanpa kaitan terhapus beserta tokennya, hapus diri
sendiri ditolak, env kosong ditolak; jumlah user/penjualan/pembelian/customer tetap. Teknisi: 191 test lulus.

---

## E. Urutan deploy & rollback

1. **Backup** database produksi gudang.
2. Deploy kode **gudang** → `php artisan migrate` (menambah index, tabel `permissions`/`role_permissions` berisi
   izin bawaan = akses lama, dan `customers.status`) → `php artisan optimize:clear`.
   Tambahkan `TEKNISI_DB_DATABASE=<nama DB teknisi produksi>` di `.env` gudang (user DB gudang harus bisa SELECT DB itu;
   bila beda server/user isi juga `TEKNISI_DB_HOST/USERNAME/PASSWORD`). Tanpa ini hapus customer selalu ditolak, arsip tetap jalan.
3. Tambah cron scheduler gudang bila belum ada: `* * * * * cd /path/gudang && php artisan schedule:run >> /dev/null 2>&1`
   (di Windows: Task Scheduler tiap menit). Tanpa cron, pembersihan token tidak berjalan tetapi semua fitur lain tetap jalan.
   Coba dulu: `php artisan token:prune-idle --dry-run`.
4. Deploy kode **teknisi** (boleh sebelum atau sesudah gudang: tanpa gudang v1.7 halaman penagihan otomatis
   memakai cara lama, dan logout tetap jalan) → `php artisan optimize:clear`.
5. Billing: tidak ada yang di-deploy.

Rollback: kembalikan kode gudang/teknisi ke commit sebelumnya. Index dan tabel izin dari migrasi boleh tetap ada
karena kode lama tidak membacanya (`php artisan migrate:rollback --step=1` menghapus `customers.status`, `--step=2` juga tabel izin, `--step=3` juga index). Tidak ada perubahan data atau skema
lain, jadi tidak ada data yang perlu dikembalikan.
