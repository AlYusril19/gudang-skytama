<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Barang;
use App\Support\KondisiStok;

/**
 * Pencatatan barang dari web teknisi (POST /api/penjualan & /api/pembelian) cukup sekali per laporan_id.
 *
 * Permintaan yang terkirim dua kali (klik ganda, Accept diulang, reject gudang gagal lalu Accept lagi)
 * dulu membuat transaksi kedua sehingga stok terpotong / bertambah dua kali.
 */
trait RecordsOncePerLaporan
{
    /**
     * Kunci baris barang yang akan diubah, urut id, di awal transaksi. Permintaan kedua untuk laporan
     * yang sama menunggu di sini sampai yang pertama selesai, lalu melihat transaksi yang sudah tersimpan.
     */
    protected function kunciBarang(array $barang): void
    {
        $ids = collect($barang)->pluck('id')->map(fn ($id) => (int) $id)->unique()->sort()->values();

        Barang::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get(['id']);
    }

    /**
     * Isi permintaan sama dengan detail yang tersimpan (jumlah per barang + kondisi), urutan diabaikan.
     * Kondisi kosong = normal, jadi kiriman lama tanpa kondisi tetap cocok dengan data lama (v1.8).
     */
    protected function isiSama(array $barangDiminta, iterable $detailTersimpan): bool
    {
        $diminta = [];
        foreach ($barangDiminta as $baris) {
            $kunci = (int) $baris['id'] . '|' . KondisiStok::normalisasi($baris['kondisi'] ?? null);
            $diminta[$kunci] = ($diminta[$kunci] ?? 0) + (int) $baris['jumlah'];
        }

        $tersimpan = [];
        foreach ($detailTersimpan as $detail) {
            $kunci = (int) $detail->barang_id . '|' . KondisiStok::normalisasi($detail->kondisi);
            $tersimpan[$kunci] = ($tersimpan[$kunci] ?? 0) + (int) $detail->jumlah;
        }

        ksort($diminta);
        ksort($tersimpan);

        return $diminta === $tersimpan;
    }
}
