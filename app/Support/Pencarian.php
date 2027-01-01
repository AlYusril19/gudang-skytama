<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\KasRekening;
use App\Models\KatalogOngkirZona;
use App\Models\KatalogOrder;
use App\Models\Kategori;
use App\Models\Komentar;
use App\Models\MutasiStok;
use App\Models\PembayaranTransaksi;
use App\Models\Pembelian;
use App\Models\PengajuanTransaksi;
use App\Models\Penjualan;
use App\Models\PesanPercakapan;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pencarian semua isi panel (v1.16.3): kotak cari di bar atas dan halaman /cari.
 *
 * - Izin dicek sebelum query: jenis yang tidak boleh dilihat user tidak dicari sama sekali.
 * - Semua kata harus cocok, tetapi boleh di kolom berbeda ("budi tenda" = penjualan ke Budi yang berisi Tenda).
 *   Kata yang menyebut jenisnya ("penjualan budi") tidak ikut dicari di jenis itu.
 * - Nama customer/barang/user/supplier dicocokkan sekali per kata menjadi daftar id lalu dipakai semua jenis,
 *   supaya tabel transaksi yang besar tidak di-join berulang.
 * - Isi pesan pribadi tidak bisa dicari (terenkripsi di database); yang dicari nama lawan bicaranya.
 *
 * Jenis data baru: satu baris di JENIS + method dengan nama yang sama. Menu baru: satu baris di HALAMAN.
 */
class Pencarian
{
    public const MIN = 2;
    public const MAKS = 80;
    private const MAKS_KATA = 6;

    /** Batas daftar id dalam satu query. Di atas 1000, MariaDB mengubah IN menjadi tabel sementara tanpa index (sangat lambat). */
    private const MAKS_CALON = 1000;

    private const KOLOM_NAMA = ['customers' => ['nama'], 'supplier' => ['nama'], 'users' => ['name'], 'barang' => ['nama_barang', 'kode_barang'], 'kategori' => ['nama_kategori']];

    /** kode (= nama method) => label, ikon, izin (salah satu cukup; kosong = semua user panel), kata yang menyebut jenisnya. */
    public const JENIS = [
        'halaman' => ['Menu & halaman', 'bx-compass', [], ['menu', 'halaman', 'buka']],
        'barang' => ['Barang', 'bx-package', ['barang.lihat'], ['barang', 'stok', 'harga']],
        'customer' => ['Customer', 'bx-group', ['customer.kelola'], ['customer', 'pelanggan', 'pembeli']],
        'supplier' => ['Supplier', 'bx-store', ['supplier.kelola'], ['supplier', 'suplier', 'pemasok']],
        'penjualan' => ['Penjualan', 'bx-upload', ['penjualan.lihat'], ['penjualan', 'jual', 'transaksi']],
        'pembelian' => ['Pembelian', 'bx-download', ['pembelian.lihat'], ['pembelian', 'beli', 'transaksi']],
        'pengajuan' => ['Pengajuan', 'bx-check-shield', ['penjualan.ajukan', 'pembelian.ajukan', 'transaksi.setujui'], ['pengajuan', 'persetujuan']],
        'order' => ['Order katalog', 'bx-store-alt', ['order.lihat'], ['order', 'pesanan', 'katalog']],
        'barangKeluar' => ['Barang keluar (teknisi)', 'bx-log-out', ['barang_keluar.lihat'], ['barang', 'keluar', 'teknisi', 'laporan', 'kegiatan']],
        'barangMasuk' => ['Barang masuk (teknisi)', 'bx-log-in', ['barang_masuk.lihat'], ['barang', 'masuk', 'teknisi', 'laporan', 'kegiatan']],
        'pembayaran' => ['Pembayaran', 'bx-wallet', ['pembayaran.lihat'], ['pembayaran', 'bayar', 'transfer', 'tagihan']],
        'stokKondisi' => ['Stok rusak & second', 'bx-error-alt', ['stok_kondisi.lihat'], ['stok', 'kondisi', 'mutasi']],
        'barangHilang' => ['Barang hilang', 'bx-error-circle', ['barang_hilang.lihat'], ['barang', 'hilang']],
        'kategori' => ['Kategori', 'bx-category', ['kategori.kelola'], ['kategori']],
        'akun' => ['Akun user', 'bx-user-circle', ['user.kelola'], ['akun', 'user']],
        'kas' => ['Kas & rekening', 'bx-credit-card', ['kas_rekening.kelola'], ['kas', 'rekening', 'bank']],
        'zona' => ['Zona ongkir', 'bx-map', ['katalog.atur'], ['zona', 'ongkir']],
        'diskusi' => ['Diskusi', 'bx-message-rounded-dots', ['barang.lihat', 'penjualan.lihat', 'pembelian.lihat', 'penjualan.ajukan', 'pembelian.ajukan', 'transaksi.setujui'], ['diskusi', 'komentar']],
        'pesan' => ['Pesan pribadi', 'bx-chat', [], ['pesan', 'chat']],
        'notifikasi' => ['Notifikasi', 'bx-bell', [], ['notifikasi']],
        'panduan' => ['Panduan', 'bx-book-open', [], ['panduan', 'cara', 'bantuan']],
    ];

