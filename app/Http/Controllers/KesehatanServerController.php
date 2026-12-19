<?php

namespace App\Http\Controllers;

use App\Support\KesehatanServer;
use Illuminate\Http\Request;

/**
 * Halaman Kesehatan Server (izin server.kesehatan). Hanya membaca; dijalankan di PHP web server,
 * jadi hasil ekstensi & php.ini di sini yang berlaku untuk pengunjung (bisa beda dengan CLI).
 */
class KesehatanServerController extends Controller
{
    public function index(Request $request)
    {
        $online = $request->boolean('online');
        $hasil = KesehatanServer::jalankan($online);

        return view('admin.kesehatan-server', [
            'grup' => collect($hasil)->groupBy('grup'),
            'ringkas' => KesehatanServer::ringkas($hasil),
            'online' => $online,
            'https' => $request->isSecure(),
            'panduan' => self::panduanAman(),
            'scheduler' => KesehatanServer::statusScheduler(),
        ]);
    }

    /** Skrip pemasang scheduler (.sh) untuk server ini; dijalankan admin sendiri dengan sudo. */
    public function skripScheduler()
    {
        return response(\App\Support\PanduanCron::skrip(), 200, [
            'Content-Type' => 'text/x-shellscript; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="pasang-scheduler.sh"',
        ]);
    }

    /**
     * Popup hanya pelengkap: bila gagal disusun (fungsi PHP dimatikan, izin folder, dll.) halaman pemeriksaan
     * tetap tampil tanpa tombol Panduan server; penyebabnya dicatat di laravel.log.
     */
    private static function panduanAman(): ?array
    {
        try {
            return self::panduan();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Isi popup Panduan server; bagian khusus gudang ada di sini. */
    private static function panduan(): array
    {
        return \App\Support\PanduanServer::untukServer([
            'tugas' => [
                'Kunci nilai aset gudang tiap bulan (aset:kunci, 00:05) — acuan Total Asset di dashboard.',
                'Bersihkan token API yang lama tidak dipakai (token:prune-idle, 02:30).',
                'Penanda scheduler hidup tiap menit (dibaca halaman ini).',
            ],
            'antrean' => 'Web gudang memakai antrean sync (tanpa worker), jadi cukup cron scheduler; tidak perlu supervisor.',
            'perintah' => [
                ['judul' => 'Cek kesehatan dari terminal', 'ket' => 'Hasil sama dengan halaman ini, tapi memakai PHP CLI. Exit 1 bila ada yang gagal.',
                    'kode' => 'cd ' . base_path() . ' && sudo -u ' . (\App\Support\PanduanCron::untukServer()['user'] ?: 'www-data') . ' php artisan server:cek --online'],
            ],
        ]);
    }
}
