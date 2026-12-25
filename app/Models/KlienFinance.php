<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pemilik token API finance (v1.15). Token disimpan ter-hash di sini, bukan di personal_access_tokens,
 * supaya tidak pernah lolos di API lama (auth:sanctum) dan tidak ikut dibersihkan token:prune-idle.
 */
class KlienFinance extends Model
{
    protected $table = 'klien_finance';

    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected $casts = ['aktif' => 'boolean', 'terakhir_dipakai' => 'datetime', 'dicabut_pada' => 'datetime'];

    /** @return array{0: self, 1: string} klien dan token polos (hanya tersedia saat dibuat) */
    public static function buat(string $nama, ?string $ip, int $userId): array
    {
        $token = 'gfin_' . Str::random(48);

        return [self::create(['nama' => $nama, 'ip_diizinkan' => $ip, 'token_hash' => hash('sha256', $token), 'dibuat_oleh' => $userId, 'aktif' => true]), $token];
    }

    public static function dariToken(string $token): ?self
    {
        return $token === '' ? null : self::where('token_hash', hash('sha256', $token))->where('aktif', true)->first();
    }

    public function ipBoleh(?string $ip): bool
    {
        $daftar = preg_split('/[\s,]+/', (string) $this->ip_diizinkan, -1, PREG_SPLIT_NO_EMPTY);

        return $daftar === [] || in_array((string) $ip, $daftar, true);
    }
}
