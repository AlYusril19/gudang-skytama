<?php

namespace App\Http\Controllers;

use App\Support\KesehatanServer;
use Illuminate\Http\Request;

/**
 * Halaman Kesehatan Server (izin server.kesehatan). Hanya membaca; dijalankan di PHP web server,
 * jadi hasil ekstensi & php.ini di sini yang berlaku untuk pengunjung (bisa beda dengan CLI).
 */
class KesehatanServerController extends Controller
{
    public function index(Request $request)
    {
        $online = $request->boolean('online');
        $hasil = KesehatanServer::jalankan($online);

        return view('admin.kesehatan-server', [
            'grup' => collect($hasil)->groupBy('grup'),
            'ringkas' => KesehatanServer::ringkas($hasil),
            'online' => $online,
            'https' => $request->isSecure(),
        ]);
    }
}
