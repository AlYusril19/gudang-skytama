<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\KatalogOrder;
use App\Models\Pembelian;
use App\Models\PengajuanTransaksi;
use App\Models\Penjualan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Isi dashboard & Beranda Staff (v1.16.1). Tiap bagian mengikuti izin yang berlaku, bukan nama role, jadi ikut berubah
 * bila superadmin mengatur ulang Hak Akses. Bagian tanpa izin tidak dihitung sama sekali (bukan hanya disembunyikan).
 */
class Beranda
{
    private const BATAS_DAFTAR = 6;

    /** Tombol yang paling sering dipakai; yang mencatat langsung didahulukan daripada yang mengajukan. */
    public static function aksiCepat(User $u): array
    {
        $bisa = fn (string $izin) => HakAksesGudang::boleh($u, $izin);
        $aksi = [];
        if ($bisa('penjualan.kelola')) {
            $aksi[] = ['Catat penjualan', 'bx-cart', route('penjualan.create')];
        } elseif ($bisa('penjualan.ajukan')) {
            $aksi[] = ['Ajukan penjualan', 'bx-cart', route('pengajuan.create', 'penjualan')];
        }
        if ($bisa('pembelian.kelola')) {
            $aksi[] = ['Catat pembelian', 'bx-download', route('pembelian.create')];
        } elseif ($bisa('pembelian.ajukan')) {
            $aksi[] = ['Ajukan pembelian', 'bx-download', route('pengajuan.create', 'pembelian')];
        }
        if ($bisa('barang.kelola')) {
            $aksi[] = ['Tambah barang', 'bx-package', route('barang.create')];
        } elseif ($bisa('barang.lihat')) {
            $aksi[] = ['Cek stok barang', 'bx-package', route('barang.index')];
        }

        return $aksi;
    }

    /**
     * Pekerjaan yang menunggu user ini. Baris bernilai 0 tidak ikut, supaya yang tampil memang perlu dikerjakan.
     *
     * @return array<int, array{ikon:string, warna:string, jumlah:int|string, judul:string, ket:string, url:string}>
     */
    public static function perluTindakan(User $u): array
    {
        $bisa = fn (string $izin) => HakAksesGudang::boleh($u, $izin);
        $hasil = [];
        $tambah = function (string $ikon, string $warna, int|string $jumlah, string $judul, string $ket, string $url) use (&$hasil) {
            if ($jumlah) {
                $hasil[] = compact('ikon', 'warna', 'jumlah', 'judul', 'ket', 'url');
            }
        };

        if ($bisa('server.kesehatan') && ! ($detak = KesehatanServer::statusScheduler())[0]) {
            $tambah('bx-pulse', 'danger', '!', 'Scheduler server tidak berjalan', ucfirst($detak[1]) . '. Kunci aset bulanan ikut berhenti.', route('kesehatan-server.index'));
        }

        if ($bisa('transaksi.setujui')) {
            $tambah('bx-check-shield', 'warning', PengajuanTransaksi::statusMenunggu()->count(), 'Pengajuan menunggu persetujuan', 'Stok baru berubah setelah disetujui', route('pengajuan.index'));
        } elseif ($bisa('penjualan.ajukan') || $bisa('pembelian.ajukan')) {
            $milik = PengajuanTransaksi::where('user_id', $u->id);
            $tambah('bx-x-circle', 'danger', (clone $milik)->where('status', PengajuanTransaksi::DITOLAK)->where('diproses_pada', '>=', now()->subDays(7))->count(),
                'Pengajuan Anda ditolak', '7 hari terakhir, lihat alasannya', route('pengajuan.index', ['status' => PengajuanTransaksi::DITOLAK]));
            $tambah('bx-time-five', 'warning', (clone $milik)->statusMenunggu()->count(), 'Pengajuan Anda masih menunggu', 'Masih bisa diubah atau dibatalkan', route('pengajuan.index'));
        }

        if ($bisa('order.lihat')) {
            $order = KatalogOrder::whereIn('status', [KatalogOrder::BARU, KatalogOrder::DIKONFIRMASI])->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
            $tambah('bx-store-alt', 'warning', (int) ($order[KatalogOrder::BARU] ?? 0), 'Order katalog baru', 'Menunggu konfirmasi', route('katalog-order.index', ['status' => KatalogOrder::BARU]));
            $tambah('bx-send', 'info', (int) ($order[KatalogOrder::DIKONFIRMASI] ?? 0), 'Order siap dikirim', 'Sudah dikonfirmasi, belum dikirim', route('katalog-order.index', ['status' => KatalogOrder::DIKONFIRMASI]));
        }

        if ($bisa('barang.lihat')) {
            $tambah('bx-error', 'danger', self::queryStokMenipis()->count(), 'Barang stok menipis', 'Stok sudah di batas minimal atau di bawahnya', route('barang.index', ['stok_minimal' => 'stok_minimal']));
        }

        if ($bisa('pembayaran.lihat')) {
            foreach ([Pembayaran::PENJUALAN => ['Belum dibayar customer', 'bx-wallet', 'info'], Pembayaran::PEMBELIAN => ['Belum dibayar ke supplier', 'bx-credit-card', 'warning']] as $jenis => [$judul, $ikon, $warna]) {
                $baris = Pembayaran::belumLunas($jenis)->toBase()->get();
                $tambah($ikon, $warna, $baris->count(), $judul, 'Sisa ' . formatRupiah($baris->sum(fn ($b) => $b->t_total - $b->t_dibayar)), route('tagihan.index', ['jenis' => $jenis]));
            }
        }

        return $hasil;
    }

