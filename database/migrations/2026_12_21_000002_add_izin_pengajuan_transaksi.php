<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin pengajuan transaksi (v1.13).
 * - penjualan.ajukan / pembelian.ajukan → role operator (stok berubah setelah disetujui).
 * - transaksi.setujui → role admin (superadmin selalu lolos).
 * - Operator juga diberi izin lihat seperti admin (tanpa kelola transaksi, user, setting).
 * Hanya menambah baris; izin yang sudah diatur superadmin tidak dicabut. Urutan/nama dirapikan PermissionSeeder.
 */
return new class extends Migration
{
    private const IZIN_BARU = [
        'penjualan.ajukan' => ['Ajukan penjualan (stok berkurang setelah disetujui admin)', 'Transaksi'],
        'pembelian.ajukan' => ['Ajukan pembelian (stok bertambah setelah disetujui admin)', 'Transaksi'],
        'transaksi.setujui' => ['Setujui / tolak pengajuan penjualan & pembelian', 'Transaksi'],
    ];

    private const UNTUK_ROLE = [
        'admin' => ['transaksi.setujui'],
        'operator' => [
            'dashboard.lihat', 'barang.lihat', 'pembelian.lihat', 'penjualan.lihat',
            'barang_masuk.lihat', 'barang_keluar.lihat', 'customer.kelola', 'supplier.kelola',
            'stok_kondisi.lihat', 'barang_hilang.lihat', 'order.lihat',
            'penjualan.ajukan', 'pembelian.ajukan',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }
        $now = now();
        $urutan = (int) DB::table('permissions')->max('urutan');
        foreach (self::IZIN_BARU as $kode => [$nama, $grup]) {
            if (! DB::table('permissions')->where('kode', $kode)->exists()) {
                DB::table('permissions')->insert([
                    'kode' => $kode, 'nama' => $nama, 'grup' => $grup, 'urutan' => ++$urutan,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        $idPerKode = DB::table('permissions')->pluck('id', 'kode');
        foreach (self::UNTUK_ROLE as $role => $daftar) {
            foreach ($daftar as $kode) {
                if (isset($idPerKode[$kode])) {
                    DB::table('role_permissions')->insertOrIgnore([
                        'role' => $role, 'permission_id' => $idPerKode[$kode], 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        // Hanya izin baru yang dihapus; izin lihat operator dibiarkan (bisa sudah diatur superadmin).
        $ids = DB::table('permissions')->whereIn('kode', array_keys(self::IZIN_BARU))->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
