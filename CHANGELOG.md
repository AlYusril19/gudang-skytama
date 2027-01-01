# Changelog

All notable changes to this template will be documented in this file.

## [1.6.9] - [2025-08-18]

### Added
- add item user in table user (biodata & photo)
- bugfix send message telegram
- fitur barang kembali

## [1.6.10] - [2025-08-18]

### Added
- bugfix edit barang
## [1.7.0] - [2026-12-13]

Detail lengkap: [docs/CHANGES_v1.7.md](docs/CHANGES_v1.7.md). Endpoint lama tidak berubah (respons GET identik).

### Added
- API baru: `get-barang/{id}`, `get-stok-minim`, `get-kategori`, `get-supplier`, `get-penjualan-by-ids`, `ping`
- Search di halaman User, Customer, Supplier, Kategori; search barang juga mencari kode barang
- Paginasi 100 baris di Penjualan, Barang Keluar, Pembelian, Barang Masuk
- Migrasi index performa (`laporan_id`, tanggal transaksi, status barang, role/status user)
- Dokumentasi lengkap di folder `docs/`
- Hak akses per role: tabel `permissions` + `role_permissions` (izin bawaan = akses lama), panel superadmin
  `/admin/hak-akses`, middleware `izin:`, menu tampil sesuai izin ([docs/HAK_AKSES.md](docs/HAK_AKSES.md))
- Halaman Profil Saya (`/profil`): data diri, email, foto, ganti password dengan password lama
- Arsip customer (Arsipkan/Aktifkan); customer arsip tidak muncul di pilihan customer gudang & teknisi; API `get-customer` bertambah field `status`
- Menu Beranda Staff hanya tampil untuk role yang dicentang izinnya (bawaan: staff), tidak di superadmin
- `PermissionSeeder` untuk sinkron katalog izin
- Izin `user.hapus`, `customer.hapus`, `transaksi.hapus_semua`, `setting.bot` menggantikan cek `role == superadmin` (bawaan tetap hanya superadmin)
- Tombol aksi di daftar barang, kategori, transaksi, customer, supplier, akun tampil sesuai izin

### Fixed
- `POST /api/auth/logout` selalu 500
- Rollback transaksi saat stok kurang; penguncian stok saat transaksi bersamaan
- Pencarian penjualan/pembelian yang membocorkan filter halaman
- Query N+1 di halaman barang, pembelian, barang masuk
- `last_login_at`, `nohp` user baru, `terjual` saat hapus penjualan, bulan pembanding dashboard
- Halaman `/staff` 500, redirect `/unauthorized` 404 → 403, `php artisan route:list` crash
- Operator mendapat 404 setelah login (`/operator/dashboard` kini mengarah ke halaman yang diizinkan/profil)

### Security
- Hapus customer tidak lagi ikut menghapus penjualannya (FK cascade, stok tidak kembali): hapus hanya bila customer tidak dipakai di gudang & teknisi
- Hapus user tidak lagi ikut menghapus penjualan/pembelian/customer miliknya: hapus hanya bila akun belum dipakai di gudang & teknisi; akun sendiri tidak bisa dihapus
- `send-photo` hanya menerima file gambar (mencegah file seperti `.env` terkirim)
- Whitelist `order_by` pada API barang
- Token akun tidak aktif (mis. `arsip`) ditolak 401 di semua API ber-token, kecuali `auth/logout`
- Akun `mitra` tidak boleh `penjualan`, `pembelian`, `*-destroy` (403)
- `POST /api/penjualan` & `/api/pembelian` sekali per `laporan_id` (kirim ulang sama → 200 `duplikat`, isi beda → 409)
- `GET /api/barangs` butuh login/token (dulu publik dengan harga modal)
- Login web: akun arsip ditolak; role tanpa izin tidak lagi tetap login setelah ditolak (S9); session lama yang tidak berhak dikeluarkan; session id diperbarui saat login
- Perintah `token:prune-idle` (terjadwal harian) menghapus token yang tidak dipakai > 60 hari

