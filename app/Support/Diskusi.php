<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\Komentar;
use App\Models\Pembelian;
use App\Models\PengajuanTransaksi;
use App\Models\Penjualan;
use App\Models\User;
use App\Notifications\KomentarBaru;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Diskusi terbuka (komentar + @mention) pada data kerja, v1.10. Pola sama dengan web billing
 * (CommentService/CommentSubjects): siapa pun yang boleh MELIHAT datanya boleh membaca & menulis
 * diskusinya. Tidak ada izin komentar tersendiri; komentar tidak pernah memberi akses lebih dari itu.
 *
 * Tambah jenis data baru: satu baris di JENIS + relasi komentar() di model + kartu diskusi di view-nya.
 * 'kolom' null → label dari $model->labelDiskusi(). 'akses' (opsional) = [kelas, method] yang menyaring
 * per baris data (mis. pengajuan hanya untuk pengajunya dan penyetuju), di atas syarat 'izin'.
 */
class Diskusi
{
    /** jenis (di URL & kolom komentar_type) => model, izin melihat (salah satu cukup), label, rute detail. */
    public const JENIS = [
        'barang' => [
            'model' => Barang::class,
            'izin' => ['barang.lihat'],
            'label' => 'Barang',
            'kolom' => 'nama_barang',
            'rute' => 'barang.show',
        ],
        // v1.14
        'penjualan' => [
            'model' => Penjualan::class,
            'izin' => ['penjualan.lihat'],
            'label' => 'Penjualan',
            'kolom' => null,
            'rute' => 'penjualan.show',
        ],
        'pembelian' => [
            'model' => Pembelian::class,
            'izin' => ['pembelian.lihat'],
            'label' => 'Pembelian',
            'kolom' => null,
            'rute' => 'pembelian.show',
        ],
        'pengajuan' => [
            'model' => PengajuanTransaksi::class,
            'izin' => ['penjualan.ajukan', 'pembelian.ajukan', 'transaksi.setujui'],
            'label' => 'Pengajuan',
            'kolom' => null,
            'rute' => 'pengajuan.show',
            'akses' => [Pengajuan::class, 'bolehLihat'],
        ],
    ];

    /** Role yang ditawarkan sebagai "admin" di tombol tag cepat. */
    private const ROLE_ADMIN = ['admin', HakAksesGudang::SUPERADMIN];

    /** @var array<string, Collection> memo id pelihat per jenis selama satu request */
    private static array $pelihat = [];

    /** Kosongkan memo (dipakai test; di web memo hanya hidup satu request). */
    public static function lupakanMemo(): void
    {
        self::$pelihat = [];
    }

    public static function petaMorph(): array
    {
        return array_map(fn ($d) => $d['model'], self::JENIS);
    }

    public static function jenisDari(Model $subjek): string
    {
        foreach (self::JENIS as $jenis => $d) {
            if ($subjek instanceof $d['model']) {
                return $jenis;
            }
        }

        throw new \InvalidArgumentException('Data ini tidak bisa didiskusikan: ' . $subjek::class);
    }

    /** Cari data dari URL; 404 bila jenis/id tidak dikenal. */
    public static function cari(string $jenis, int $id): Model
    {
        $d = self::JENIS[$jenis] ?? abort(404);

        return $d['model']::query()->findOrFail($id);
    }

    public static function label(Model $subjek): string
    {
        $d = self::JENIS[self::jenisDari($subjek)];
        if ($d['kolom'] === null && method_exists($subjek, 'labelDiskusi')) {
            return $subjek->labelDiskusi();
        }

        return $d['label'] . ' ' . ($d['kolom'] ? ($subjek->{$d['kolom']} ?? '') : '#' . $subjek->getKey());
    }

    public static function urlData(Model $subjek, bool $absolut = true): string
    {
        return route(self::JENIS[self::jenisDari($subjek)]['rute'], $subjek->getKey(), $absolut);
    }

    /** $absolut=false → path saja (disimpan di notifikasi, aman bila web dibuka lewat host lain). */
    public static function urlDiskusi(Model $subjek, ?int $komentarId = null, bool $absolut = true): string
    {
        return route('komentar.show', [self::jenisDari($subjek), $subjek->getKey()], $absolut)
            . ($komentarId ? '#komentar-' . $komentarId : '');
    }

    public static function bolehLihat(?User $user, Model $subjek): bool
    {
        $d = self::JENIS[self::jenisDari($subjek)];

        return $user && HakAksesGudang::bolehMasukWeb($user)
            && HakAksesGudang::boleh($user, ...$d['izin'])
            && (! isset($d['akses']) || call_user_func($d['akses'], $user, $subjek));
    }

    /** Id user (akun aktif yang bisa login web) yang boleh melihat data jenis ini. */
    public static function idPelihat(Model $subjek): Collection
    {
        $jenis = self::jenisDari($subjek);
        $d = self::JENIS[$jenis];

        $ids = self::$pelihat[$jenis] ??= User::query()
            ->get(['id', 'role', 'status'])
            ->filter(fn (User $u) => HakAksesGudang::bolehMasukWeb($u) && HakAksesGudang::boleh($u, ...$d['izin']))
            ->pluck('id')->values();

        // Akses per baris tidak di-memo: hasilnya beda untuk tiap data.
        if (isset($d['akses'])) {
            $ids = User::query()->whereIn('id', $ids->all())->get()
                ->filter(fn (User $u) => call_user_func($d['akses'], $u, $subjek))
                ->pluck('id')->values();
        }

        return $ids;
    }

