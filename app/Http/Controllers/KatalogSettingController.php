<?php

namespace App\Http\Controllers;

use App\Models\KatalogDiskonMitra;
use App\Models\KatalogOngkirZona;
use App\Models\User;
use App\Support\Katalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pengaturan katalog online (v1.9): info toko, zona ongkir & kirim mandiri, diskon mitra. */
class KatalogSettingController extends Controller
{
    private const KUNCI = ['katalog_rekening', 'katalog_wa', 'katalog_chat_id', 'katalog_diskon_mitra'];

    public function index()
    {
        $setting = collect(self::KUNCI)->mapWithKeys(fn ($k) => [$k => Katalog::setting($k)])->all();
        $zonas = KatalogOngkirZona::orderBy('nama')->get();
        $mitras = User::where('role', 'mitra')->orderBy('name')->get(['id', 'name', 'email', 'status']);
        $diskonKhusus = KatalogDiskonMitra::pluck('diskon_persen', 'user_id');

        return view('katalog_admin.setting', compact('setting', 'zonas', 'mitras', 'diskonKhusus'));
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'katalog_rekening' => 'nullable|string|max:1000',
            'katalog_wa' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]*$/'],
            'katalog_chat_id' => ['nullable', 'string', 'max:200', 'regex:/^[0-9\-,\s]*$/'],
            'katalog_diskon_mitra' => 'nullable|numeric|min:0|max:100',
        ]);
        settings()->set(array_map(fn ($v) => $v ?? '', $data));

        return back()->with('success', 'Pengaturan katalog disimpan.');
    }

    /** Diskon khusus per mitra; kosong = ikut diskon global. */
    public function diskonMitra(Request $request)
    {
        $data = $request->validate([
            'diskon' => 'array',
            'diskon.*' => 'nullable|numeric|min:0|max:100',
        ]);
        $mitraIds = User::where('role', 'mitra')->pluck('id')->all();
        foreach ($data['diskon'] ?? [] as $userId => $persen) {
            if (! in_array((int) $userId, $mitraIds, true)) {
                continue;
            }
            if ($persen === null || $persen === '') {
                KatalogDiskonMitra::where('user_id', $userId)->delete();
            } else {
                KatalogDiskonMitra::updateOrCreate(['user_id' => $userId], ['diskon_persen' => $persen]);
            }
        }

        return back()->with('success', 'Diskon mitra disimpan.');
    }

    public function zonaSimpan(Request $request)
    {
        KatalogOngkirZona::create($this->validasiZona($request));

        return back()->with('success', 'Zona ongkir ditambahkan.');
    }

    public function zonaUbah(Request $request, KatalogOngkirZona $zona)
    {
        $zona->update($this->validasiZona($request, $zona->id));

        return back()->with('success', "Zona {$zona->nama} diperbarui.");
    }

    public function zonaHapus(KatalogOngkirZona $zona)
    {
        // Order lama tetap menyimpan nama kota & ongkirnya (zona_id jadi null).
        $zona->delete();

        return back()->with('success', 'Zona ongkir dihapus.');
    }

    private function validasiZona(Request $request, ?int $kecuali = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('katalog_ongkir_zona', 'nama')->ignore($kecuali)],
            'tarif' => 'required|integer|min:0',
            'estimasi' => 'nullable|string|max:50',
            'tarif_mandiri' => 'nullable|integer|min:0',
        ]);

        return array_merge($data, [
            'tarif_mandiri' => $data['tarif_mandiri'] ?? 0,
            'kirim_mandiri' => $request->boolean('kirim_mandiri'),
            'aktif' => $request->boolean('aktif'),
        ]);
    }
}
