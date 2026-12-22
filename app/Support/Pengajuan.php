<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\PengajuanTransaksi;
use App\Models\User;
use App\Notifications\PengajuanTransaksiNotif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Alur pengajuan transaksi operator (v1.13).
 * Operator mengajukan → stok tidak berubah → penyetuju (izin transaksi.setujui) menyetujui → dicatat lewat
 * TransaksiGudang (kode yang sama dengan input admin) atas nama pengaju, atau ditolak dengan alasan.
 */
class Pengajuan
{
    /** Aturan validasi = aturan PenjualanController@store / PembelianController@store. */
    public static function aturan(string $jenis): array
    {
        if ($jenis === PengajuanTransaksi::PENJUALAN) {
            return [
                'customer_id' => ['required', Rule::exists('customers', 'id')->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', Customer::ARSIP))],
                'barang_ids' => 'required|array',
                'barang_ids.*' => 'exists:barang,id',
                'jumlah' => 'required|array',
                'jumlah.*' => 'integer|min:1',
                'kondisi' => 'nullable|array',
                'kondisi.*' => 'nullable|in:' . implode(',', KondisiStok::KELUAR),
                'tanggal_penjualan' => 'required|date',
                'catatan' => 'nullable|string|max:1000',
            ];
        }

        return [
            'supplier_id' => 'required|exists:supplier,id',
            'barang_ids' => 'required|array',
            'barang_ids.*' => 'exists:barang,id',
            'jumlah' => 'required|array',
            'jumlah.*' => 'integer|min:1',
            'harga_beli' => 'required|array',
            'harga_beli.*' => 'integer',
            'tanggal_pembelian' => 'required|date',
            'catatan' => 'nullable|string|max:1000',
        ];
    }

    /** Isi kolom `data` dari request form (bentuk sama dengan form admin). */
    public static function dataDariRequest(string $jenis, Request $request): array
    {
        $barang = [];
        foreach (array_values((array) $request->barang_ids) as $i => $barangId) {
            $baris = ['barang_id' => (int) $barangId, 'jumlah' => (int) ($request->jumlah[$i] ?? 0)];
            if ($jenis === PengajuanTransaksi::PENJUALAN) {
                $baris['kondisi'] = KondisiStok::normalisasi(array_values((array) $request->kondisi)[$i] ?? null);
            } else {
                $baris['harga_beli'] = (int) ($request->harga_beli[$i] ?? 0);
            }
            $barang[] = $baris;
        }

        return $jenis === PengajuanTransaksi::PENJUALAN
            ? ['customer_id' => (int) $request->customer_id, 'tanggal' => $request->tanggal_penjualan, 'barang' => $barang]
            : ['supplier_id' => (int) $request->supplier_id, 'tanggal' => $request->tanggal_pembelian, 'barang' => $barang];
    }

    /** Perkiraan total saat diajukan (harga jual bisa berubah sebelum disetujui; total akhir dihitung saat dicatat). */
    public static function hitungTotal(string $jenis, array $data): int
    {
        $total = 0;
        $barangs = Barang::whereIn('id', array_column($data['barang'], 'barang_id'))->get()->keyBy('id');
        foreach ($data['barang'] as $b) {
            if ($jenis === PengajuanTransaksi::PENJUALAN) {
                $barang = $barangs[$b['barang_id']] ?? null;
                $total += $barang ? KondisiStok::hargaJual($barang, $b['kondisi']) * $b['jumlah'] : 0;
            } else {
                $total += $b['harga_beli'] * $b['jumlah'];
            }
        }

        return (int) $total;
    }

    /** Pesan bila stok sekarang tidak cukup untuk pengajuan penjualan, atau null. */
    public static function cekStok(array $data): ?string
    {
        $perBarang = [];
        foreach ($data['barang'] as $b) {
            $kunci = $b['barang_id'] . '|' . $b['kondisi'];
            $perBarang[$kunci] = ($perBarang[$kunci] ?? 0) + $b['jumlah'];
        }
        $barangs = Barang::whereIn('id', array_column($data['barang'], 'barang_id'))->get()->keyBy('id');
        foreach ($perBarang as $kunci => $jumlah) {
            [$barangId, $kondisi] = explode('|', $kunci, 2);
            $barang = $barangs[(int) $barangId] ?? null;
            if (! $barang) {
                return 'Barang tidak ditemukan.';
            }
            $kolom = KondisiStok::kolom($kondisi);
            if ($barang->{$kolom} < $jumlah) {
                $jenisStok = $kondisi === KondisiStok::NORMAL ? 'Stok' : 'Stok ' . $kondisi;

                return "{$jenisStok} barang {$barang->nama_barang} tidak mencukupi. Stok tersedia: {$barang->{$kolom}}, jumlah yang diminta: {$jumlah}";
            }
        }

        return null;
    }

    public static function ajukan(string $jenis, User $pengaju, array $data, ?string $catatan): PengajuanTransaksi
    {
        $p = PengajuanTransaksi::create([
            'jenis' => $jenis,
            'user_id' => $pengaju->id,
            'status' => PengajuanTransaksi::MENUNGGU,
            'data' => $data,
            'total' => self::hitungTotal($jenis, $data),
            'catatan' => $catatan,
        ]);

        self::kabari(self::penyetuju($pengaju->id), $p, 'pengajuan_baru',
            "Pengajuan {$p->labelJenis()} baru", "{$pengaju->name} mengajukan {$p->labelJenis()} senilai " . formatRupiah($p->total) . '.', $pengaju);

        return $p;
    }

    public static function perbarui(PengajuanTransaksi $p, array $data, ?string $catatan): void
    {
        $p->update([
            'data' => $data,
            'total' => self::hitungTotal($p->jenis, $data),
            'catatan' => $catatan,
        ]);
    }

    /**
     * Setujui: catat transaksi atas nama pengaju lalu tandai disetujui, dalam satu transaksi DB.
     *
     * @throws RuntimeException bila sudah diproses; StokTidakCukup bila stok kurang saat disetujui
     */
    public static function setujui(PengajuanTransaksi $pengajuan, User $penyetuju): PengajuanTransaksi
    {
        $p = DB::transaction(function () use ($pengajuan, $penyetuju) {
            // Kunci baris supaya dua admin yang menekan Setujui bersamaan tidak mencatat dua kali.
            $p = PengajuanTransaksi::lockForUpdate()->findOrFail($pengajuan->id);
            if (! $p->menunggu()) {
                throw new RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
            }
            $d = $p->data;
            $barangIds = array_column($d['barang'], 'barang_id');
            $jumlah = array_column($d['barang'], 'jumlah');

            $transaksi = $p->jenis === PengajuanTransaksi::PENJUALAN
                ? TransaksiGudang::catatPenjualan($p->user_id, $d['customer_id'], $d['tanggal'], $barangIds, $jumlah, array_column($d['barang'], 'kondisi'))
                : TransaksiGudang::catatPembelian($p->user_id, $d['supplier_id'], $d['tanggal'], $barangIds, $jumlah, array_column($d['barang'], 'harga_beli'));

            $p->update([
                'status' => PengajuanTransaksi::DISETUJUI,
                'diproses_oleh' => $penyetuju->id,
                'diproses_pada' => now(),
                'transaksi_id' => $transaksi->id,
                'total' => $transaksi->total_harga,
            ]);

            return $p;
        });

        self::kabari(collect([$p->user])->filter(), $p, 'pengajuan_disetujui',
            "{$p->labelJenis()} disetujui", "Pengajuan {$p->labelJenis()} Anda disetujui {$penyetuju->name}. Stok sudah diperbarui.", $penyetuju);

        return $p;
    }

    public static function tolak(PengajuanTransaksi $pengajuan, User $penyetuju, string $alasan): PengajuanTransaksi
    {
        $p = DB::transaction(function () use ($pengajuan, $penyetuju, $alasan) {
            $p = PengajuanTransaksi::lockForUpdate()->findOrFail($pengajuan->id);
            if (! $p->menunggu()) {
                throw new RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
            }
            $p->update([
                'status' => PengajuanTransaksi::DITOLAK,
                'alasan_tolak' => $alasan,
                'diproses_oleh' => $penyetuju->id,
                'diproses_pada' => now(),
            ]);

            return $p;
        });

        self::kabari(collect([$p->user])->filter(), $p, 'pengajuan_ditolak',
            "{$p->labelJenis()} ditolak", "Ditolak {$penyetuju->name}: {$alasan}", $penyetuju);

        return $p;
    }

    public static function batal(PengajuanTransaksi $pengajuan): void
    {
        DB::transaction(function () use ($pengajuan) {
            $p = PengajuanTransaksi::lockForUpdate()->findOrFail($pengajuan->id);
            if (! $p->menunggu()) {
                throw new RuntimeException('Pengajuan ini sudah diproses sebelumnya.');
            }
            $p->update(['status' => PengajuanTransaksi::DIBATALKAN, 'diproses_pada' => now()]);
        });
    }

    /** Pengaju melihat miliknya; penyetuju melihat semua. Dipakai halaman detail & diskusi. */
    public static function bolehLihat($user, PengajuanTransaksi $p): bool
    {
        return $user && ((int) $p->user_id === (int) $user->id || self::bolehSetujui($user));
    }

    /** Boleh melihat semua pengajuan & memprosesnya. */
    public static function bolehSetujui($user): bool
    {
        return HakAksesGudang::boleh($user, 'transaksi.setujui');
    }

    /** Akun aktif yang boleh menyetujui (penerima notifikasi), selain pengaju. */
    public static function penyetuju(?int $kecuali = null)
    {
        $hak = HakAksesGudang::instance();
        $roles = collect(HakAksesGudang::ROLE_DIATUR)
            ->filter(fn ($r) => $hak->roleBoleh($r, 'transaksi.setujui'))
            ->push(HakAksesGudang::SUPERADMIN)->all();

        return User::whereIn('role', $roles)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '')->orWhere('status', 'aktif'))
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->get();
    }

    /** Angka badge sidebar: semua yang menunggu (penyetuju) atau milik sendiri yang menunggu. */
    public static function jumlahMenunggu($user): int
    {
        return PengajuanTransaksi::statusMenunggu()
            ->when(! self::bolehSetujui($user), fn ($q) => $q->where('user_id', $user->id))
            ->count();
    }

    /** Notifikasi lonceng; gagal kirim tidak membatalkan pengajuan. */
    private static function kabari($penerima, PengajuanTransaksi $p, string $jenis, string $judul, string $isi, User $aktor): void
    {
        try {
            foreach ($penerima as $u) {
                $u->notify(new PengajuanTransaksiNotif([
                    'jenis' => $jenis,
                    'judul' => $judul,
                    'isi' => $isi,
                    'url' => route('pengajuan.show', $p->id, false),
                    'label' => "Pengajuan #{$p->id}",
                    'pengajuan_id' => $p->id,
                    'aktor_id' => $aktor->id,
                    'aktor_nama' => $aktor->name,
                ]));
            }
        } catch (\Throwable $e) {
            Log::warning('Notifikasi pengajuan gagal: ' . $e->getMessage());
        }
    }
}
