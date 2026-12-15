<?php

namespace App\Support;

use App\Models\Customer;

/**
 * Cek apakah customer masih dipakai, sebelum boleh dihapus permanen.
 *
 * Penting: FK penjualan.customer_id ber-ON DELETE CASCADE, jadi menghapus customer yang punya penjualan
 * akan ikut menghapus penjualan itu tanpa mengembalikan stok. Web teknisi juga menyimpan customer_id
 * (laporan kerja, penagihan, pembayaran, biaya, booking). Data teknisi dibaca lewat koneksi `teknisi`
 * (env TEKNISI_DB_DATABASE). Bila koneksi itu tidak diatur atau gagal, hapus permanen ditolak.
 */
class PemakaianCustomer
{
    /** Tabel teknisi yang menyimpan customer_id gudang => label. */
    public const TABEL_TEKNISI = [
        'laporan_kerja' => 'laporan kerja',
        'penagihan' => 'tagihan',
        'pembayaran' => 'pembayaran',
        'biaya' => 'biaya mitra',
        'booking_mitra' => 'booking mitra',
    ];

    /** @return string[] alasan customer tidak boleh dihapus; kosong = aman dihapus. */
    public static function alasanTidakBisaDihapus(Customer $customer): array
    {
        $alasan = [];

        $jumlah = $customer->penjualan()->count();
        if ($jumlah > 0) {
            $alasan[] = "{$jumlah} penjualan di gudang";
        }
        if ($customer->mitra_id) {
            $alasan[] = 'terhubung ke akun mitra' . ($customer->user ? ' ' . $customer->user->name : '');
        }

        return array_merge($alasan, self::pemakaianTeknisi($customer->id));
    }

    /** @return string[] */
    private static function pemakaianTeknisi(int $id): array
    {
        return DataTeknisi::periksa(function ($db) use ($id) {
            $schema = $db->getSchemaBuilder();
            $alasan = [];
            foreach (self::TABEL_TEKNISI as $tabel => $label) {
                if (! $schema->hasTable($tabel) || ! $schema->hasColumn($tabel, 'customer_id')) {
                    continue;
                }
                $n = $db->table($tabel)->where('customer_id', $id)->count();
                if ($n > 0) {
                    $alasan[] = "{$n} {$label} di web teknisi";
                }
            }

            return $alasan;
        });
    }
}
