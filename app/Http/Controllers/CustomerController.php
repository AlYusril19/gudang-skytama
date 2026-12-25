<?php

namespace App\Http\Controllers;

use App\Support\HakAksesGudang;
use App\Support\PemakaianCustomer;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search'));
        $customers = Customer::when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('nama', 'like', "%{$search}%")->orWhere('hp', 'like', "%{$search}%");
            }))
            ->orderByRaw("COALESCE(status, 'aktif') = ?", [Customer::ARSIP]) // arsip di bawah
            ->orderBy('id')
            ->get();
        $route = route('customer.index');
        $titleSearch = 'Cari Customer (nama / HP)';
        return view('admin.customer_index', compact('customers', 'route', 'titleSearch'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $users = $this->pilihanMitra();
        return view('admin.customer_create', compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:64|unique:customers',
            'hp' => 'nullable',
            'mitra_id' => 'nullable|exists:users,id'
        ]);

        Customer::create($request->all());

        return redirect()->route('customer.index')->with('success', 'Customer berhasil didaftarkan.');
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
        $customer = Customer::findOrFail($id);
        $users = $this->pilihanMitra($customer->mitra_id);
        // v1.15: ingatkan sebelum customer dihubungkan ke mitra (tagihannya pindah ke web teknisi)
        $jumlahTagihanGudang = $customer->mitra_id ? 0
            : \App\Support\Pembayaran::queryTagihan('penjualan')->where('penjualan.customer_id', $customer->id)->count();
        return view('admin.customer_edit', compact('users', 'customer', 'jumlahTagihanGudang'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // Validasi input
        $request->validate([
            'nama' => 'required|string|max:64|unique:customers,nama,' . $id, // Mengabaikan ID yang sedang diupdate
            'hp' => 'nullable',
            'mitra_id' => 'nullable|exists:users,id' // Pastikan mitra_id ada di tabel users
        ]);

        // Temukan customer berdasarkan ID
        $customer = Customer::findOrFail($id);

        // Update data customer
        $customer->update($request->all());

        return redirect()->route('customer.index')->with('success', 'Customer berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = auth()->user();
        $customers = Customer::findOrFail($id);
        if (! HakAksesGudang::boleh($user, 'customer.hapus')) { // v1.7: dulu role == superadmin; kini izin (bawaan hanya superadmin)
            return redirect()->back()->with('error', 'Hanya superadmin yang dapat menghapus data ini');
        }

        // Hapus permanen hanya bila customer belum dipakai di mana pun (gudang & teknisi).
        // FK penjualan.customer_id ON DELETE CASCADE: tanpa cek ini penjualan ikut terhapus tanpa stok kembali.
        $alasan = PemakaianCustomer::alasanTidakBisaDihapus($customers);
        if ($alasan) {
            return redirect()->route('customer.index')->with('error',
                "Customer {$customers->nama} tidak bisa dihapus karena masih dipakai: " . implode('; ', $alasan)
                . '. Gunakan Arsipkan agar tidak muncul lagi di pilihan customer.');
        }
        $customers->delete();

        return redirect()->route('customer.index')->with('success', 'Customer berhasil dihapus');
    }

    /** Arsipkan / aktifkan lagi. Customer arsip tidak muncul di pilihan customer (gudang & teknisi), datanya tetap. */
    public function toggleArsip(Customer $customer)
    {
        $arsip = ! $customer->diarsipkan();
        $customer->forceFill(['status' => $arsip ? Customer::ARSIP : Customer::AKTIF])->save();

        return redirect()->route('customer.index')->with('success',
            "Customer {$customer->nama} " . ($arsip ? 'diarsipkan. Riwayatnya tetap ada, tetapi tidak muncul lagi di pilihan customer.' : 'diaktifkan kembali.'));
    }

    /** User mitra aktif untuk select; user yang sedang terpilih tetap ditampilkan walau sudah arsip. */
    private function pilihanMitra($terpilih = null)
    {
        return User::where('role', 'mitra')
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '')->orWhere('status', 'aktif')
                ->when($terpilih, fn ($w) => $w->orWhere('id', $terpilih)))
            ->orderBy('name')
            ->get();
    }

    // 
    // DATA API
    // 
    public function getCustomers(Request $request) {
        $customers = Customer::all();
        return response()->json($customers);
    }
}
