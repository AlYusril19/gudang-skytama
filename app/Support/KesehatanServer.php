<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Pemeriksaan kesehatan server web gudang (hanya-baca, tidak mengubah apa pun).
 * Dipakai perintah `php artisan server:cek` dan halaman panel Kesehatan Server.
 *
 * Tiap hasil: grup, nama, status (ok|peringatan|gagal|info), pesan, saran (langkah perbaikan).
 * Tidak pernah menampilkan isi .env, password, atau token.
 */
class KesehatanServer
{
    public const OK = 'ok';
    public const PERINGATAN = 'peringatan';
    public const GAGAL = 'gagal';
    public const INFO = 'info';

    /** Kunci cache detak scheduler (ditulis tiap menit oleh app/Console/Kernel.php). */
    public const KUNCI_DETAK = 'kesehatan:detak_scheduler';

    /** Ekstensi PHP wajib: Laravel 10 + guzzle (curl) + validasi upload gambar (fileinfo) + MySQL. */
    private const EKSTENSI_WAJIB = [
        'ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'mbstring', 'openssl',
        'pcre', 'pdo', 'pdo_mysql', 'session', 'tokenizer', 'xml', 'json',
    ];

    /** Disarankan: zip (composer install), opcache (kecepatan produksi). */
    private const EKSTENSI_SARAN = ['zip' => 'dipakai composer untuk memasang paket', 'Zend OPcache' => 'mempercepat PHP di produksi'];

    /** Upload terbesar di aplikasi: gambar barang 5 MB (BarangController, max:5120). */
    private const UPLOAD_TERBESAR_MB = 5;

    private array $hasil = [];

    /** @return array<int, array{grup:string,nama:string,status:string,pesan:string,saran:?string}> */
    public static function jalankan(bool $online = false): array
    {
        $cek = new self();
        $cek->php();
        $cek->aplikasi();
        $cek->folder();
        $cek->paket();
        $cek->database();
        $cek->scheduler();
        $cek->integrasi($online);

        return $cek->hasil;
    }

    /** Ringkasan jumlah per status. */
    public static function ringkas(array $hasil): array
    {
        $n = [self::OK => 0, self::PERINGATAN => 0, self::GAGAL => 0, self::INFO => 0];
        foreach ($hasil as $h) {
            $n[$h['status']]++;
        }

        return $n;
    }

    private function catat(string $grup, string $nama, string $status, string $pesan, ?string $saran = null): void
    {
        $this->hasil[] = compact('grup', 'nama', 'status', 'pesan', 'saran');
    }

    private function php(): void
    {
        $g = 'PHP';
        $this->catat($g, 'Versi PHP', version_compare(PHP_VERSION, '8.1.0', '>=') ? self::OK : self::GAGAL,
            PHP_VERSION . ' (SAPI ' . PHP_SAPI . ')', version_compare(PHP_VERSION, '8.1.0', '>=') ? null : 'Pasang PHP 8.1 atau lebih baru (disarankan 8.2).');

        $kurang = array_values(array_filter(self::EKSTENSI_WAJIB, fn ($e) => ! extension_loaded($e)));
        $this->catat($g, 'Ekstensi wajib', $kurang ? self::GAGAL : self::OK,
            $kurang ? 'Belum aktif: ' . implode(', ', $kurang) : count(self::EKSTENSI_WAJIB) . ' ekstensi aktif',
            $kurang ? 'Aktifkan di php.ini (hapus ; di depan extension=...) lalu restart Apache/PHP-FPM.' : null);

        foreach (self::EKSTENSI_SARAN as $e => $guna) {
            $aktif = extension_loaded($e);
            $this->catat($g, "Ekstensi {$e}", $aktif ? self::OK : self::PERINGATAN,
                $aktif ? 'aktif' : "belum aktif ({$guna})", $aktif ? null : "Aktifkan ekstensi {$e} di php.ini.");
        }

        $memori = $this->keByte(ini_get('memory_limit'));
        $this->catat($g, 'memory_limit', $memori === -1 || $memori >= 128 * 1024 * 1024 ? self::OK : self::PERINGATAN,
            (string) ini_get('memory_limit'), 'Naikkan memory_limit minimal 128M di php.ini.');

        $upload = $this->keByte(ini_get('upload_max_filesize'));
        $post = $this->keByte(ini_get('post_max_size'));
        $butuh = self::UPLOAD_TERBESAR_MB * 1024 * 1024;
        $cukup = $upload >= $butuh && ($post === 0 || $post >= $butuh);
        $this->catat($g, 'Batas upload', $cukup ? self::OK : self::PERINGATAN,
            'upload_max_filesize ' . ini_get('upload_max_filesize') . ', post_max_size ' . ini_get('post_max_size')
            . ' (gambar barang maks ' . self::UPLOAD_TERBESAR_MB . ' MB)',
            $cukup ? null : 'Set upload_max_filesize ≥ 8M dan post_max_size ≥ 40M (upload beberapa gambar sekaligus).');

        if (PHP_SAPI === 'cli') {
            $this->catat($g, 'Catatan', self::INFO, 'Dijalankan dari CLI: php.ini web server bisa berbeda. Buka halaman Kesehatan Server di panel untuk hasil versi web.');
        }
    }

