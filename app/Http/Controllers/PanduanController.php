<?php

namespace App\Http\Controllers;

use App\Support\HakAksesGudang;
use App\Support\Panduan;
use Illuminate\Http\Request;

/** Panduan pemakaian per role. Semua user yang login web gudang, tanpa izin khusus (hanya-baca). */
class PanduanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $roles = config('panduan.role', []);

        // Tab awal: ?role=… bila dikenal, superadmin → semua, lainnya → untuk saya.
        $tabAwal = $request->query('role');
        if (! in_array($tabAwal, array_merge(['saya', 'semua'], array_keys($roles)), true)) {
            $tabAwal = $user->role === HakAksesGudang::SUPERADMIN ? 'semua' : 'saya';
        }

        $bisaPanel = [];
        foreach (array_keys($roles) as $r) {
            $bisaPanel[$r] = Panduan::roleBisaPanel($r);
        }

        return view('panduan.index', [
            'user' => $user,
            'roles' => $roles,
            'kategori' => config('panduan.kategori', []),
            'perKategori' => Panduan::susun($user),
            'tabAwal' => $tabAwal,
            'bisaPanel' => $bisaPanel,
        ]);
    }
}
