<?php

namespace App\Http\Controllers;

use App\Support\HakAksesGudang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Panel izin per role (khusus superadmin, lihat routes/web.php).
 * Hanya mengatur akses halaman web gudang; API untuk teknisi/billing tidak terpengaruh.
 */
class HakAksesController extends Controller
{
    public function index()
    {
        $hak = HakAksesGudang::instance();
        $tabelSiap = Schema::hasTable('role_permissions');
        $roles = HakAksesGudang::ROLE_DIATUR;
        $izinRole = [];
        foreach ($roles as $r) {
            $izinRole[$r] = $hak->izinRole($r);
        }
        $jumlahUser = DB::table('users')->select('role', DB::raw('count(*) as n'))->groupBy('role')->pluck('n', 'role');

        return view('admin.hak-akses', [
            'katalog' => HakAksesGudang::IZIN,
            'roles' => $roles,
            'izinRole' => $izinRole,
            'bawaan' => HakAksesGudang::BAWAAN,
            'jumlahUser' => $jumlahUser,
            'tabelSiap' => $tabelSiap,
        ]);
    }

    public function update(Request $request)
    {
        if (! Schema::hasTable('role_permissions')) {
            return back()->with('error', 'Tabel izin belum dimigrasi. Jalankan php artisan migrate terlebih dahulu.');
        }

        $request->validate([
            'izin' => 'nullable|array',
            'izin.*' => 'array',
            'izin.*.*' => ['string', Rule::in(HakAksesGudang::semuaKode())],
        ]);

        $data = (array) $request->input('izin', []);
        // role yang tidak dikenal (termasuk superadmin) diabaikan
        $data = array_intersect_key($data, array_flip(HakAksesGudang::ROLE_DIATUR));

        HakAksesGudang::instance()->simpan($data);

        return redirect()->route('hak-akses.index')->with('success', 'Hak akses role berhasil disimpan');
    }
}
