<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Galeri;
use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BarangController extends Controller
{
    /** Kolom yang boleh dipakai untuk ?order_by= (selain ini memakai default nama_barang). */
    private const SORTABLE = [
        'nama_barang', 'kode_barang', 'stok', 'terjual', 'harga_jual', 'harga_beli',
        'populer', 'stok_minimal', 'status', 'created_at', 'updated_at', 'id',
    ];

    /** Ambil order_by & direction yang aman dari request. */
    private function sorting(Request $request): array
    {
        $orderBy = $request->get('order_by', 'nama_barang');
        $direction = strtolower((string) $request->get('direction', 'asc'));

        return [
            in_array($orderBy, self::SORTABLE, true) ? $orderBy : 'nama_barang',
            $direction === 'desc' ? 'desc' : 'asc',
        ];
    }

    /** Query dasar API barang: relasi kategori+galeri, filter nama, opsional tanpa arsip. */
    private function barangApiQuery(Request $request, bool $tanpaArsip)
    {
        $search = trim((string) $request->get('search'));

        return Barang::with('kategori', 'galeri')
            ->when($search !== '', fn ($query) => $query->where('nama_barang', 'like', "%{$search}%"))
            ->when($tanpaArsip, fn ($query) => $query->where('status', '!=', Barang::STATUS_ARSIP));
    }

    /**
     * Daftar barang panel. `?segar=1` (dipakai public/js/barang-live.js) → JSON untuk pembaruan otomatis, filter sama.
     */
    public function index(Request $request)
    {
        [$orderBy, $direction] = $this->sorting($request);
        $search = trim((string) $request->get('search'));
        $kategori = $request->get('kategori');

        $query = $this->daftarQuery($search, $kategori)
            ->when($request->has('stok_minimal'), fn ($q) => $q->whereRaw(self::SQL_RESTOK))
            ->when($request->get('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByRaw("status = 'aktif' DESC")
            // Terlaris dulu hanya untuk urutan bawaan; bila user memilih kolom, kolom itu yang menentukan.
            ->when(! $request->filled('order_by'), fn ($q) => $q->orderBy('populer', 'desc'))
            ->orderBy($orderBy, $direction)->orderBy('id');
        $jumlah = $this->daftarQuery($search, $kategori, false)->toBase()->selectRaw(
            "COUNT(*) semua, COALESCE(SUM(status = 'aktif'), 0) aktif, COALESCE(SUM(status = 'arsip'), 0) arsip, COALESCE(SUM(" . self::SQL_RESTOK . '), 0) restok'
        )->first();
        $jumlah = array_map('intval', (array) $jumlah);

        // Sidik dihitung sebelum datanya diambil: perubahan di sela keduanya terbaca pada pengecekan berikutnya, tidak terlewat.
        $sidik = $request->filled('ambil') ? '' : $this->sidikDaftar($query, $jumlah);
        if ($request->boolean('segar') && $sidik !== '' && hash_equals($sidik, (string) $request->get('sidik'))) {
            return response()->json(['sama' => true]);
        }
        $barangs = $query->get();
        $jumlah['tampil'] = $barangs->count();

        if ($request->boolean('segar')) {
            return $this->segar($request, $barangs, $jumlah, $sidik);
        }

        $kategoris = Kategori::all();
        $this->muatKomentar($barangs);

        return view('barang.index_barang', compact('barangs', 'orderBy', 'direction', 'search', 'kategoris', 'jumlah', 'sidik'));
    }

    /** Barang yang perlu dibeli lagi: sama dengan tab Re-Stok sejak awal. */
    private const SQL_RESTOK = "(stok <= stok_minimal AND nama_barang NOT LIKE '%second%' AND status != 'arsip')";

    /** Query daftar panel: pencarian + kategori (tab status ditambahkan pemanggil). */
    private function daftarQuery(string $search, $kategori, bool $lengkap = true)
    {
        return Barang::query()
            ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")->orWhere('kode_barang', 'like', "%{$search}%");
            }))
            ->when($kategori, fn ($query) => $query->where('kategori_id', $kategori))
            // withCount setelah selectRaw supaya SQL-nya "*, ..., (count)"
            ->when($lengkap, fn ($query) => $query->with('kategori', 'galeri')
                ->selectRaw('*, ' . self::SQL_RESTOK . ' AS is_restok')->withCount('komentar'));
    }

    /** Komentar terbaru untuk tooltip tombol diskusi; hanya untuk baris yang benar-benar dirender. */
    private function muatKomentar($barangs): void
    {
        $barangs->load(['komentar' => fn ($k) => $k->latest()->latest('id')->with('user:id,name,photo')]);
    }

    /**
     * Sidik seluruh daftar, dihitung dari baris mentah tanpa membuat model (dipanggil tiap 5 detik per halaman terbuka).
     * Boleh berubah walau tampilan sama (mis. updated_at); saat itu sidik per baris yang menentukan apa yang diganti.
     */
    private function sidikDaftar($query, array $jumlah): string
    {
        return md5(serialize([
            $query->toBase()->get()->all(), $jumlah,
            Kategori::toBase()->get(['id', 'nama_kategori', 'satuan'])->all(),
            Galeri::toBase()->selectRaw('COUNT(*) n, MAX(id) akhir, SUM(id) jumlah, MAX(updated_at) ubah')->first(),
        ]));
    }

    /**
     * JSON pembaruan otomatis. Tanpa `ambil`: {sama:true} bila `sidik` masih cocok, atau urutan [id, sidik] + jumlah tab.
     * Dengan `ambil=1,2`: HTML baris-baris itu saja (maks. 200 sekali minta).
     */
    private function segar(Request $request, $barangs, array $jumlah, string $sidik)
    {
        if ($request->filled('ambil')) {
            $ids = array_slice(array_map('intval', explode(',', (string) $request->get('ambil'))), 0, 200);
            $pilih = $barangs->whereIn('id', $ids)->values();
            $this->muatKomentar($pilih);

            return response()->json(['html' => (object) $pilih->mapWithKeys(
                fn ($b) => [$b->id => view('barang.partials.baris_barang', ['barang' => $b])->render()]
            )->all()]);
        }

        return response()->json([
            'sidik' => $sidik,
            'baris' => $barangs->map(fn ($b) => [$b->id, $b->sidikDaftar()])->all(),
            'jumlah' => $jumlah,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $kategoris = Kategori::all();
        return view('barang.create_barang', compact('kategoris'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_barang' => 'required|string|max:32|unique:barang',
            'kategori_id' => 'nullable|exists:kategori,id',
            'harga_beli' => 'required|numeric',
            'harga_jual' => 'required|numeric|min:1',
            'deskripsi' => 'required|string|max:1024',
            'status' => 'required|string',
            'stok_minimal' => 'required|numeric',
            'gambar' => 'nullable', // Bisa kosong
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:5120', // Validasi untuk setiap file dalam array 'fotos'
        ]);
        $hargaJual = (1 + ($request->harga_jual/100)) * $request->harga_beli; // kali persen request

        $kodeBarang = Barang::latest('id')->value('id');
        $kodeBarang = $kodeBarang ? $kodeBarang + 1 : 1;
        $kodeBarang = "K-" . str_pad($kodeBarang, 3, '0', STR_PAD_LEFT);

        $barang = [
            'kode_barang' => $kodeBarang,
            'nama_barang' => $request->nama_barang,
            'kategori_id' => $request->kategori_id,
            'harga_beli' => $request->harga_beli,
            'harga_jual' => $hargaJual,
            'deskripsi' => $request->deskripsi,
            'stok_minimal' => $request->stok_minimal,
            'status' => $request->status,
        ];
        $barang = Barang::create($barang);
        $message = '';
        if ($request->hasFile('gambar')) {
            foreach ($request->file('gambar') as $foto) {
                $path = $foto->store('gambar_barang', 'public');
                Galeri::create([
                    'barang_id' => $barang->id,
                    'file_path' => $path,
                ]);
            }
            $message .= 'beserta gambar ';
        }

        return redirect()->route('barang.index')->with('success', 'Barang ' . $message . 'berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $barang = Barang::with('kategori', 'galeri')->findOrFail($id);
        return view('barang.show_barang', compact('barang'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $barang = Barang::with('kategori')->findOrFail($id);
        $kategoris =Kategori::all();
        $persenJual = (($barang->harga_jual - $barang->harga_beli) / $barang->harga_beli) * 100 ; //display persen jual sebelumnya
        return view('barang.edit_barang', compact('barang', 'kategoris', 'persenJual'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            // 'kode_barang' => 'required|string|max:32|unique:barang,kode_barang,' . $id,
            'nama_barang' => 'required|string|max:32|unique:barang,nama_barang,'.$id,
            'kategori_id' => 'nullable|exists:kategori,id',
            'harga_beli' => 'required|numeric',
            'harga_jual' => 'required|numeric|min:1',
            'deskripsi' => 'required|string|max:1024',
            'status' => 'required|string',
            'retur' => 'nullable|boolean',
            'stok_minimal' => 'required|numeric',
            'gambar' => 'nullable', // Bisa kosong
            'gambar.*' => 'image|mimes:jpeg,png,jpg,gif,svg|max:5120', // Validasi untuk setiap file dalam array 'fotos'
        ]);
        
        try {
            $barang = Barang::findOrFail($id);
            
            $hargaJual = (1 + ($request->harga_jual/100)) * $request->harga_beli;
            
            $barang->update([
                'harga_lama' => $barang->harga_jual,
                'kode_barang' => $barang->kode_barang,
                'nama_barang' => $request->nama_barang,
                'kategori_id' => $request->kategori_id,
                'harga_beli' => $request->harga_beli,
                'harga_jual' => $hargaJual,
                'deskripsi' => $request->deskripsi,
                'stok_minimal' => $request->stok_minimal,
                'status' => $request->status,
                'retur' => $request->retur ?? 0,
            ]);

            $message = '';
            if ($request->hasFile('gambar')) {
                foreach ($request->file('gambar') as $foto) {
                    $path = $foto->store('gambar_barang', 'public');
                    Galeri::create([
                        'barang_id' => $barang->id,
                        'file_path' => $path,
                    ]);
                }
                $message .= 'beserta foto ';
            }
            return redirect()->route('barang.show', $barang->id )->with('success', 'Barang ' . $message . 'berhasil diupdate');
        } catch (\Exception $e) {
            return redirect()->route('barang.edit', $id)->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $barang = Barang::findOrFail($id);
        // Cek apakah barang sedang digunakan di penjualan / pembelian
        if ($barang->penjualans()->count() > 0 || $barang->pembelians()->count() > 0) {
            return redirect()->back()->with('error', 'Barang tidak dapat dihapus, karena digunakan di penjualan / pembelian.');
        }
        // Hapus gambar-gambar terkait
        foreach ($barang->galeri as $galeri) {
            Storage::disk('public')->delete($galeri->file_path);
        }

        // Hapus data galeri dan barang
        $barang->galeri()->delete(); // Hapus semua data galeri terkait
        $barang->delete();

        return redirect()->route('barang.index')->with('success', 'Barang berhasil dihapus');
    }

    /**
     * Function Status Arsip dan Aktif view index.
     */
    public function toggleStatus(Request $request)
    {
        try {
            $barang = Barang::findOrFail($request->id);
            if ($request->status) {
                $barang->status = $request->status;
            }else {
                $barang->retur = $request->retur;
            }
            $barang->save();

            return response()->json(['success' => true, 'message' => 'Status barang berhasil diubah']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat mengubah status barang.']);
        }
    }

    public function deleteImage($id)
    {
        $galeri = Galeri::find($id);

        if ($galeri) {
            // Hapus file gambar dari storage
            Storage::disk('public')->delete($galeri->file_path);

            // Hapus data dari database
            $galeri->delete();

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'Gambar tidak ditemukan'], 404);
    }
    
    /*  */
    /* BARANG API */
    /*  */
    public function getBarangs(Request $request)
    {
        [$orderBy, $direction] = $this->sorting($request);

        $barangs = $this->barangApiQuery($request, true)
            ->orderBy($orderBy, $direction)
            ->get();

        return response()->json($barangs);
    }

    public function getBarangsGlobal(Request $request)
    {
        [$orderBy, $direction] = $this->sorting($request);

        $barangs = $this->barangApiQuery($request, false)
            ->orderBy($orderBy, $direction)
            ->get();

        return response()->json($barangs);
    }

    public function getBarangsKembali(Request $request)
    {
        [$orderBy, $direction] = $this->sorting($request);

        $barangs = Barang::where('retur', 1)
                ->where('status', '!=', Barang::STATUS_ARSIP)
                ->orderBy($orderBy, $direction)
                ->get();

        return response()->json($barangs);
    }

    /**
     * GET /api/get-barang-second (v1.8): barang non-arsip yang punya stok second, untuk dipilih teknisi
     * sebagai barang keluar kondisi second. Endpoint baru; endpoint barang lama tidak berubah.
     */
    public function getBarangsSecondApi(Request $request)
    {
        [$orderBy, $direction] = $this->sorting($request);

        $barangs = Barang::where('stok_second', '>', 0)
                ->where('status', '!=', Barang::STATUS_ARSIP)
                ->orderBy($orderBy, $direction)
                ->get()
                ->each(fn ($b) => $b->makeVisible(['stok_second', 'harga_second']));

        return response()->json($barangs);
    }

    /*  */
    /* BARANG API PUBLIK (tanpa token) */
    /*  */
    public function getBarangsPublic(Request $request)
    {
        [$orderBy, $direction] = $this->sorting($request);

        $barangs = $this->barangApiQuery($request, true)
            ->orderBy('populer', 'desc')
            ->orderBy($orderBy, $direction)
            ->get();

        return response()->json(
            $barangs->map(fn ($barang) => [
                'id' => $barang->id,
                'kategori' => $barang->kategori->nama_kategori ?? null,
                'nama_barang' => $barang->nama_barang,
                'stok' => $barang->stok,
                'terjual' => $barang->terjual,
                'harga_jual' => $barang->harga_jual,
                'harga_lama' => $barang->harga_lama,
                'deskripsi' => $barang->deskripsi,
                'created_at' => $barang->created_at,
                'updated_at' => $barang->updated_at,
                'galeri' => $barang->galeri,
            ])
        );
    }

    /*  */
    /* API TAMBAHAN (v1.7) */
    /*  */

    /** GET /api/get-barang/{id} — satu barang lengkap dengan kategori & galeri. */
    public function getBarangById(string $id)
    {
        return response()->json(Barang::with('kategori', 'galeri')->findOrFail($id));
    }

    /** GET /api/get-stok-minim — barang aktif yang stoknya <= stok_minimal. */
    public function getStokMinim()
    {
        $barangs = Barang::with('kategori')
            ->where('status', Barang::STATUS_AKTIF)
            ->whereColumn('stok', '<=', 'stok_minimal')
            ->where('nama_barang', 'not like', '%second%')
            ->orderBy('stok')
            ->get();

        return response()->json($barangs);
    }
}