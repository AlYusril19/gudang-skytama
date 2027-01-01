<?php

namespace App\Http\Controllers;

use App\Exceptions\PembayaranDitolak;
use App\Exceptions\StokTidakCukup;
use App\Support\Pembayaran;
use App\Support\TransaksiGudang;
use App\Support\HakAksesGudang;
use App\Support\KondisiStok;
use App\Http\Controllers\Concerns\RecordsOncePerLaporan;
use App\Models\Barang;
use App\Models\Customer;
use App\Models\Penjualan;
use App\Models\PenjualanBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PenjualanController extends Controller
{
    use RecordsOncePerLaporan;

    /** Jumlah baris per halaman pada daftar penjualan / barang keluar. */
    private const PER_PAGE = 100;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $route = route('penjualan.index');
        $titleSearch = 'Search Penjualan (cust)';
        $search = trim((string) $request->input('search'));

        // Pencarian dibungkus satu grup agar OR tidak membatalkan filter customer_id.
        $penjualan = Penjualan::with('customer', 'user', 'penjualanBarang.barang')
                    ->with(['komentar' => fn ($k) => $k->latest()->latest('id')->with('user:id,name,photo')])
                    ->whereNotNull('customer_id')
                    ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                        $q->whereHas('customer', fn ($c) => $c->where('nama', 'like', "%{$search}%"))
                          ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                          ->orWhere('tanggal_penjualan', 'like', "%{$search}%");
                    }))
                    ->orderBy('tanggal_penjualan', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->paginate(self::PER_PAGE)
                    ->withQueryString();

        // Kirim hasil ke view
        $bayar = $this->bayarUntukDaftar($penjualan);
        return view('penjualan.index_penjualan', compact('penjualan', 'route', 'titleSearch', 'bayar'));
    }

    /** Status bayar per penjualan (null = user tidak punya izin melihat pembayaran). */
    private function bayarUntukDaftar($penjualan): ?array
    {
        return HakAksesGudang::boleh(auth()->user(), 'pembayaran.lihat')
            ? Pembayaran::untukBanyak(Pembayaran::PENJUALAN, $penjualan->pluck('id'))
            : null;
    }

    public function indexBarangKeluar(Request $request)
    {
        $route = route('penjualan.indexBarangKeluar');
        $titleSearch = 'Search Kegiatan';
        $search = trim((string) $request->input('search'));

        // Barang keluar kegiatan teknisi: customer kosong, kegiatan terisi.
        $penjualan = Penjualan::with('customer', 'user', 'penjualanBarang.barang')
                    ->whereNotNull('kegiatan')
                    ->whereNull('customer_id')
                    ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                        $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                          ->orWhere('tanggal_penjualan', 'like', "%{$search}%")
                          ->orWhere('kegiatan', 'like', "%{$search}%")
                          ->orWhere('laporan_id', $search);
                    }))
                    ->orderBy('tanggal_penjualan', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->paginate(self::PER_PAGE)
                    ->withQueryString();

        // Kirim hasil ke view
        return view('penjualan.index_barang_keluar', compact('penjualan', 'route', 'titleSearch'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $barang = Barang::where('status', 'aktif')->orderBy('nama_barang', 'asc')->get();
        $customers = Customer::aktif()->orderBy('nama')->get(); // customer arsip tidak ditawarkan
        return view('penjualan.create_penjualan', compact('barang', 'customers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => ['required', \Illuminate\Validation\Rule::exists('customers', 'id')->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', Customer::ARSIP))],
            'barang_ids' => 'required|array',
            'barang_ids.*' => 'exists:barang,id',
            'jumlah' => 'required|array',
            'jumlah.*' => 'integer|min:1',
            'kondisi' => 'nullable|array', // v1.8: sejajar barang_ids; kosong = normal (stok baru)
            'kondisi.*' => 'nullable|in:' . implode(',', KondisiStok::KELUAR),
            'tanggal_penjualan' => 'required|date',
        ]);

        try {
            DB::beginTransaction();

            // v1.13: logika simpan dipindah ke TransaksiGudang (dipakai juga saat menyetujui pengajuan operator)
            TransaksiGudang::catatPenjualan(
                auth()->user()->id,
                $request->customer_id,
                $request->tanggal_penjualan,
                $request->barang_ids,
                $request->jumlah,
                $request->kondisi ?? []
            );

            DB::commit();
            return redirect()->route('penjualan.index')->with('success', 'Penjualan berhasil disimpan.');
        } catch (StokTidakCukup $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // v1.14: detail + diskusi. Sebelumnya halaman kosong; tidak dipakai API.
        $penjualan = Penjualan::with('customer', 'user', 'penjualanBarang.barang')->findOrFail($id);

        return view('penjualan.show_penjualan', compact('penjualan'));
    }

    /** Struk siap cetak, hanya untuk penjualan lunas (v1.16.4). Hanya membaca data. */
    public function struk(string $id)
    {
        $penjualan = Penjualan::with('customer', 'user', 'penjualanBarang.barang')->findOrFail($id);
        $tagihan = Pembayaran::untuk($penjualan);
        if ($alasan = Pembayaran::alasanTanpaStruk($tagihan)) {
            return redirect()->route('penjualan.show', $penjualan->id)->with('error', $alasan);
        }
        $pembayaran = Pembayaran::riwayat($penjualan)->filter->sah();

        return view('penjualan.struk', compact('penjualan', 'tagihan', 'pembayaran'));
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
        try {
            DB::beginTransaction();

            // Temukan data penjualan (dikunci supaya tidak berpapasan dengan pencatatan pembayaran)
            $penjualan = Penjualan::lockForUpdate()->findOrFail($id);
            $user = auth()->user();
            if (! HakAksesGudang::boleh($user, 'transaksi.hapus_semua')) { // v1.7: dulu role == superadmin; kini izin (bawaan hanya superadmin)
                if ($penjualan->user_id != $user->id) {
                    DB::rollBack();
                    return redirect()->back()->with('error', 'Data gagal dihapus karena berkaitan dengan user lain, silahkan hubungi user yang bersangkutan');
                }
            }

            Pembayaran::pastikanTanpaUang($penjualan); // v1.15
            if ($alasan = \App\Support\PemakaianPenjualan::alasanTidakBisaDihapus($penjualan)) {
                throw new PembayaranDitolak('Tidak bisa dihapus: ' . implode('; ', $alasan) . '.');
            }
            $this->hapusDanKembalikanStok($penjualan);

            DB::commit();

            return redirect()->back()->with('success', 'Data berhasil dihapus: ');
        } catch (PembayaranDitolak $e) {
            DB::rollBack();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function getStok($id)
    {
        // Temukan barang berdasarkan ID
        $barang = Barang::find($id);

        // Jika barang ditemukan, kembalikan data stok dalam format JSON
        // v1.8: ?kondisi=second mengembalikan stok second (tanpa query = stok normal seperti dulu)
        if ($barang) {
            $kondisi = KondisiStok::normalisasi(request('kondisi'));
            return response()->json([
                'stok' => $barang->{KondisiStok::kolom(in_array($kondisi, KondisiStok::KELUAR, true) ? $kondisi : KondisiStok::NORMAL)}
            ]);
        } else {
            return response()->json(['error' => 'Barang tidak ditemukan'], 404);
        }
    }

    public function getHargaJual(Request $request)
    {
        // Ambil barang_id dan jumlah dari request
        $barangId = $request->input('barang_id');
        $jumlah = $request->input('jumlah');

        // Temukan barang berdasarkan barang_id
        $barang = Barang::find($barangId);
        if ($barang) {
            // Hitung total harga
            $kondisi = KondisiStok::normalisasi($request->input('kondisi')); // v1.8: second memakai harga_second
            $totalHarga = KondisiStok::hargaJual($barang, $kondisi) * $jumlah;

            // Format ke rupiah
            $totalHargaFormatted = formatRupiah($totalHarga);

            // Kembalikan hasil sebagai JSON
            return response()->json(['total_harga' => $totalHargaFormatted]);
        }

        return response()->json(['harga_jual' => formatRupiah(0)], 404); // Jika barang tidak ditemukan
    }

    /*  */
    /* SEND API */
    /*  */
    public function storeApi(Request $request)
    {
        // Validasi data yang dikirim dari web baru
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'barang' => 'required|array',
            'barang.*.id' => 'required|exists:barang,id',
            'barang.*.jumlah' => 'required|integer|min:1',
            'barang.*.kondisi' => 'nullable|in:' . implode(',', KondisiStok::KELUAR), // v1.8, opsional: kosong = normal
            'kegiatan' => 'required',
            'tanggal_penjualan' => 'required',
            'customer_id' => 'nullable',
            'laporan_id' => 'required',
        ]);

        try {
            // Mulai transaksi database
            DB::beginTransaction();

            // Satu laporan cukup dicatat sekali (cegah stok terpotong dua kali saat Accept terkirim ulang)
            $this->kunciBarang($request->barang);
            $sudahAda = Penjualan::with('penjualanBarang')
                ->where('laporan_id', $request->laporan_id)
                ->lockForUpdate()
                ->first();

            if ($sudahAda) {
                if ($this->isiSama($request->barang, $sudahAda->penjualanBarang)) {
                    DB::commit();

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Penjualan untuk laporan ini sudah tercatat sebelumnya, tidak dicatat ulang.',
                        'data' => $sudahAda->withoutRelations(),
                        'duplikat' => true,
                    ], 200);
                }

                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => "Laporan #{$request->laporan_id} sudah tercatat di gudang (penjualan #{$sudahAda->id}) dengan barang berbeda. Batalkan data lama dulu sebelum mencatat ulang.",
                ], 409);
            }

            // Simpan data penjualan utama
            $penjualan = Penjualan::create([
                'user_id' => $request->user_id,
                'kegiatan' => $request->kegiatan,
                'customer_id' => $request->customer_id, // Jika tidak ada customer, diisi null
                'tanggal_penjualan' => $request->tanggal_penjualan,
                'laporan_id' => $request->laporan_id,
            ]);

            $totalHarga = 0;

            // Looping untuk setiap barang yang dikirim dari web baru
            foreach ($request->barang as $barangData) {
                $barang = Barang::lockForUpdate()->findOrFail($barangData['id']);
                // v1.8: kondisi second memotong stok_second; kosong/normal = stok seperti dulu
                $kondisi = KondisiStok::normalisasi($barangData['kondisi'] ?? null);
                $kolom = KondisiStok::kolom($kondisi);

                // Cek stok barang apakah mencukupi
                if ($barang->{$kolom} < $barangData['jumlah']) {
                    // Jika stok tidak cukup, rollback transaksi (header yang sudah dibuat ikut batal)
                    DB::rollBack();
                    $jenisStok = $kondisi === KondisiStok::NORMAL ? 'Stok' : 'Stok ' . $kondisi;
                    return response()->json([
                        'status' => 'error',
                        'message' => "{$jenisStok} barang {$barang->nama_barang} tidak mencukupi. Stok tersedia: {$barang->{$kolom}}, jumlah diminta: {$barangData['jumlah']}"
                    ], 400);
                }

                if ($request->kegiatan === 'mitra') {
                    $hargaJual = KondisiStok::hargaJual($barang, $kondisi);
                } else {
                    $hargaJual = $barang->harga_beli;
                }
                // Simpan detail penjualan barang
                $penjualan->PenjualanBarang()->create([
                    'penjualan_id' => $penjualan->id,
                    'barang_id' => $barangData['id'],
                    'jumlah' => $barangData['jumlah'],
                    'kondisi' => $kondisi,
                    'harga_jual' => $hargaJual,
                ]);

                // Update stok barang
                $barang->{$kolom} -= $barangData['jumlah'];
                $barang->terjual += $barangData['jumlah'];
                $barang->populer += 1;
                $barang->save();

                // Hitung total harga penjualan
                $totalHarga += KondisiStok::hargaJual($barang, $kondisi) * $barangData['jumlah'];
            }

            // Simpan total harga di penjualan
            $penjualan->total_harga = $totalHarga;
            $penjualan->save();

            // Commit transaksi
            DB::commit();

            // Berikan respon sukses
            return response()->json([
                'status' => 'success',
                'message' => 'Penjualan berhasil disimpan.',
                'data' => $penjualan
            ], 201);

        } catch (\Exception $e) {
            // Rollback jika ada error
            DB::rollBack();

            // Berikan respon gagal
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroyApi(Request $request)
    {
        try {
            DB::beginTransaction();

            // Ambil data created_at dan user_id dari request
            $laporanId = $request->laporan_id;

            // Temukan data penjualan berdasarkan laporan_id
            $penjualan = Penjualan::where('laporan_id', $laporanId)
                                ->first();

            // Jika penjualan tidak ditemukan, kembalikan response error
            if (!$penjualan) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Data penjualan tidak ditemukan atau bukan milik user yang bersangkutan.'
                ], 404); // 404 Not Found
            }

            $this->hapusDanKembalikanStok($penjualan);

            DB::commit();

            // Response sukses
            return response()->json([
                'success' => true,
                'message' => 'Data penjualan berhasil dihapus.'
            ], 200); // 200 OK
        } catch (\Exception $e) {
            DB::rollBack();
            // Response error
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500); // 500 Internal Server Error
        }
    }

    public function getPenjualanApi(string $id) {
        // Temukan data penjualan berdasarkan created_at dan user_id
        $penjualan = Penjualan::with('penjualanBarang.barang.kategori')
                            ->where('laporan_id', $id)
                            ->first();
        return response()->json($penjualan);
    }

    public function getPenjualanMitraApi(Request $request, string $customerId) {
        // Jika ada filter bulan dan tahun dari request, gunakan itu
        $bulanDipilih = $request->input('bulan');
        $tahunDipilih = $request->input('tahun');

        $penjualan = Penjualan::with('penjualanBarang.barang.kategori')
                            ->where('customer_id', $customerId)
                            ->whereNull('kegiatan')
                            ->whereYear('tanggal_penjualan', $tahunDipilih)
                            ->WhereMonth('tanggal_penjualan', $bulanDipilih)
                            ->get();
        // true = tetap ditagih gudang (mis. sudah dibayar di sini sebelum customernya jadi mitra); teknisi melewatinya
        $milikGudang = \App\Support\Pembayaran::untukBanyak(\App\Support\Pembayaran::PENJUALAN, $penjualan->pluck('id'));
        $penjualan->each(fn ($p) => $p->setAttribute('ditagih_gudang', isset($milikGudang[$p->id])));

        return response()->json($penjualan);
    }

    public function getPenjualanApiById(string $id) {
        // Temukan data penjualan berdasarkan created_at dan user_id
        $penjualan = Penjualan::with('penjualanBarang.barang.kategori')
                            ->findOrFail($id);
        return response()->json($penjualan);
    }

    /** GET /api/get-penjualan-by-ids?ids=1,2,3 — beberapa penjualan sekaligus (pengganti loop get-penjualan-by-id). */
    public function getPenjualanApiByIds(Request $request)
    {
        $ids = collect(explode(',', (string) $request->input('ids')))
            ->map(fn ($id) => (int) trim($id))
            ->filter()
            ->unique()
            ->take(200)
            ->values();

        $penjualan = $ids->isEmpty()
            ? collect()
            : Penjualan::with('penjualanBarang.barang.kategori')->whereIn('id', $ids)->get();

        return response()->json($penjualan);
    }

    /**
     * Kembalikan stok setiap barang di penjualan lalu hapus detail & header.
     * Dipakai destroy (web) dan destroyApi; harus dipanggil di dalam transaksi.
     */
    private function hapusDanKembalikanStok(Penjualan $penjualan): void
    {
        foreach ($penjualan->penjualanBarang as $detail) {
            $barang = Barang::lockForUpdate()->find($detail->barang_id);
            if ($barang) {
                // Kembalikan ke kolom stok sesuai kondisi saat dicatat (data lama = normal)
                $barang->{KondisiStok::kolom(KondisiStok::normalisasi($detail->kondisi))} += $detail->jumlah;
                $barang->terjual = max(0, $barang->terjual - $detail->jumlah);
                $barang->save();
            }
        }

        $penjualan->penjualanBarang()->delete();
        $penjualan->delete();
    }
}
