<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $suppliers = Supplier::when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))->get();
        $route = route('supplier.index');
        $titleSearch = 'Cari Supplier';
        return view('admin.supplier_index', compact('suppliers', 'route', 'titleSearch'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.supplier_create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validasi input
        $request->validate([
            'nama' => 'required|string|max:64|unique:supplier',
        ]);

        try {
            // Buat supplier baru
            $supplier = Supplier::create($request->all());

            // Cek jika request adalah AJAX
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Supplier berhasil ditambahkan.',
                    'supplier' => $supplier
                ]);
            }

            // Untuk request biasa (non-AJAX), redirect dengan success message
            return redirect()->route('supplier.index')->with('success', 'Supplier berhasil didaftarkan.');

        } catch (\Exception $e) {
            // Jika terjadi error
            if ($request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan: ' . $e->getMessage()
                ], 500);
            }

            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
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
        $suppliers = Supplier::findOrFail($id);
        // v1.15: pembelian ikut terhapus (FK cascade), jadi tolak bila sudah ada uang yang tercatat.
        if (\App\Support\Pembayaran::queryTagihan('pembelian')->where('pembelian.supplier_id', $id)->havingRaw('t_dibayar <> 0')->exists()) {
            return redirect()->back()->with('error', "Supplier {$suppliers->nama} tidak bisa dihapus karena pembeliannya sudah punya pembayaran.");
        }
        $suppliers->delete();

        return redirect()->route('supplier.index')->with('success', 'Supplier berhasil dihapus');
    }

    /** GET /api/get-supplier — daftar supplier (untuk form pembelian di aplikasi lain). */
    public function getSuppliers()
    {
        return response()->json(Supplier::orderBy('nama')->get());
    }
}
