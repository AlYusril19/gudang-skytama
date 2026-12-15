# v1.10 — Pesan pribadi terenkripsi, diskusi data kerja, lonceng notifikasi

Disetujui owner 2026-12-15. **Hanya panel web gudang.** Tidak ada endpoint API baru/berubah;
teknisi dan billing tidak terdampak. JSON `Barang` tidak berubah (relasi `komentar()` tidak pernah di-load di API).

## Keputusan owner

| Pertanyaan | Keputusan |
|---|---|
| Jenis enkripsi pesan | Enkripsi di DB (cast `encrypted`, APP_KEY), bukan end-to-end |
| Siapa memakai Pesan | Semua akun yang **sudah** bisa login web gudang. Tanpa izin baru, karena izin baru untuk mitra/magang/operator akan membuat mereka bisa login web (`HakAksesGudang::bolehMasukWeb`) |
| Siapa boleh berkomentar | "Open diskusi, mirip web lain" = pola billing: siapa pun yang boleh **melihat** datanya boleh membaca & menulis diskusinya. Tanpa izin komentar tersendiri |
| Telegram | Hanya saat di-tag (`@`) di diskusi. Pesan pribadi tidak dikirim ke Telegram |

## 1. Pesan pribadi (`/pesan`)

- Tabel `pesan_percakapan` (pasangan urut `user_satu_id < user_dua_id`) + `pesan` (isi terenkripsi).
- Logika: `Support/PesanPribadi` (kontak, percakapan, daftar, badge, kirim, tandaiDibaca). Controller `PesanController`.
- Hanya dua peserta yang bisa membuka percakapan; orang lain (termasuk superadmin) → 404.
- Lawan bicara = akun aktif yang lolos `bolehMasukWeb`. Kirim ke akun yang sudah diarsipkan → ditolak.
- UI: ikon chat + badge di navbar, menu **Akun → Pesan** dengan badge, halaman 2 kolom. Kirim lewat AJAX
  (tetap jalan tanpa JS), polling 10 detik di halaman percakapan, badge navbar diperbarui tiap 60 detik.

### Batasan enkripsi (sampaikan ke owner/admin server)
- Enkripsi **saat tersimpan** (AES-256-CBC, kunci APP_KEY). Yang terlindungi: dump/backup DB, phpMyAdmin.
- Pemegang APP_KEY (`.env`) **dan** akses DB secara teknis tetap bisa mendekripsi. Ini bukan end-to-end.
- **APP_KEY tidak boleh diganti/hilang.** Laravel 10 tidak punya `APP_PREVIOUS_KEYS`; kunci baru = semua pesan lama
  gagal didekripsi. Backup `.env` bersama backup DB.
- Isi pesan tidak bisa dicari lewat SQL.
- Bila kelak ingin E2E: perlu kunci di browser (WebCrypto) + frasa sandi per user; lupa frasa = pesan hilang permanen,
  pindah perangkat harus memindah kunci, notifikasi tidak bisa memuat isi, admin tidak bisa audit. Kerja ±3x lipat.

## 2. Diskusi data (`/komentar/{jenis}/{id}`)

- Tabel `komentar` (morph `komentar_type`/`komentar_id`, soft delete) + `komentar_mention`.
- Logika: `Support/Diskusi` (pola billing `CommentService` + `CommentSubjects`). `Diskusi::JENIS` = daftar data yang
  bisa didiskusikan + izin melihatnya. Saat ini: `barang` → `barang.lihat`.
- morphMap (bukan enforce) di `AppServiceProvider`: kolom berisi `barang`, bukan nama kelas; token Sanctum tetap `App\Models\User`.
- Mention: ketik `@` → autocomplete (`komentar.pengguna`) hanya user yang juga boleh melihat data itu. Disimpan bila
  `@Nama` masih tertulis di isi. Tag ke user tanpa akses → error validasi.
- Hapus: hanya penulis (soft delete; tampil "Komentar ini sudah dihapus penulisnya").
- UI: kartu **Diskusi** di detail barang; badge jumlah + menu **Diskusi** di Daftar Barang; halaman diskusi mandiri.
- Tambah jenis baru (mis. penjualan): satu baris di `Diskusi::JENIS` (`model`, `izin`, `label`, `kolom`, `rute`) +
  `@include('komentar._utas', …)` atau tombol ke `komentar.show` di view-nya.

## 3. Notifikasi (`/notifikasi`, lonceng navbar)

- Tabel bawaan Laravel `notifications` (channel database), kelas `Notifications\KomentarBaru`.
- `mention`: "X menyebut Anda di Barang Y". `komentar`: "X mengomentari Barang Y" untuk yang pernah berkomentar di data itu.
  Penerima yang sudah tidak boleh melihat datanya dilewati.
- Kolom `data.url` berisi path relatif; `NotifikasiController@buka` hanya mengarahkan ke path internal.
- Telegram untuk yang di-tag dan punya `id_telegram` (token bot dari menu Setting), dikirim setelah respons
  (`dispatch(...)->afterResponse()`); gagal kirim hanya dicatat di log.

## 4. Uji (DB clone `gudang_skytama_by_claude`)

- Skrip logika 24 cek: enkripsi raw di DB, badge, pasangan unik, akses peserta, mention valid/ditolak, notifikasi mention &
  peserta, hapus orang lain 403, soft delete, morph alias, escape HTML, morph User tetap FQCN → semua OK.
- Browser (port 8099): admin komentar + tag superadmin lewat autocomplete; admin → staff pesan; staff (layout Beranda Staff)
  melihat badge, membalas, badge hilang; staff `/komentar/barang/1` 403, percakapan lain 404; superadmin lonceng →
  buka notifikasi → diskusi; superadmin `/pesan/3` (milik admin–staff) 404; Daftar Barang menampilkan jumlah diskusi.
- `php artisan test` lulus. Akun & data uji dihapus. `:8000/api/ping`, `:8000/login`, `:8080/login`, `:8081/login` → 200.

## 5. Deploy

1. Salin file, lalu `php artisan migrate` (menjalankan `2026_12_18_000001_create_pesan_komentar_notifikasi_tables`).
2. `php artisan view:clear` dan `php artisan route:clear` (bila route di-cache: `route:cache`).
3. Pastikan APP_KEY produksi sudah dibackup.
4. Rollback: `php artisan migrate:rollback --path=database/migrations/2026_12_18_000001_create_pesan_komentar_notifikasi_tables.php`
   (menghapus semua pesan/komentar/notifikasi) lalu kembalikan file. Layout tetap aman bila tabel belum ada (badge 0).

## 6. Di luar cakupan

API, grup chat, lampiran/gambar/suara di pesan, edit pesan, websocket, E2E, diskusi untuk penjualan/pembelian/customer
(tinggal ditambah di `Diskusi::JENIS`), topik/tandai selesai pada komentar.