    /** Menu & aksi: judul, ikon, rute, parameter, izin (salah satu; `+` di depan = semua wajib; `superadmin` = role), kata lain. */
    public const HALAMAN = [
        ['Dashboard', 'bx-home-circle', 'dashboard.index', [], ['dashboard.lihat'], 'beranda ringkasan grafik laporan aset'],
        ['Beranda Staff', 'bx-home', 'operator.index', [], ['beranda.staff'], 'dashboard'],
        ['Daftar Barang', 'bx-package', 'barang.index', [], ['barang.lihat'], 'data barang stok harga produk'],
        ['Barang stok menipis', 'bx-package', 'barang.index', ['stok_minimal' => 'stok_minimal'], ['barang.lihat'], 're-stok restok minim habis'],
        ['Barang diarsipkan', 'bx-archive', 'barang.index', ['status' => 'arsip'], ['barang.lihat'], 'arsip nonaktif'],
        ['Tambah barang', 'bx-plus', 'barang.create', [], ['barang.kelola'], 'baru input produk'],
        ['Kategori', 'bx-category', 'kategori.index', [], ['kategori.kelola'], 'kategori barang satuan'],
        ['Stok Rusak & Second', 'bx-error-alt', 'stok-kondisi.index', [], ['stok_kondisi.lihat'], 'kondisi bekas afkir perbaikan'],
        ['Barang Hilang', 'bx-error-circle', 'barang-hilang.index', [], ['barang_hilang.lihat'], 'kerugian kondisi stok'],
        ['Daftar Penjualan', 'bx-upload', 'penjualan.index', [], ['penjualan.lihat'], 'transaksi jual customer'],
        ['Tambah penjualan', 'bx-plus', 'penjualan.create', [], ['penjualan.kelola'], 'catat input jual baru'],
        ['Ajukan penjualan', 'bx-send', 'pengajuan.create', ['jenis' => 'penjualan'], ['penjualan.ajukan'], 'tambah catat jual baru'],
        ['Barang Keluar', 'bx-log-out', 'penjualan.indexBarangKeluar', [], ['barang_keluar.lihat'], 'kegiatan teknisi laporan pemasangan perbaikan'],
        ['Daftar Pembelian', 'bx-download', 'pembelian.index', [], ['pembelian.lihat'], 'transaksi beli supplier'],
        ['Tambah pembelian', 'bx-plus', 'pembelian.create', [], ['pembelian.kelola'], 'catat input beli baru'],
        ['Ajukan pembelian', 'bx-send', 'pengajuan.create', ['jenis' => 'pembelian'], ['pembelian.ajukan'], 'tambah catat beli baru'],
        ['Barang Masuk', 'bx-log-in', 'pembelian.indexBarangMasuk', [], ['barang_masuk.lihat'], 'kegiatan teknisi laporan kembali retur'],
        ['Pengajuan & persetujuan', 'bx-check-shield', 'pengajuan.index', [], ['penjualan.ajukan', 'pembelian.ajukan', 'transaksi.setujui'], 'setujui tolak operator menunggu transaksi'],
        ['Tagihan Gudang', 'bx-wallet', 'tagihan.index', [], ['pembayaran.lihat'], 'pembayaran piutang belum dibayar customer lunas'],
        ['Tagihan ke supplier', 'bx-wallet', 'tagihan.index', ['jenis' => 'pembelian'], ['pembayaran.lihat'], 'hutang utang pembayaran belum dibayar'],
        ['Order Masuk', 'bx-store-alt', 'katalog-order.index', [], ['order.lihat'], 'katalog online pesanan'],
        ['Setting Katalog', 'bx-cog', 'katalog-setting.index', [], ['katalog.atur'], 'ongkir zona rekening diskon mitra pengaturan'],
        ['Buka Katalog', 'bx-link-external', 'katalog.index', [], ['order.lihat', 'katalog.atur'], 'toko online belanja'],
        ['Customer', 'bx-group', 'customer.index', [], ['customer.kelola'], 'daftar pelanggan pembeli'],
        ['Tambah customer', 'bx-plus', 'customer.create', [], ['customer.kelola'], 'pelanggan baru'],
        ['Supplier', 'bx-store', 'supplier.index', [], ['supplier.kelola'], 'daftar pemasok'],
        ['Tambah supplier', 'bx-plus', 'supplier.create', [], ['supplier.kelola'], 'pemasok baru'],
        ['Kas & Rekening', 'bx-credit-card', 'kas-rekening.index', [], ['kas_rekening.kelola'], 'bank tunai brankas'],
        ['Daftar Akun', 'bx-user-circle', 'users.index', [], ['user.kelola'], 'user pengguna karyawan reset lupa password'],
        ['Akun mitra', 'bx-user-circle', 'users.index', ['role' => 'mitra'], ['user.kelola'], 'user pengguna'],
        ['Akun diarsipkan', 'bx-archive', 'users.index', ['status' => 'arsip'], ['user.kelola'], 'user arsip nonaktif'],
        ['Tambah akun', 'bx-plus', 'users.create', [], ['user.kelola'], 'user pengguna baru'],
        ['Hak Akses Role', 'bx-key', 'hak-akses.index', [], ['superadmin'], 'izin permission pengaturan'],
        ['Integrasi Finance', 'bx-link', 'integrasi-finance.index', [], ['superadmin'], 'token api pengaturan'],
        ['Setting Bot', 'bx-bot', 'setting.index', [], ['+setting.bot', '+setting.kelola'], 'telegram token pengaturan'],
        ['Kesehatan Server', 'bx-pulse', 'kesehatan-server.index', [], ['server.kesehatan'], 'scheduler cron php database'],
        ['Profil Saya', 'bx-user', 'profil.edit', [], [], 'akun password foto telegram biodata ganti sandi'],
        ['Pesan', 'bx-chat', 'pesan.index', [], [], 'chat pribadi'],
        ['Notifikasi', 'bx-bell', 'notifikasi.index', [], [], 'lonceng pemberitahuan'],
        ['Panduan', 'bx-book-open', 'panduan.index', [], [], 'bantuan cara pakai'],
    ];