    /**
     * Tombol "tag cepat" di form komentar: pembuat data dulu, lalu admin lain yang boleh melihatnya.
     *
     * @return Collection<int, array{id:int, name:string, peran:string}>
     */
    public static function tagCepat(Model $subjek, User $penulis, int $batas = 6): Collection
    {
        $pelihat = self::idPelihat($subjek);
        $hasil = collect();

        $pembuatId = $subjek->getAttribute('user_id');
        if ($pembuatId && (int) $pembuatId !== $penulis->id && $pelihat->contains((int) $pembuatId)) {
            $pembuat = User::find($pembuatId, ['id', 'name']);
            if ($pembuat) {
                $hasil->push(['id' => $pembuat->id, 'name' => $pembuat->name, 'peran' => 'pembuat']);
            }
        }

        User::query()->whereIn('id', $pelihat->all())->whereIn('role', self::ROLE_ADMIN)
            ->whereKeyNot($penulis->id)->whereKeyNot($pembuatId ?: 0)
            ->orderBy('name')->limit($batas)->get(['id', 'name', 'role'])
            ->each(fn (User $u) => $hasil->push(['id' => $u->id, 'name' => $u->name, 'peran' => $u->role]));

        return $hasil->take($batas)->values();
    }

    /** Semua komentar (termasuk yang dihapus, tampil sebagai "dihapus") urut waktu. */
    public static function utas(Model $subjek): Collection
    {
        return Komentar::withTrashed()
            ->where('komentar_type', $subjek->getMorphClass())->where('komentar_id', $subjek->getKey())
            ->with(['user:id,name,photo,role', 'mention:id,name'])
            ->orderBy('created_at')->orderBy('id')->get();
    }

