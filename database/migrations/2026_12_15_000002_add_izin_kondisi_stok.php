<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin bawaan fitur kondisi stok & barang hilang (v1.8): diberikan ke role admin (superadmin selalu lolos).
 * Baris permissions dibuat di sini bila belum ada; urutan/nama dirapikan PermissionSeeder (sinkronKatalog).
 */
return new class extends Migration
{
    private const IZIN = [
        'stok_kondisi.lihat' => 'Lihat stok rusak & second beserta riwayat mutasinya',
        'stok_kondisi.kelola' => 'Tambah second, perbaiki/afkir/tandai rusak, atur harga second, hapus mutasi',
        'barang_hilang.lihat' => 'Lihat daftar barang hilang',
        'barang_hilang.kelola' => 'Catat & hapus barang hilang (stok berkurang/kembali)',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('permissions') || ! Schema::hasTable('role_permissions')) {
            return;
        }
        $now = now();
        $urutan = (int) DB::table('permissions')->max('urutan');
        foreach (self::IZIN as $kode => $nama) {
            $id = DB::table('permissions')->where('kode', $kode)->value('id');
            if (! $id) {
                $id = DB::table('permissions')->insertGetId([
                    'kode' => $kode, 'nama' => $nama, 'grup' => 'Kondisi stok', 'urutan' => ++$urutan,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            DB::table('role_permissions')->insertOrIgnore([
                'role' => 'admin', 'permission_id' => $id, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        $ids = DB::table('permissions')->whereIn('kode', array_keys(self::IZIN))->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
