<?php

namespace App\Console\Commands;

use App\Models\KatalogOrder;
use Illuminate\Console\Command;

/**
 * Batalkan otomatis order katalog berstatus "baru" yang tidak dikonfirmasi admin dalam N hari (B26).
 *
 * Order "baru" menahan stok semu; tanpa batas waktu, order yang ditinggal pembeli menahan stok selamanya.
 * Hanya status "baru" yang disentuh: order yang sudah dikonfirmasi sudah menjadi penjualan, jadi tidak
 * pernah ikut batal. Update memakai syarat status=baru, jadi aman bila admin mengonfirmasi bersamaan.
 */
class BatalOrderKatalogKedaluwarsa extends Command
{
    protected $signature = 'katalog:batal-kedaluwarsa
                            {--hari= : Batas hari order baru tanpa konfirmasi (default config katalog.batal_otomatis_hari)}
                            {--dry-run : Hanya tampilkan, tidak membatalkan}';

    protected $description = 'Batalkan otomatis order katalog "baru" yang belum dikonfirmasi lebih dari N hari';

    public function handle(): int
    {
        $hari = (int) ($this->option('hari') ?? config('katalog.batal_otomatis_hari', 3));

        if ($hari < 1) {
            $this->info('Pembatalan otomatis nonaktif (batas hari < 1).');

            return self::SUCCESS;
        }

        $batas = now()->subDays($hari);
        $order = KatalogOrder::where('status', KatalogOrder::BARU)
            ->where('created_at', '<', $batas)
            ->tanpaUang() // v1.15: order yang sudah dibayar tamu tidak boleh batal sendiri
            ->orderBy('id')
            ->get(['id', 'kode', 'catatan_admin', 'created_at']);

        if ($this->option('dry-run')) {
            foreach ($order as $o) {
                $this->line("{$o->kode} (dibuat {$o->created_at})");
            }
            $this->info("{$order->count()} order baru lebih dari {$hari} hari (dry run, tidak dibatalkan).");

            return self::SUCCESS;
        }

        $jumlah = 0;
        foreach ($order as $o) {
            $catatan = trim(($o->catatan_admin ? $o->catatan_admin . "\n" : '')
                . "Batal otomatis: tidak dikonfirmasi dalam {$hari} hari.");

            // Syarat status=baru di UPDATE: bila admin baru saja mengonfirmasi, baris ini dilewati.
            $jumlah += KatalogOrder::whereKey($o->id)
                ->where('status', KatalogOrder::BARU)
                ->tanpaUang()
                ->update([
                    'status' => KatalogOrder::BATAL,
                    'dibatalkan_pada' => now(),
                    'catatan_admin' => $catatan,
                    'updated_at' => now(),
                ]);
        }

        $this->info("{$jumlah} order baru lebih dari {$hari} hari dibatalkan otomatis.");

        return self::SUCCESS;
    }
}