    /** Syarat sama dengan filter stok_minimal di Daftar Barang, supaya jumlahnya cocok saat diklik. */
    private static function queryStokMenipis()
    {
        return Barang::whereColumn('stok', '<=', 'stok_minimal')->where('nama_barang', 'not like', '%second%')->where('status', '!=', 'arsip');
    }

    /** Yang paling mendesak dulu: kekurangan terbesar terhadap stok minimal. */
    public static function stokMenipis(): Collection
    {
        return self::queryStokMenipis()->with('kategori:id,satuan')->orderByRaw('stok - stok_minimal')->orderBy('stok')->limit(self::BATAS_DAFTAR)->get();
    }

    /** Total penjualan & pembelian 12 bulan sampai $akhir; syaratnya sama dengan kartu ringkasan. Kunci null = tidak berizin. */
    public static function tren(User $u, Carbon $akhir): array
    {
        $awal = $akhir->copy()->startOfMonth()->subMonthsNoOverflow(11);
        $rentang = [$awal->toDateString(), $akhir->copy()->endOfMonth()->toDateString()];
        $perBulan = fn ($q, string $kolom) => $q->whereBetween($kolom, $rentang)
            ->selectRaw("DATE_FORMAT({$kolom}, '%Y-%m') as bulan, SUM(total_harga) as total")->groupBy('bulan')->pluck('total', 'bulan');

        $jual = HakAksesGudang::boleh($u, 'penjualan.lihat') ? $perBulan(Penjualan::whereNotNull('customer_id'), 'tanggal_penjualan') : null;
        $beli = HakAksesGudang::boleh($u, 'pembelian.lihat') ? $perBulan(Pembelian::whereNull('kegiatan'), 'tanggal_pembelian') : null;

        $bulan = [];
        for ($i = 0; $i < 12; $i++) {
            $b = $awal->copy()->addMonthsNoOverflow($i);
            $k = $b->format('Y-m');
            $bulan[] = ['label' => $b->translatedFormat('M'), 'panjang' => $b->translatedFormat('F Y'), 'bulan' => $b->month, 'tahun' => $b->year,
                'jual' => $jual === null ? null : (int) ($jual[$k] ?? 0), 'beli' => $beli === null ? null : (int) ($beli[$k] ?? 0)];
        }
        $maks = max(array_merge([0], array_column($bulan, 'jual'), array_column($bulan, 'beli')));

        return ['bulan' => $bulan, 'puncak' => self::bulatkanAtas($maks), 'adaJual' => $jual !== null, 'adaBeli' => $beli !== null, 'kosong' => $maks <= 0];
    }

    /** Batas atas sumbu yang enak dibaca dan habis dibagi 4 garis: 1, 2, 4, atau 8 × 10^n. */
    private static function bulatkanAtas(int $n): int
    {
        if ($n <= 0) {
            return 1;
        }
        $dasar = 10 ** floor(log10($n));
        foreach ([1, 2, 4, 8, 10] as $k) {
            if ($n <= $k * $dasar) {
                return (int) ($k * $dasar);
            }
        }

        return $n;
    }