## [1.16.5] - [2026-12-31]

### Added
- **Reset password** oleh superadmin di Daftar Akun: sistem membuat password sementara yang tampil sekali, semua login lama akun itu
  berakhir, dan panel gudang memintanya membuat password sendiri. Berlaku juga untuk login Teknisi & Billing
- Label **Password sementara** di Daftar Akun untuk akun yang belum mengganti passwordnya
- Perintah `php artisan user:reset-password <email>` di server, untuk superadmin yang tidak bisa login

### Changed
- Halaman login menulis "Lupa password? Hubungi superadmin" selama email server belum diatur (tautan lama tidak bisa mengirim email)

### Fixed
- Menu aksi di Daftar Akun terpotong bila daftarnya pendek
- Panduan menyebut password user bisa diubah lewat Edit, padahal halaman itu hanya mengubah role

## [1.16.4] - [2026-12-30]

### Added
- Tombol **Cetak struk** di daftar penjualan, detail penjualan, dan order katalog tamu, khusus penjualan yang sudah **lunas**. Struk cocok
  untuk printer 58/80 mm dan kertas biasa, berisi ongkir order tamu, dan tidak memuat harga beli. Penjualan mitra tidak bisa dicetak di
  sini karena dibayar di web teknisi. Nama toko di struk: `KATALOG_NAMA` di `.env`, sama dengan katalog

## [1.16.3] - [2026-12-29]

### Added
- Kotak cari di bar atas mencari **semua isi panel**: menu, barang, customer, supplier, penjualan, pembelian, barang keluar/masuk
  teknisi, pengajuan, order katalog, pembayaran, kondisi stok, barang hilang, kategori, akun, kas & rekening, zona ongkir, diskusi,
  percakapan, notifikasi, dan panduan. Hasil muncul saat mengetik dan hanya berisi data yang boleh dibuka user itu
- Bisa beberapa kata sekaligus ("budi router"), nomor (`#120`), tanggal ("13/12/2026", "des 2026"), dan nominal ("Rp 150.000")
- Pintasan **Ctrl + K**, pilih hasil dengan panah, dan halaman semua hasil `/cari`

### Changed
- **Enter** di kotak cari membuka semua hasil. Menyaring daftar di halaman yang sedang dibuka: pilih baris pertama "Saring daftar di halaman ini"
- Index baru `total_harga` dan `kegiatan` di penjualan & pembelian (migrasi `2026_12_29_000001`); data tidak berubah

## [1.16.2] - [2026-12-29]

### Added
- **Daftar Barang** memperbarui stok sendiri tanpa muat ulang (dicek tiap 5 detik selama halaman terlihat): baris yang berubah
  disorot dan selisih stoknya ditampilkan; barang baru, arsip, urutan, dan jumlah di tab ikut menyesuaikan
- Label **Habis** / **Menipis**, serta jumlah second & rusak di kolom Stok (untuk role yang boleh melihat kondisi stok)

### Changed
- Tampilan Daftar Barang: foto, kode, dan kategori jadi satu kolom; jumlah di tab Semua/Aktif/Arsip/Re-Stok; di HP tidak perlu geser ke samping

### Fixed
- Klik judul kolom (Harga, Stok) tidak benar-benar mengurutkan karena selalu diurutkan menurut populer dulu
- Mengurutkan atau berpindah tab menghapus pencarian dan kategori yang sedang dipakai

## [1.16.1] - [2026-12-28]

### Added
- Dashboard baru yang isinya mengikuti izin tiap role: aksi cepat, **Perlu ditindaklanjuti** (pengajuan, order katalog, stok
  menipis, tagihan, scheduler mati), grafik penjualan & pembelian 12 bulan, barang paling banyak keluar, stok menipis,
  pengajuan, dan transaksi terbaru
- Beranda Staff berisi pesan & notifikasi belum dibaca, pintasan, dan notifikasi terbaru (dulu hanya tulisan selamat datang)

