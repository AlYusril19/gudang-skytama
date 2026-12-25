<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cek apakah user masih dipakai, sebelum boleh dihapus permanen.
 *
 * Penting: FK berikut ber-ON DELETE CASCADE ke users: penjualan.user_id, pembelian.user_id, customers.mitra_id
 * (lalu penjualan customer itu), absensi.user_id. Menghapus user yang dipakai = transaksi ikut terhapus tanpa
 * stok kembali. Teknisi juga menyimpan id user gudang di banyak tabel (laporan, gaji, KPI, jadwal, ...).
 * User seperti itu cukup diarsipkan (status arsip: tidak bisa login web/API, data tetap).
 */
class PemakaianUser
{
    /** Kolom di DB teknisi yang berisi id user gudang. */
    public const KOLOM_TEKNISI = ['user_id', 'teknisi_id', 'mitra_id', 'dibuat_oleh', 'pengirim_id'];

    /** @return string[] alasan user tidak boleh dihapus; kosong = aman dihapus. */
    public static function alasanTidakBisaDihapus(User $user): array
    {
        $alasan = [];
        foreach ([
            ['penjualan', 'user_id', 'penjualan/barang keluar'],
            ['pembelian', 'user_id', 'pembelian/barang masuk'],
            ['customers', 'mitra_id', 'customer terhubung'],
            ['absensi', 'user_id', 'absensi'],
            // Tanpa FK: bila dihapus, nama pencatat hilang dari riwayat pembayaran dan API finance.
            ['pembayaran_transaksi', 'dicatat_oleh', 'pembayaran yang dicatat'],
            ['pembayaran_transaksi', 'dibatalkan_oleh', 'pembayaran yang dibatalkan'],
            ['klien_finance', 'dibuat_oleh', 'token finance yang dibuat'],
            ['klien_finance', 'dicabut_oleh', 'token finance yang dicabut'],
        ] as [$tabel, $kolom, $label]) {
            $n = DB::table($tabel)->where($kolom, $user->id)->count();
            if ($n > 0) {
                $alasan[] = "{$n} {$label} di gudang";
            }
        }

        // Akun yang sudah tercatat di tabel users cermin milik teknisi (pernah dipakai di sana) juga dihitung.
        $cermin = DataTeknisi::periksa(fn ($db) => $db->getSchemaBuilder()->hasTable('users')
            && $db->table('users')->where('id', $user->id)->exists() ? ['akun tercatat di web teknisi'] : []);

        return array_values(array_unique(array_merge($alasan, $cermin, DataTeknisi::pemakaianKolom($user->id, self::KOLOM_TEKNISI, '\\_oleh'))));
    }
}
