<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Support\KondisiStok;
use Illuminate\Http\Request;

/**
 * Barang hilang (v1.8), dicatat dari panel gudang saja. Disimpan di mutasi_stok jenis 'hilang':
 * stok kondisi asal (normal/second/rusak) berkurang; hapus catatan → stok kembali.
 * Nilai kerugian = harga_beli saat dicatat × jumlah.
 */
class BarangHilangController extends StokKondisiController
{
    private const PER_PAGE = 100;

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');

        $query = MutasiStok::with('barang', 'user')
            ->where('jenis', 'hilang')
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->whereHas('barang', fn ($b) => $b->where('nama_barang', 'like', "%{$search}%"))
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                  ->orWhere('keterangan', 'like', "%{$search}%");
            }))
            ->when($dari, fn ($q) => $q->whereDate('tanggal', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('tanggal', '<=', $sampai));

        $totalKerugian = (clone $query)->sum(\DB::raw('harga_beli * jumlah'));
        $hilang = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(self::PER_PAGE)->withQueryString();

        $pilihanBarang = Barang::where('status', '!=', Barang::STATUS_ARSIP)->orderBy('nama_barang')
            ->get(['id', 'nama_barang', 'stok', 'stok_second', 'stok_rusak']);

        return view('barang.index_barang_hilang', compact('hilang', 'pilihanBarang', 'totalKerugian', 'search', 'dari', 'sampai'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'barang_id' => 'required|exists:barang,id',
            'dari' => 'required|in:' . implode(',', array_keys(KondisiStok::KOLOM)),
            'jumlah' => 'required|integer|min:1',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string|max:500',
        ]);

        return $this->dalamTransaksi(function () use ($request) {
            KondisiStok::catat(Barang::findOrFail($request->barang_id), 'hilang', $request->dari, null,
                (int) $request->jumlah, auth()->id(), $request->tanggal, $request->keterangan);

            return redirect()->route('barang-hilang.index')->with('success', 'Barang hilang berhasil dicatat, stok dikurangi.');
        });
    }

    public function destroy(MutasiStok $mutasi)
    {
        if ($mutasi->jenis !== 'hilang') {
            abort(404);
        }

        return $this->hapusMutasi($mutasi);
    }
}
