<?php

namespace App\Http\Controllers;

use App\Models\AsetBulanan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Support\AsetGudang;
use App\Support\Beranda;
use App\Support\HakAksesGudang;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminBerandaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?? auth()->user();
        // get tanggal sekarang
        $now = Carbon::now();

        // Jika ada filter bulan dan tahun dari request, gunakan itu.
        // Nilai di luar rentang (bulan=13, tahun=abc) dulu membuat Carbon meloncat ke tahun lain / error 500.
        $bulanDipilih = (int) $request->input('bulan', $now->month);
        $tahunDipilih = (int) $request->input('tahun', $now->year);
        if ($bulanDipilih < 1 || $bulanDipilih > 12) {
            $bulanDipilih = $now->month;
        }
        if ($tahunDipilih < 2000 || $tahunDipilih > $now->year + 1) {
            $tahunDipilih = $now->year;
        }

        // Rentang bulan terpilih & bulan sebelumnya. Memakai tanggal 1 + subMonthNoOverflow
        // (versi lama salah bulan saat dibuka tanggal 29-31) dan whereBetween agar index terpakai.
        $awalBulan = Carbon::createFromDate($tahunDipilih, $bulanDipilih, 1)->startOfMonth();
        $rentangSekarang = [$awalBulan->toDateString(), $awalBulan->copy()->endOfMonth()->toDateString()];
        $rentangSebelumnya = [
            $awalBulan->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
            $awalBulan->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
        ];

        // Get pembelian sekarang
        $pembelianSekarang = Pembelian::whereBetween('tanggal_pembelian', $rentangSekarang)
            ->whereNull('kegiatan')
            ->sum('total_harga');

        // Get pembelian sebelumnya
        $pembelianSebelumnya = Pembelian::whereBetween('tanggal_pembelian', $rentangSebelumnya)
            ->whereNull('kegiatan')
            ->sum('total_harga');

        // Banding pembelian sekarang dan sebelumnya
        $bandingPembelian = $this->persen($pembelianSekarang, $pembelianSebelumnya);

        // Get penjualan sekarang
        $penjualanSekarang = Penjualan::whereBetween('tanggal_penjualan', $rentangSekarang)
            ->where('customer_id', '!=', null)
            ->sum('total_harga');

        // Get penjualan sebelumnya
        $penjualanSebelumnya = Penjualan::whereBetween('tanggal_penjualan', $rentangSebelumnya)
            ->where('customer_id', '!=', null)
            ->sum('total_harga');

        // Get perbaikan sekarang
        $perbaikanSekarang = Penjualan::whereBetween('tanggal_penjualan', $rentangSekarang)
            ->where('kegiatan', 'perbaikan')
            ->sum('total_harga');

        // Get perbaikan sebelumnya
        $perbaikanSebelumnya = Penjualan::whereBetween('tanggal_penjualan', $rentangSebelumnya)
            ->where('kegiatan', 'perbaikan')
            ->sum('total_harga');

        // Aset & kerugian (v1.8.1). Aset = stok normal saja (rusak/second/hilang tidak dihitung).
        // Bulan yang sudah lewat memakai angka yang dikunci (aset_bulanan) bila ada; bulan berjalan = nilai live.
        $periode = $awalBulan->format('Y-m');
        $asetTerkunci = $awalBulan->lessThan($now->copy()->startOfMonth())
            ? AsetBulanan::where('periode', $periode)->first()
            : null;
        $aset = $asetTerkunci ? $asetTerkunci->toArray() : AsetGudang::hitung($awalBulan);
        $totalAsset = (float) $aset['total_aset'];

        // Bandingkan dengan aset terkunci bulan sebelumnya (acuan bulanan); null bila belum ada kunci.
        $asetSebelumnya = AsetBulanan::where('periode', $awalBulan->copy()->subMonthNoOverflow()->format('Y-m'))->first();
        $bandingAsset = $asetSebelumnya ? $this->persen($totalAsset, (float) $asetSebelumnya->total_aset) : null;

        // Banding penjualan sekarang dan sebelumnya
        $bandingPenjualan = $this->persen($penjualanSekarang, $penjualanSebelumnya);

        // Banding perbaikan sekarang dan sebelumnya
        $bandingPerbaikan = $this->persen($perbaikanSekarang, $perbaikanSebelumnya);

        return view('admin.beranda', [
            'pembelianSekarang' => $pembelianSekarang,
            'bandingPembelian' => $bandingPembelian,
            'penjualanSekarang' => $penjualanSekarang,
            'bandingPenjualan' => $bandingPenjualan,
            'bandingPerbaikan' => $bandingPerbaikan,
            'perbaikanSekarang' => $perbaikanSekarang,
            'totalAsset' => $totalAsset,
            'bandingAsset' => $bandingAsset,
            'asetTerkunci' => $asetTerkunci,
            'bulanLewat' => $awalBulan->lessThan($now->copy()->startOfMonth()),
            'totalRusak' => (float) $aset['total_rusak'],
            'jumlahRusak' => (int) $aset['jumlah_rusak'],
            'totalHilang' => (float) $aset['total_hilang'],
            'jumlahHilang' => (int) $aset['jumlah_hilang'],
            'bulanDipilih' => $bulanDipilih,
            'tahunDipilih' => $tahunDipilih,
            'awalBulan' => $awalBulan,
            'jumlahStok' => (int) $aset['jumlah_stok'],
            'jumlahBarang' => (int) $aset['jumlah_barang'],
            // v1.16.1: bagian lain mengikuti izin user (Support/Beranda); null = tidak berizin, tidak ditampilkan
            'aksiCepat' => Beranda::aksiCepat($user),
            'perluTindakan' => Beranda::perluTindakan($user),
            'tren' => HakAksesGudang::boleh($user, 'penjualan.lihat', 'pembelian.lihat') ? Beranda::tren($user, $awalBulan) : null,
            'terlaris' => HakAksesGudang::boleh($user, 'barang.lihat') ? Beranda::barangTerlaris($awalBulan) : null,
            'stokMenipis' => HakAksesGudang::boleh($user, 'barang.lihat') ? Beranda::stokMenipis() : null,
            'pengajuan' => Beranda::pengajuan($user),
            'transaksiTerbaru' => HakAksesGudang::boleh($user, 'penjualan.lihat', 'barang_keluar.lihat', 'pembelian.lihat', 'barang_masuk.lihat')
                ? Beranda::transaksiTerbaru($user) : null,
        ]);
    }


    /**
     * Persen perubahan terhadap bulan sebelumnya. null = bulan sebelumnya 0 tapi sekarang ada nilai
     * (tidak bisa dihitung; dulu tampil "0%" naik yang menyesatkan).
     */
    private function persen($sekarang, $sebelumnya): ?float
    {
        if ((float) $sebelumnya == 0.0) {
            return (float) $sekarang == 0.0 ? 0.0 : null;
        }

        return round(($sekarang - $sebelumnya) / $sebelumnya * 100, 2);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
