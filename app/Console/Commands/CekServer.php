<?php

namespace App\Console\Commands;

use App\Support\KesehatanServer;
use Illuminate\Console\Command;

/**
 * Periksa kebutuhan server web gudang (PHP, ekstensi, paket, folder, database, scheduler, integrasi).
 * Hanya membaca. Kode keluar 1 bila ada yang gagal, jadi bisa dipakai di skrip deploy.
 */
class CekServer extends Command
{
    protected $signature = 'server:cek
                            {--online : Uji juga koneksi keluar ke api.telegram.org}';

    protected $description = 'Periksa kesehatan server & kebutuhan web gudang';

    public function handle(): int
    {
        $hasil = KesehatanServer::jalankan((bool) $this->option('online'));
        $ikon = [KesehatanServer::OK => 'OK', KesehatanServer::PERINGATAN => 'CEK', KesehatanServer::GAGAL => 'GAGAL', KesehatanServer::INFO => 'info'];

        $this->table(['Grup', 'Pemeriksaan', 'Status', 'Hasil'], array_map(
            fn ($h) => [$h['grup'], $h['nama'], $ikon[$h['status']], $h['pesan']], $hasil
        ));

        $perlu = array_filter($hasil, fn ($h) => in_array($h['status'], [KesehatanServer::GAGAL, KesehatanServer::PERINGATAN], true) && $h['saran']);
        if ($perlu) {
            $this->newLine();
            $this->line('<comment>Yang perlu dilakukan:</comment>');
            foreach ($perlu as $h) {
                $this->line("- [{$ikon[$h['status']]}] {$h['nama']}: {$h['saran']}");
            }
        }

        $n = KesehatanServer::ringkas($hasil);
        $this->newLine();
        $this->line("Ringkasan: {$n['ok']} OK, {$n['peringatan']} perlu dicek, {$n['gagal']} gagal.");

        return $n['gagal'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
