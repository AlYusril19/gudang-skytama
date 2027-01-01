<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reset password manual (v1.16.5) oleh superadmin atau perintah `user:reset-password`.
 * User mendapat password sementara acak yang hanya ditampilkan sekali, semua login lamanya berakhir,
 * dan panel gudang memintanya membuat password sendiri (middleware akun.web).
 */
class ResetPassword
{
    private const TABEL = 'reset_password';

    /** Tanpa huruf/angka yang mirip (0/o, 1/l/i), karena password ini sering dibacakan atau diketik ulang. */
    private const HURUF = 'abcdefghjkmnpqrstuvwxyz23456789';

    /** @return string password sementara; tidak disimpan di mana pun selain sebagai hash */
    public static function reset(User $user, ?int $oleh): string
    {
        $sementara = self::acak();

        DB::transaction(function () use ($user, $oleh, $sementara) {
            $user->password = $sementara; // di-hash oleh cast model
            $user->setRememberToken(Str::random(60));
            $user->save(); // menutup reset sebelumnya (lihat User::booted)
            $user->tokens()->delete(); // login di teknisi, billing, finance, dan aplikasi lain
            DB::table(self::TABEL)->insert(['user_id' => $user->id, 'oleh' => $oleh, 'direset_pada' => now()]);
        });

        return $sementara;
    }

    /** Reset terakhir milik user, atau null. Aman bila migrasi belum dijalankan. */
    public static function terakhir(int $userId): ?object
    {
        try {
            return DB::table(self::TABEL)->where('user_id', $userId)->orderByDesc('id')->first(['id', 'diganti_pada']);
        } catch (QueryException) {
            return null;
        }
    }

    /** Dipanggil setiap kali password user berubah, dari web mana pun. */
    public static function sudahDiganti(int $userId): void
    {
        try {
            DB::table(self::TABEL)->where('user_id', $userId)->whereNull('diganti_pada')->update(['diganti_pada' => now()]);
        } catch (QueryException) {
            // tabel belum ada: tidak ada yang perlu ditandai
        }
    }

    /** Id user yang masih memakai password sementara. */
    public static function belumDiganti(): array
    {
        try {
            return DB::table(self::TABEL)->whereNull('diganti_pada')->pluck('user_id')->all();
        } catch (QueryException) {
            return [];
        }
    }

    /** Dicatat saat login, supaya sesi yang dimulai sebelum reset bisa dikenali. */
    public static function catatLogin(string $guard, int $userId): void
    {
        session()->put("reset_terakhir_{$guard}", self::terakhir($userId)?->id ?? 0);
    }

    /** true = sesi ini dimulai sebelum password direset, jadi harus berakhir. */
    public static function sesiUsang(string $guard, ?object $reset): bool
    {
        return $reset && (int) session("reset_terakhir_{$guard}", 0) < $reset->id;
    }

    /** false = email server belum diatur, jadi tautan reset lewat email tidak ditawarkan di halaman login. */
    public static function emailSiap(): bool
    {
        return config('mail.default') !== 'smtp'
            ? ! in_array(config('mail.default'), ['log', 'array', null], true)
            : filled(config('mail.mailers.smtp.username')) && ! str_ends_with((string) config('mail.from.address'), '@example.com');
    }

    /** Bentuk xxxx-xxxx-xxxx: mudah dibacakan, sekitar 59 bit. */
    private static function acak(): string
    {
        $huruf = '';
        for ($i = 0; $i < 12; $i++) {
            $huruf .= self::HURUF[random_int(0, strlen(self::HURUF) - 1)];
        }

        return implode('-', str_split($huruf, 4));
    }
}