    /** Barang yang paling banyak keluar pada bulan itu: penjualan + dipakai teknisi. */
    public static function barangTerlaris(Carbon $awalBulan): Collection
    {
        return DB::table('penjualan_barang as pb')
            ->join('penjualan as p', 'p.id', '=', 'pb.penjualan_id')
            ->join('barang as b', 'b.id', '=', 'pb.barang_id')
            ->leftJoin('kategori as k', 'k.id', '=', 'b.kategori_id')
            ->whereBetween('p.tanggal_penjualan', [$awalBulan->toDateString(), $awalBulan->copy()->endOfMonth()->toDateString()])
            ->groupBy('b.id', 'b.nama_barang', 'k.satuan')
            ->selectRaw('b.id, b.nama_barang, k.satuan, SUM(pb.jumlah) as jumlah')
            ->orderByDesc('jumlah')->orderBy('b.nama_barang')->limit(5)->get();
    }

    /** Transaksi terbaru dari semua jenis yang boleh dilihat, digabung dan diurutkan waktu pencatatan. */
    public static function transaksiTerbaru(User $u): Collection
    {
        $bisa = fn (string $izin) => HakAksesGudang::boleh($u, $izin);
        $baris = collect();

        foreach ([
            ['penjualan.lihat', Penjualan::whereNotNull('customer_id')->with('customer:id,nama'), 'Penjualan'],
            ['barang_keluar.lihat', Penjualan::whereNull('customer_id'), 'Barang keluar'],
            ['pembelian.lihat', Pembelian::whereNull('kegiatan')->with('supplier:id,nama'), 'Pembelian'],
            ['barang_masuk.lihat', Pembelian::whereNotNull('kegiatan'), 'Barang masuk'],
        ] as [$izin, $query, $jenis]) {
            if (! $bisa($izin)) {
                continue;
            }
            $keluar = in_array($jenis, ['Penjualan', 'Barang keluar'], true);
            foreach ($query->with('user:id,name')->latest('id')->limit(self::BATAS_DAFTAR)->get() as $t) {
                $baris->push([
                    'jenis' => $jenis,
                    'keluar' => $keluar,
                    'nama' => match ($jenis) {
                        'Penjualan' => $t->customer->nama ?? 'Tanpa customer',
                        'Pembelian' => $t->supplier->nama ?? 'Tanpa supplier',
                        default => ucfirst((string) ($t->kegiatan ?: 'Teknisi')),
                    },
                    'oleh' => $t->user->name ?? '-',
                    'tanggal' => $keluar ? $t->tanggal_penjualan : $t->tanggal_pembelian,
                    'total' => (int) $t->total_harga,
                    // Barang keluar/masuk teknisi tidak punya halaman detail sendiri.
                    'url' => match ($jenis) {
                        'Penjualan' => route('penjualan.show', $t->id),
                        'Pembelian' => route('pembelian.show', $t->id),
                        'Barang keluar' => route('penjualan.indexBarangKeluar'),
                        default => route('pembelian.indexBarangMasuk'),
                    },
                    'waktu' => (string) $t->created_at,
                ]);
            }
        }

        return $baris->sortBy([['waktu', 'desc'], ['tanggal', 'desc']])->take(self::BATAS_DAFTAR)->values();
    }

    /** Pengaju: miliknya sendiri yang terbaru. Penyetuju: yang masih menunggu, paling lama dulu. Null = tidak berizin. */
    public static function pengajuan(User $u): ?Collection
    {
        if (HakAksesGudang::boleh($u, 'transaksi.setujui')) {
            return PengajuanTransaksi::statusMenunggu()->with('user:id,name')->orderBy('id')->limit(self::BATAS_DAFTAR)->get();
        }
        if (HakAksesGudang::boleh($u, 'penjualan.ajukan', 'pembelian.ajukan')) {
            return PengajuanTransaksi::where('user_id', $u->id)->latest('id')->limit(self::BATAS_DAFTAR)->get();
        }

        return null;
    }

    public static function salam(): string
    {
        $jam = now()->hour;

        return match (true) { $jam < 4 => 'Selamat malam', $jam < 11 => 'Selamat pagi', $jam < 15 => 'Selamat siang', $jam < 18 => 'Selamat sore', default => 'Selamat malam' };
    }
}