    private function aplikasi(): void
    {
        $g = 'Aplikasi';
        $produksi = app()->environment('production');

        $this->catat($g, 'APP_KEY', config('app.key') ? self::OK : self::GAGAL,
            config('app.key') ? 'terisi' : 'kosong', 'Jalankan php artisan key:generate (sekali saja, jangan diganti setelah ada data/sesi).');

        $this->catat($g, 'APP_ENV', $produksi ? self::OK : self::INFO, (string) config('app.env'),
            $produksi ? null : 'Di server produksi set APP_ENV=production.');

        $debug = (bool) config('app.debug');
        $this->catat($g, 'APP_DEBUG', $debug ? ($produksi ? self::GAGAL : self::INFO) : self::OK,
            $debug ? 'aktif' : 'mati',
            $debug ? 'Set APP_DEBUG=false di produksi (debug menampilkan detail error & konfigurasi ke pengunjung).' : null);

        $url = (string) config('app.url');
        $https = str_starts_with($url, 'https://');
        $this->catat($g, 'APP_URL', $https || ! $produksi ? self::OK : self::PERINGATAN, $url ?: '(kosong)',
            $https || ! $produksi ? null : 'Gunakan HTTPS di produksi (token API & login dikirim lewat jaringan).');

        $cacheConfig = app()->configurationIsCached();
        $cacheRute = app()->routesAreCached();
        $this->catat($g, 'Cache config & rute', $cacheConfig && $cacheRute ? self::OK : ($produksi ? self::PERINGATAN : self::INFO),
            'config ' . ($cacheConfig ? 'ter-cache' : 'belum') . ', rute ' . ($cacheRute ? 'ter-cache' : 'belum'),
            $cacheConfig && $cacheRute ? 'Setelah mengubah .env/rute jalankan ulang php artisan config:cache && php artisan route:cache.'
                : 'Di produksi jalankan php artisan config:cache && php artisan route:cache && php artisan view:cache setiap deploy.');

        $this->catat($g, 'Driver', self::INFO,
            'cache ' . config('cache.default') . ', session ' . config('session.driver') . ', queue ' . config('queue.default'),
            config('queue.default') === 'sync' ? null : 'Queue bukan sync: pastikan php artisan queue:work berjalan (supervisor/service).');
    }

    private function folder(): void
    {
        $g = 'Folder & file';
        $folder = [
            'storage/app/public', 'storage/framework/cache', 'storage/framework/sessions',
            'storage/framework/views', 'storage/logs', 'bootstrap/cache',
        ];
        $tidak = array_values(array_filter($folder, fn ($f) => ! is_dir(base_path($f)) || ! is_writable(base_path($f))));
        $this->catat($g, 'Izin tulis', $tidak ? self::GAGAL : self::OK,
            $tidak ? 'Tidak bisa ditulis: ' . implode(', ', $tidak) : 'storage & bootstrap/cache bisa ditulis',
            $tidak ? 'Buat foldernya dan beri izin tulis ke user web server (Linux: chown -R www-data storage bootstrap/cache).' : null);

        $link = public_path('storage');
        $adaLink = is_link($link) || is_dir($link);
        $this->catat($g, 'Link public/storage', $adaLink ? self::OK : self::GAGAL,
            $adaLink ? 'ada' : 'belum ada (foto barang & foto profil tidak tampil)', $adaLink ? null : 'Jalankan php artisan storage:link.');

        $log = storage_path('logs/laravel.log');
        $ukuran = is_file($log) ? filesize($log) : 0;
        $this->catat($g, 'Ukuran log', $ukuran > 50 * 1024 * 1024 ? self::PERINGATAN : self::OK,
            'laravel.log ' . $this->mb($ukuran),
            $ukuran > 50 * 1024 * 1024 ? 'Arsipkan/kosongkan storage/logs/laravel.log, atau set LOG_CHANNEL=daily.' : null);

        $bebas = function_exists('disk_free_space') ? @disk_free_space(base_path()) : false; // sering dimatikan di produksi
        if ($bebas !== false) {
            $this->catat($g, 'Ruang disk', $bebas < 1024 ** 3 ? self::PERINGATAN : self::OK, 'sisa ' . $this->mb($bebas),
                $bebas < 1024 ** 3 ? 'Kosongkan disk (log, backup lama); upload gambar & database butuh ruang.' : null);
        }
    }

