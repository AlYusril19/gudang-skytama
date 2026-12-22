<?php

namespace App\Support;

use App\Exceptions\StokTidakCukup;
use App\Models\Barang;
use App\Models\Pembelian;
use App\Models\Penjualan;

/**
 * Pencatatan penjualan/pembelian dari panel (v1.13: dipindah dari PenjualanController@store dan
 * PembelianController::simpanDetailPembelian tanpa mengubah perilaku), supaya persetujuan pengajuan
 * operator memakai kode yang sama persis dengan input admin. Semua method harus dipanggil di dalam transaksi.
 */
class TransaksiGudang
{
    /**
     * Catat penjualan ke customer dan kurangi stok.
     *
     * @param  array  $barangIds  sejajar dengan $jumlah dan $kondisi
     *
     * @throws StokTidakCukup bila stok salah satu barang kurang (pesan sama dengan versi lama)
     */
    public static function catatPenjualan(int $userId, $customerId, string $tanggal, array $barangIds, array $jumlah, array $kondisi = []): Penjualan
    {
        $penjualan = Penjualan::create([
            'user_id' => $userId,
            'customer_id' => $customerId,
            'tanggal_penjualan' => $tanggal,
        ]);
        $totalHarga = 0;

        foreach ($barangIds as $index => $barangId) {
            $barang = Barang::lockForUpdate()->findOrFail($barangId);
            $jenisKondisi = KondisiStok::normalisasi($kondisi[$index] ?? null);
            $kolom = KondisiStok::kolom($jenisKondisi);
            $hargaJual = KondisiStok::hargaJual($barang, $jenisKondisi);
            if ($barang->{$kolom} < $jumlah[$index]) {
                $jenisStok = $jenisKondisi === KondisiStok::NORMAL ? 'Stok' : 'Stok ' . $jenisKondisi;
                throw new StokTidakCukup("{$jenisStok} barang {$barang->nama_barang} tidak mencukupi. Stok tersedia: {$barang->{$kolom}}, jumlah yang diminta: {$jumlah[$index]}");
            }

            $penjualan->PenjualanBarang()->create([
                'penjualan_id' => $penjualan->id,
                'barang_id' => $barangId,
                'jumlah' => $jumlah[$index],
                'kondisi' => $jenisKondisi,
                'harga_jual' => $hargaJual,
            ]);

            $barang->{$kolom} -= $jumlah[$index];
            $barang->terjual += $jumlah[$index];
            $barang->populer += 1;
            $barang->save();
            $totalHarga += $hargaJual * $jumlah[$index];
        }
        $penjualan->total_harga = $totalHarga;
        $penjualan->save();

        return $penjualan;
    }

    /** Catat pembelian dari supplier dan tambah stok. */
    public static function catatPembelian(int $userId, $supplierId, string $tanggal, array $barangIds, array $jumlah, array $hargaBeli): Pembelian
    {
        $pembelian = Pembelian::create([
            'user_id' => $userId,
            'supplier_id' => $supplierId,
            'tanggal_pembelian' => $tanggal,
        ]);
        self::simpanDetailPembelian($pembelian, $barangIds, $jumlah, $hargaBeli);

        return $pembelian;
    }

    /** Simpan detail pembelian, tambah stok, perbarui harga (dipakai store, update, dan persetujuan). */
    public static function simpanDetailPembelian(Pembelian $pembelian, array $barangIds, array $jumlahList, array $hargaBeliList): void
    {
        $totalHarga = 0;

        foreach ($barangIds as $index => $barangId) {
            $barang = Barang::lockForUpdate()->findOrFail($barangId);
            $hargaBeliBaru = $hargaBeliList[$index];
            $jumlah = $jumlahList[$index];

            // Pertahankan persentase margin lama terhadap harga beli baru
            $persenHargaJualLama = (($barang->harga_jual - $barang->harga_beli) / $barang->harga_beli) + 1;

            $pembelian->pembelianBarang()->create([
                'barang_id' => $barangId,
                'jumlah' => $jumlah,
                'harga_beli' => $hargaBeliBaru,
            ]);

            $barang->harga_jual = $hargaBeliBaru * $persenHargaJualLama;
            $barang->harga_beli = $hargaBeliBaru;
            $barang->stok += $jumlah;
            $barang->save();

            $totalHarga += $hargaBeliBaru * $jumlah;
        }

        $pembelian->total_harga = $totalHarga;
        $pembelian->save();
    }
}