### Changed
- Kartu Total aset (nilai modal) hanya untuk role dengan izin `barang.kelola`; role lain (bawaan: operator) melihat jumlah unit stok
- Kartu ringkasan hanya tampil bila role boleh membuka halamannya; persen ditulis "Naik/Turun ... dari <bulan>"

## [1.16.0] - [2026-12-27]

### Added
- Panel **Atur Tampilan** (tombol di tepi kanan layar atau foto profil → Atur Tampilan): warna utama, mode
  terang/gelap/ikut perangkat, gaya kartu, menu samping gelap atau ciut, bar atas, dan lebar isi halaman.
  Tiap user mengatur sendiri; pilihan tersimpan di akun dan ikut di semua perangkat
- Tabel `tema_pengguna`; perintah `php artisan tema:css` (pembuat `public/css/tema.css`)

### Fixed
- "Page Expired" (419) saat login setelah sesi habis, yang tetap muncul walau di-refresh. Form login (panel dan
  katalog) mengambil token baru tepat sebelum dikirim, dan form lain yang kedaluwarsa dialihkan ke halaman login
  atau kembali ke form dengan isian tetap ada (`App\Support\FormKedaluwarsa`)

Tanpa pilihan apa pun, tampilan sama seperti sebelumnya. API tidak berubah.

## [1.15.0] - [2026-12-23]

Rancangan & keputusan: [docs/RANCANGAN_PEMBAYARAN.md](docs/RANCANGAN_PEMBAYARAN.md). Respons API lama tidak berubah,
kecuali satu field tambahan `ditagih_gudang` di `get-penjualan-mitra` (izin owner).

### Added
- Pembayaran di detail penjualan non-mitra, pembelian, dan order tamu katalog: cicilan, pengembalian uang, bukti,
  nomor referensi, pembatalan dengan alasan. Riwayat tidak bisa diubah atau dihapus
- Menu **Tagihan Gudang** (belum dibayar customer / belum dibayar ke supplier) dan status bayar di daftar transaksi
- Menu **Kas & Rekening** (isi awal Cash Finance dan Kas Brankas)
- API baca untuk web finance `/api/finance/v1` + menu **Integrasi Finance** ([docs/API-FINANCE-V1.md](docs/API-FINANCE-V1.md))
- Field `ditagih_gudang` di `GET /api/get-penjualan-mitra/{id}`, supaya teknisi tidak menagih penjualan yang sudah dibayar di gudang
- API finance `GET /ringkasan` (total per periode) dan perintah `php artisan finance:cek`
- Izin `pembayaran.lihat`, `pembayaran.catat` (admin), `pembayaran.batal`, `kas_rekening.kelola` (superadmin)

### Changed
- Order katalog mitra selalu masuk tagihan bulanan di web teknisi; pilihan transfer hanya untuk tamu
- Penjualan yang sudah masuk tagihan web teknisi tidak bisa dihapus dari panel sebelum tagihannya dibatalkan di teknisi
- Akun yang pernah mencatat/membatalkan pembayaran atau membuat token finance tidak bisa dihapus permanen, hanya diarsipkan
- Order katalog mitra tanpa ongkir; ongkir tamu tidak berubah
- Status bayar order katalog mengikuti pembayaran yang dicatat, tidak lagi dipilih manual
- Penjualan, pembelian, order, dan supplier yang masih punya uang tercatat tidak bisa dihapus/dibatalkan; pembelian tidak
  bisa diubah menjadi lebih kecil dari yang sudah dibayar
- Batal otomatis order katalog melewati order yang sudah dibayar

## [1.14.0] - [2026-12-21]

### Added
- Diskusi + tag **@user** kini juga di **Penjualan**, **Pembelian**, dan **Pengajuan** (sebelumnya hanya barang).
  Hak akses tetap = izin melihat datanya (`penjualan.lihat` / `pembelian.lihat`; pengajuan hanya pengaju + penyetuju)
