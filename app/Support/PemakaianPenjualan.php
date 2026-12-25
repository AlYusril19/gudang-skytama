<?php

namespace App\Support;

use App\Models\Penjualan;

/**
 * Cek apakah penjualan sudah masuk tagihan web teknisi, sebelum boleh dihapus dari panel (v1.15).
 *
 * Teknisi menyimpan id penjualan gudang di tabel `penjualan` miliknya (kolom teks) dan melepas barisnya saat
 * tagihan dibatalkan, jadi baris yang masih ada = masih ditagih. Semua penjualan diperiksa, bukan hanya milik
 * mitra: tagihan lama bisa memuat customer non-mitra (KNOWN_ISSUES B28).
 */
class PemakaianPenjualan
{
    /** @return string[] alasan penjualan tidak boleh dihapus; kosong = aman dihapus. */
    public static function alasanTidakBisaDihapus(Penjualan $penjualan): array
    {
        $tagihan = null; // null = DB teknisi tidak terbaca
        $gagal = DataTeknisi::periksa(function ($db) use ($penjualan, &$tagihan) {
            $tagihan = $db->table('penjualan')->where('penjualan_id', (string) $penjualan->id)->distinct()->pluck('penagihan_id')->all();

            return [];
        });

        if ($tagihan) {
            return ['sudah masuk tagihan di web teknisi (id ' . implode(', ', $tagihan) . '). Batalkan tagihannya di teknisi dulu'];
        }

        return $tagihan === null && self::bisaDitagihTeknisi($penjualan) ? $gagal : [];
    }

    /** Teknisi hanya menagih penjualan ke customer (get-penjualan-mitra); yang ditagih gudang sendiri tidak ikut. */
    private static function bisaDitagihTeknisi(Penjualan $penjualan): bool
    {
        return $penjualan->customer_id !== null && $penjualan->kegiatan === null
            && ! Pembayaran::untukBanyak(Pembayaran::PENJUALAN, [$penjualan->id]);
    }
}
