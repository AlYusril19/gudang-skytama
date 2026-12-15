<?php

namespace App\Http\Controllers;

use App\Support\HakAksesGudang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Profil milik user yang sedang login (web gudang).
 *
 * Validasi mengikuti API yang sudah dipakai teknisi/billing (UserController@apiUserUpdate dan
 * @apiUserProfilUpdate) supaya data yang tersimpan tetap sama formatnya, dengan tambahan:
 * - email bisa diubah (unik);
 * - ganti password wajib password lama;
 * - foto tanpa SVG (SVG bisa berisi skrip dan disajikan dari /storage);
 * - role & status tidak bisa diubah sendiri (ditolak dengan pesan validasi).
 * API tidak diubah.
 */
class ProfilController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $izin = HakAksesGudang::instance()->izinRole($user->role);

        return view('profil.edit', compact('user', 'izin'));
    }

    public function update(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $data = $request->validate([
            'name'          => 'required|string|max:64',
            'email'         => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nohp'          => 'nullable|string|max:13',
            'id_telegram'   => 'nullable|string|max:15',
            'alamat'        => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date|before:today',
            'photo'         => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'role'          => 'prohibited',
            'status'        => 'prohibited',
        ], [
            'role.prohibited'   => 'Role tidak bisa diubah dari profil. Hubungi admin.',
            'status.prohibited' => 'Status akun tidak bisa diubah dari profil. Hubungi admin.',
        ]);

        $user->fill(collect($data)->only(['name', 'email', 'nohp', 'id_telegram', 'alamat', 'tanggal_lahir'])->all());

        if ($request->hasFile('photo') && $request->file('photo')->isValid()) {
            $this->hapusFotoLama($user);
            $user->photo = $request->file('photo')->store('photos', 'public');
        }

        $user->save();

        return $this->kembali('Profil berhasil diperbarui');
    }

    public function updatePassword(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $request->validate([
            'password_lama' => 'required|string',
            'password'      => 'required|string|min:8|confirmed|different:password_lama',
        ], [
            'password.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        if (! Hash::check($request->password_lama, $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return $this->kembali('Password berhasil diganti');
    }

    public function destroyFoto(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = $request->user();
        $this->hapusFotoLama($user);
        $user->photo = null;
        $user->save();

        return $this->kembali('Foto profil dihapus');
    }

    /** Tujuan login operator: halaman pertama yang diizinkan, atau profil. */
    public function halamanAwal(Request $request)
    {
        return redirect(HakAksesGudang::halamanAwal($request->user()) ?? route('profil.edit'));
    }

    /** Kembali ke tab profil yang sedang dibuka (?menu=...), bukan selalu ke tab Akun. */
    private function kembali(string $pesan)
    {
        $asal = url()->previous();
        $tujuan = str_starts_with($asal, route('profil.edit')) ? $asal : route('profil.edit');

        return redirect($tujuan)->with('success', $pesan);
    }

    private function hapusFotoLama($user): void
    {
        if ($user->photo && Storage::disk('public')->exists($user->photo)) {
            Storage::disk('public')->delete($user->photo);
        }
    }
}