- Halaman detail `penjualan.show` dan `pembelian.show` (sebelumnya kosong): data transaksi + kartu Diskusi; menu
  *Detail & diskusi* dan badge jumlah komentar di daftar Penjualan/Pembelian
- Tombol **Tag cepat** di form komentar: pembuat data dan admin/superadmin yang boleh melihat data itu, tanpa mengetik @
- Saklar **Privat** di form diskusi: isi tidak masuk diskusi, tetapi dikirim sebagai pesan pribadi (terenkripsi)
  ke user yang di-tag, diawali perihal + tautan ke datanya. Tautan panel di halaman Pesan bisa diklik
- Tabel Penjualan, Pembelian, dan Pengajuan mengikuti gaya Sneat: avatar + nama customer/supplier, pencatat di bawahnya,
  barang pertama + "+N lainnya" (tooltip), kolom **Aksi** satu rangkaian tombol ikon 32px: **diskusi** (popup; berwarna +
  badge jumlah bila ada komentar, tooltip komentar terbaru), **detail**, dan menu titik tiga (ubah/hapus, hapus merah di bawah).
  Di HP tombol detail disembunyikan (No. transaksi sudah tautan). Header dengan jumlah transaksi,
  chip filter pencarian yang bisa dihapus, dan tombol utama rata kanan, keterangan "Menampilkan x–y dari z", pesan kosong
  yang membedakan "belum ada data" dan "pencarian tidak ditemukan", kolom sekunder disembunyikan di layar kecil
- **Popup diskusi** di Daftar Penjualan, Pembelian, Pengajuan, dan Barang: baca, tulis, tag, dan hapus komentar tanpa
  pindah halaman (`komentar.show`/`store`/`destroy` menjawab JSON bila diminta). Saklar **Privat** tetap mengarahkan ke
  Pesan pribadi dengan perihal + tautan data.
- Kartu Diskusi dirapikan: jumlah komentar di judul, keadaan kosong, menu titik tiga untuk hapus komentar sendiri,
  kotak tulis satu bingkai dengan Tag cepat (pembuat = hijau) dan saklar Privat

### Changed
- `Support/Diskusi::JENIS` mendukung `kolom` null (label dari `labelDiskusi()` model) dan `akses` per baris data
- API tidak berubah (relasi `komentar` tidak pernah di-load di API)

## [1.13.0] - [2026-12-21]

### Added
- Role **operator** bekerja seperti admin, tetapi penjualan & pembelian lewat **pengajuan**: stok baru berubah setelah
  disetujui admin. Menu *Pengajuan Saya* (operator) / *Persetujuan Transaksi* (admin) di `/admin/pengajuan` dengan
  badge jumlah menunggu; tab Menunggu/Disetujui/Ditolak/Dibatalkan
- Operator memakai form penjualan/pembelian yang sama, bisa mengubah/membatalkan selama menunggu. Stok penjualan dicek
  saat diajukan dan dicek ulang saat disetujui
- Admin menyetujui (transaksi dicatat atas nama operator, nama penyetuju disimpan) atau menolak dengan alasan wajib.
  Pengaju tidak bisa menyetujui pengajuannya sendiri (kecuali superadmin). Notifikasi lonceng ke penyetuju dan pengaju
- Izin baru `penjualan.ajukan`, `pembelian.ajukan` (bawaan operator), `transaksi.setujui` (bawaan admin). Operator juga
  diberi izin lihat dashboard, barang, transaksi, barang masuk/keluar, stok kondisi, barang hilang, order katalog,
  dan kelola customer/supplier (migration `2026_12_21_000002`; tetap bisa diubah di Hak Akses)
- Tabel `pengajuan_transaksi` (terpisah dari `penjualan`/`pembelian`, jadi API teknisi/billing, dashboard, dan aset
  tidak melihat transaksi yang belum disetujui)

