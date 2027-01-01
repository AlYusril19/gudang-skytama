<?php

namespace App\Http\Controllers;

use App\Support\Tema;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Simpan tema tampilan milik pengguna yang login (panel Atur Tampilan, v1.16). */
class TemaController extends Controller
{
    public function update(Request $request)
    {
        $aturan = ['warna' => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'], 'bawaan' => 'sometimes|boolean'];
        foreach (Tema::PILIHAN as $k => $boleh) {
            $aturan[$k] = ['sometimes', Rule::in(array_keys($boleh))];
        }
        $data = $request->validate($aturan);
        $id = (int) $request->user()->id;
        $isi = Tema::simpan($id, $request->boolean('bawaan') ? [] : array_diff_key($data, ['bawaan' => 1]) + Tema::milik($id));

        return response()->json(['isi' => $isi, 'atribut' => Tema::atribut($isi)]);
    }
}
