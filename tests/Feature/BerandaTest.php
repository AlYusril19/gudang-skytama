<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\PengajuanTransaksi;
use App\Models\User;
use App\Support\HakAksesGudang;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Dashboard & Beranda Staff mengikuti izin (v1.16.1). Data uji dibatalkan lewat transaksi DB clone. */
class BerandaTest extends TestCase
{
    use DatabaseTransactions;

    private function akun(string $role): User
    {
        return User::create(['name' => 'Uji ' . $role, 'email' => uniqid($role) . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => $role, 'status' => 'aktif']);
    }

    private function izin(string $role, array $kode): void
    {
        $hak = HakAksesGudang::instance();
        $hak->simpan([$role => $kode] + $hak->peta());
    }

    public function test_admin_melihat_aset_dan_antrean_persetujuan(): void
    {
        $this->izin('admin', ['dashboard.lihat', 'barang.lihat', 'barang.kelola', 'penjualan.lihat', 'penjualan.kelola', 'transaksi.setujui']);
        PengajuanTransaksi::create(['jenis' => 'penjualan', 'user_id' => $this->akun('operator')->id, 'status' => 'menunggu', 'data' => ['barang' => []], 'total' => 5000]);

        $this->actingAs($this->akun('admin'))->get('/admin/dashboard')->assertOk()
            ->assertSee('Total aset')->assertSee('Catat penjualan')->assertSee('Pengajuan menunggu persetujuan')
            ->assertDontSee('<span>Stok normal</span>', false)->assertDontSee('Belum dibayar customer')->assertDontSee('Barang hilang');
    }

    public function test_operator_tidak_melihat_nilai_modal_dan_hanya_pengajuannya(): void
    {
        $this->izin('operator', ['dashboard.lihat', 'barang.lihat', 'penjualan.lihat', 'penjualan.ajukan']);
        $saya = $this->akun('operator');
        $milik = PengajuanTransaksi::create(['jenis' => 'penjualan', 'user_id' => $saya->id, 'status' => 'ditolak', 'diproses_pada' => now(), 'data' => ['barang' => []], 'total' => 1]);
        $lain = PengajuanTransaksi::create(['jenis' => 'penjualan', 'user_id' => $this->akun('operator')->id, 'status' => 'menunggu', 'data' => ['barang' => []], 'total' => 1]);

        $this->actingAs($saya)->get('/admin/dashboard')->assertOk()
            ->assertSee('Stok normal')->assertSee('Ajukan penjualan')->assertSee('Pengajuan Anda ditolak')->assertSee("Penjualan #{$milik->id}")
            ->assertDontSee('Total aset')->assertDontSee('Catat penjualan')->assertDontSee("Penjualan #{$lain->id}")->assertDontSee('Pengajuan Anda masih menunggu');
    }

    public function test_dashboard_tanpa_izin_lain_tetap_terbuka(): void
    {
        $this->izin('operator', ['dashboard.lihat']);
        foreach (['', '?bulan=2&tahun=2026', '?bulan=13&tahun=abc'] as $q) {
            $this->actingAs($this->akun('operator'))->get('/admin/dashboard' . $q)->assertOk()
                ->assertDontSee('Total aset')->assertDontSee('12 bulan')->assertDontSee('Transaksi terbaru');
        }
    }

    public function test_jumlah_stok_menipis_sama_dengan_daftar_barang(): void
    {
        $this->izin('admin', ['dashboard.lihat', 'barang.lihat']);
        Barang::where('status', 'aktif')->firstOrFail()->update(['stok' => 0, 'stok_minimal' => 5]);
        $u = $this->akun('admin');
        $jumlah = $this->actingAs($u)->get('/admin/barang?stok_minimal=stok_minimal')->assertOk()->viewData('barangs')->count();
        $tugas = collect($this->get('/admin/dashboard')->assertOk()->viewData('perluTindakan'))->firstWhere('judul', 'Barang stok menipis');
        $this->assertSame($jumlah, $tugas['jumlah']);
    }

    public function test_beranda_staff(): void
    {
        $this->izin('staff', ['beranda.staff']);
        $this->actingAs($this->akun('staff'))->get('/staff')->assertOk()
            ->assertSee('Notifikasi terbaru')->assertDontSee('Barang stok menipis')->assertDontSee('Catat penjualan');
    }
}