    private function paket(): void
    {
        $g = 'Paket composer';
        $lock = base_path('composer.lock');
        $terpasang = base_path('vendor/composer/installed.json');
        if (! is_file(base_path('vendor/autoload.php')) || ! is_file($terpasang)) {
            $this->catat($g, 'vendor/', self::GAGAL, 'folder vendor tidak lengkap', 'Jalankan composer install --no-dev --optimize-autoloader.');

            return;
        }
        if (! is_file($lock)) {
            $this->catat($g, 'composer.lock', self::PERINGATAN, 'tidak ada', 'Sertakan composer.lock saat deploy agar versi paket sama dengan yang diuji.');

            return;
        }

        $dataLock = json_decode(File::get($lock), true) ?: [];
        $dataPasang = json_decode(File::get($terpasang), true) ?: [];
        $pasang = collect($dataPasang['packages'] ?? $dataPasang)->pluck('version', 'name');
        $kurang = [];
        $beda = [];
        foreach ($dataLock['packages'] ?? [] as $p) {
            if (! $pasang->has($p['name'])) {
                $kurang[] = $p['name'];
            } elseif (ltrim($pasang[$p['name']], 'v') !== ltrim($p['version'], 'v')) {
                $beda[] = "{$p['name']} ({$pasang[$p['name']]} ≠ {$p['version']})";
            }
        }
        $status = $kurang ? self::GAGAL : ($beda ? self::PERINGATAN : self::OK);
        $pesan = $kurang ? 'Belum terpasang: ' . implode(', ', array_slice($kurang, 0, 8)) . (count($kurang) > 8 ? ', …' : '')
            : ($beda ? 'Versi beda dengan composer.lock: ' . implode(', ', array_slice($beda, 0, 5)) . (count($beda) > 5 ? ', …' : '')
                : count($dataLock['packages'] ?? []) . ' paket sesuai composer.lock');
        $this->catat($g, 'Paket wajib', $status, $pesan, $status === self::OK ? null : 'Jalankan composer install --no-dev --optimize-autoloader.');

        $dev = count($dataLock['packages-dev'] ?? []) && $pasang->has('phpunit/phpunit');
        if ($dev && app()->environment('production')) {
            $this->catat($g, 'Paket dev', self::PERINGATAN, 'paket development ikut terpasang di produksi', 'Pasang ulang dengan composer install --no-dev.');
        }
    }

    private function database(): void
    {
        $g = 'Database';
        try {
            $versi = DB::selectOne('select version() as v')->v ?? '?';
            $this->catat($g, 'Koneksi utama', self::OK, 'terhubung ke ' . DB::getDatabaseName() . " (MySQL {$versi})");
        } catch (\Throwable $e) {
            $this->catat($g, 'Koneksi utama', self::GAGAL, 'gagal terhubung', 'Periksa DB_HOST/DB_DATABASE/DB_USERNAME di .env dan pastikan MySQL berjalan.');

            return;
        }

        if (Schema::hasTable('migrations')) {
            $sudah = DB::table('migrations')->pluck('migration')->all();
            $file = collect(File::files(database_path('migrations')))->map(fn ($f) => $f->getFilenameWithoutExtension());
            $belum = $file->diff($sudah)->values()->all();
            $this->catat($g, 'Migration', $belum ? self::GAGAL : self::OK,
                $belum ? count($belum) . ' belum dijalankan: ' . implode(', ', array_slice($belum, 0, 5)) . (count($belum) > 5 ? ', …' : '') : 'semua sudah dijalankan',
                $belum ? 'Jalankan php artisan migrate (backup database dulu).' : null);
        } else {
            $this->catat($g, 'Migration', self::GAGAL, 'tabel migrations belum ada', 'Jalankan php artisan migrate.');
        }

        if (Schema::hasTable('permissions')) {
            $ada = DB::table('permissions')->pluck('kode')->all();
            $kurang = array_values(array_diff(HakAksesGudang::semuaKode(), $ada));
            $this->catat($g, 'Katalog izin', $kurang ? self::PERINGATAN : self::OK,
                $kurang ? 'Izin belum ada di DB: ' . implode(', ', $kurang) : 'sinkron dengan HakAksesGudang',
                $kurang ? 'Jalankan php artisan db:seed --class=PermissionSeeder.' : null);
        }

        if (! config('database.connections.teknisi.database')) {
            $this->catat($g, 'DB teknisi (hanya-baca)', self::PERINGATAN, 'TEKNISI_DB_DATABASE belum diatur',
                'Isi TEKNISI_DB_DATABASE di .env (dan TEKNISI_DB_* bila beda server). Tanpa ini hapus permanen customer/user selalu ditolak.');
        } else {
            try {
                DB::connection('teknisi')->selectOne('select 1');
                $this->catat($g, 'DB teknisi (hanya-baca)', self::OK, 'terhubung');
            } catch (\Throwable $e) {
                $this->catat($g, 'DB teknisi (hanya-baca)', self::PERINGATAN, 'gagal terhubung',
                    'Periksa TEKNISI_DB_* di .env; user DB gudang butuh izin SELECT ke DB teknisi. Tanpa ini hapus permanen customer/user ditolak.');
            }
        }
    }

