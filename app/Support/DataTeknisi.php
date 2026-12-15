<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Akses hanya-baca ke DB web teknisi (koneksi `teknisi`, env TEKNISI_DB_DATABASE), untuk memastikan data
 * yang akan dihapus permanen di gudang tidak dipakai teknisi. Bila tidak diatur atau gagal, hasilnya
 * berupa alasan penolakan, sehingga hapus permanen ditolak (aman).
 */
class DataTeknisi
{
    /** Tabel teknisi yang tidak dihitung sebagai pemakaian. */
    private const ABAIKAN = ['sessions', 'password_reset_tokens', 'password_resets', 'failed_jobs', 'jobs'];

    /**
     * @param  \Closure(\Illuminate\Database\Connection):string[]  $periksa  mengembalikan alasan pemakaian
     * @return string[]
     */
    public static function periksa(\Closure $periksa): array
    {
        if (! config('database.connections.teknisi.database')) {
            return ['data web teknisi tidak bisa diperiksa (TEKNISI_DB_DATABASE belum diatur)'];
        }
        try {
            return $periksa(DB::connection('teknisi'));
        } catch (\Throwable $e) {
            Log::warning('Cek pemakaian di DB teknisi gagal: ' . $e->getMessage());

            return ['data web teknisi tidak bisa diperiksa (koneksi gagal)'];
        }
    }

    /**
     * Hitung baris teknisi yang menyimpan id ini di kolom-kolom tertentu (dicari otomatis di semua tabel,
     * supaya tabel teknisi baru ikut terperiksa). @return string[] mis. "6 laporan_kerja.user_id"
     */
    public static function pemakaianKolom(int $id, array $kolom, ?string $akhiran = null): array
    {
        return self::periksa(function ($db) use ($id, $kolom, $akhiran) {
            // Kolom bernama persis $kolom, atau kolom angka berakhiran $akhiran (mis. disetujui_oleh, diubah_oleh).
            $lokasi = $db->select(
                'SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = ? AND (COLUMN_NAME IN (' . implode(',', array_fill(0, count($kolom), '?')) . ')'
                . ($akhiran ? " OR (COLUMN_NAME LIKE ? AND DATA_TYPE IN ('bigint','int','mediumint','smallint'))" : '') . ')
                 ORDER BY TABLE_NAME, COLUMN_NAME',
                array_merge([$db->getDatabaseName()], $kolom, $akhiran ? ['%' . $akhiran] : [])
            );
            $alasan = [];
            foreach ($lokasi as $l) {
                if (in_array($l->t, self::ABAIKAN, true)) {
                    continue;
                }
                $n = $db->table($l->t)->where($l->c, $id)->count();
                if ($n > 0) {
                    $alasan[] = "{$n} {$l->t}.{$l->c}";
                }
            }

            return $alasan ? ['dipakai di web teknisi: ' . implode(', ', $alasan)] : [];
        });
    }
}