### Changed
- Logika simpan `PenjualanController@store` dan detail pembelian dipindah ke `Support/TransaksiGudang` tanpa mengubah
  perilaku (pesan & hasil sama), supaya persetujuan memakai kode yang sama dengan input admin

## [1.12.0] - [2026-12-20]

### Added
- Logout otomatis web gudang setelah **10 menit** tanpa aktivitas (gerak kursor, klik, ketik, gulir, sentuh).
  30 detik sebelumnya muncul hitung mundur (juga di judul tab) dengan tombol *Tetap masuk* / *Keluar sekarang*.
  Semua tab gudang berbagi satu hitungan: aktif di satu tab menjaga tab lain, keluar di satu tab mengeluarkan semua.
  Batas diatur `SESSION_BATAS_DIAM` (detik, bawaan 600; 0 = mati). File: `public/js/sesi-diam.js`,
  `Http/Middleware/SesiDiam.php` (grup `web`), `SesiController@detak/habis`
- Pengaman server: tab ditutup/komputer tidur lalu kembali setelah batas + 2 menit → dikeluarkan ke login dengan pesan
  (request JSON → 401 `sesi_habis`). Badge pesan berkala (header `X-Sesi-Latar`) tidak dihitung sebagai aktivitas
- Halaman lebih tahan sesi habis: detak tiap ≥ 60 detik saat aktif memperbarui sesi & token CSRF di halaman yang lama
  terbuka (form tidak lagi gagal 419); AJAX/fetch yang mendapat 401/419 memunculkan pemberitahuan *Sesi Anda sudah
  berakhir* + tombol login, bukan gagal diam-diam; `$.ajax` ke web ini otomatis membawa `X-CSRF-TOKEN`
- Topik Panduan "Masuk ke panel gudang" menjelaskan logout otomatis

## [1.11.3] - [2026-12-20]

### Fixed
- Kesehatan Server error 500 di server yang mematikan fungsi PHP lewat `disable_functions` (mis. `php_uname`,
  `gethostname`, `php_ini_loaded_file`, `disk_free_space`). Fungsi yang mati dilewati (`PanduanServer::aman`);
  bila popup Panduan server tetap gagal disusun, halaman tampil tanpa tombolnya dan penyebabnya masuk `laravel.log`

## [1.11.2] - [2026-12-20]

### Fixed
- `pasang-scheduler.sh` dulu menghapus **semua** baris `schedule:run` di crontab user web, sehingga memasang
  scheduler web teknisi/billing di server yang sama mematikan scheduler web lain (dan sebaliknya). Sekarang tiap
  web hanya mengganti barisnya sendiri (dikenali dari `cd <folder> && `); baris web lain dan baris crontab lain tetap
- Tahan reboot: skrip mengaktifkan cron saat boot dan menambah baris `@reboot` yang menjalankan
  `schedule:clear-cache` (kunci `withoutOverlapping` yang tertinggal saat server mati tidak lagi menahan tugas harian)

## [1.11.1] - [2026-12-17]

Panel web saja; API tidak berubah. Detail: [docs/KESEHATAN_SERVER.md §3](docs/KESEHATAN_SERVER.md).

### Added
- Kesehatan Server: tombol **Panduan server** membuka popup berisi ringkasan server (OS, web server, PHP web & CLI,
  php.ini, user web, folder, database tanpa password), letak direktori penting, perintah Debian/Ubuntu yang sudah
  terisi path server ini (paket, izin folder, blok Nginx, deploy, cek layanan), dan panduan scheduler
- Unduh `pasang-scheduler.sh` (`GET /admin/kesehatan-server/pasang-scheduler.sh`, izin `server.kesehatan`): skrip
  pemasang cron `schedule:run` untuk user web, idempoten (baris lama diganti)

### Changed
- Arahan scheduler di halaman hanya muncul selama scheduler belum berjalan; saran baris cron memakai path server ini

## [1.11.0] - [2026-12-17]

