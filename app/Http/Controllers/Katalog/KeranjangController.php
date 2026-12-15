<?php

namespace App\Http\Controllers\Katalog;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Support\Katalog;
use Illuminate\Http\Request;

/**
 * Keranjang katalog (v1.9). Disimpan di session (bisa untuk tamu tanpa akun); harga & stok
 * selalu dihitung ulang dari database saat ditampilkan, jadi tidak bisa dimanipulasi dari browser.
 */
class KeranjangController extends Controller
{
    public function index()
    {
        return view('katalog.keranjang', self::isi());
    }

    public function tambah(Request $request)
    {
        $data = $request->validate([
            'barang_id' => 'required|integer',
            'jumlah' => 'nullable|integer|min:1|max:' . Katalog::MAKS_JUMLAH,
        ]);
        $barang = Barang::where('status', '!=', Barang::STATUS_ARSIP)->find($data['barang_id']);
        if (! $barang) {
            return back()->with('error', 'Barang tidak ditemukan.');
        }

        $keranjang = session(Katalog::KERANJANG, []);
        $tersedia = Katalog::tersedia($barang, Katalog::dipesan([$barang->id]));
        $baru = ($keranjang[$barang->id] ?? 0) + ($data['jumlah'] ?? 1);
        if ($tersedia <= 0) {
            return back()->with('error', "Stok {$barang->nama_barang} sedang habis.");
        }
        if ($baru > $tersedia) {
            $baru = $tersedia;
            session()->flash('error', "Jumlah {$barang->nama_barang} disesuaikan dengan stok tersedia ({$tersedia}).");
        }
        $keranjang[$barang->id] = $baru;
        session([Katalog::KERANJANG => $keranjang]);

        if ($request->boolean('beli')) {
            return redirect()->route('katalog.keranjang');
        }

        return back()->with('success', "{$barang->nama_barang} masuk keranjang.");
    }

    public function ubah(Request $request)
    {
        $data = $request->validate([
            'jumlah' => 'array',
            'jumlah.*' => 'integer|min:0|max:' . Katalog::MAKS_JUMLAH,
        ]);
        $keranjang = session(Katalog::KERANJANG, []);
        foreach ($data['jumlah'] ?? [] as $id => $jumlah) {
            if (! isset($keranjang[$id])) {
                continue;
            }
            if ((int) $jumlah <= 0) {
                unset($keranjang[$id]);
            } else {
                $keranjang[$id] = (int) $jumlah;
            }
        }
        session([Katalog::KERANJANG => $keranjang]);

        if ($request->boolean('lanjut')) {
            return redirect()->route('katalog.checkout');
        }

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function hapus(int $barang)
    {
        $keranjang = session(Katalog::KERANJANG, []);
        unset($keranjang[$barang]);
        session([Katalog::KERANJANG => $keranjang]);

        return back()->with('success', 'Barang dihapus dari keranjang.');
    }

    /**
     * Isi keranjang terkini: barang arsip/terhapus dibuang, jumlah dibandingkan stok tersedia.
     *
     * @return array{baris: array, subtotal: int, totalNormal: int, adaMasalah: bool, mitra: ?\App\Models\User, diskon: float}
     */
    public static function isi(): array
    {
        $keranjang = session(Katalog::KERANJANG, []);
        $mitra = Katalog::mitra();
        $diskon = Katalog::diskonUntuk($mitra);
        $barangs = Barang::with('galeri', 'kategori')->whereIn('id', array_keys($keranjang))
            ->where('status', '!=', Barang::STATUS_ARSIP)->get()->keyBy('id');
        $dipesan = Katalog::dipesan($barangs->keys()->all());

        $baris = [];
        $subtotal = 0;
        $totalNormal = 0;
        $adaMasalah = false;
        foreach ($keranjang as $id => $jumlah) {
            $barang = $barangs[$id] ?? null;
            if (! $barang) {
                unset($keranjang[$id]);
                continue;
            }
            $tersedia = Katalog::tersedia($barang, $dipesan);
            $harga = Katalog::harga($barang->harga_jual, $diskon);
            $kurang = $jumlah > $tersedia;
            $adaMasalah = $adaMasalah || $kurang;
            $baris[] = compact('barang', 'jumlah', 'tersedia', 'harga', 'kurang') + ['subtotal' => $harga * $jumlah];
            $subtotal += $harga * $jumlah;
            $totalNormal += (int) $barang->harga_jual * $jumlah;
        }
        session([Katalog::KERANJANG => $keranjang]);

        return compact('baris', 'subtotal', 'totalNormal', 'adaMasalah', 'mitra', 'diskon');
    }
}
