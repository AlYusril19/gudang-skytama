<?php

namespace App\Console\Commands;

use App\Support\ApiFinance;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Periksa data API finance sebelum / saat dipakai web finance (nama & cara pakai sama dengan teknisi). Hanya membaca. */
class CekFinance extends Command
{
    protected $signature = 'finance:cek {--dari= : Tanggal mulai (YYYY-MM-DD), bawaan awal bulan ini} {--sampai= : Tanggal akhir, bawaan hari ini}';

    protected $description = 'Periksa uang masuk & uang keluar yang akan ditarik web finance (hanya baca)';

    public function handle(): int
    {
        $rentang = ['dari' => $this->option('dari') ?: now()->startOfMonth()->toDateString(), 'sampai' => $this->option('sampai') ?: now()->toDateString()];
        if (validator($rentang, ['dari' => 'date_format:Y-m-d', 'sampai' => 'date_format:Y-m-d|after_or_equal:dari'])->fails()) {
            $this->error('Tanggal harus berformat YYYY-MM-DD dan --sampai tidak boleh sebelum --dari.');

            return self::INVALID;
        }

        $this->line("Periode {$rentang['dari']} s.d. {$rentang['sampai']}");
        $ringkasan = ApiFinance::ringkasan(Request::create('/', 'GET', $rentang));
        $galat = 0;
        foreach (['masuk', 'keluar'] as $arah) {
            $r = $ringkasan["uang_{$arah}"];
            $this->line("Uang {$arah}: " . formatRupiah($r['total']) . " ({$r['jumlah']}), dibatalkan " . formatRupiah($r['dibatalkan']['total']) . " ({$r['dibatalkan']['jumlah']})");

            $baris = $this->semua($arah, $rentang);
            $sah = $baris->where('status', 'dikonfirmasi');
            $batal = $baris->where('status', 'dibatalkan');
            $daftar = [$sah->count(), $sah->sum('jumlah'), $batal->count(), $batal->sum('jumlah')];
            if ($daftar !== [$r['jumlah'], $r['total'], $r['dibatalkan']['jumlah'], $r['dibatalkan']['total']]) {
                $this->error("Ringkasan uang {$arah} berbeda dengan daftar /uang-{$arah}: daftar berisi " . formatRupiah($daftar[1]) . " ({$daftar[0]}), dibatalkan " . formatRupiah($daftar[3]) . " ({$daftar[2]}).");
                $galat++;
            }
            $this->ingatkanGanda($sah, $arah);
        }

        $galat ? $this->error("Selesai dengan {$galat} galat.") : $this->info('Selesai, tidak ada galat.');

        return $galat ? self::FAILURE : self::SUCCESS;
    }

    /** Ditarik per halaman seperti web finance, supaya kursornya ikut teruji. */
    private function semua(string $arah, array $rentang): Collection
    {
        $hasil = collect();
        $kursor = null;
        do {
            $halaman = ApiFinance::halamanUang($arah, Request::create('/', 'GET', array_filter($rentang + ['per_halaman' => ApiFinance::PER_HALAMAN_MAKS, 'kursor' => $kursor])));
            $hasil = $hasil->concat($halaman['data']);
            $kursor = $halaman['kursor_berikut'];
        } while ($kursor !== null);

        return $hasil;
    }

    private function ingatkanGanda(Collection $sah, string $arah): void
    {
        $sah->groupBy(fn ($b) => json_encode([$b['transaksi']['jenis'], $b['transaksi']['id'], $b['transaksi']['katalog_order_id'], $b['jenis'],
            substr($b['waktu_bayar'], 0, 10), $b['metode'], ($b['rekening_tujuan'] ?? $b['rekening_sumber'])['id'], $b['jumlah']]))
            ->filter(fn ($g) => $g->count() > 1)
            ->each(fn ($g) => $this->warn("Mirip ganda, uang {$arah} id " . $g->pluck('id')->implode(', ') . ': ' . ($g[0]['transaksi']['label'] ?? '-') . ', ' . formatRupiah($g[0]['jumlah']) . '. Periksa, batalkan bila salah catat.'));
    }
}