Panel web saja; API tidak berubah. Rute & pola: [docs/WEB_ROUTES.md §2.6](docs/WEB_ROUTES.md), [docs/CODE_MAP.md](docs/CODE_MAP.md).

### Added
- Halaman **Panduan** (`/panduan`, menu Akun → Panduan) untuk semua role yang login web: panduan langkah demi langkah
  per fitur, tab "Untuk saya" / "Semua" / per role, pencarian langsung dengan sorotan kata, daftar isi, tips & peringatan,
  tombol "Buka halaman" sesuai izin, tautan langsung ke topik, tampilan HP
- Isi panduan terpusat di `config/panduan.php`; topik per role mengikuti izin yang sedang berlaku (`Support/Panduan`)

## [1.10.0] - [2026-12-15]

Detail: [docs/CHANGES_v1.10.md](docs/CHANGES_v1.10.md). Panel web saja; API tidak berubah.

### Added
- Pesan pribadi 1-lawan-1 (`/pesan`) untuk semua akun yang bisa login web; isi terenkripsi di DB (APP_KEY), hanya dua peserta yang bisa membaca; badge belum dibaca di navbar & sidebar
- Diskusi terbuka pada data barang (`/komentar/barang/{id}`, kartu Diskusi di detail barang, jumlah di Daftar Barang) dengan `@mention`; hak akses = hak melihat datanya
- Lonceng notifikasi (`/notifikasi`, tabel `notifications`): di-tag & komentar baru di diskusi yang diikuti; Telegram untuk yang di-tag

### Security
- APP_KEY jangan diganti: pesan lama tidak bisa didekripsi dengan kunci baru (Laravel 10)

## [1.9.2] - [2026-12-15]

### Added
- API baru `GET /api/get-user-mitra` (semua akun role mitra, field sama dengan `get-user/{id}`; token mitra → 403). Teknisi & billing memakainya agar admin bisa mengelola mitra yang belum pernah login. Endpoint lama tidak berubah

## [1.9.1] - [2026-12-15]

### Changed
- Sidebar dirapikan untuk semua role: satu file `layouts/partials/menu_sidebar.blade.php` dipakai layout utama dan Beranda Staff; dikelompokkan Gudang / Transaksi / Master Data / Pengaturan / Akun (judul hanya tampil bila ada isinya); Transaksi dipecah jadi Penjualan (+ Barang Keluar) dan Pembelian (+ Barang Masuk); Customer & Supplier jadi tautan langsung; Setting Bot & Kesehatan Server pindah ke Pengaturan. Daftar menu per role tidak berubah

### Fixed
- Logo E-Gudang selalu mengarah ke Dashboard (403 bagi staff/operator/magang); kini ke halaman awal role
- Sidebar halaman Beranda Staff berbeda dari halaman lain dan bertuliskan "Sneat"

## [1.9.0] - [2026-12-14]

Detail: [docs/CHANGES_v1.9.md](docs/CHANGES_v1.9.md). Endpoint API tidak berubah (168 respons GET identik).

### Added
- Katalog online B2B publik (domain sendiri lewat `KATALOG_DOMAIN`, atau `/katalog`): daftar & detail barang,
  kategori, cari, urutkan, keranjang, checkout tamu tanpa daftar, lacak order (kode + No HP), upload bukti transfer
- Stok semu: order baru menahan stok di katalog; dua pembeli yang berebut stok terakhir → yang kedua ditolak
- Login mitra di katalog (akun mitra yang sama, sesi terpisah dari panel): harga mitra, bayar nanti, Order saya
- Diskon mitra global dan per mitra (bawaan 0% = harga jual)
- Ongkir manual per zona + opsi kirim mandiri tim Skytama; kota tak terdaftar → ongkir dikonfirmasi admin
- Panel: menu Katalog Online (Order Masuk, Setting Katalog); konfirmasi order = penjualan biasa ke customer
  (stok dipotong, tagihan mitra muncul di teknisi); kirim, selesai, batal, ongkir, lunas