    /** @return array{0:bool,1:string} [jalan (detak ≤ 5 menit), keterangan] — dipakai tabel & popup Panduan server */
    public static function statusScheduler(): array
    {
        $detak = Cache::get(self::KUNCI_DETAK);
        $menit = $detak ? (int) now()->diffInMinutes(\Carbon\Carbon::parse($detak)) : null;

        return [$menit !== null && $menit <= 5, $detak ? "terakhir berjalan {$menit} menit lalu" : 'belum pernah tercatat berjalan'];
    }

    private function scheduler(): void
    {
        $g = 'Scheduler (cron)';
        [$jalan, $ket] = self::statusScheduler();
        $this->catat($g, 'schedule:run', $jalan ? self::OK : self::GAGAL, $ket,
            $jalan ? null : 'Tambahkan cron tiap menit: ' . PanduanCron::untukServer()['baris']
                . ' (lihat tombol Panduan server). Tanpa ini kunci aset bulanan & pembersihan token tidak berjalan.');

        if (Schema::hasTable('aset_bulanan')) {
            $periode = now()->subMonthNoOverflow()->format('Y-m');
            $terkunci = DB::table('aset_bulanan')->where('periode', $periode)->exists();
            $this->catat($g, 'Kunci aset bulan lalu', $terkunci ? self::OK : self::PERINGATAN,
                $terkunci ? "periode {$periode} sudah dikunci" : "periode {$periode} belum dikunci",
                $terkunci ? null : 'Pastikan scheduler berjalan, atau jalankan manual php artisan aset:kunci.');
        }
    }

    private function integrasi(bool $online): void
    {
        $g = 'Integrasi';
        try {
            $token = settings('token_bot');
        } catch (\Throwable $e) {
            $token = null;
        }
        $this->catat($g, 'Token bot Telegram', $token ? self::OK : self::PERINGATAN, $token ? 'terisi' : 'belum diisi',
            $token ? null : 'Isi token di menu Setting Bot; tanpa ini notifikasi Telegram tidak terkirim.');

        if (! $online) {
            $this->catat($g, 'Koneksi keluar', self::INFO, 'tidak diperiksa', 'Jalankan php artisan server:cek --online (atau tombol Cek online) untuk menguji akses ke api.telegram.org.');

            return;
        }
        try {
            $res = Http::timeout(8)->get($token ? "https://api.telegram.org/bot{$token}/getMe" : 'https://api.telegram.org');
            $ok = $token ? ($res->successful() && $res->json('ok') === true) : $res->status() > 0;
            $this->catat($g, 'Koneksi api.telegram.org', $ok ? self::OK : self::PERINGATAN,
                $ok ? 'terhubung' . ($token ? ', token valid' : '') : 'terhubung, tetapi token ditolak (HTTP ' . $res->status() . ')',
                $ok ? null : 'Periksa ulang token bot di menu Setting Bot.');
        } catch (\Throwable $e) {
            $this->catat($g, 'Koneksi api.telegram.org', self::GAGAL, 'tidak bisa terhubung',
                'Server butuh akses HTTPS keluar (port 443) dan sertifikat CA (curl.cainfo/openssl.cafile di php.ini).');
        }
    }

    private function keByte($nilai): int
    {
        $nilai = trim((string) $nilai);
        if ($nilai === '' || $nilai === '-1') {
            return $nilai === '-1' ? -1 : 0;
        }
        $angka = (int) $nilai;

        return match (strtolower(substr($nilai, -1))) {
            'g' => $angka * 1024 ** 3,
            'm' => $angka * 1024 ** 2,
            'k' => $angka * 1024,
            default => $angka,
        };
    }

    private function mb($byte): string
    {
        return $byte >= 1024 ** 3 ? round($byte / 1024 ** 3, 1) . ' GB' : round($byte / 1024 ** 2, 1) . ' MB';
    }
}
