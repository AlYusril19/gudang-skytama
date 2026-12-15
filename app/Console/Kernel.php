<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Bersihkan token API yang lama tidak dipakai (butuh cron `php artisan schedule:run` tiap menit).
        $schedule->command('token:prune-idle')->dailyAt('02:30');

        // Kunci nilai aset bulan lalu. Dicek tiap hari, tapi hanya mencatat sekali per periode
        // (idempoten), jadi tetap terkunci walau server mati tepat tanggal 1.
        $schedule->command('aset:kunci')->dailyAt('00:05')->withoutOverlapping();

        // Katalog: batalkan order "baru" yang tidak dikonfirmasi dalam N hari (config katalog.batal_otomatis_hari).
        $schedule->command('katalog:batal-kedaluwarsa')->hourly()->withoutOverlapping();

        // Detak scheduler: halaman Kesehatan Server / server:cek memakai ini untuk tahu cron berjalan.
        $schedule->call(fn () => \Illuminate\Support\Facades\Cache::forever(\App\Support\KesehatanServer::KUNCI_DETAK, now()->toIso8601String()))
            ->everyMinute()
            ->name('kesehatan-detak-scheduler');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
