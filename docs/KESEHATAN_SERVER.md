# Kesehatan Server — Kebutuhan Server Web Gudang

Daftar yang harus ada atau aktif di server agar web gudang berjalan lancar, dan cara memeriksanya.
Semua pemeriksaan hanya membaca; tidak ada yang diubah otomatis.

## 1. Cara memeriksa

| Cara | Kapan | Catatan |
|---|---|---|
| Menu **Kesehatan Server** (`/admin/kesehatan-server`) | Kapan saja dari panel | Izin `server.kesehatan` (bawaan hanya superadmin). Memakai PHP web server, jadi hasil ekstensi & php.ini sesuai yang dipakai pengunjung. Tombol **Cek online** menguji koneksi ke api.telegram.org. |
| `php artisan server:cek` | Setelah deploy / dari skrip | Exit code 1 bila ada yang gagal. `--online` untuk uji Telegram. Memakai php.ini CLI (bisa beda dengan web). |

Kode: `App\Support\KesehatanServer` (semua cek), `KesehatanServerController@index`, `Console/Commands/CekServer`.
Status: **OK**, **Perlu dicek** (berjalan tapi kurang ideal), **Gagal** (fitur akan rusak), **Info**.

## 2. Yang diperiksa dan cara memperbaikinya

| Grup | Pemeriksaan | Gagal/peringatan bila | Perbaikan |
|---|---|---|---|
| PHP | Versi | < 8.1 | Pasang PHP 8.1+ (dipakai: 8.2). |
| PHP | Ekstensi wajib | salah satu belum aktif: ctype, curl, dom, fileinfo, filter, hash, mbstring, openssl, pcre, pdo, pdo_mysql, session, tokenizer, xml, json | Aktifkan di php.ini, restart Apache/PHP-FPM. `curl`+`openssl` untuk Telegram, `fileinfo` untuk validasi upload gambar, `pdo_mysql` untuk database. |
| PHP | zip, OPcache | belum aktif (peringatan) | `zip` dipakai composer; OPcache mempercepat PHP di produksi. |
| PHP | memory_limit | < 128M | Naikkan di php.ini. |
| PHP | Batas upload | `upload_max_filesize`/`post_max_size` < 5 MB | Gambar barang maks 5 MB per file (`BarangController`), bisa beberapa sekaligus: set ≥ 8M / ≥ 40M. |
| Aplikasi | APP_KEY | kosong | `php artisan key:generate` sekali saja. Jangan diganti setelah berjalan (sesi & data terenkripsi rusak). |
| Aplikasi | APP_DEBUG | `true` di `APP_ENV=production` (gagal) | Set `APP_DEBUG=false`. |
| Aplikasi | APP_URL | bukan https di produksi | Pasang SSL; login & token API dikirim lewat jaringan. |
| Aplikasi | Cache config & rute | belum di-cache di produksi | Tiap deploy: `php artisan config:cache && php artisan route:cache && php artisan view:cache`. |
| Aplikasi | Driver | queue bukan `sync` | Jalankan `php artisan queue:work` sebagai service. Saat ini `sync` (tidak perlu worker). |
| Folder | Izin tulis | `storage/app/public`, `storage/framework/{cache,sessions,views}`, `storage/logs`, `bootstrap/cache` tidak bisa ditulis | Linux: `chown -R www-data storage bootstrap/cache`. |
| Folder | `public/storage` | link belum ada | `php artisan storage:link` (foto barang & profil). |
| Folder | Log & disk | `laravel.log` > 50 MB, disk < 1 GB | Arsipkan log atau `LOG_CHANNEL=daily`; kosongkan disk. |
| Paket | composer | `vendor/` tidak lengkap atau paket di `composer.lock` belum terpasang (gagal), versi beda (peringatan), paket dev terpasang di produksi | `composer install --no-dev --optimize-autoloader`. Paket utama: laravel/framework, sanctum, ui, guzzle, qcod/laravel-settings. |
| Database | Koneksi utama | gagal | Periksa `DB_*` di .env, MySQL/MariaDB berjalan. |
| Database | Migration | ada file belum dijalankan | Backup DB, lalu `php artisan migrate`. |
| Database | Katalog izin | kode izin di `HakAksesGudang` belum ada di tabel `permissions` | `php artisan db:seed --class=PermissionSeeder`. |
| Database | DB teknisi | `TEKNISI_DB_DATABASE` kosong atau gagal terhubung | Isi `TEKNISI_DB_*`, beri user DB gudang izin SELECT ke DB teknisi. Tanpa ini hapus permanen customer/user selalu ditolak. |
| Scheduler | `schedule:run` | detak terakhir > 5 menit lalu / belum pernah | Cron tiap menit (lihat §3). Tanpa ini `aset:kunci` (kunci aset bulanan) dan `token:prune-idle` tidak berjalan. |
| Scheduler | Kunci aset bulan lalu | periode bulan lalu belum ada di `aset_bulanan` | Pastikan cron jalan, atau `php artisan aset:kunci`. |
| Integrasi | Token bot Telegram | belum diisi | Isi di menu Setting Bot. |
| Integrasi | Koneksi api.telegram.org (`--online`) | tidak terhubung / token ditolak | Buka akses HTTPS keluar port 443; set `curl.cainfo`/`openssl.cafile` di php.ini bila error sertifikat. |

