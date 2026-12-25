<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin pembayaran (v1.15). lihat & catat -> admin; batal & atur kas/rekening hanya superadmin (selalu lolos).
 * Hanya menambah baris; izin yang sudah diatur superadmin tidak dicabut.
 */
return new class extends Migration
{
    private const IZIN_BARU = [
        'pembayaran.lihat' => ['Lihat pembayaran, bukti, dan Tagihan Gudang', 'Pembayaran'],
        'pembayaran.catat' => ['Catat pembayaran & pengembalian uang (butuh juga Lihat pembayaran)', 'Pembayaran'],
        'pembayaran.batal' => ['Batalkan pembayaran yang salah catat (butuh juga Lihat pembayaran)', 'Pembayaran'],
        'kas_rekening.kelola' => ['Atur daftar kas & rekening perusahaan', 'Pembayaran'],
    ];

    private const UNTUK_ROLE = [
        'admin' => ['pembayaran.lihat', 'pembayaran.catat'],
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
        $ids = DB::table('permissions')->whereIn('kode', array_keys(self::IZIN_BARU))->pluck('id');
        DB::table('role_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
