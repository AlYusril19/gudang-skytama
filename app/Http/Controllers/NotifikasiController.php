<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Lonceng notifikasi panel (v1.10): hanya notifikasi milik user sendiri; tanpa izin khusus. */
class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $notifikasi = $request->user()->notifications()->paginate(30);

        return view('notifikasi.index', compact('notifikasi'));
    }

    /** Tandai dibaca lalu buka tautannya (hanya tautan di dalam web gudang). */
    public function buka(Request $request, string $id)
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        $url = (string) ($n->data['url'] ?? '');
        // Hanya path internal ("/..."), bukan "//host" atau URL luar.
        $aman = Str::startsWith($url, '/') && ! Str::startsWith($url, '//');

        return redirect()->to($aman ? $url : route('notifikasi.index'));
    }

    public function bacaSemua(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