- Izin `order.lihat`, `order.kelola`, `katalog.atur` (bawaan admin); notifikasi Telegram order baru & bukti transfer
- Tabel `katalog_order`, `katalog_order_barang`, `katalog_ongkir_zona`, `katalog_diskon_mitra`
- Pembatalan otomatis order `baru` yang tidak dikonfirmasi dalam 3 hari (`katalog:batal-kedaluwarsa`, tiap jam;
  atur lewat `KATALOG_BATAL_HARI`, 0 = nonaktif)
- Tampilan katalog mobile-first: navigasi bawah di HP (Katalog, Lacak, Keranjang, Masuk/Order saya), bar aksi tetap
  di detail/keranjang/checkout, stepper jumlah, langkah status order, lampu stok, warna & font katalog sendiri

### Security
- Anti-spam checkout: honeypot + limiter bernama per aksi; kode order acak; bukti transfer di disk privat

## [1.8.3] - [2026-12-14]

Detail: [docs/KESEHATAN_SERVER.md](docs/KESEHATAN_SERVER.md). Tidak ada perubahan API.

### Added
- Menu **Kesehatan Server** (`/admin/kesehatan-server`, izin `server.kesehatan`, bawaan hanya superadmin) dan perintah `php artisan server:cek [--online]`: cek versi PHP & ekstensi, php.ini (memori, batas upload), APP_KEY/APP_DEBUG/APP_URL, cache config & rute, izin tulis folder, `storage:link`, ukuran log & disk, paket composer vs `composer.lock`, koneksi DB, migration tertunda, katalog izin, DB teknisi, cron scheduler, kunci aset bulan lalu, token & koneksi Telegram
- Detak scheduler tiap menit (cache `kesehatan:detak_scheduler`) untuk mendeteksi cron `schedule:run` yang belum dipasang

## [1.8.2] - [2026-12-14]

### Added
- `POST /api/auth/login`: identifier aplikasi `finance` (token terpisah dari aplikasi lain; identifier lama & format respons tidak berubah)

## [1.8.1] - [2026-12-14]

### Added
- Kunci aset bulanan: tabel `aset_bulanan` + command `aset:kunci {--periode=} {--dry-run}`, terjadwal tiap hari 00:05
  dan hanya mencatat bulan lalu sekali (butuh cron `php artisan schedule:run` tiap menit di server)
- Dashboard: kartu Barang Rusak (stok rusak × harga beli) dan Barang Hilang (bulan terpilih) sebagai acuan kerugian;
  badge Terkunci / Belum dikunci / Live di Total Asset; persen aset vs kunci bulan lalu

### Fixed
- Total Asset hanya menghitung stok normal (rusak, second, hilang tidak dihitung)
- Persen dashboard tidak lagi "0%" bila bulan lalu kosong; parameter bulan/tahun tidak valid tidak lagi salah bulan / error 500

## [1.8.0] - [2026-12-13]

Detail: [docs/CHANGES_v1.8.md](docs/CHANGES_v1.8.md). Endpoint lama tidak berubah (308 respons GET identik).

### Added
- Kondisi barang kembali dari laporan teknisi: normal / rusak / second (`barang.*.kondisi` opsional di `POST /api/pembelian`); rusak tidak menambah stok jual
- Stok second per barang: tambah manual, hasil perbaikan barang rusak, dijual di panel Penjualan, dipakai teknisi sebagai barang keluar (`barang.*.kondisi=second` di `POST /api/penjualan`), harga second
- Menu Kondisi Stok: Stok Rusak & Second (mutasi + riwayat) dan Barang Hilang (panel gudang; stok berkurang, total kerugian)
- `GET /api/get-barang-second`
- Izin `stok_kondisi.lihat/kelola`, `barang_hilang.lihat/kelola` (bawaan admin)
- Teknisi: pilihan kondisi di form laporan di belakang saklar `GUDANG_KONDISI_BARANG` (default mati)

