<?php

namespace App\Console\Commands;

use App\Support\AsetGudang;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Kunci nilai aset gudang untuk bulan yang baru berakhir (tabel aset_bulanan).
 *
 * Dijadwalkan tiap hari 00:05; hanya mencatat bila periode bulan lalu belum dikunci, jadi
 * bila server mati tepat tanggal 1, bulan itu tetap terkunci pada hari server menyala lagi
 * (kolom dicatat_pada menunjukkan kapan). Periode yang sudah dikunci tidak pernah ditimpa.
 */
class KunciAsetBulanan extends Command
{
    protected $signature = 'aset:kunci
                            {--periode= : Periode YYYY-MM (default bulan lalu)}
                            {--dry-run : Hanya tampilkan nilai, tidak menyimpan}';

    protected $description = 'Kunci nilai aset, barang rusak, dan barang hilang per bulan';

    public function handle(): int
    {
        $periode = $this->option('periode') ?: now()->subMonthNoOverflow()->format('Y-m');

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $this->error('Format periode harus YYYY-MM.');

            return self::FAILURE;
        }

        $awal = Carbon::createFromFormat('Y-m-d', $periode . '-01')->startOfDay();
        if ($awal->greaterThan(now()->startOfMonth())) {
            $this->error('Periode belum dimulai.');

            return self::FAILURE;
        }
        if ($awal->equalTo(now()->startOfMonth())) {
            $this->warn('Periode masih berjalan: angka yang dikunci adalah nilai saat ini, bukan akhir bulan.');
        }

        if ($this->option('dry-run')) {
            $data = AsetGudang::hitung($awal);
            $this->table(['Kolom', 'Nilai'], collect($data)->map(fn ($v, $k) => [$k, $v])->values()->all());
            $this->info('Dry run: tidak disimpan.');

            return self::SUCCESS;
        }

        [$aset, $baru] = AsetGudang::kunci($awal);
        $nilai = number_format((float) $aset->total_aset, 0, ',', '.');

        $this->info($baru
            ? "Periode {$periode} dikunci: aset Rp {$nilai}."
            : "Periode {$periode} sudah dikunci {$aset->dicatat_pada} (aset Rp {$nilai}); tidak diubah.");

        return self::SUCCESS;
    }
}
