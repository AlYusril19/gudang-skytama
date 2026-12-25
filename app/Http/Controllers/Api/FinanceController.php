<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KasRekening;
use App\Models\PembayaranTransaksi;
use App\Support\ApiFinance;
use App\Support\Pembayaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** API finance v1 (v1.15): hanya baca. Setiap tarikan dicatat di log_api_finance. Kontrak: docs/API-FINANCE-V1.md */
class FinanceController extends Controller
{
    public function tagihan(Request $request, string $jenis): JsonResponse
    {
        $query = Pembayaran::queryTagihan($jenis)->with($jenis === Pembayaran::PENJUALAN ? 'customer' : 'supplier');

        return $this->kirim($request, "tagihan/{$jenis}", ApiFinance::halaman($query, $request, "tanggal_{$jenis}", fn ($t) => ApiFinance::tagihan($jenis, $t)));
    }

    /** Semua id tagihan yang masih milik gudang: id yang hilang = transaksinya dihapus atau pindah ke web teknisi. */
    public function tagihanAktif(Request $request, string $jenis): JsonResponse
    {
        $ids = Pembayaran::queryTagihan($jenis)->orderBy("{$jenis}.id")->toBase()->pluck('id')->map(fn ($i) => (int) $i)->all();

        return $this->kirim($request, "tagihan/{$jenis}/aktif", ['data' => $ids]);
    }

    public function uang(Request $request, string $arah): JsonResponse
    {
        return $this->kirim($request, "uang-{$arah}", ApiFinance::halamanUang($arah, $request));
    }

    public function uangSatu(Request $request, string $arah, int $id): JsonResponse
    {
        $b = ApiFinance::queryUang($arah)->find($id);
        if (! $b) {
            $this->catat($request, "uang-{$arah}/{$id}", 0, 404);

            return response()->json(['pesan' => 'Data tidak ditemukan.'], 404);
        }

        return $this->kirim($request, "uang-{$arah}/{$id}", ['data' => ApiFinance::uang($b, true)], 1);
    }

    public function rekening(Request $request): JsonResponse
    {
        return $this->kirim($request, 'rekening', ['data' => KasRekening::urut()->get()->map(fn ($k) => ApiFinance::rekening($k, true))->all(), 'kursor_berikut' => null]);
    }

    /** Total per periode untuk mencocokkan hasil tarikan; per_halaman/kursor/diubah_sejak tidak berpengaruh. */
    public function ringkasan(Request $request): JsonResponse
    {
        return $this->kirim($request, 'ringkasan', ['data' => ApiFinance::ringkasan($request)], 1);
    }

    /** Bukti lewat tautan bertanda tangan dari uangSatu(); berlaku beberapa menit, tanpa header token. */
    public function berkas(PembayaranTransaksi $pembayaran)
    {
        abort_unless($pembayaran->bukti && Storage::disk('local')->exists($pembayaran->bukti), 404);

        return Storage::disk('local')->response($pembayaran->bukti);
    }

    private function kirim(Request $request, string $endpoint, array $hasil, ?int $jumlah = null): JsonResponse
    {
        $this->catat($request, $endpoint, $jumlah ?? count($hasil['data']), 200);

        return response()->json($hasil, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function catat(Request $request, string $endpoint, int $jumlah, int $status): void
    {
        try {
            DB::table('log_api_finance')->insert([
                'klien_id' => $request->attributes->get('finance_klien')?->id,
                'endpoint' => $endpoint,
                'parameter' => json_encode($request->query()),
                'jumlah_baris' => $jumlah,
                'status_http' => $status,
                'ip' => $request->ip(),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Log API finance gagal dicatat: ' . $e->getMessage());
        }
    }
}
