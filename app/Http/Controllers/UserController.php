<?php

namespace App\Http\Controllers;

use App\Support\HakAksesGudang;
use App\Support\ResetPassword;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /** Role yang boleh dibuat/diubah dari panel (superadmin sengaja tidak termasuk). */
    private const ALLOWED_ROLES = ['admin', 'operator', 'staff', 'mitra', 'magang'];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'aktif');
        $role   = $request->get('role');
        $search = trim((string) $request->get('search'));

        $users = User::query()
            ->where('status', $status)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('nohp', 'like', "%{$search}%");
                });
            });

        if ($role) {
            // Jika role dipilih
            $users->where('role', $role);
        }
        elseif ($status === 'arsip') {
            $users->where('status', 'arsip');
        }
        else {
            // Default: selain magang & mitra
            $users->whereNotIn('role', ['magang', 'mitra']);
        }

        $users = $users->orderBy('created_at', 'desc')->get();

        $route = route('users.index');
        $titleSearch = 'Cari User (nama / email / HP)';

        $sementara = ResetPassword::belumDiganti();

        return view('admin.users-index', compact('users', 'route', 'titleSearch', 'sementara'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $allowedRoleUser = self::ALLOWED_ROLES;
        return view('admin.user-create', compact('allowedRoleUser')); // Buat view untuk form tambah user
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'nohp' => 'required|string|max:13',
            'password' => 'required|string|min:8|confirmed',
            'role' => ['required', Rule::in(self::ALLOWED_ROLES)],
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'nohp' => $request->nohp,
            'password' => Hash::make($request->password),
            'role' => $request->role,
        ]);

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan');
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
        $user = User::findOrFail($id);
        $allowedRoleUser = self::ALLOWED_ROLES;

        return view('admin.user-edit', compact(
            'user',
            'allowedRoleUser'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'role' => ['required', Rule::in(self::ALLOWED_ROLES)],
        ]);

        $user = User::findOrFail($id);

        $user->role = $request->role;
        $user->save();

        return redirect()
            ->route('users.index')
            ->with('success', 'Role user berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $users = auth()->user();
        if (! HakAksesGudang::boleh($users, 'user.hapus')) { // v1.7: dulu role == superadmin; kini izin (bawaan hanya superadmin)
            return redirect()->back()->with('error', 'Hanya superadmin yang dapat menghapus data ini');
        }
        $user = User::findOrFail($id);
        if ($user->id === $users->id) {
            return redirect()->route('users.index')->with('error', 'Akun yang sedang dipakai tidak bisa dihapus.');
        }
        // Hapus permanen hanya bila user belum dipakai (gudang & teknisi). FK ON DELETE CASCADE akan ikut menghapus
        // penjualan/pembelian/customer/absensi miliknya tanpa mengembalikan stok.
        $alasan = \App\Support\PemakaianUser::alasanTidakBisaDihapus($user);
        if ($alasan) {
            return redirect()->route('users.index')->with('error',
                "User {$user->name} tidak bisa dihapus karena masih dipakai: " . implode('; ', $alasan)
                . '. Ubah statusnya menjadi Arsip: akun tidak bisa login lagi, datanya tetap.');
        }
        DB::transaction(function () use ($user) {
            $user->tokens()->delete(); // token API tidak punya FK, bersihkan agar tidak yatim
            $user->delete();
        });

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus');
    }

    /** Reset password oleh superadmin. Password sementara hanya ada di respons ini: tidak masuk sesi, log, atau database. */
    public function resetPassword(Request $request, string $id)
    {
        $user = User::findOrFail($id);
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Untuk akun sendiri, ganti password lewat Profil Saya.'], 422);
        }
        if (! HakAksesGudang::akunAktif($user)) {
            return response()->json(['message' => 'Akun ini tidak aktif. Aktifkan dulu, baru reset passwordnya.'], 422);
        }

        return response()->json(['password' => ResetPassword::reset($user, $request->user()->id)])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Function Status Arsip dan Aktif view index.
     */
    public function toggleStatus(Request $request)
    {
        try {
            $user = User::findOrFail($request->id);
            $user->status = $request->status;
            $user->save();

            return response()->json(['success' => true, 'message' => 'Status User berhasil diubah']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat mengubah status barang.']);
        }
    }

    /*  */
    /* API CONTROLLER */
    /*  */
    public function apiUserUpdate(Request $request)
    {
        $request->validate([
            'name'          => 'nullable|string|max:64',
            'nohp'          => 'nullable|string|max:13',
            'id_telegram'   => 'nullable|string|max:15',
            'password'      => 'nullable|string|min:8|confirmed',
            'alamat'        => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
        ]);

        /** @var \App\Models\User $user */
        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $user->fill($request->only([
            'name',
            'nohp',
            'id_telegram',
            'alamat',
            'tanggal_lahir'
        ]));

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully!'
        ]);
    }


    public function apiUserProfilUpdate(Request $request) 
    {
        $request->validate([
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $user = $request->user();   // alias Auth::user()

        if ($request->hasFile('photo') && $request->file('photo')->isValid()) {

            if ($user->photo && Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }

            $path = $request->file('photo')->store('photos', 'public');

            $user->photo = $path;
        }

        $user->save();

        return response()->json([
            'message'   => 'Foto profil berhasil diperbarui!',
            'photo_url' => $user->photo ? Storage::url($user->photo) : null,
        ], 200);
    }

    public function apiUser($id) {
        return response()->json(User::findOrFail($id));
    }

    public function apiTeknisi($id) {
        return response()->json($this->rekanAktif('staff', $id));
    }

    public function apiHelper($id) {
        return response()->json($this->rekanAktif('magang', $id));
    }

    /** User aktif dengan role tertentu, kecuali user yang sedang meminta. */
    private function rekanAktif(string $role, $exceptId)
    {
        return User::where('role', $role)
            ->where('id', '!=', $exceptId)
            ->where('status', 'aktif')
            ->get();
    }
    public function apiUserAdmin() {
        $users = User::where('role', 'admin')
            ->orWhere('role', 'superadmin')->get();
        return response()->json($users);
    }
    /**
     * Semua akun role mitra (aktif & nonaktif), field sama dengan get-user/{id}.
     * Teknisi & billing hanya menyalin user saat login; daftar ini mengisi salinan mereka
     * supaya admin bisa mengelola mitra yang belum pernah login.
     */
    public function apiUserMitra() {
        return response()->json(User::where('role', 'mitra')->orderBy('name')->get());
    }
    public function apiUsername($name) {
        $user = User::where('name', $name)->first();
        return response()->json($user);
    }
}
