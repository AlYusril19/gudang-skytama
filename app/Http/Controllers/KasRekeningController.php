<?php

namespace App\Http\Controllers;

use App\Models\KasRekening;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Daftar kas tunai & rekening bank perusahaan (v1.15). */
class KasRekeningController extends Controller
{
    public function index()
    {
        $daftar = KasRekening::withCount('pembayaran')->urut()->get();

        return view('pembayaran.kas_rekening', compact('daftar'));
    }

    public function store(Request $request)
    {
        KasRekening::create($this->validasi($request) + ['aktif' => true]);

        return back()->with('success', 'Kas/rekening ditambahkan.');
    }

    public function update(Request $request, KasRekening $kas)
    {
        $data = $this->validasi($request, $kas) + ['aktif' => $request->boolean('aktif')];
        // Nomor yang sudah dipakai dikunci: mengubahnya akan mengubah arti riwayat uang lama.
        foreach (['jenis', 'nama_bank', 'nomor_rekening'] as $k) {
            if ((string) ($data[$k] ?? '') !== (string) $kas->$k && $kas->pembayaran()->exists()) {
                return back()->with('error', "{$kas->nama} sudah dipakai, jadi jenis, bank, dan nomornya tidak bisa diubah. Nonaktifkan lalu tambah yang baru.");
            }
        }
        $kas->update($data);

        return back()->with('success', "{$kas->nama} diperbarui.");
    }

    public function destroy(KasRekening $kas)
    {
        if ($kas->pembayaran()->exists()) {
            return back()->with('error', "{$kas->nama} sudah dipakai, jadi hanya bisa dinonaktifkan.");
        }
        $kas->delete();

        return back()->with('success', 'Kas/rekening dihapus.');
    }

    private function validasi(Request $request, ?KasRekening $kas = null): array
    {
        $request->merge(['nomor_rekening' => preg_replace('/[\s.\-]+/', '', (string) $request->input('nomor_rekening')) ?: null]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('kas_rekening', 'nama')->ignore($kas?->id)],
            'jenis' => 'required|in:bank,tunai',
            'nama_bank' => 'required_if:jenis,bank|nullable|string|max:60',
            'kode_bank' => 'nullable|string|max:20',
            'nomor_rekening' => ['required_if:jenis,bank', 'nullable', 'regex:/^[0-9]+$/', 'max:40',
                Rule::unique('kas_rekening', 'nomor_rekening')->where('nama_bank', $request->input('nama_bank'))->ignore($kas?->id)],
            'atas_nama' => 'required_if:jenis,bank|nullable|string|max:100',
            'urutan' => 'nullable|integer|min:0|max:9999',
        ], ['nomor_rekening.regex' => 'Nomor rekening hanya angka.', 'nomor_rekening.unique' => 'Rekening ini sudah ada.']);
        $data['urutan'] = $data['urutan'] ?? 0;

        return $data['jenis'] === KasRekening::TUNAI
            ? array_merge($data, ['nama_bank' => null, 'kode_bank' => null, 'nomor_rekening' => null, 'atas_nama' => null])
            : $data;
    }
}
