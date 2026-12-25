<?php

namespace App\Http\Controllers;

use App\Exceptions\PembayaranDitolak;
use App\Support\Pembayaran;
use App\Support\TransaksiGudang;
use App\Support\HakAksesGudang;
use App\Support\KondisiStok;
use App\Http\Controllers\Concerns\RecordsOncePerLaporan;
use App\Models\Barang;
use App\Models\Pembelian;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PembelianController extends Controller
{
    use RecordsOncePerLaporan;

    /** Jumlah baris per halaman pada daftar pembelian / barang masuk. */
    private const PER_PAGE = 100;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $route = route('pembelian.index');
        $titleSearch = 'Search Pembelian (suplier)';
        $search = trim((string) $request->input('search'));

        // Pencarian dibungkus satu grup agar OR tidak membatalkan filter kegiatan.
        // 'user' ikut di-eager load karena view menampilkannya per baris.
        $pembelians = Pembelian::with('supplier', 'user', 'pembelianBarang.barang')->with(['komentar' => fn ($k) => $k->latest()->latest('id')->with('user:id,name,photo')])
                    ->whereNull('kegiatan')
                    ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                        $q->whereHas('supplier', fn ($sup) => $sup->where('nama', 'like', "%{$search}%"))
                          ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                          ->orWhere('tanggal_pembelian', 'like', "%{$search}%");
                    }))
                    ->orderBy('tanggal_pembelian', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->paginate(self::PER_PAGE)
                    ->withQueryString();

        // Kirim hasil ke view
        // Status bayar per pembelian (null = user tidak punya izin melihat pembayaran)
        $bayar = HakAksesGudang::boleh(auth()->user(), 'pembayaran.lihat')
            ? Pembayaran::untukBanyak(Pembayaran::PEMBELIAN, $pembelians->pluck('id'))
            : null;
        return view('pembelian.index_pembelian', compact('pembelians', 'route', 'titleSearch', 'bayar'));
    }

    public function indexBarangMasuk(Request $request)
    {
        $route = route('pembelian.indexBarangMasuk');
        $titleSearch = 'Search kegiatan';
        $search = trim((string) $request->input('search'));

        $pembelians = Pembelian::with('user', 'pembelianBarang.barang')
                    ->whereNotNull('kegiatan')
                    ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                        $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                          ->orWhere('tanggal_pembelian', 'like', "%{$search}%")
                          ->orWhere('kegiatan', 'like', "%{$search}%")
                          ->orWhere('laporan_id', $search);
                    }))
                    ->orderBy('tanggal_pembelian', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->paginate(self::PER_PAGE)
                    ->withQueryString();

        // Kirim hasil ke view
        return view('pembelian.index_barang_masuk', compact('pembelians', 'route', 'titleSearch'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $suppliers = Supplier::all();
        $barang = Barang::where('status', 'aktif')->orderBy('nama_barang', 'asc')->get();
        return view('pembelian.create_pembelian', compact('barang', 'suppliers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'supplier_id' => 'required|exists:supplier,id',
            'barang_ids' => 'required|array',
            'barang_ids.*' => 'exists:barang,id',
            'jumlah' => 'required|array',
            'jumlah.*' => 'integer|min:1',
            'harga_beli' => 'required|array',
            'harga_beli.*' => 'integer',
            'tanggal_pembelian' => 'required'
        ]);

        try {
            DB::beginTransaction();

            // v1.13: logika simpan dipindah ke TransaksiGudang (dipakai juga saat menyetujui pengajuan operator)
            TransaksiGudang::catatPembelian(
                auth()->user()->id,
                $request->supplier_id,
                $request->tanggal_pembelian,
                $request->barang_ids,
                $request->jumlah,
                $request->harga_beli
            );

            DB::commit();
            return redirect()->route('pembelian.index')->with('success', 'Pembelian berhasil disimpan.');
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
        $pembelian = Pembelian::with('supplier', 'user', 'pembelianBarang.barang')->findOrFail($id);

        return view('pembelian.show_pembelian', compact('pembelian'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $pembelian = Pembelian::findOrFail($id);
        if ($pembelian->user_id != auth()->user()->id) {
            return redirect()->back()->with('error', 'Data tidak dapat diedit karena berkaitan dengan user lain, silahkan hubungi user yang bersangkutan');
        }
        // dd($pembelian->pembelianBarang);
        $suppliers = Supplier::all();
        $barang = Barang::where('status', 'aktif')->orderBy('nama_barang', 'asc')->get();
        return view('pembelian.edit_pembelian', compact('barang', 'suppliers', 'pembelian'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'supplier_id' => 'required|exists:supplier,id',
            'barang_ids' => 'required|array',
            'barang_ids.*' => 'exists:barang,id',
            'jumlah' => 'required|array',
            'jumlah.*' => 'integer|min:1',
            'harga_beli' => 'required|array',
            'harga_beli.*' => 'integer',
            'tanggal_pembelian' => 'required'
        ]);

        try {
            DB::beginTransaction();

            // Cari data pembelian berdasarkan ID
            $pembelian = Pembelian::lockForUpdate()->findOrFail($id);
            $pembelian->update([
                'supplier_id' => $request->supplier_id,
                'tanggal_pembelian' => $request->tanggal_pembelian,
            ]);

            // Tarik kembali stok dari detail lama, lalu simpan detail baru
            $this->kurangiStokDanHapusDetail($pembelian);
            $this->simpanDetailPembelian($pembelian, $request);

            // v1.15: total baru tidak boleh lebih kecil dari uang yang sudah dibayarkan ke supplier
            if (($dibayar = Pembayaran::dibayarTerkunci($pembelian)) > (int) $pembelian->total_harga) {
                throw new PembayaranDitolak('Total baru lebih kecil dari yang sudah dibayar (' . formatRupiah($dibayar) . '). Catat pengembalian uangnya dulu.');
            }

            DB::commit();
            return redirect()->route('pembelian.index')->with('success', 'Pembelian berhasil diperbarui.');
        } catch (PembayaranDitolak $e) {
            DB::rollBack();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            // Temukan data pembelian (dikunci supaya tidak berpapasan dengan pencatatan pembayaran)
            $pembelian = Pembelian::lockForUpdate()->findOrFail($id);
            $user = auth()->user();

            if (! HakAksesGudang::boleh($user, 'transaksi.hapus_semua')) { // v1.7: dulu role == superadmin; kini izin (bawaan hanya superadmin)
                if ($pembelian->user_id != $user->id) {
                    DB::rollBack();
                    return redirect()->back()->with('error', 'Data gagal dihapus karena berkaitan dengan user lain, silahkan hubungi user yang bersangkutan');
                }
            }
            
            Pembayaran::pastikanTanpaUang($pembelian); // v1.15
            $this->kurangiStokDanHapusDetail($pembelian);
            $pembelian->delete();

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

    public function getHargaBeli(Request $request)
    {
        $barang = Barang::find($request->id);
        if ($barang) {
            return response()->json([
                'harga_beli' => $barang->harga_beli
            ]);
        }
        return response()->json(['error' => 'Barang tidak ditemukan'], 404);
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
            'barang.*.kondisi' => 'nullable|in:' . implode(',', KondisiStok::MASUK), // v1.8, opsional: kosong = normal
            'kegiatan' => 'required',
            'tanggal_pembelian' => 'required',
            'laporan_id' => 'required',
        ]);

        try {
            // Mulai transaksi database
            DB::beginTransaction();

            // Satu laporan cukup dicatat sekali (cegah stok bertambah dua kali saat Accept terkirim ulang)
            $this->kunciBarang($request->barang);
            $sudahAda = Pembelian::with('pembelianBarang')
                ->where('laporan_id', $request->laporan_id)
                ->lockForUpdate()
                ->first();

            if ($sudahAda) {
                if ($this->isiSama($request->barang, $sudahAda->pembelianBarang)) {
                    DB::commit();

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Barang kembali untuk laporan ini sudah tercatat sebelumnya, tidak dicatat ulang.',
                        'data' => $sudahAda->withoutRelations(),
                        'duplikat' => true,
                    ], 200);
                }

                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => "Laporan #{$request->laporan_id} sudah tercatat di gudang (pembelian #{$sudahAda->id}) dengan barang berbeda. Batalkan data lama dulu sebelum mencatat ulang.",
                ], 409);
            }

            // Simpan data pembelian utama
            $pembelian = Pembelian::create([
                'user_id' => $request->user_id,
                'kegiatan' => $request->kegiatan,
                'tanggal_pembelian' => $request->tanggal_pembelian,
                'laporan_id' => $request->laporan_id,
            ]);

            $totalHarga = 0;

            // Looping untuk setiap barang yang dikirim dari web baru
            foreach ($request->barang as $barangData) {
                $barang = Barang::lockForUpdate()->findOrFail($barangData['id']);
                // v1.8: normal → stok jual (seperti dulu); rusak → stok_rusak; second → stok_second
                $kondisi = KondisiStok::normalisasi($barangData['kondisi'] ?? null);

                // Simpan detail pembelian barang
                $pembelian->pembelianBarang()->create([
                    'pembelian_id' => $pembelian->id,
                    'barang_id' => $barangData['id'],
                    'jumlah' => $barangData['jumlah'],
                    'kondisi' => $kondisi,
                    'harga_beli' => $barang->harga_beli,
                ]);

                // Update stok barang sesuai kondisi
                $barang->{KondisiStok::kolom($kondisi)} += $barangData['jumlah'];
                $barang->save();

                // Hitung total harga pembelian
                $totalHarga += $barang->harga_beli * $barangData['jumlah'];
            }

            // Simpan total harga di pembelian
            $pembelian->total_harga = $totalHarga;
            $pembelian->save();

            // Commit transaksi
            DB::commit();

            // Berikan respon sukses
            return response()->json([
                'status' => 'success',
                'message' => 'Pembelian berhasil disimpan.',
                'data' => $pembelian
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

            // Temukan data pembelian berdasarkan laporan_id
            $pembelian = Pembelian::where('laporan_id', $laporanId)
                                ->first();

            // Jika pembelian tidak ditemukan, kembalikan response error
            if (!$pembelian) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Data pembelian tidak ditemukan.'
                ], 404); // 404 Not Found
            }

            $this->kurangiStokDanHapusDetail($pembelian);
            $pembelian->delete();

            DB::commit();

            // Response sukses
            return response()->json([
                'success' => true,
                'message' => 'Data pembelian berhasil dihapus.'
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

    public function getPembelianApi(string $id) {
        // Temukan data penjualan berdasarkan created_at dan user_id
        $pembelian = Pembelian::with('pembelianBarang.barang.kategori')
                            ->where('laporan_id', $id)
                            ->first();
        return response()->json($pembelian);
    }

    /**
     * Simpan detail pembelian dari form web (barang_ids[], jumlah[], harga_beli[]):
     * stok bertambah, harga_beli barang diperbarui, dan harga_jual mengikuti margin lama.
     * Dipakai store & update; harus dipanggil di dalam transaksi.
     */
    private function simpanDetailPembelian(Pembelian $pembelian, Request $request): void
    {
        TransaksiGudang::simpanDetailPembelian($pembelian, $request->barang_ids, $request->jumlah, $request->harga_beli);
    }

    /**
     * Tarik kembali stok dari setiap detail pembelian lalu hapus detailnya.
     * Header pembelian tidak dihapus di sini. Harus dipanggil di dalam transaksi.
     */
    private function kurangiStokDanHapusDetail(Pembelian $pembelian): void
    {
        foreach ($pembelian->pembelianBarang as $detail) {
            $barang = Barang::lockForUpdate()->find($detail->barang_id);
            if ($barang) {
                // Tarik dari kolom stok sesuai kondisi saat dicatat (pembelian supplier selalu normal)
                $barang->{KondisiStok::kolom(KondisiStok::normalisasi($detail->kondisi))} -= $detail->jumlah;
                $barang->save();
            }
        }

        $pembelian->pembelianBarang()->delete();
    }
}