    private const BULAN = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'jun' => 6, 'jul' => 7, 'agu' => 8, 'agt' => 8,
        'agustus' => 8, 'sep' => 9, 'okt' => 10, 'nov' => 11, 'des' => 12];

    /** @var array<string, int[]> id tabel nama yang cocok, per kata (memo) */
    private array $memoId = [];

    /** @var array<string, array{ids: ?int[]}> id transaksi yang cocok, per jenis & kata (memo) */
    private array $memoCalon = [];

    /** @var array<string, string[]> isi kolom kegiatan yang pernah dipakai, per jenis */
    private array $kegiatanDipakai = [];

    /** @var array<int, array{teks:string, pola:string, id:?int, hanyaId:bool, nominal:?int, hp:?string, dari:?string, sampai:?string}> */
    private array $kata;

    public function __construct(private User $user, private string $q)
    {
        $this->q = self::rapikan($q);
        $this->kata = self::pecah($this->q);
    }

    public static function rapikan(?string $q): string
    {
        // Byte rusak (bukan UTF-8) dibuang supaya regex & query tidak gagal.
        return mb_substr(trim(preg_replace('/\s+/u', ' ', mb_scrub((string) $q))), 0, self::MAKS);
    }

    public function cukup(): bool
    {
        return $this->kata !== [] && (mb_strlen($this->q) >= self::MIN);
    }

    /** Kata untuk menyorot hasil. */
    public function kataSorot(): array
    {
        return array_values(array_filter(array_map(fn ($k) => ltrim($k['teks'], '#'), $this->kata), fn ($t) => $t !== ''));
    }

    /** Jenis yang boleh dicari user ini. */
    public function jenisBoleh(): array
    {
        return array_filter(self::JENIS, fn ($j) => $j[2] === [] || HakAksesGudang::boleh($this->user, ...$j[2]));
    }

    /**
     * Semua jenis, paling banyak $batas per jenis. Jenis yang judul pertamanya diawali kata yang diketik didahulukan.
     *
     * @return array<int, array{jenis:string, label:string, ikon:string, lebih:bool, hasil:array}>
     */
    public function semua(int $batas): array
    {
        if (! $this->cukup()) {
            return [];
        }
        $grup = [];
        foreach ($this->jenisBoleh() as $kode => [$label, $ikon]) {
            [$sumber, $bentuk] = $this->{$kode}($this->kataUntuk($kode));
            $baris = $sumber instanceof Collection ? $sumber->take($batas + 1)->values() : $sumber->limit($batas + 1)->get();
            if ($baris->isEmpty()) {
                continue;
            }
            $grup[] = ['jenis' => $kode, 'label' => $label, 'ikon' => $ikon, 'lebih' => $baris->count() > $batas,
                'hasil' => $baris->take($batas)->map($bentuk)->values()->all()];
        }
        $awal = mb_strtolower($this->q);
        usort($grup, fn ($a, $b) => (int) ! str_starts_with(mb_strtolower($a['hasil'][0]['judul']), $awal)
            <=> (int) ! str_starts_with(mb_strtolower($b['hasil'][0]['judul']), $awal)); // usort PHP 8 stabil

        return $grup;
    }

    /** Satu jenis, berhalaman. null bila jenis tidak dikenal atau tidak boleh dilihat. */
    public function satu(string $kode, int $perHalaman)
    {
        if (! $this->cukup() || ! isset($this->jenisBoleh()[$kode])) {
            return null;
        }
        [$sumber, $bentuk] = $this->{$kode}($this->kataUntuk($kode));
        if ($sumber instanceof Collection) {
            $hal = \Illuminate\Pagination\Paginator::resolveCurrentPage();

            return new \Illuminate\Pagination\LengthAwarePaginator($sumber->forPage($hal, $perHalaman)->map($bentuk)->values(), $sumber->count(), $perHalaman, $hal,
                ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]);
        }

        // Transaksi tanpa jumlah total: menghitungnya berarti membaca semua transaksi yang cocok.
        return ($sumber->getModel() instanceof Penjualan || $sumber->getModel() instanceof Pembelian
            ? $sumber->simplePaginate($perHalaman) : $sumber->paginate($perHalaman))->through($bentuk);
    }

    // ------------------------------------------------------------------ membaca kata

    private static function pecah(string $q): array
    {
        $q = preg_replace('/\brp\.?\s*(?=\d)/iu', '', $q);
        $tanggal = [];
        $simpan = function (int $tahun, int $bulan, ?int $hari, string $asli) use (&$tanggal) {
            if (! checkdate($bulan, $hari ?? 1, $tahun)) {
                return $asli;
            }
            $dari = Carbon::create($tahun, $bulan, $hari ?? 1);
            $tanggal[] = [str_replace('/', '-', $asli), $dari->toDateString(), ($hari ? $dari : $dari->copy()->endOfMonth())->toDateString()];

            return ' ';
        };
        // 2026-12-13 / 2026-12, 13/12/2026, 12/2026, 13 des 2026 / desember 2026
        $q = preg_replace_callback('/(?<![\w-])(20\d\d)-(\d\d)(?:-(\d\d))?(?![\w-])/', fn ($m) => $simpan((int) $m[1], (int) $m[2], isset($m[3]) ? (int) $m[3] : null, $m[0]), $q);
        $q = preg_replace_callback('~(?<![\w/-])(\d{1,2})[/-](\d{1,2})[/-](20\d\d)(?![\w/-])~', fn ($m) => $simpan((int) $m[3], (int) $m[2], (int) $m[1], $m[0]), $q);
        $q = preg_replace_callback('~(?<![\w/-])(\d{1,2})/(20\d\d)(?![\w/-])~', fn ($m) => $simpan((int) $m[2], (int) $m[1], null, $m[0]), $q);
        $q = preg_replace_callback('/\b(?:(\d{1,2})\s+)?(jan(?:uari)?|feb(?:ruari)?|mar(?:et)?|apr(?:il)?|mei|juni?|juli?|agu(?:stus)?|agt|sept?(?:ember)?|okt(?:ober)?|nov(?:ember)?|des(?:ember)?)\s+(20\d\d)\b/iu',
            fn ($m) => $simpan((int) $m[3], self::BULAN[mb_strtolower(mb_substr($m[2], 0, 3))], $m[1] !== '' ? (int) $m[1] : null, $m[0]), $q);

        $kata = array_map(fn ($t) => self::satuKata($t[0], $t[1], $t[2]), $tanggal);
        foreach (array_unique(preg_split('/\s+/u', mb_strtolower(trim($q)), -1, PREG_SPLIT_NO_EMPTY)) as $t) {
            if ($t !== '#') {
                $kata[] = self::satuKata($t);
            }
        }

        // Satu huruf cocok dengan hampir semua data: dibuang, hanya memperlambat. Angka tetap dipakai.
        $kata = array_values(array_filter($kata, fn ($k) => mb_strlen($k['teks']) >= self::MIN || $k['id'] !== null));

        return array_slice($kata, 0, self::MAKS_KATA);
    }

    private static function satuKata(string $t, ?string $dari = null, ?string $sampai = null): array
    {
        $digit = preg_replace('/[^\d]/', '', $t);
        $hp = preg_match('/^\+?[\d\-.()]{4,}$/', $t) ? preg_replace('/^(62|0)/', '', $digit) : '';

        return [
            'teks' => $t,
            'pola' => '%' . addcslashes($t, '\\%_') . '%', // % dan _ yang diketik user = huruf biasa
            'id' => ! $dari && preg_match('/^#?(\d{1,10})$/', $t, $m) ? (int) $m[1] : null,
            'hanyaId' => (bool) preg_match('/^#\d+$/', $t),
            'nominal' => ! $dari && preg_match('/^(\d{4,12}|\d{1,3}(\.\d{3})+)$/', $t) ? (int) $digit : null,
            'hp' => ! $dari && strlen($hp) >= 3 ? '%' . $hp . '%' : null,
            'dari' => $dari, 'sampai' => $sampai,
        ];
    }

    /** Buang kata yang hanya menyebut jenisnya, selama masih ada kata lain yang dicari. */
    private function kataUntuk(string $kode): array
    {
        $sisa = array_values(array_filter($this->kata, fn ($k) => ! in_array($k['teks'], self::JENIS[$kode][3], true)));

        return $sisa ?: $this->kata;
    }

    // ------------------------------------------------------------------ alat query

    /** Tiap kata wajib cocok; $cocok menambah syarat OR untuk satu kata. */
    private function wajib($query, array $kata, callable $cocok)
    {
        foreach ($kata as $k) {
            $query->where(function ($w) use ($cocok, $k) {
                $w->whereRaw('0 = 1'); // supaya kata yang tidak punya kolom cocok = tidak ada hasil, bukan semua hasil
                $cocok($w, $k);
            });
        }

        return $query;
    }

    private function teks($w, array $k, array $kolom, array $kolomHp = []): void
    {
        if ($k['hanyaId']) {
            return;
        }
        foreach ($kolom as $c) {
            $w->orWhere($c, 'like', $k['pola']);
        }
        foreach ($k['hp'] ? $kolomHp : [] as $c) {
            $w->orWhere($c, 'like', $k['hp']);
        }
    }

    /** @return int[] id baris tabel nama yang cocok dengan kata ini */
    private function idNama(string $tabel, array $k): array
    {
        return $this->memoId[$tabel . '|' . $k['teks']] ??= $k['hanyaId'] ? [] : DB::table($tabel)
            ->where(function ($w) use ($tabel, $k) {
                $this->teks($w, $k, self::KOLOM_NAMA[$tabel], $tabel === 'customers' ? ['hp'] : []);
            })->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    private function relasi($w, string $kolom, string $tabel, array $k): void
    {
        if ($ids = $this->idNama($tabel, $k)) {
            $w->orWhereIntegerInRaw($kolom, $ids);
        }
    }

    private function tanggal($w, string $kolom, array $k): void
    {
        if ($k['dari']) {
            $w->orWhereBetween($kolom, [$k['dari'], $k['sampai'] . ' 23:59:59']); // berlaku untuk kolom date maupun datetime
        }
    }

    /**
     * Syarat satu kata pada penjualan/pembelian: kolom => nilai yang cocok (array id/teks, atau rentang tanggal).
     * Dipakai dua cara: lewat index untuk mengumpulkan id, atau sebagai saringan per baris.
     */
    private function syarat(string $jenis, array $k, bool $adaPihak): array
    {
        [$pihak, $tabelPihak] = $jenis === 'penjualan' ? ['customer_id', 'customers'] : ['supplier_id', 'supplier'];
        $nomor = $k['id'] !== null ? [$k['id']] : [];

        return array_filter([
            'id' => $nomor,
            'laporan_id' => $k['hanyaId'] ? [] : $nomor,
            'total_harga' => $k['nominal'] ? [$k['nominal']] : [],
            'kegiatan' => $k['hanyaId'] ? [] : array_values(array_filter($this->kegiatanDipakai[$jenis] ??= DB::table($jenis)->whereNotNull('kegiatan')->distinct()->pluck('kegiatan')->all(),
                fn ($isi) => str_contains(mb_strtolower($isi), $k['teks']))),
            "tanggal_{$jenis}" => $k['dari'] ? ['dari' => $k['dari'], 'sampai' => $k['sampai']] : [],
            'user_id' => $this->idNama('users', $k),
            $pihak => $adaPihak ? $this->idNama($tabelPihak, $k) : [],
            'barang' => $this->idNama('barang', $k),
        ]);
    }

    /** Id transaksi yang cocok dengan satu kata, tiap syarat lewat index-nya. null = terlalu banyak untuk dikumpulkan. */
    private function calon(string $jenis, array $syarat): ?array
    {
        $ids = [];
        foreach ($syarat as $nilai) {
            if (count($nilai) > self::MAKS_CALON) {
                return null;
            }
        }
        foreach ($syarat as $kolom => $nilai) {
            $q = $kolom === 'barang' ? DB::table("{$jenis}_barang")->select("{$jenis}_id as id") : DB::table($jenis)->select('id');
            isset($nilai['dari']) ? $q->whereBetween($kolom, array_values($nilai)) : $q->whereIn($kolom === 'barang' ? 'barang_id' : $kolom, $nilai);
            $baru = $q->limit(self::MAKS_CALON + 1)->pluck('id')->all();
            $ids += array_flip($baru);
            if (count($baru) > self::MAKS_CALON || count($ids) > self::MAKS_CALON) {
                return null;
            }
        }

        return array_keys($ids);
    }

    /** Seperti orWhereExists, tetapi tetap diperiksa per baris: EXISTS diubah MariaDB menjadi pembacaan seluruh tabel detail. */
    private function ada($w, $sub): void
    {
        $w->orWhereRaw('(' . $sub->toSql() . ') = 1', $sub->getBindings());
    }

    /**
     * Syarat bersama penjualan & pembelian (juga barang keluar/masuk teknisi), yang terakhir dicatat dulu.
     * Kata yang jarang → dibatasi daftar id. Kata yang umum ("kabel") → disaring per baris mulai dari transaksi terakhir:
     * hasil cepat terkumpul, sisanya tidak perlu dibaca. Urut id (bukan tanggal) supaya tabel dibaca berurutan dari ujungnya.
     */
    private function transaksi($query, string $jenis, array $kata, bool $adaPihak = true)
    {
        $ids = null; // irisan id semua kata yang jarang
        $umum = [];
        foreach ($kata as $k) {
            $syarat = $this->syarat($jenis, $k, $adaPihak);
            $calon = ($this->memoCalon["{$jenis}|{$adaPihak}|{$k['teks']}"] ??= ['ids' => $this->calon($jenis, $syarat)])['ids'];
            if ($calon === null) {
                $umum[] = [$k, $syarat];
                continue;
            }
            $ids = $ids === null ? $calon : array_values(array_intersect($ids, $calon));
            if (! $ids) {
                return collect();
            }
        }
        if ($ids !== null) {
            $query->whereIntegerInRaw("{$jenis}.id", $ids);
        }
        foreach ($umum as [$k, $syarat]) {
            $query->where(function ($w) use ($jenis, $k, $syarat) {
                foreach ($syarat as $kolom => $nilai) {
                    $nama = fn ($tabel, $acuan) => DB::table($tabel)->selectRaw('1')->whereColumn("{$tabel}.id", $acuan)
                        ->where(fn ($n) => $this->teks($n, $k, self::KOLOM_NAMA[$tabel], $tabel === 'customers' ? ['hp'] : []))->limit(1);
                    match ($kolom) {
                        'user_id' => $this->ada($w, $nama('users', "{$jenis}.user_id")),
                        'customer_id' => $this->ada($w, $nama('customers', "{$jenis}.customer_id")),
                        'supplier_id' => $this->ada($w, $nama('supplier', "{$jenis}.supplier_id")),
                        'barang' => $this->ada($w, $nama('barang', "{$jenis}_barang.barang_id")
                            ->join("{$jenis}_barang", 'barang.id', '=', "{$jenis}_barang.barang_id")->whereColumn("{$jenis}_barang.{$jenis}_id", "{$jenis}.id")),
                        "tanggal_{$jenis}" => $w->orWhereBetween($kolom, array_values($nilai)),
                        default => $w->orWhereIn("{$jenis}.{$kolom}", $nilai),
                    };
                }
            });
        }

        return $query->with(["{$jenis}Barang.barang:id,nama_barang", 'user:id,name'])
            ->orderByDesc('id');
    }

    // ------------------------------------------------------------------ bentuk hasil

    private static function hasil(string $judul, array $ket, string $url, ?string $lencana = null, string $warna = 'secondary'): array
    {
        return ['judul' => $judul, 'ket' => implode(' · ', array_filter($ket, fn ($x) => $x !== null && $x !== '')), 'url' => $url, 'lencana' => $lencana, 'warna' => $warna];
    }

    private static function tgl($t): ?string
    {
        return $t ? Carbon::parse($t)->format('d/m/Y') : null;
    }

    private static function isiBarang($detail): string
    {
        return self::ringkasNama($detail->map(fn ($d) => $d->barang?->nama_barang));
    }

    private static function ringkasNama($nama): string
    {
        $nama = $nama->filter()->values();

        return $nama->take(2)->implode(', ') . ($nama->count() > 2 ? ' +' . ($nama->count() - 2) . ' lainnya' : '');
    }

    // ------------------------------------------------------------------ jenis data

    private function halaman(array $kata): array
    {
        $boleh = function (array $izin): bool {
            foreach ($izin as $i) {
                if ($i[0] === '+') {
                    if (! HakAksesGudang::boleh($this->user, substr($i, 1))) {
                        return false;
                    }
                    $lulus = true;
                } elseif ($i === 'superadmin' ? $this->user->role === HakAksesGudang::SUPERADMIN
                    : ($i === 'beranda.staff' ? HakAksesGudang::diberikanKeRole($this->user, $i) : HakAksesGudang::boleh($this->user, $i))) {
                    return true;
                }
            }

            return $izin === [] || isset($lulus);
        };

        // Yang cocok di judulnya didahulukan daripada yang cocok di kata lain.
        $baris = collect(self::HALAMAN)
            ->filter(fn ($h) => collect($kata)->every(fn ($k) => str_contains(mb_strtolower($h[0] . ' ' . $h[5]), $k['teks'])) && $boleh($h[4]))
            ->sortBy(fn ($h) => collect($kata)->every(fn ($k) => str_contains(mb_strtolower($h[0]), $k['teks'])) ? 0 : 1)->values();

        return [$baris, fn ($h) => self::hasil($h[0], ['Buka halaman'], route($h[2], $h[3]))];
    }

    private function barang(array $kata): array
    {
        $q = $this->wajib(Barang::with('kategori:id,nama_kategori,satuan'), $kata, function ($w, $k) {
            $this->teks($w, $k, ['nama_barang', 'kode_barang', 'deskripsi']);
            $this->relasi($w, 'kategori_id', 'kategori', $k);
            if ($k['nominal']) {
                $w->orWhere('harga_jual', $k['nominal']);
            }
        })->orderByRaw('CASE WHEN kode_barang = ? THEN 0 WHEN status = ? THEN 3 WHEN nama_barang LIKE ? THEN 1 ELSE 2 END',
            [$this->q, Barang::STATUS_ARSIP, addcslashes($this->q, '\\%_') . '%'])->orderBy('nama_barang')->orderBy('id');

        return [$q, fn ($b) => self::hasil($b->nama_barang, [$b->kode_barang, $b->kategori?->nama_kategori,
            'Stok ' . number_format($b->stok, 0, ',', '.') . ($b->kategori?->satuan ? ' ' . $b->kategori->satuan : ''), formatRupiah($b->harga_jual)],
            route('barang.show', $b->id),
            $b->status === Barang::STATUS_ARSIP ? 'Arsip' : ($b->stok <= 0 ? 'Habis' : ($b->stok <= $b->stok_minimal ? 'Menipis' : null)),
            $b->status === Barang::STATUS_ARSIP ? 'secondary' : ($b->stok <= 0 ? 'danger' : 'warning'))];
    }

    private function customer(array $kata): array
    {
        $q = $this->wajib(Customer::with('user:id,name'), $kata, function ($w, $k) {
            $this->teks($w, $k, ['nama', 'hp'], ['hp']);
            $this->relasi($w, 'mitra_id', 'users', $k);
        })->orderBy('nama')->orderBy('id');

        return [$q, fn ($c) => self::hasil($c->nama, [$c->hp, $c->user ? 'Mitra: ' . $c->user->name : null], route('customer.edit', $c->id), $c->diarsipkan() ? 'Arsip' : null)];
    }

    private function supplier(array $kata): array
    {
        $q = $this->wajib(Supplier::query(), $kata, fn ($w, $k) => $this->teks($w, $k, ['nama']))->orderBy('nama')->orderBy('id');

        return [$q, fn ($s) => self::hasil($s->nama, ['Supplier'], route('supplier.edit', $s->id))];
    }

    private function penjualan(array $kata): array
    {
        return [$this->transaksi(Penjualan::with('customer:id,nama')->whereNotNull('customer_id'), 'penjualan', $kata),
            fn ($p) => self::hasil("Penjualan #{$p->id} · " . ($p->customer->nama ?? 'tanpa customer'),
                [self::tgl($p->tanggal_penjualan), formatRupiah((int) $p->total_harga), self::isiBarang($p->penjualanBarang)], route('penjualan.show', $p->id))];
    }

    private function pembelian(array $kata): array
    {
        return [$this->transaksi(Pembelian::with('supplier:id,nama')->whereNull('kegiatan'), 'pembelian', $kata),
            fn ($p) => self::hasil("Pembelian #{$p->id} · " . ($p->supplier->nama ?? 'tanpa supplier'),
                [self::tgl($p->tanggal_pembelian), formatRupiah((int) $p->total_harga), self::isiBarang($p->pembelianBarang)], route('pembelian.show', $p->id))];
    }

    private function barangKeluar(array $kata): array
    {
        $q = $this->transaksi(Penjualan::query()->whereNotNull('kegiatan')->whereNull('customer_id'), 'penjualan', $kata, false);

        return [$q, fn ($p) => $this->kegiatan($p, 'penjualan', 'Barang keluar', 'penjualan.indexBarangKeluar')];
    }

    private function barangMasuk(array $kata): array
    {
        $q = $this->transaksi(Pembelian::query()->whereNotNull('kegiatan'), 'pembelian', $kata);

        return [$q, fn ($p) => $this->kegiatan($p, 'pembelian', 'Barang masuk', 'pembelian.indexBarangMasuk')];
    }

    /** Halaman detail butuh izin penjualan/pembelian.lihat; tanpa itu diarahkan ke daftarnya yang sudah tersaring. */
    private function kegiatan($p, string $jenis, string $label, string $daftar): array
    {
        return self::hasil("{$label} #{$p->id} · " . ucfirst($p->kegiatan),
            [self::tgl($p->{"tanggal_{$jenis}"}), $p->laporan_id ? "Laporan {$p->laporan_id}" : null, $p->user?->name, self::isiBarang($p->{"{$jenis}Barang"})],
            HakAksesGudang::boleh($this->user, "{$jenis}.lihat") ? route("{$jenis}.show", $p->id) : route($daftar, ['search' => $p->laporan_id ?: $p->{"tanggal_{$jenis}"}]));
    }

    private function pengajuan(array $kata): array
    {
        $q = PengajuanTransaksi::with('user:id,name')->when(! Pengajuan::bolehSetujui($this->user), fn ($q) => $q->where('user_id', $this->user->id));
        $this->wajib($q, $kata, function ($w, $k) {
            if ($k['id'] !== null) {
                $w->orWhere('id', $k['id']);
            }
            if ($k['nominal']) {
                $w->orWhere('total', $k['nominal']);
            }
            $this->teks($w, $k, ['jenis', 'status', 'catatan', 'alasan_tolak']);
            $this->relasi($w, 'user_id', 'users', $k);
            $this->tanggal($w, 'created_at', $k);
            foreach (['customer_id' => 'customers', 'supplier_id' => 'supplier'] as $kunci => $tabel) {
                if ($ids = $this->idNama($tabel, $k)) {
                    $w->orWhereIn("data->{$kunci}", $ids);
                }
            }
            // Satu pola untuk semua barang yang cocok; jauh lebih cepat daripada satu JSON_CONTAINS per barang.
            if ($ids = array_slice($this->idNama('barang', $k), 0, 500)) {
                $w->orWhereRaw('CAST(data AS CHAR) REGEXP ?', ['"barang_id": ?(' . implode('|', $ids) . ')[,}]']);
            }
        })->orderByDesc('id');

        return [$q, fn ($p) => self::hasil("Pengajuan {$p->labelJenis()} #{$p->id}", [$p->user?->name, self::tgl($p->created_at), formatRupiah((int) $p->total), Str::limit((string) $p->catatan, 60)],
            route('pengajuan.show', $p->id), ucfirst($p->status), Str::after($p->warnaStatus(), 'bg-label-'))];
    }

    private function order(array $kata): array
    {
        $q = $this->wajib(KatalogOrder::with('barang'), $kata, function ($w, $k) {
            $this->teks($w, $k, ['kode', 'nama', 'perusahaan', 'hp', 'kota', 'alamat', 'catatan'], ['hp']);
            if ($k['id'] !== null) {
                $w->orWhere('id', $k['id']);
            }
            if ($k['nominal']) {
                $w->orWhere('total', $k['nominal']);
            }
            $this->tanggal($w, 'created_at', $k);
            if (! $k['hanyaId']) {
                $w->orWhereIn('id', fn ($s) => $s->select('order_id')->from('katalog_order_barang')->where('nama_barang', 'like', $k['pola']));
            }
        })->orderByDesc('id');

        return [$q, fn ($o) => self::hasil("{$o->kode} · {$o->nama}", [$o->perusahaan, $o->hp, self::tgl($o->created_at), formatRupiah((int) $o->total), self::ringkasNama($o->barang->pluck('nama_barang'))],
            route('katalog-order.show', $o->id), $o->labelStatus(), $o->warnaStatus())];
    }

    private function pembayaran(array $kata): array
    {
        $q = $this->wajib(PembayaranTransaksi::with('rekening'), $kata, function ($w, $k) {
            $this->teks($w, $k, ['label_transaksi', 'pihak_nama', 'pihak_atas_nama', 'pihak_bank', 'pihak_rekening', 'nomor_referensi', 'catatan', 'metode']);
            if ($k['id'] !== null) {
                $w->orWhere('transaksi_id', $k['id']);
            }
            if ($k['nominal']) {
                $w->orWhere('nominal', $k['nominal']);
            }
            $this->relasi($w, 'dicatat_oleh', 'users', $k);
            $this->tanggal($w, 'waktu_bayar', $k);
        })->orderByDesc('waktu_bayar')->orderByDesc('id');

        return [$q, function ($p) {
            // Transaksinya bisa sudah dihapus (pembayaran dibatalkan dulu); riwayat uangnya tetap ada.
            $model = $p->jenis_transaksi === Pembayaran::PENJUALAN ? Penjualan::class : Pembelian::class;
            $url = match (true) {
                $p->transaksi_id && HakAksesGudang::boleh($this->user, "{$p->jenis_transaksi}.lihat") && $model::whereKey($p->transaksi_id)->exists() => route("{$p->jenis_transaksi}.show", $p->transaksi_id),
                $p->katalog_order_id && HakAksesGudang::boleh($this->user, 'order.lihat') && KatalogOrder::whereKey($p->katalog_order_id)->exists() => route('katalog-order.show', $p->katalog_order_id),
                default => route('tagihan.index', ['jenis' => $p->jenis_transaksi, 'tampil' => 'semua', 'search' => $p->transaksi_id ?: $p->pihak_nama]),
            };

            return self::hasil(($p->jenis === PembayaranTransaksi::BAYAR ? 'Pembayaran ' : 'Pengembalian ') . formatRupiah($p->nominal),
                [$p->label_transaksi, self::tgl($p->waktu_bayar), ucfirst($p->metode), $p->rekening?->nama, $p->nomor_referensi ? "Ref {$p->nomor_referensi}" : null],
                $url, $p->sah() ? null : 'Dibatalkan');
        }];
    }

    private function mutasi($query, array $kata)
    {
        return $this->wajib($query->with('barang:id,nama_barang', 'user:id,name'), $kata, function ($w, $k) {
            $this->teks($w, $k, ['keterangan', 'dari', 'ke']);
            $this->relasi($w, 'barang_id', 'barang', $k);
            $this->relasi($w, 'user_id', 'users', $k);
            $this->tanggal($w, 'tanggal', $k);
        })->orderByDesc('tanggal')->orderByDesc('id');
    }

    private function stokKondisi(array $kata): array
    {
        return [$this->mutasi(MutasiStok::query()->where('jenis', '!=', 'hilang'), $kata),
            fn ($m) => self::hasil(($m->barang->nama_barang ?? 'Barang') . " · {$m->jumlah} unit", [KondisiStok::JENIS[$m->jenis]['label'] ?? $m->jenis, self::tgl($m->tanggal), $m->user?->name, Str::limit((string) $m->keterangan, 60)],
                route('stok-kondisi.index', ['search' => $m->barang?->nama_barang]))];
    }

    private function barangHilang(array $kata): array
    {
        return [$this->mutasi(MutasiStok::query()->where('jenis', 'hilang'), $kata),
            fn ($m) => self::hasil(($m->barang->nama_barang ?? 'Barang') . " · {$m->jumlah} unit", [self::tgl($m->tanggal), $m->user?->name, Str::limit((string) $m->keterangan, 60)],
                route('barang-hilang.index', ['search' => $m->barang?->nama_barang]))];
    }

    private function kategori(array $kata): array
    {
        $q = $this->wajib(Kategori::withCount('barang'), $kata, fn ($w, $k) => $this->teks($w, $k, ['nama_kategori', 'satuan']))->orderBy('nama_kategori')->orderBy('id');
        $lihatBarang = HakAksesGudang::boleh($this->user, 'barang.lihat');

        return [$q, fn ($k) => self::hasil($k->nama_kategori, ["{$k->barang_count} barang", $k->satuan],
            $lihatBarang ? route('barang.index', ['kategori' => $k->id]) : route('kategori.index', ['search' => $k->nama_kategori]))];
    }

    private function akun(array $kata): array
    {
        $q = $this->wajib(User::query(), $kata, fn ($w, $k) => $this->teks($w, $k, ['name', 'email', 'nohp', 'role', 'alamat'], ['nohp']))->orderBy('name')->orderBy('id');

        return [$q, fn ($u) => self::hasil($u->name, [ucfirst($u->role), $u->email, $u->nohp], route('users.edit', $u->id), HakAksesGudang::akunAktif($u) ? null : 'Arsip')];
    }

    private function kas(array $kata): array
    {
        $q = $this->wajib(KasRekening::query(), $kata, fn ($w, $k) => $this->teks($w, $k, ['nama', 'jenis', 'nama_bank', 'nomor_rekening', 'atas_nama']))->orderBy('nama')->orderBy('id');

        return [$q, fn ($r) => self::hasil($r->nama, [$r->nama_bank, $r->nomor_rekening, $r->atas_nama], route('kas-rekening.index'), $r->aktif ? null : 'Nonaktif')];
    }

    private function zona(array $kata): array
    {
        $q = $this->wajib(KatalogOngkirZona::query(), $kata, fn ($w, $k) => $this->teks($w, $k, ['nama']))->orderBy('nama')->orderBy('id');

        return [$q, fn ($z) => self::hasil($z->nama, ['Ongkir ' . formatRupiah((int) $z->tarif), $z->estimasi], route('katalog-setting.index'), $z->aktif ? null : 'Nonaktif')];
    }

    private function diskusi(array $kata): array
    {
        $semuaPengajuan = Pengajuan::bolehSetujui($this->user);
        $q = Komentar::with('user:id,name') // subjek tidak di-eager load: morphTo('komentar') menyimpan hasilnya di nama relasi lain
           
            ->where(function ($w) use ($semuaPengajuan) {
                $w->whereRaw('0 = 1');
                foreach (Diskusi::JENIS as $jenis => $d) {
                    if (! HakAksesGudang::boleh($this->user, ...$d['izin'])) {
                        continue;
                    }
                    $tabel = (new $d['model'])->getTable();
                    $w->orWhere(fn ($x) => $x->where('komentar_type', $jenis)
                        ->whereExists(fn ($s) => $s->selectRaw('1')->from($tabel)->whereColumn("{$tabel}.id", 'komentar.komentar_id') // datanya masih ada
                            ->when($jenis === 'pengajuan' && ! $semuaPengajuan, fn ($p) => $p->where("{$tabel}.user_id", $this->user->id))));
                }
            });
        $this->wajib($q, $kata, function ($w, $k) {
            $this->teks($w, $k, ['isi']);
            $this->relasi($w, 'user_id', 'users', $k);
        })->orderByDesc('id');

        return [$q, fn ($k) => self::hasil(Str::limit($k->isi, 90), [Diskusi::label($k->subjek), $k->user?->name, self::tgl($k->created_at)], Diskusi::urlDiskusi($k->subjek, $k->id))];
    }

    private function pesan(array $kata): array
    {
        $saya = $this->user->id;
        $q = $this->wajib(PesanPercakapan::milik($saya)->with('userSatu:id,name,role', 'userDua:id,name,role')->whereNotNull('terakhir_at'), $kata, function ($w, $k) use ($saya) {
            if ($ids = array_values(array_diff($this->idNama('users', $k), [$saya]))) {
                $w->orWhereIntegerInRaw('user_satu_id', $ids)->orWhereIntegerInRaw('user_dua_id', $ids);
            }
        })->orderByDesc('terakhir_at')->orderByDesc('id');

        return [$q, function ($p) use ($saya) {
            $lawan = $p->user_satu_id === $saya ? $p->userDua : $p->userSatu;

            return self::hasil($lawan->name ?? 'User', ['Percakapan', ucfirst((string) $lawan?->role), 'Terakhir ' . self::tgl($p->terakhir_at)], route('pesan.show', $p->id));
        }];
    }

    private function notifikasi(array $kata): array
    {
        $q = $this->wajib($this->user->notifications()->getQuery(), $kata, function ($w, $k) {
            if (! $k['hanyaId']) {
                foreach (['judul', 'isi'] as $f) { // LOWER: hasil JSON di MySQL membedakan huruf besar/kecil
                    $w->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(data, '$.{$f}'))) LIKE ?", [$k['pola']]);
                }
            }
        });

        return [$q, fn ($n) => self::hasil($n->data['judul'] ?? 'Notifikasi', [Str::limit($n->data['isi'] ?? '', 80), self::tgl($n->created_at)], route('notifikasi.buka', $n->id), $n->read_at ? null : 'Baru', 'danger')];
    }

    private function panduan(array $kata): array
    {
        $baris = collect(config('panduan.topik', []))->filter(function ($t) use ($kata) {
            $isi = mb_strtolower($t['judul'] . ' ' . $t['ringkas'] . ' ' . ($t['kata_kunci'] ?? ''));

            return collect($kata)->every(fn ($k) => str_contains($isi, $k['teks']))
                && ($this->user->role === HakAksesGudang::SUPERADMIN || Panduan::berlakuUntukRole($t, $this->user->role));
        })->values();

        return [$baris, fn ($t) => self::hasil($t['judul'], [$t['ringkas']], route('panduan.index') . '#topik-' . $t['id'])];
    }
}
