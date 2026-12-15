<?php

namespace App\Http\Controllers\Katalog;

use App\Http\Controllers\Controller;
use App\Models\KatalogOrder;
use App\Models\User;
use App\Support\HakAksesGudang;
use App\Support\Katalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Login mitra di katalog (v1.9). Memakai akun users role `mitra` yang sudah ada (akun yang sama
 * dengan portal mitra di web teknisi). Guard `katalog` terpisah dari panel: login di katalog
 * tidak membuka panel gudang, dan role selain mitra ditolak.
 */
class AkunMitraController extends Controller
{
    public function form()
    {
        if (Katalog::mitra()) {
            return redirect()->route('katalog.index');
        }

        return view('katalog.masuk');
    }

    public function masuk(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:100', 'password' => 'required|string|max:100']);
        $login = trim($data['login']);

        $user = User::where('role', 'mitra')
            ->where(fn ($q) => $q->where('email', $login)->orWhere('nohp', $login))
            ->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || ! HakAksesGudang::akunAktif($user)) {
            return back()->withInput($request->only('login'))->with('error', 'Email/No HP atau password salah, atau akun bukan akun mitra aktif.');
        }

        Auth::guard(Katalog::GUARD)->login($user, $request->boolean('ingat'));
        $request->session()->regenerate();

        return redirect()->intended(route('katalog.index'))->with('success', "Selamat datang, {$user->name}. Harga mitra sudah diterapkan.");
    }

    public function keluar(Request $request)
    {
        // Hanya keluar dari guard katalog; session tidak di-invalidate agar keranjang & sesi lain tetap.
        Auth::guard(Katalog::GUARD)->logout();
        $request->session()->regenerateToken();

        return redirect()->route('katalog.index')->with('success', 'Anda sudah keluar.');
    }

    public function orderSaya()
    {
        $mitra = Katalog::mitra();
        if (! $mitra) {
            return redirect()->route('katalog.masuk');
        }
        $orders = KatalogOrder::withCount('barang')->where('user_id', $mitra->id)
            ->latest('id')->paginate(20);

        return view('katalog.order_saya', compact('orders', 'mitra'));
    }
}
