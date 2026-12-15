<?php

namespace App\Http\Controllers;

use App\Models\Komentar;
use App\Support\Diskusi;
use Illuminate\Http\Request;

/**
 * Diskusi terbuka pada data kerja (v1.10). Hak akses = hak melihat datanya (Diskusi::JENIS),
 * dicek di sini, bukan lewat middleware izin, karena izinnya berbeda per jenis data.
 */
class KomentarController extends Controller
{
    public function show(Request $request, string $jenis, int $id)
    {
        $subjek = Diskusi::cari($jenis, $id);
        abort_unless(Diskusi::bolehLihat($request->user(), $subjek), 403);

        return view('komentar.show', [
            'subjek' => $subjek,
            'jenis' => $jenis,
            'label' => Diskusi::label($subjek),
            'urlData' => Diskusi::urlData($subjek),
            'utas' => Diskusi::utas($subjek),
        ]);
    }

    public function store(Request $request, string $jenis, int $id)
    {
        $subjek = Diskusi::cari($jenis, $id);
        $data = $request->validate([
            'isi' => 'required|string|max:' . Komentar::MAKS_PANJANG,
            'mention' => 'nullable|array|max:20',
            'mention.*' => 'integer',
        ], [], ['isi' => 'komentar']);

        $komentar = Diskusi::kirim($request->user(), $subjek, $data['isi'], $data['mention'] ?? []);

        return redirect()->to(url()->previous() . '#komentar-' . $komentar->id)->with('success', 'Komentar terkirim.');
    }

    public function pengguna(Request $request, string $jenis, int $id)
    {
        $subjek = Diskusi::cari($jenis, $id);
        abort_unless(Diskusi::bolehLihat($request->user(), $subjek), 403);

        return response()->json(Diskusi::kandidatMention($subjek, $request->user(), (string) $request->query('q', '')));
    }

    public function destroy(Request $request, Komentar $komentar)
    {
        Diskusi::hapus($request->user(), $komentar);

        return back()->with('success', 'Komentar dihapus.');
    }
}
