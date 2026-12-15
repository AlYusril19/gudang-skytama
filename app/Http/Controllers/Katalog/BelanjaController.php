<?php

namespace App\Http\Controllers\Katalog;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use App\Support\Katalog;
use Illuminate\Http\Request;

/** Halaman katalog publik (v1.9): daftar & detail barang dengan stok semu dan harga mitra. */
class BelanjaController extends Controller
{
    private const URUTAN = [
        'populer' => ['populer', 'desc'],
        'termurah' => ['harga_jual', 'asc'],
        'termahal' => ['harga_jual', 'desc'],
        'terbaru' => ['created_at', 'desc'],
        'nama' => ['nama_barang', 'asc'],
    ];

    public function index(Request $request)
    {
        $cari = trim((string) $request->get('cari'));
        $kategoriId = $request->integer('kategori') ?: null;
        $urut = array_key_exists($request->get('urut'), self::URUTAN) ? $request->get('urut') : 'populer';
        [$kolom, $arah] = self::URUTAN[$urut];

        $barangs = Barang::with('kategori', 'galeri')
            ->where('status', '!=', Barang::STATUS_ARSIP)
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $w->where('nama_barang', 'like', "%{$cari}%")->orWhere('deskripsi', 'like', "%{$cari}%");
            }))
            ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
            ->orderBy($kolom, $arah)->orderBy('id')
            ->paginate(config('katalog.per_halaman', 24))
            ->withQueryString();

        $kategoris = Kategori::whereHas('barang', fn ($q) => $q->where('status', '!=', Barang::STATUS_ARSIP))
            ->orderBy('nama_kategori')->get();

        return view('katalog.index', $this->dataHarga($barangs->getCollection()->all()) + compact('barangs', 'kategoris', 'cari', 'kategoriId', 'urut'));
    }

    public function show(Barang $barang)
    {
        abort_if($barang->status === Barang::STATUS_ARSIP, 404);
        $barang->load('kategori', 'galeri');

        $lainnya = Barang::with('galeri')->where('status', '!=', Barang::STATUS_ARSIP)
            ->where('id', '!=', $barang->id)
            ->when($barang->kategori_id, fn ($q) => $q->where('kategori_id', $barang->kategori_id))
            ->orderByDesc('populer')->limit(4)->get();

        return view('katalog.show', $this->dataHarga(array_merge([$barang], $lainnya->all())) + compact('barang', 'lainnya'));
    }

    /** Stok tersedia (stok gudang − stok semu), diskon, dan akun mitra untuk view. */
    private function dataHarga(array $barangs): array
    {
        $mitra = Katalog::mitra();
        $dipesan = Katalog::dipesan(array_map(fn ($b) => $b->id, $barangs));
        $tersedia = [];
        foreach ($barangs as $b) {
            $tersedia[$b->id] = Katalog::tersedia($b, $dipesan);
        }

        return ['mitra' => $mitra, 'diskon' => Katalog::diskonUntuk($mitra), 'tersedia' => $tersedia];
    }
}
