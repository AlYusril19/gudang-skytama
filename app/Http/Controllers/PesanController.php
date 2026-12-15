<?php

namespace App\Http\Controllers;

use App\Models\Pesan;
use App\Models\PesanPercakapan;
use App\Models\User;
use App\Support\PesanPribadi;
use Illuminate\Http\Request;

/**
 * Pesan pribadi 1-lawan-1 (v1.10). Semua user yang login web gudang; tanpa izin khusus.
 * Percakapan orang lain → 404 (tidak membocorkan keberadaannya), superadmin pun sama.
 */
class PesanController extends Controller
{
    private const BATAS_TAMPIL = 200;

    public function index(Request $request)
    {
        $saya = $request->user();

        return view('pesan.index', [
            'daftar' => PesanPribadi::daftar($saya->id),
            'kontak' => PesanPribadi::kontak($saya),
            'aktif' => null,
            'lawan' => null,
            'pesan' => collect(),
        ]);
    }

    public function mulai(Request $request, User $user)
    {
        $saya = $request->user();
        abort_unless(PesanPribadi::bolehDihubungi($saya, $user), 404);

        return redirect()->route('pesan.show', PesanPribadi::percakapan($saya->id, $user->id));
    }

    public function show(Request $request, PesanPercakapan $percakapan)
    {
        $saya = $request->user();
        $this->pastikanPeserta($percakapan, $saya->id);

        PesanPribadi::tandaiDibaca($percakapan, $saya->id);
        $pesan = $percakapan->pesan()->orderByDesc('id')->limit(self::BATAS_TAMPIL)->get()->reverse()->values();

        return view('pesan.index', [
            'daftar' => PesanPribadi::daftar($saya->id),
            'kontak' => PesanPribadi::kontak($saya),
            'aktif' => $percakapan,
            'lawan' => User::find($percakapan->lawanId($saya->id), ['id', 'name', 'role', 'photo', 'status']),
            'pesan' => $pesan,
        ]);
    }

    public function kirim(Request $request, PesanPercakapan $percakapan)
    {
        $saya = $request->user();
        $this->pastikanPeserta($percakapan, $saya->id);

        $data = $request->validate([
            'isi' => 'required|string|max:' . Pesan::MAKS_PANJANG,
        ], [], ['isi' => 'pesan']);

        $lawan = User::find($percakapan->lawanId($saya->id));
        if (! $lawan || ! PesanPribadi::bolehDihubungi($saya, $lawan)) {
            $galat = 'Akun tujuan sudah tidak aktif di web gudang, pesan tidak dikirim.';

            return $request->expectsJson()
                ? response()->json(['message' => $galat], 422)
                : back()->withErrors(['isi' => $galat])->withInput();
        }

        $pesan = PesanPribadi::kirim($saya, $percakapan, $data['isi']);

        if ($request->expectsJson()) {
            return response()->json(['pesan' => PesanPribadi::format($pesan, $saya->id)]);
        }

        return redirect()->to(route('pesan.show', $percakapan) . '#akhir');
    }

    /** Polling ringan: pesan baru setelah id tertentu + batas pesan saya yang sudah dibaca lawan. */
    public function baru(Request $request, PesanPercakapan $percakapan)
    {
        $saya = $request->user();
        $this->pastikanPeserta($percakapan, $saya->id);
        $setelah = (int) $request->query('setelah', 0);

        $baru = $percakapan->pesan()->where('id', '>', $setelah)->orderBy('id')->limit(100)->get();
        if ($baru->isNotEmpty()) {
            PesanPribadi::tandaiDibaca($percakapan, $saya->id, $baru->max('id'));
        }

        return response()->json([
            'pesan' => $baru->map(fn (Pesan $m) => PesanPribadi::format($m, $saya->id))->values(),
            'dibaca_sampai' => (int) $percakapan->pesan()->where('pengirim_id', $saya->id)->whereNotNull('dibaca_at')->max('id'),
            'belum_total' => PesanPribadi::totalBelumDibaca($saya->id),
        ]);
    }

    /** Jumlah belum dibaca untuk badge (dipanggil berkala dari navbar). */
    public function jumlah(Request $request)
    {
        $id = $request->user()->id;

        return response()->json([
            'pesan' => PesanPribadi::totalBelumDibaca($id),
            'notifikasi' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    private function pastikanPeserta(PesanPercakapan $p, int $userId): void
    {
        abort_unless($p->punya($userId), 404);
    }
}
