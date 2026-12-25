<?php

namespace App\Http\Controllers;

use App\Models\KlienFinance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Token API finance (v1.15, khusus superadmin). Token tampil sekali saat dibuat dan bisa dicabut. */
class IntegrasiFinanceController extends Controller
{
    public function index()
    {
        $klien = KlienFinance::latest('id')->get();
        $log = DB::table('log_api_finance')->latest('id')->limit(50)->get();

        return view('admin.integrasi_finance', compact('klien', 'log'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'ip_diizinkan' => ['nullable', 'string', 'max:500', function ($attr, $nilai, $gagal) {
                foreach (preg_split('/[\s,]+/', (string) $nilai, -1, PREG_SPLIT_NO_EMPTY) as $ip) {
                    if (! filter_var($ip, FILTER_VALIDATE_IP)) {
                        $gagal('IP tidak valid: ' . $ip);
                    }
                }
            }],
        ]);
        [, $token] = KlienFinance::buat($data['nama'], $data['ip_diizinkan'] ?? null, $request->user()->id);

        return redirect()->route('integrasi-finance.index')->with('token_baru', $token);
    }

    public function cabut(Request $request, KlienFinance $klien)
    {
        if ($klien->aktif) {
            $klien->update(['aktif' => false, 'dicabut_oleh' => $request->user()->id, 'dicabut_pada' => now()]);
        }

        return back()->with('success', "Token {$klien->nama} dicabut.");
    }
}
