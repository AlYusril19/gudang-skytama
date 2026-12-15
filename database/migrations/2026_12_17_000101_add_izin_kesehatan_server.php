<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin halaman Kesehatan Server. Tidak diberikan ke role mana pun: bawaannya hanya superadmin
 * (selalu lolos). Superadmin bisa memberikannya ke role lain dari menu Hak Akses.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions') || DB::table('permissions')->where('kode', 'server.kesehatan')->exists()) {
            return;
        }
        DB::table('permissions')->insert([
            'kode' => 'server.kesehatan',
            'nama' => 'Lihat halaman Kesehatan Server (PHP, paket, folder, database, scheduler)',
            'grup' => 'Akun & sistem',
            'urutan' => (int) DB::table('permissions')->max('urutan') + 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        $id = DB::table('permissions')->where('kode', 'server.kesehatan')->value('id');
        if ($id) {
            DB::table('role_permissions')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
