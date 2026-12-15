<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\HakAksesGudang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    // Default redirect URL jika role tidak dikenali
    protected $redirectTo = '/';
    protected $redirectAdmin = '/admin/dashboard';
    protected $redirectOperator = '/operator/dashboard';
    protected $notPermitted = '/layouts/app_sneat_error';

    public function showLoginForm()
    {
        $userRole = auth()->user()->role ?? null;
        // Redirect ke dashboard atau halaman lain
        if ($userRole) {
            if ($userRole === 'admin' || $userRole === 'superadmin') {
                return redirect()->intended($this->redirectAdmin);
            }else if ($userRole == 'operator') {
                return redirect()->intended($this->redirectOperator);
            } else if (HakAksesGudang::bolehMasukWeb(auth()->user())) {
                // v1.7: role lain yang diberi izin (mis. staff → /staff)
                return redirect()->intended($this->redirectOperator);
            }
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Validasi input login
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Mencoba login dengan kredensial yang diberikan
        if (Auth::attempt($request->only('email', 'password'))) {
            $user = Auth::user();

            // v1.7: akun tidak aktif (mis. arsip) tidak boleh masuk web. Aturan sama dengan middleware API akun.aktif.
            if (! HakAksesGudang::akunAktif($user)) {
                $this->keluarkan($request);
                return back()->withErrors([
                    'email' => 'Akun Anda tidak aktif. Hubungi admin gudang.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate(); // cegah session fixation

            // Redirect berdasarkan role user
            if ($user->role == 'admin' || $user->role == 'superadmin') {
                return redirect()->intended($this->redirectAdmin);
            } elseif ($user->role == 'operator') {
                return redirect()->intended($this->redirectOperator);
            } elseif (HakAksesGudang::bolehMasukWeb($user)) {
                // v1.7: role lain yang diberi izin halaman oleh superadmin (bawaan: staff → /staff).
                // /operator/dashboard meneruskan ke halaman pertama yang diizinkan.
                return redirect()->intended($this->redirectOperator);
            }

            // Jika role tidak dikenali, redirect ke halaman default
            // return redirect($this->redirectTo);
            // v1.7 (KNOWN_ISSUES S9): dulu session tetap login walau ditolak. Sekarang dikeluarkan.
            $this->keluarkan($request);
            return back()->withErrors([
                'email' => 'Permission Denied. This page is not accessible with your current user role. Please log in to the correct application.',
            ]);
        }

        // Jika login gagal, kembalikan ke halaman login dengan pesan error
        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    /** Keluarkan user dari session web (tidak menyentuh token API). */
    private function keluarkan(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function logout()
    {
        Auth::logout();
        return redirect('/');
    }

    // Login API untuk aplikasi teknisi
    public function apiLogin(Request $request)
    {
        // Validasi input login
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Mencoba login dengan kredensial yang diberikan
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid credentials.'
            ], 401);
        }

        $user = Auth::user();

        // Buat token API untuk user
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token' => $token,
            'user' => $user,
        ]);
    }
}