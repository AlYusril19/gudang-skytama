<?php

namespace App\Support;

use App\Models\AsetBulanan;
use App\Models\Barang;
use App\Models\MutasiStok;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Nilai aset & kerugian gudang (v1.8.1), dipakai dashboard dan command `aset:kunci`.
 * - Aset   = stok normal (kolom `stok`) × harga_beli, barang aktif. Rusak, second, dan hilang tidak dihitung.
 * - Rusak  = stok_rusak × harga_beli saat ini (kerugian yang masih tersimpan di gudang).
 * - Hilang = jumlah × harga_beli mutasi jenis 'hilang' pada periode (harga saat dicatat).
 */
class AsetGudang
{
    /** Hitung nilai saat ini; hilang dihitung untuk bulan $awalBulan. */
    public static function hitung(Carbon $awalBulan): array
    {
        $barang = Barang::where('status', 'aktif')->selectRaw(
            'COUNT(*) AS jumlah_barang,
             COALESCE(SUM(harga_beli * stok), 0) AS total_aset, COALESCE(SUM(stok), 0) AS jumlah_stok,
             COALESCE(SUM(harga_beli * stok_second), 0) AS total_second, COALESCE(SUM(stok_second), 0) AS jumlah_second'
        )->first();

        // Rusak dihitung untuk semua barang: barang nonaktif yang masih punya stok rusak tetap kerugian.
        $rusak = Barang::where('stok_rusak', '>', 0)
            ->selectRaw('COALESCE(SUM(harga_beli * stok_rusak), 0) AS total, COALESCE(SUM(stok_rusak), 0) AS jumlah')
            ->first();

        $hilang = MutasiStok::where('jenis', 'hilang')
            ->whereBetween('tanggal', [$awalBulan->copy()->startOfMonth()->toDateString(), $awalBulan->copy()->endOfMonth()->toDateString()])
            ->selectRaw('COALESCE(SUM(jumlah * harga_beli), 0) AS total, COALESCE(SUM(jumlah), 0) AS jumlah')
            ->first();

        return [
            'periode' => $awalBulan->format('Y-m'),
            'total_aset' => (float) $barang->total_aset,
            'jumlah_stok' => (int) $barang->jumlah_stok,
            'jumlah_barang' => (int) $barang->jumlah_barang,
            'total_second' => (float) $barang->total_second,
            'jumlah_second' => (int) $barang->jumlah_second,
            'total_rusak' => (float) $rusak->total,
            'jumlah_rusak' => (int) $rusak->jumlah,
            'total_hilang' => (float) $hilang->total,
            'jumlah_hilang' => (int) $hilang->jumlah,
        ];
    }

    /**
     * Kunci periode bila belum ada. Mengembalikan [AsetBulanan, bool baru].
     * Baris yang sudah ada tidak ditimpa supaya angka acuan bulan lalu tidak berubah.
     */
    public static function kunci(Carbon $awalBulan): array
    {
        return DB::transaction(function () use ($awalBulan) {
            $periode = $awalBulan->format('Y-m');
            $ada = AsetBulanan::where('periode', $periode)->lockForUpdate()->first();
            if ($ada) {
                return [$ada, false];
            }

            $data = self::hitung($awalBulan);
            $data['dicatat_pada'] = now();

            return [AsetBulanan::create($data), true];
        });
    }
}
