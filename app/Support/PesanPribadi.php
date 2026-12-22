<?php

namespace App\Support;

use App\Models\Pesan;
use App\Models\PesanPercakapan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pesan pribadi 1-lawan-1 antar user panel gudang (v1.10), pola sama dengan web billing/teknisi.
 * Tanpa izin khusus: semua akun yang bisa login web gudang (HakAksesGudang::bolehMasukWeb), supaya
 * role yang kini tidak bisa masuk web (mitra/magang tanpa izin) tetap tidak bisa masuk.
 * Isi terenkripsi di DB (Pesan::$casts), tidak ada salinan polos di notifikasi/Telegram/log.
 */
class PesanPribadi
{
    /** Lawan bicara yang bisa dipilih: akun aktif yang bisa login web, selain diri sendiri. */
    public static function kontak(User $saya): Collection
    {
        return User::query()->whereKeyNot($saya->id)->orderBy('name')
            ->get(['id', 'name', 'role', 'status', 'photo'])
            ->filter(fn (User $u) => HakAksesGudang::bolehMasukWeb($u))
            ->values();
    }

    public static function bolehDihubungi(User $saya, User $lawan): bool
    {
        return $saya->id !== $lawan->id && HakAksesGudang::bolehMasukWeb($lawan);
    }

    /** Percakapan pasangan (urut id), dibuat bila belum ada. */
    public static function percakapan(int $a, int $b): PesanPercakapan
    {
        [$satu, $dua] = $a < $b ? [$a, $b] : [$b, $a];

        return PesanPercakapan::firstOrCreate(['user_satu_id' => $satu, 'user_dua_id' => $dua]);
    }

    /** @var array<int, int> memo badge per request (sidebar & navbar memakai angka yang sama) */
    private static array $memoBelum = [];

    /** Badge belum dibaca untuk layout; 0 bila tabel belum dimigrasi (halaman tetap terbuka). */
    public static function badge(int $userId): int
    {
        if (! array_key_exists($userId, self::$memoBelum)) {
            try {
                self::$memoBelum[$userId] = self::totalBelumDibaca($userId);
            } catch (\Throwable $e) {
                self::$memoBelum[$userId] = 0;
            }
        }

        return self::$memoBelum[$userId];
    }

    /** Jumlah pesan masuk yang belum dibaca (badge navbar & sidebar). */
    public static function totalBelumDibaca(int $userId): int
    {
        return Pesan::query()
            ->whereIn('percakapan_id', PesanPercakapan::milik($userId)->select('id'))
            ->where('pengirim_id', '!=', $userId)
            ->whereNull('dibaca_at')
            ->count();
    }

    /**
     * Daftar percakapan milik user, terbaru dulu: lawan, cuplikan pesan terakhir, jumlah belum dibaca.
     *
     * @return Collection<int, array{percakapan: PesanPercakapan, lawan: ?User, terakhir: ?Pesan, belum: int}>
     */
    public static function daftar(int $userId, int $batas = 100): Collection
    {
        $list = PesanPercakapan::milik($userId)
            ->whereNotNull('terakhir_at')
            ->with(['userSatu:id,name,role,photo,status', 'userDua:id,name,role,photo,status'])
            ->orderByDesc('terakhir_at')->limit($batas)->get();

        if ($list->isEmpty()) {
            return collect();
        }

        $ids = $list->pluck('id');
        $belum = Pesan::whereIn('percakapan_id', $ids)->where('pengirim_id', '!=', $userId)->whereNull('dibaca_at')
            ->groupBy('percakapan_id')->select('percakapan_id', DB::raw('COUNT(*) as n'))->pluck('n', 'percakapan_id');
        $terakhirId = Pesan::whereIn('percakapan_id', $ids)->groupBy('percakapan_id')
            ->select(DB::raw('MAX(id) as id'))->pluck('id');
        $terakhir = Pesan::whereIn('id', $terakhirId)->get()->keyBy('percakapan_id');

        return $list->map(fn (PesanPercakapan $p) => [
            'percakapan' => $p,
            'lawan' => $p->user_satu_id === $userId ? $p->userDua : $p->userSatu,
            'terakhir' => $terakhir[$p->id] ?? null,
            'belum' => (int) ($belum[$p->id] ?? 0),
        ]);
    }

    public static function kirim(User $pengirim, PesanPercakapan $p, string $isi): Pesan
    {
        return DB::transaction(function () use ($pengirim, $p, $isi) {
            $pesan = Pesan::create([
                'percakapan_id' => $p->id,
                'pengirim_id' => $pengirim->id,
                'isi' => trim($isi),
            ]);
            $p->forceFill(['terakhir_at' => $pesan->created_at])->save();

            return $pesan;
        });
    }

    /** Tandai pesan masuk (dari lawan) sampai id tertentu sebagai dibaca. */
    public static function tandaiDibaca(PesanPercakapan $p, int $userId, ?int $sampaiId = null): void
    {
        Pesan::where('percakapan_id', $p->id)->where('pengirim_id', '!=', $userId)->whereNull('dibaca_at')
            ->when($sampaiId, fn ($q) => $q->where('id', '<=', $sampaiId))
            ->update(['dibaca_at' => now()]);
    }

    /** Bentuk ringkas untuk JSON polling (isi sudah didekripsi; hanya dikirim ke peserta). */
    public static function format(Pesan $m, int $userId): array
    {
        return [
            'id' => $m->id,
            'saya' => $m->pengirim_id === $userId,
            'isi' => $m->isi,
            'waktu' => $m->created_at->format('d/m H:i'),
            'dibaca' => $m->dibaca_at !== null,
        ];
    }

    /** Pola tautan panel relatif yang dijadikan link (dari "Lanjut privat" di diskusi, v1.14). */
    public const POLA_TAUTAN = '~(^|\s)(/(?:admin|komentar)/[A-Za-z0-9/_\-]+(?:#[A-Za-z0-9_\-]+)?)~';

    /** Isi aman untuk HTML: di-escape dulu, lalu hanya tautan panel relatif yang jadi <a>. */
    public static function isiHtml(string $isi): string
    {
        return preg_replace(self::POLA_TAUTAN, '$1<a href="$2">$2</a>', e($isi));
    }

    public static function cuplikan(?Pesan $m, int $userId): string
    {
        if (! $m) {
            return '';
        }

        return ($m->pengirim_id === $userId ? 'Anda: ' : '') . Str::limit(preg_replace('/\s+/', ' ', $m->isi), 60);
    }
}
