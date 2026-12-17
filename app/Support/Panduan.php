<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Halaman Panduan (/panduan). Isi di config/panduan.php; kelas ini hanya menghitung
 * topik mana berlaku untuk role mana, memakai izin yang SEDANG berlaku (HakAksesGudang),
 * supaya panduan ikut berubah saat superadmin mengubah centang Hak Akses Role.
 */
class Panduan
{
    /** Role yang punya akses panel web gudang (aturan sama dengan HakAksesGudang::bolehMasukWeb, tanpa cek status). */
    public static function roleBisaPanel(string $role): bool
    {
        return in_array($role, ['admin', HakAksesGudang::SUPERADMIN, 'operator'], true)
            || ! empty(HakAksesGudang::instance()->izinRole($role));
    }

    public static function berlakuUntukRole(array $topik, string $role): bool
    {
        $hak = HakAksesGudang::instance();

        if (! empty($topik['untuk'])) {
            return in_array($role, $topik['untuk'], true);
        }
        if (! empty($topik['izin_semua'])) {
            foreach ($topik['izin_semua'] as $kode) {
                if (! $hak->roleBoleh($role, $kode)) {
                    return false;
                }
            }

            return true;
        }
        if (! empty($topik['izin'])) {
            foreach ($topik['izin'] as $kode) {
                if ($hak->roleBoleh($role, $kode)) {
                    return true;
                }
            }

            return false;
        }

        return self::roleBisaPanel($role);
    }

    /** Ubah **tebal** jadi <strong>; sisa teks di-escape. */
    public static function teks(string $teks): string
    {
        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e($teks));
    }

    /**
     * Data siap tampil: kategori => [topik...], tiap topik ditambah daftar role, "untuk saya", dan tautan.
     */
    public static function susun($user): array
    {
        $roles = array_keys(config('panduan.role', []));
        $perKategori = array_fill_keys(array_keys(config('panduan.kategori', [])), []);

        foreach (config('panduan.topik', []) as $t) {
            $t['roles'] = array_values(array_filter($roles, fn ($r) => self::berlakuUntukRole($t, $r)));
            $t['saya'] = in_array($user->role, $t['roles'], true);
            $t['tautan'] = null;
            if (! empty($t['rute']) && Route::has($t['rute']) && ($t['saya'] || ! empty($t['rute_publik']))) {
                $t['tautan'] = route($t['rute']);
            }
            $perKategori[$t['kategori']][] = $t;
        }

        return array_filter($perKategori);
    }
}
