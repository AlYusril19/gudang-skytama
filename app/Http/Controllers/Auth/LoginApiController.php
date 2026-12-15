<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginApiController extends Controller
{
    // Login API for ALL Application (pengganti API teknisi)
    public function authLogin(Request $request)
    {
        $request->validate([
            'email'       => ['required', 'email'],
            'password'    => ['required'],
            'application' => ['nullable', 'string', 'max:50'],
        ]);

        if (!Auth::attempt([
            'email' => $request->email,
            'password' => $request->password,
        ])) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $user = Auth::user();

        // Cek status user
        if (strtolower($user->status) !== 'aktif') {

            Auth::logout();

            return response()->json([
                'success' => false,
                'message' => 'User tidak aktif.',
            ], 403);
        }

        $application = $request->input('application', 'general');

        $allowedApplications = [
            'billing',
            'finance',
            'teknisi',
            'gudang',
            'mobile',
            'general',
        ];

        if (!in_array($application, $allowedApplications, true)) {
            $application = 'general';
        }

        // Hapus token lama aplikasi yang sama
        $user->tokens()
            ->where('name', $application)
            ->delete();

        $token = $user->createToken($application)->plainTextToken;

        // Update login terakhir
        $user->update([
            'last_login_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'user' => [
                    'id'            => $user->id,
                    'name'          => $user->name,
                    'email'         => $user->email,
                    'role'          => $user->role,
                    'status'        => $user->status,
                    'photo'         => $user->photo,
                    'nohp'          => $user->nohp,
                    'id_telegram'   => $user->id_telegram,
                    'alamat'        => $user->alamat,
                    'tanggal_lahir' => $user->tanggal_lahir,
                ],
            ],
        ]);
    }

    public function logoutApi(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'photo' => $user->photo,
                'status' => $user->status,
                'nohp' => $user->nohp,
                'id_telegram' => $user->id_telegram,
            ]
        ]);
    }
}
