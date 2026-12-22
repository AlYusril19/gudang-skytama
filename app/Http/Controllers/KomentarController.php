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

        // v1.14: popup diskusi di tabel meminta JSON berisi potongan HTML utas + form.
        if ($request->wantsJson()) {
            return response()->json($this->isiPopup($subjek, $jenis));
        }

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
            'privat' => 'nullable|boolean',
        ], [], ['isi' => 'komentar']);

        if ($request->boolean('privat')) {
            $percakapan = Diskusi::kirimPrivat($request->user(), $subjek, $data['isi'], $data['mention'] ?? []);
            $nama = $percakapan->map(fn ($p) => $p->lawan->name)->implode(', ');

            // Satu penerima → langsung buka percakapannya supaya bisa lanjut membahas.
            if ($request->wantsJson()) {
                return response()->json([
                    'redirect' => $percakapan->count() === 1 ? route('pesan.show', $percakapan->first()) . '#akhir' : route('pesan.index'),
                    'pesan' => 'Pesan pribadi terkirim ke ' . $nama . '.',
                ]);
            }

            return $percakapan->count() === 1
                ? redirect()->to(route('pesan.show', $percakapan->first()) . '#akhir')->with('success', 'Pesan pribadi terkirim ke ' . $nama . '.')
                : back()->with('success', 'Pesan pribadi terkirim ke ' . $nama . '.');
        }

        $komentar = Diskusi::kirim($request->user(), $subjek, $data['isi'], $data['mention'] ?? []);

        if ($request->wantsJson()) {
            return response()->json($this->isiPopup($subjek, $jenis) + ['pesan' => 'Komentar terkirim.']);
        }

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

        if ($request->wantsJson() && $komentar->subjek) {
            return response()->json($this->isiPopup($komentar->subjek, Diskusi::jenisDari($komentar->subjek)) + ['pesan' => 'Komentar dihapus.']);
        }

        return back()->with('success', 'Komentar dihapus.');
    }

    /** Isi popup: judul data, tautan detail, jumlah komentar aktif, dan HTML utas + form (mode AJAX). */
    private function isiPopup($subjek, string $jenis): array
    {
        $utas = Diskusi::utas($subjek);

        return [
            'label' => Diskusi::label($subjek),
            'url_data' => Diskusi::urlData($subjek),
            'jumlah' => $utas->whereNull('deleted_at')->count(),
            'html' => view('komentar._utas', ['subjek' => $subjek, 'utas' => $utas, 'jenis' => $jenis, 'popup' => true])->render(),
        ];
    }
}
