<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin bawaan katalog B2B (v1.9): diberikan ke role admin (superadmin selalu lolos).
 * Role lain diatur superadmin di menu Hak Akses. Urutan/nama dirapikan PermissionSeeder.
 */
return new class extends Migration
{
    private const IZIN = [
        'order.lihat' => 'Lihat order dari katalog online',
        'order.kelola' => 'Proses order katalog: konfirmasi jadi penjualan, kirim, selesai, batal, ongkir, lunas',
        'katalog.atur' => 'Atur katalog: zona ongkir, kirim mandiri, rekening, WA, diskon mitra',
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
                    'kode' => $kode, 'nama' => $nama, 'grup' => 'Katalog online', 'urutan' => ++$urutan,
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