Halaman panel juga memberi peringatan bila dibuka tanpa HTTPS di produksi.

## 3. Cron scheduler

Scheduler menulis detak ke cache (`kesehatan:detak_scheduler`) setiap menit; dari situ halaman tahu cron berjalan.

**Cara termudah (v1.11.1):** buka Kesehatan Server dari web yang berjalan di server produksi (Debian), klik
**Panduan server** → tab **Scheduler** → **Unduh pasang-scheduler.sh**, salin ke server, lalu `sudo bash pasang-scheduler.sh`.
Skrip berisi folder, PHP CLI, dan user web server itu; memasang `cron` bila belum ada, memasang baris crontab untuk
user web (baris `schedule:run` lama diganti, tidak dobel), lalu menguji sekali. Arahan kuning di halaman hilang
sendiri setelah scheduler berjalan (detak ≤ 5 menit).

Popup **Panduan server** juga berisi: ringkasan server (OS, web server, PHP web & CLI, php.ini, user web, folder,
database tanpa password), letak direktori penting (`.env`, log, storage, php.ini, pool PHP-FPM, situs Nginx/Apache,
crontab), dan perintah Debian siap salin (paket PHP, izin folder, blok Nginx, deploy, cek layanan). Isinya disusun
oleh `App\Support\PanduanServer`; web tidak menjalankan perintah apa pun di server.

**Tiga web di satu server (v1.11.2).** Gudang, teknisi, dan billing biasanya memakai user `www-data` yang sama,
jadi crontab-nya dipakai bersama. Skrip/perintah tiap web hanya mengganti baris miliknya (dikenali dari
`cd <folder> && `), baris web lain tidak disentuh. Skrip versi sebelum v1.11.2 (dan teknisi/billing versi lama)
menghapus semua baris `schedule:run`: bila pernah dipakai, jalankan ulang skrip baru di ketiga web.

**Tahan reboot.** `systemctl enable cron` membuat cron menyala sendiri saat boot; `schedule:run` tidak bergantung pada
Nginx/PHP-FPM. Baris `@reboot sleep 60 && cd <folder> && php artisan schedule:clear-cache` membersihkan kunci
`withoutOverlapping` yang tertinggal bila server mati di tengah tugas (tanpa ini tugas harian bisa tertahan hingga 24 jam).

Hasil crontab yang benar (user web):

```
* * * * * cd /var/www/gudang && /usr/bin/php8.2 artisan schedule:run >> /dev/null 2>&1
@reboot sleep 60 && cd /var/www/gudang && /usr/bin/php8.2 artisan schedule:clear-cache >> /dev/null 2>&1
(dua baris yang sama untuk folder teknisi dan billing)
```

Manual:

- Linux: `* * * * * cd /path/ke/web-gudang && php artisan schedule:run >> /dev/null 2>&1`
- Windows (XAMPP): Task Scheduler, tiap 1 menit, program `C:\xampp\php\php.exe`, argumen
  `artisan schedule:run`, "Start in" = folder web gudang.

Jadwal yang ada (`app/Console/Kernel.php`): detak tiap menit, `aset:kunci` 00:05 harian, `token:prune-idle` 02:30 harian.

## 4. Urutan deploy singkat

1. `composer install --no-dev --optimize-autoloader`
2. Backup DB → `php artisan migrate` → `php artisan db:seed --class=PermissionSeeder`
3. `php artisan storage:link` (sekali)
4. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
5. Pastikan cron scheduler terpasang (§3)
6. `php artisan server:cek --online` → tidak ada **Gagal**
