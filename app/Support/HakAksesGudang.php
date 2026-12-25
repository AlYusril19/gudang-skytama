<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Role & izin (permission) panel web gudang.
 *
 * - Role tetap kolom `users.role` (tidak ada tabel role baru). Izin per role disimpan di tabel
 *   `permissions` + `role_permissions` dan diatur superadmin dari menu "Hak Akses".
 * - `superadmin` selalu punya semua izin (tidak bisa dicabut, supaya tidak ada yang terkunci).
 * - Bawaan (BAWAAN) = peta akses lama: `role:admin,superadmin` untuk panel admin dan `role:staff`
 *   untuk /staff. Dipakai migration untuk seed awal dan sebagai cadangan jika tabel belum dimigrasi.
 * - HANYA untuk web gudang. API (routes/api.php) tidak memakai izin ini; role efektif user di
 *   teknisi/billing bisa berbeda (mis. peran_user di teknisi), jadi jangan dihubungkan.
 */
class HakAksesGudang
{
    public const SUPERADMIN = 'superadmin';

    /** Role yang izinnya bisa diatur dari panel (sama dengan UserController::ALLOWED_ROLES). */
    public const ROLE_DIATUR = ['admin', 'operator', 'staff', 'mitra', 'magang'];

    /** Katalog izin: grup => [kode => keterangan]. Urutan = urutan tampil di panel. */
    public const IZIN = [
        'Dashboard' => [
            'dashboard.lihat' => 'Dashboard admin (ringkasan pembelian, penjualan, stok minim, aset)',
        ],
        'Data barang' => [
            'barang.lihat' => 'Lihat daftar & detail barang',
            'barang.kelola' => 'Tambah, ubah, hapus barang, ubah status/retur, hapus gambar',
            'kategori.kelola' => 'Kelola kategori barang (lihat, tambah, ubah, hapus)',
        ],
        'Transaksi' => [
            'pembelian.lihat' => 'Lihat daftar & detail pembelian dari supplier',
            'pembelian.kelola' => 'Tambah, ubah, hapus pembelian (stok bertambah/berkurang)',
            'penjualan.lihat' => 'Lihat daftar & detail penjualan ke customer',
            'penjualan.kelola' => 'Tambah, hapus penjualan (stok berkurang/kembali)',
            'barang_masuk.lihat' => 'Lihat Barang Masuk (dari kegiatan teknisi)',
            'barang_keluar.lihat' => 'Lihat Barang Keluar (dari kegiatan teknisi)',
            // v1.13: pengajuan → stok baru berubah setelah disetujui
            'penjualan.ajukan' => 'Ajukan penjualan (stok berkurang setelah disetujui admin)',
            'pembelian.ajukan' => 'Ajukan pembelian (stok bertambah setelah disetujui admin)',
            'transaksi.setujui' => 'Setujui / tolak pengajuan penjualan & pembelian',
        ],
        'Pembayaran' => [ // v1.15: hanya transaksi milik gudang (mitra & laporan teknisi ditagih di web teknisi)
            'pembayaran.lihat' => 'Lihat pembayaran, bukti, dan Tagihan Gudang',
            'pembayaran.catat' => 'Catat pembayaran & pengembalian uang (butuh juga Lihat pembayaran)',
            'pembayaran.batal' => 'Batalkan pembayaran yang salah catat (butuh juga Lihat pembayaran)',
            'kas_rekening.kelola' => 'Atur daftar kas & rekening perusahaan',
        ],
        'Kondisi stok' => [
            'stok_kondisi.lihat' => 'Lihat stok rusak & second beserta riwayat mutasinya',
            'stok_kondisi.kelola' => 'Tambah second, perbaiki/afkir/tandai rusak, atur harga second, hapus mutasi',
            'barang_hilang.lihat' => 'Lihat daftar barang hilang',
            'barang_hilang.kelola' => 'Catat & hapus barang hilang (stok berkurang/kembali)',
        ],
        'Katalog online' => [ // v1.9
            'order.lihat' => 'Lihat order dari katalog online',
            'order.kelola' => 'Proses order katalog: konfirmasi jadi penjualan, kirim, selesai, batal, ongkir, lunas',
            'katalog.atur' => 'Atur katalog: zona ongkir, kirim mandiri, rekening, WA, diskon mitra',
        ],
        'Master data' => [
            'customer.kelola' => 'Kelola customer',
            'supplier.kelola' => 'Kelola supplier',
        ],
        'Akun & sistem' => [
            'user.kelola' => 'Kelola akun user (daftar, tambah, ubah role, arsip/aktifkan)',
            'user.hapus' => 'Hapus akun user (butuh juga Kelola akun user)',
            'setting.kelola' => 'Simpan setting bot Telegram (rute /admin/setting)',
            'setting.bot' => 'Buka halaman & menu Setting Bot (butuh juga Simpan setting bot)',
            'server.kesehatan' => 'Lihat halaman Kesehatan Server (PHP, paket, folder, database, scheduler)',
        ],
        'Hapus data' => [
            'customer.hapus' => 'Hapus customer (butuh juga Kelola customer)',
            'transaksi.hapus_semua' => 'Hapus penjualan/pembelian yang dicatat user lain (tanpa izin ini hanya milik sendiri)',
        ],
        'Portal staff' => [
            'beranda.staff' => 'Beranda staff (/staff)',
        ],
    ];

