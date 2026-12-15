<?php

namespace Database\Seeders;

use App\Support\HakAksesGudang;
use Illuminate\Database\Seeder;

/**
 * Sinkron katalog izin web gudang (aman dijalankan berulang).
 * - Kode izin baru di HakAksesGudang::IZIN ditambahkan dan diberikan ke role sesuai BAWAAN.
 * - Izin yang sudah diatur superadmin dari panel TIDAK diubah.
 *
 *   php artisan db:seed --class=PermissionSeeder
 */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $baru = HakAksesGudang::sinkronKatalog();
        $this->command?->info("Katalog izin tersinkron ({$baru} izin baru).");
    }
}
