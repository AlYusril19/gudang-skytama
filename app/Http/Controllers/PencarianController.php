<?php

namespace App\Http\Controllers;

use App\Support\Pencarian;
use Illuminate\Http\Request;

/** Pencarian semua isi panel (v1.16.3). Tanpa izin khusus: hasil disaring per izin di Support\Pencarian. */
class PencarianController extends Controller
{
    private const PER_JENIS_CEPAT = 4;
    private const PER_JENIS = 8;
    private const PER_HALAMAN = 30;

    /** Halaman semua hasil; `jenis` = satu jenis saja, berhalaman. */
    public function index(Request $request)
    {
        $q = Pencarian::rapikan(self::teks($request, 'q'));
        $cari = new Pencarian($request->user(), $q);
        $jenis = self::teks($request, 'jenis');
        $satu = $jenis !== '' ? $cari->satu($jenis, self::PER_HALAMAN)?->withQueryString() : null;
        $grup = $satu ? [] : $cari->semua(self::PER_JENIS);
        $info = $satu ? Pencarian::JENIS[$jenis] : null;

        return view('cari.index', ['q' => $q, 'jenis' => $satu ? $jenis : null, 'info' => $info, 'satu' => $satu, 'grup' => $grup,
            'cukup' => $cari->cukup(), 'kata' => $cari->kataSorot()]);
    }

    /** JSON untuk kotak cari di bar atas (saat mengetik). */
    public function cepat(Request $request)
    {
        $cari = new Pencarian($request->user(), self::teks($request, 'q'));

        return response()->json(['kata' => $cari->kataSorot(), 'grup' => $cari->semua(self::PER_JENIS_CEPAT)])
            ->header('Cache-Control', 'no-store, private');
    }

    /** Parameter URL sebagai teks; bentuk lain (?q[]=x) dianggap kosong. */
    private static function teks(Request $request, string $kunci): string
    {
        $nilai = $request->query($kunci);

        return is_string($nilai) ? $nilai : '';
    }
}