    /**
     * Peta akses lama. Jangan diubah: ini yang di-seed migration 2026_12_13_000002.
     * user.hapus, setting.bot, customer.hapus, transaksi.hapus_semua sengaja tidak diberikan ke role mana pun:
     * dulu khusus superadmin (dicek di controller), dan superadmin selalu punya semua izin.
     */
    public const BAWAAN = [
        'admin' => [
            'dashboard.lihat', 'barang.lihat', 'barang.kelola', 'kategori.kelola',
            'pembelian.lihat', 'pembelian.kelola', 'penjualan.lihat', 'penjualan.kelola',
            'barang_masuk.lihat', 'barang_keluar.lihat', 'customer.kelola', 'supplier.kelola',
            'user.kelola', 'setting.kelola',
        ],
        'operator' => [],
        'staff' => ['beranda.staff'],
        'mitra' => [],
        'magang' => [],
    ];

    /**
     * Halaman awal setelah login, urut prioritas: izin => nama rute.
     * Dipakai /operator/dashboard (rute tujuan login operator yang dulu 404).
     */
    public const HALAMAN_AWAL = [
        'dashboard.lihat' => 'dashboard.index',
        'barang.lihat' => 'barang.index',
        'penjualan.lihat' => 'penjualan.index',
        'pembelian.lihat' => 'pembelian.index',
        'barang_keluar.lihat' => 'penjualan.indexBarangKeluar',
        'barang_masuk.lihat' => 'pembelian.indexBarangMasuk',
        'stok_kondisi.lihat' => 'stok-kondisi.index',
        'barang_hilang.lihat' => 'barang-hilang.index',
        'kategori.kelola' => 'kategori.index',
        'customer.kelola' => 'customer.index',
        'supplier.kelola' => 'supplier.index',
        'user.kelola' => 'users.index',
        'order.lihat' => 'katalog-order.index',
        'penjualan.ajukan' => 'pengajuan.index',
        'pembelian.ajukan' => 'pengajuan.index',
        'pembayaran.lihat' => 'tagihan.index',
        'kas_rekening.kelola' => 'kas-rekening.index',
        'beranda.staff' => 'operator.index',
    ];

    /** @var array<string, string[]>|null role => kode izin (memo per request/aplikasi) */
    private ?array $peta = null;

    public static function instance(): self
    {
        return app(self::class);
    }

    public static function semuaKode(): array
    {
        return array_merge(...array_map('array_keys', array_values(self::IZIN)));
    }

    public static function dikenal(string $kode): bool
    {
        return in_array($kode, self::semuaKode(), true);
    }

