<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Support\HakAksesGudang;
use App\Support\KondisiStok;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Panel stok rusak & second (v1.8): daftar stok per kondisi, mutasi antar kondisi
 * (tambah second, perbaikan rusak → second, tandai rusak, afkir, kurangi second), harga second.
 * Barang hilang punya halaman sendiri (BarangHilangController) tetapi memakai tabel mutasi yang sama.
 */
class StokKondisiController extends Controller
{
    private const PER_PAGE = 100;

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $semua = $request->boolean('semua');

        // Bawaan: hanya barang yang punya stok second/rusak; centang "semua" atau cari untuk barang lain
        $barangs = Barang::with('kategori')
            ->where('status', '!=', Barang::STATUS_ARSIP)
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('nama_barang', 'like', "%{$search}%")->orWhere('kode_barang', 'like', "%{$search}%");
            }))
            ->when($search === '' && ! $semua, fn ($q) => $q->where(fn ($w) => $w->where('stok_second', '>', 0)->orWhere('stok_rusak', '>', 0)))
            ->orderBy('nama_barang')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $mutasi = MutasiStok::with('barang', 'user')
            ->where('jenis', '!=', 'hilang')
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'hal_mutasi')
            ->withQueryString();

        $pilihanBarang = Barang::where('status', '!=', Barang::STATUS_ARSIP)->orderBy('nama_barang')
            ->get(['id', 'nama_barang', 'stok', 'stok_second', 'stok_rusak']);
        $jenis = collect(KondisiStok::JENIS)->except('hilang');

        return view('barang.index_stok_kondisi', compact('barangs', 'mutasi', 'pilihanBarang', 'jenis', 'search', 'semua'));
    }

    public function store(Request $request)
    {
        $jenisBoleh = array_keys(collect(KondisiStok::JENIS)->except('hilang')->all());
        $request->validate([
            'jenis' => 'required|in:' . implode(',', $jenisBoleh),
            'barang_id' => 'required|exists:barang,id',
            'jumlah' => 'required|integer|min:1',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string|max:500',
        ]);

        $aturan = KondisiStok::JENIS[$request->jenis];

        return $this->dalamTransaksi(function () use ($request, $aturan) {
            KondisiStok::catat(Barang::findOrFail($request->barang_id), $request->jenis, $aturan['dari'], $aturan['ke'],
                (int) $request->jumlah, auth()->id(), $request->tanggal, $request->keterangan);

            return redirect()->route('stok-kondisi.index')->with('success', $aturan['label'] . ' berhasil dicatat.');
        });
    }

    /** Atur harga jual second (kosong = pakai harga jual biasa). */
    public function hargaSecond(Request $request, Barang $barang)
    {
        $request->validate(['harga_second' => 'nullable|numeric|min:0']);
        $barang->harga_second = $request->filled('harga_second') ? $request->harga_second : null;
        $barang->save();

        return redirect()->back()->with('success', "Harga second {$barang->nama_barang} disimpan.");
    }

    public function destroy(MutasiStok $mutasi)
    {
        if ($mutasi->jenis === 'hilang') {
            abort(404);
        }

        return $this->hapusMutasi($mutasi);
    }

    /** Hapus mutasi milik sendiri (atau semua dengan izin transaksi.hapus_semua), stok dikembalikan. */
    protected function hapusMutasi(MutasiStok $mutasi)
    {
        $user = auth()->user();
        if (! HakAksesGudang::boleh($user, 'transaksi.hapus_semua') && $mutasi->user_id != $user->id) {
            return redirect()->back()->with('error', 'Data gagal dihapus karena berkaitan dengan user lain, silahkan hubungi user yang bersangkutan');
        }

        return $this->dalamTransaksi(function () use ($mutasi) {
            KondisiStok::batalkan($mutasi);

            return redirect()->back()->with('success', 'Data berhasil dihapus, stok dikembalikan.');
        });
    }

    protected function dalamTransaksi(callable $kerja)
    {
        try {
            DB::beginTransaction();
            $hasil = $kerja();
            DB::commit();

            return $hasil;
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()->withInput()->with('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}
