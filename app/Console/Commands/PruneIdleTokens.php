<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Hapus token API yang lama tidak dipakai.
 *
 * Token Sanctum tidak pernah kedaluwarsa dan web teknisi membuat token baru setiap login, sehingga token
 * sesi yang sudah lama berakhir tetap berlaku selamanya. Token yang masih dipakai (last_used_at baru)
 * tidak tersentuh, jadi sesi teknisi/billing yang aktif tidak ikut keluar.
 */
class PruneIdleTokens extends Command
{
    protected $signature = 'token:prune-idle
                            {--days= : Batas hari tidak dipakai (default config sanctum.prune_idle_days)}
                            {--dry-run : Hanya hitung, tidak menghapus}';

    protected $description = 'Hapus token API yang tidak dipakai lebih dari N hari';

    public function handle(): int
    {
        $hari = (int) ($this->option('days') ?: config('sanctum.prune_idle_days', 60));

        if ($hari < 1) {
            $this->error('Jumlah hari minimal 1.');

            return self::FAILURE;
        }

        $batas = now()->subDays($hari);

        $query = PersonalAccessToken::query()->where(function ($q) use ($batas) {
            $q->where('last_used_at', '<', $batas)
                ->orWhere(fn ($q) => $q->whereNull('last_used_at')->where('created_at', '<', $batas));
        });

        $jumlah = $query->count();

        if ($this->option('dry-run')) {
            $this->info("{$jumlah} token tidak dipakai lebih dari {$hari} hari (dry run, tidak dihapus).");

            return self::SUCCESS;
        }

        $query->delete();
        $this->info("{$jumlah} token tidak dipakai lebih dari {$hari} hari dihapus.");

        return self::SUCCESS;
    }
}