    /**
     * Simpan komentar + mention, lalu beri tahu yang di-tag dan peserta diskusi.
     *
     * @param  int[]  $idMention  user yang dipilih dari autocomplete
     */
    public static function kirim(User $penulis, Model $subjek, string $isi, array $idMention = []): Komentar
    {
        if (! self::bolehLihat($penulis, $subjek)) {
            abort(403, 'Anda tidak berhak mengomentari data ini.');
        }

        $isi = trim($isi);
        $disebut = self::cariMention($subjek, $isi, $idMention, $penulis);

        $komentar = DB::transaction(function () use ($penulis, $subjek, $isi, $disebut) {
            $k = Komentar::create([
                'komentar_type' => $subjek->getMorphClass(),
                'komentar_id' => $subjek->getKey(),
                'user_id' => $penulis->id,
                'isi' => $isi,
            ]);
            $k->mention()->attach($disebut->pluck('id')->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])->all());

            return $k;
        });

        self::beriTahu($komentar, $subjek, $penulis, $disebut);

        return $komentar->load('user:id,name,photo,role', 'mention:id,name');
    }

    /**
     * v1.14: lanjut ke pesan pribadi. Isi TIDAK disimpan di diskusi publik; tiap user yang di-tag menerima
     * pesan pribadi (terenkripsi) berisi perihal + tautan relatif ke datanya. Yang di-tag tetap harus boleh
     * melihat datanya, supaya tautannya bisa dibuka.
     *
     * @return Collection<int, \App\Models\PesanPercakapan> percakapan per penerima
     */
    public static function kirimPrivat(User $penulis, Model $subjek, string $isi, array $idMention = []): Collection
    {
        if (! self::bolehLihat($penulis, $subjek)) {
            abort(403, 'Anda tidak berhak membahas data ini.');
        }

        $isi = trim($isi);
        $tujuan = self::cariMention($subjek, $isi, $idMention, $penulis);
        if ($tujuan->isEmpty()) {
            throw ValidationException::withMessages(['isi' => 'Untuk pesan pribadi, tag dulu minimal satu user (@nama) sebagai penerima.']);
        }
        if ($tujuan->count() > 5) {
            throw ValidationException::withMessages(['isi' => 'Pesan pribadi paling banyak ke 5 user sekaligus.']);
        }

        // Tautan relatif: tetap benar bila panel dibuka lewat host lain; dijadikan link di halaman Pesan.
        $kepala = "📌 Perihal: " . self::label($subjek) . "\n🔗 " . self::urlData($subjek, false) . "\n\n";
        $teks = $kepala . Str::limit($isi, \App\Models\Pesan::MAKS_PANJANG - mb_strlen($kepala) - 3);

        return $tujuan->map(function (User $u) use ($penulis, $teks) {
            $p = PesanPribadi::percakapan($penulis->id, $u->id);
            PesanPribadi::kirim($penulis, $p, $teks);

            return $p->setRelation('lawan', $u);
        })->values();
    }

    /** Hanya penulis yang bisa menghapus komentarnya (soft delete; utas tetap utuh). */
    public static function hapus(User $user, Komentar $komentar): void
    {
        if ($komentar->user_id !== $user->id) {
            abort(403, 'Hanya penulis yang bisa menghapus komentar ini.');
        }
        $komentar->delete();
    }

    /** User yang boleh di-tag (boleh melihat datanya), untuk autocomplete. */
    public static function kandidatMention(Model $subjek, User $penulis, string $cari = '', int $batas = 8): Collection
    {
        $cari = trim($cari);

        return User::query()->whereIn('id', self::idPelihat($subjek)->all())
            ->whereKeyNot($penulis->id)
            ->when($cari !== '', fn ($w) => $w->where('name', 'like', '%' . $cari . '%'))
            ->orderBy('name')->limit($batas)->get(['id', 'name', 'role'])
            ->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'role' => $u->role]);
    }

    /**
     * Mention = user dipilih ($idMention) yang namanya masih tertulis "@Nama" di isi.
     * Tanpa JavaScript, "@Nama Lengkap" yang cocok dengan user berhak juga dikenali.
     */
    private static function cariMention(Model $subjek, string $isi, array $idMention, User $penulis): Collection
    {
        $pelihat = self::idPelihat($subjek);
        $diminta = User::query()->whereIn('id', array_map('intval', $idMention))->get(['id', 'name', 'id_telegram']);

        $ditolak = $diminta->reject(fn (User $u) => $pelihat->contains($u->id));
        if ($ditolak->isNotEmpty()) {
            throw ValidationException::withMessages(['isi' => $ditolak->pluck('name')->implode(', ')
                . ' tidak berhak melihat ' . self::label($subjek) . ', jadi tidak bisa di-tag.']);
        }

        $diketik = User::query()->whereIn('id', $pelihat->all())->get(['id', 'name', 'id_telegram'])
            ->filter(fn (User $u) => $u->name !== '' && Str::contains($isi, '@' . $u->name));

        return $diminta->merge($diketik)->unique('id')
            ->filter(fn (User $u) => $u->id !== $penulis->id && Str::contains($isi, '@' . $u->name))
            ->values();
    }

    /** Di-tag → notifikasi "mention" (+ Telegram); peserta diskusi lain → notifikasi "komentar". */
    private static function beriTahu(Komentar $komentar, Model $subjek, User $penulis, Collection $disebut): void
    {
        $label = self::label($subjek);
        $dasar = [
            'isi' => Str::limit($komentar->isi, 200),
            'url' => self::urlDiskusi($subjek, $komentar->id, false),
            'label' => $label,
            'komentar_id' => $komentar->id,
            'aktor_id' => $penulis->id,
            'aktor_nama' => $penulis->name,
        ];

        try {
            if ($disebut->isNotEmpty()) {
                Notification::send($disebut, new KomentarBaru($dasar + [
                    'jenis' => 'mention',
                    'judul' => $penulis->name . ' menyebut Anda di ' . $label,
                ]));
                self::kirimTelegram($disebut, $penulis, $label, $komentar->isi, self::urlDiskusi($subjek, $komentar->id));
            }

            // Peserta = siapa pun yang pernah berkomentar di data ini, selain penulis & yang sudah di-tag,
            // dan masih berhak melihat datanya.
            $peserta = Komentar::where('komentar_type', $subjek->getMorphClass())->where('komentar_id', $subjek->getKey())
                ->distinct()->pluck('user_id')
                ->reject(fn ($id) => $id === $penulis->id || $disebut->contains('id', $id))
                ->intersect(self::idPelihat($subjek))->values();

            if ($peserta->isNotEmpty()) {
                Notification::send(User::whereIn('id', $peserta->all())->get(), new KomentarBaru($dasar + [
                    'jenis' => 'komentar',
                    'judul' => $penulis->name . ' mengomentari ' . $label,
                ]));
            }
        } catch (\Throwable $e) {
            // Komentar sudah tersimpan; kegagalan notifikasi tidak boleh membatalkannya.
            Log::warning('Notifikasi diskusi gagal: ' . $e->getMessage());
        }
    }

    /** Telegram hanya untuk yang di-tag dan punya ID Telegram; dikirim setelah respons supaya halaman tidak lambat. */
    private static function kirimTelegram(Collection $disebut, User $penulis, string $label, string $isi, string $url): void
    {
        $tujuan = $disebut->filter(fn (User $u) => trim((string) $u->id_telegram) !== '')->pluck('id_telegram')->all();
        if (! $tujuan) {
            return;
        }

        $teks = '💬 <b>' . e($penulis->name) . '</b> menyebut Anda di <b>' . e($label) . "</b>\n\n"
            . e(Str::limit($isi, 300)) . "\n\n" . e($url);

        dispatch(function () use ($tujuan, $teks) {
            if (trim((string) settings('token_bot')) === '') {
                return;
            }
            foreach ($tujuan as $chatId) {
                try {
                    sendTelegramMessage($teks, $chatId);
                } catch (\Throwable $e) {
                    Log::warning('Telegram mention gagal: ' . $e->getMessage());
                }
            }
        })->afterResponse();
    }
}