    /** Peta role => izin dari database; cadangan BAWAAN jika tabel belum ada. */
    public function peta(): array
    {
        if ($this->peta !== null) {
            return $this->peta;
        }

        $peta = null;
        try {
            if (Schema::hasTable('role_permissions') && Schema::hasTable('permissions')) {
                $peta = [];
                $rows = DB::table('role_permissions')
                    ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                    ->select('role_permissions.role', 'permissions.kode')
                    ->get();
                foreach ($rows as $r) {
                    $peta[$r->role][] = $r->kode;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Tabel izin gudang belum siap, memakai peta akses bawaan: ' . $e->getMessage());
            $peta = null;
        }

        return $this->peta = $peta ?? self::BAWAAN;
    }

    public function lupakan(): void
    {
        $this->peta = null;
    }

    /** Daftar izin milik role (superadmin = semua). */
    public function izinRole(?string $role): array
    {
        if ($role === self::SUPERADMIN) {
            return self::semuaKode();
        }

        return $role ? ($this->peta()[$role] ?? []) : [];
    }

    public function roleBoleh(?string $role, string $kode): bool
    {
        return $role === self::SUPERADMIN || in_array($kode, $this->izinRole($role), true);
    }

    /** Aturan sama dengan middleware API akun.aktif: status kosong dianggap aktif. */
    public static function akunAktif($user): bool
    {
        $status = strtolower(trim((string) ($user->status ?? '')));

        return $status === '' || $status === 'aktif';
    }

    /**
     * Boleh memakai web gudang (login form & session): akun aktif dan
     * role admin/superadmin/operator (aturan login lama) atau role yang punya minimal satu izin.
     */
    public static function bolehMasukWeb($user): bool
    {
        if (! $user || ! self::akunAktif($user)) {
            return false;
        }

        return in_array($user->role, ['admin', self::SUPERADMIN, 'operator'], true)
            || ! empty(self::instance()->izinRole($user->role));
    }

    /** User boleh salah satu dari kode izin. */
    public static function boleh($user, string ...$kode): bool
    {
        if (! $user) {
            return false;
        }
        $hak = self::instance();
        foreach ($kode as $k) {
            if ($hak->roleBoleh($user->role, $k)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Izin yang benar-benar dicentang untuk role user di panel Hak Akses (tanpa jalur "superadmin = semua").
     * Untuk menu yang hanya relevan bagi role tertentu, mis. Beranda Staff: superadmin dan role
     * yang tidak dicentang tidak melihat menunya, walau rutenya tetap boleh dibuka superadmin.
     */
    public static function diberikanKeRole($user, string $kode): bool
    {
        if (! $user || $user->role === self::SUPERADMIN) {
            return false;
        }

        return in_array($kode, self::instance()->izinRole($user->role), true);
    }

    /** Rute pertama yang boleh dibuka user, atau null. */
    public static function halamanAwal($user): ?string
    {
        foreach (self::HALAMAN_AWAL as $izin => $rute) {
            if (self::boleh($user, $izin)) {
                return route($rute);
            }
        }

        return null;
    }

    /** Simpan izin semua role yang diatur. $data: role => [kode...]. */
    public function simpan(array $data): void
    {
        $idPerKode = DB::table('permissions')->pluck('id', 'kode');

        DB::transaction(function () use ($data, $idPerKode) {
            foreach (self::ROLE_DIATUR as $role) {
                $kode = array_values(array_intersect(self::semuaKode(), (array) ($data[$role] ?? [])));
                DB::table('role_permissions')->where('role', $role)->delete();
                $now = now();
                $rows = [];
                foreach ($kode as $k) {
                    if (isset($idPerKode[$k])) {
                        $rows[] = ['role' => $role, 'permission_id' => $idPerKode[$k], 'created_at' => $now, 'updated_at' => $now];
                    }
                }
                if ($rows) {
                    DB::table('role_permissions')->insert($rows);
                }
            }
        });

        $this->lupakan();
    }

    /**
     * Sinkron katalog ke tabel permissions (insert kode baru, perbarui keterangan).
     * Kode baru otomatis diberikan ke role sesuai BAWAAN. Izin yang sudah diatur superadmin tidak disentuh.
     */
    public static function sinkronKatalog(): int
    {
        $baru = 0;
        $urutan = 0;
        $now = now();
        foreach (self::IZIN as $grup => $daftar) {
            foreach ($daftar as $kode => $nama) {
                $urutan++;
                $id = DB::table('permissions')->where('kode', $kode)->value('id');
                if ($id) {
                    DB::table('permissions')->where('id', $id)->update(['nama' => $nama, 'grup' => $grup, 'urutan' => $urutan, 'updated_at' => $now]);
                    continue;
                }
                $id = DB::table('permissions')->insertGetId([
                    'kode' => $kode, 'nama' => $nama, 'grup' => $grup, 'urutan' => $urutan,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $baru++;
                foreach (self::BAWAAN as $role => $izin) {
                    if (in_array($kode, $izin, true)) {
                        DB::table('role_permissions')->insertOrIgnore([
                            'role' => $role, 'permission_id' => $id, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        return $baru;
    }
}
