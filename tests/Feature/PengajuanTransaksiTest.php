<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\PengajuanTransaksi;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\PengajuanTransaksiNotif;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Pengajuan transaksi operator (v1.13): stok baru berubah setelah disetujui.
 * Memakai izin dari DB clone (migration 2026_12_21_000002). Data uji dibatalkan lewat transaksi.
 */
class PengajuanTransaksiTest extends TestCase
{
    use DatabaseTransactions;

    private function akun(string $role): User
    {
        return User::create([
            'name' => 'Uji ' . $role, 'username' => 'uji' . $role . uniqid(), 'email' => uniqid($role) . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => $role, 'status' => 'aktif',
        ]);
    }

    private function barang(int $stok = 10): Barang
    {
        return Barang::create([
            'kode_barang' => uniqid('UJI'), 'nama_barang' => 'Barang Uji ' . uniqid(),
            'harga_beli' => 1000, 'harga_jual' => 1500, 'stok' => $stok, 'status' => 'aktif',
        ]);
    }

    private function customer(): Customer
    {
        return Customer::create(['nama' => 'Customer Uji ' . uniqid()]);
    }

    private function ajukanPenjualan(User $operator, Barang $barang, int $jumlah = 3)
    {
        return $this->actingAs($operator)->post('/admin/pengajuan/penjualan', [
            'customer_id' => $this->customer()->id,
            'barang_ids' => [$barang->id], 'jumlah' => [$jumlah], 'kondisi' => ['normal'],
            'tanggal_penjualan' => '2026-12-21', 'catatan' => 'tolong cepat',
        ]);
    }

    public function test_operator_mengajukan_penjualan_stok_tidak_berubah_dan_admin_dikabari(): void
    {
        $admin = $this->akun('admin');
        $operator = $this->akun('operator');
        $barang = $this->barang(10);

        $this->ajukanPenjualan($operator, $barang)->assertRedirect()->assertSessionHas('success');

        $p = PengajuanTransaksi::where('user_id', $operator->id)->firstOrFail();
        $this->assertSame('menunggu', $p->status);
        $this->assertEquals(4500, $p->total);
        $this->assertSame(10, $barang->fresh()->stok);
        $this->assertSame(0, Penjualan::where('user_id', $operator->id)->count());
        $this->assertSame(1, $admin->notifications()->where('type', PengajuanTransaksiNotif::class)->count());
    }

    public function test_admin_menyetujui_penjualan_dicatat_atas_nama_operator(): void
    {
        $admin = $this->akun('admin');
        $operator = $this->akun('operator');
        $barang = $this->barang(10);
        $this->ajukanPenjualan($operator, $barang);
        $p = PengajuanTransaksi::where('user_id', $operator->id)->firstOrFail();

        $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/setujui")->assertSessionHas('success');

        $p->refresh();
        $this->assertSame('disetujui', $p->status);
        $this->assertSame($admin->id, (int) $p->diproses_oleh);
        $penjualan = Penjualan::findOrFail($p->transaksi_id);
        $this->assertSame($operator->id, (int) $penjualan->user_id);
        $this->assertEquals(4500, $penjualan->total_harga);
        $this->assertSame(7, $barang->fresh()->stok);
        $this->assertSame(3, $barang->fresh()->terjual);
        $this->assertSame(1, $operator->notifications()->count());

        // Setujui ulang (mis. dua admin bersamaan) tidak mencatat dua kali.
        $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/setujui")->assertSessionHas('error');
        $this->assertSame(1, Penjualan::where('user_id', $operator->id)->count());
        $this->assertSame(7, $barang->fresh()->stok);
    }

    public function test_stok_kurang_saat_disetujui_tidak_mencatat_apa_pun(): void
    {
        $admin = $this->akun('admin');
        $operator = $this->akun('operator');
        $barang = $this->barang(5);
        $this->ajukanPenjualan($operator, $barang, 4);
        $p = PengajuanTransaksi::where('user_id', $operator->id)->firstOrFail();
        $barang->update(['stok' => 2]); // terjual lewat jalur lain sebelum disetujui

        $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/setujui")
            ->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'tidak mencukupi'));

        $this->assertSame('menunggu', $p->fresh()->status);
        $this->assertSame(2, $barang->fresh()->stok);
        $this->assertSame(0, Penjualan::where('user_id', $operator->id)->count());
    }

    public function test_pengajuan_melebihi_stok_ditolak_saat_diajukan(): void
    {
        $operator = $this->akun('operator');
        $barang = $this->barang(2);

        $this->ajukanPenjualan($operator, $barang, 5)->assertSessionHas('error');
        $this->assertSame(0, PengajuanTransaksi::where('user_id', $operator->id)->count());
    }

    public function test_penolakan_wajib_alasan_dan_operator_dikabari(): void
    {
        $admin = $this->akun('admin');
        $operator = $this->akun('operator');
        $barang = $this->barang(10);
        $this->ajukanPenjualan($operator, $barang);
        $p = PengajuanTransaksi::where('user_id', $operator->id)->firstOrFail();

        $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/tolak", ['alasan_tolak' => ''])->assertSessionHasErrors('alasan_tolak');
        $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/tolak", ['alasan_tolak' => 'Harga belum disepakati'])->assertSessionHas('success');

        $this->assertSame('ditolak', $p->fresh()->status);
        $this->assertSame(10, $barang->fresh()->stok);
        $this->assertSame('pengajuan_ditolak', $operator->notifications()->first()->data['jenis']);
    }

    public function test_pembelian_disetujui_menambah_stok_dan_harga_beli(): void
    {
        $admin = $this->akun('admin');
        $operator = $this->akun('operator');
        $barang = $this->barang(10);
        $supplier = Supplier::create(['nama' => 'Supplier Uji ' . uniqid()]);

        $this->actingAs($operator)->post('/admin/pengajuan/pembelian', [
            'supplier_id' => $supplier->id, 'barang_ids' => [$barang->id], 'jumlah' => [5], 'harga_beli' => [2000],
            'tanggal_pembelian' => '2026-12-21',
        ])->assertSessionHas('success');
        $p = PengajuanTransaksi::where('user_id', $operator->id)->firstOrFail();
        $this->assertSame(10, $barang->fresh()->stok);

        $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/setujui")->assertSessionHas('success');

        $barang->refresh();
        $this->assertSame(15, $barang->stok);
        $this->assertEquals(2000, $barang->harga_beli);
        $this->assertEquals(3000, $barang->harga_jual); // margin lama 50% dipertahankan
        $this->assertSame($operator->id, (int) Pembelian::findOrFail($p->fresh()->transaksi_id)->user_id);
    }

    public function test_operator_tidak_bisa_mencatat_langsung_atau_menyetujui(): void
    {
        $operator = $this->akun('operator');
        $barang = $this->barang(10);

        $this->actingAs($operator)->get('/admin/penjualan/create')->assertForbidden();
        $this->actingAs($operator)->get('/admin/pembelian/create')->assertForbidden();
        $this->actingAs($operator)->get('/admin/penjualan')->assertOk()->assertSee('Ajukan Penjualan');

        $this->ajukanPenjualan($operator, $barang);
        $p = PengajuanTransaksi::where('user_id', $operator->id)->firstOrFail();
        $this->actingAs($operator)->post("/admin/pengajuan/{$p->id}/setujui")->assertForbidden();
        $this->assertSame(10, $barang->fresh()->stok);
    }

    public function test_operator_hanya_melihat_dan_mengubah_miliknya_selama_menunggu(): void
    {
        $admin = $this->akun('admin');
        $operator = $this->akun('operator');
        $operatorLain = $this->akun('operator');
        $barang = $this->barang(10);
        $this->ajukanPenjualan($operator, $barang);
        $p = PengajuanTransaksi::where('user_id', $operator->id)->firstOrFail();

        $this->actingAs($operatorLain)->get("/admin/pengajuan/{$p->id}")->assertForbidden();
        $this->actingAs($operator)->get("/admin/pengajuan/{$p->id}/ubah")->assertOk()->assertSee('Simpan Perubahan Pengajuan');

        $this->actingAs($operator)->put("/admin/pengajuan/{$p->id}", [
            'customer_id' => $p->data['customer_id'], 'barang_ids' => [$barang->id], 'jumlah' => [6], 'kondisi' => ['normal'],
            'tanggal_penjualan' => '2026-12-22',
        ])->assertSessionHas('success');
        $this->assertSame(6, $p->fresh()->data['barang'][0]['jumlah']);

        $this->actingAs($admin)->post("/admin/pengajuan/{$p->id}/tolak", ['alasan_tolak' => 'Tidak jadi']);
        $this->actingAs($operator)->get("/admin/pengajuan/{$p->id}/ubah")->assertRedirect("/admin/pengajuan/{$p->id}");
        $this->actingAs($operator)->post("/admin/pengajuan/{$p->id}/batal")->assertRedirect("/admin/pengajuan/{$p->id}");
        $this->assertSame('ditolak', $p->fresh()->status);
    }

    public function test_input_admin_lama_tetap_sama(): void
    {
        $admin = $this->akun('admin');
        $barang = $this->barang(3);
        $customer = $this->customer();

        $this->actingAs($admin)->post('/admin/penjualan', [
            'customer_id' => $customer->id, 'barang_ids' => [$barang->id], 'jumlah' => [5], 'kondisi' => ['normal'],
            'tanggal_penjualan' => '2026-12-21',
        ])->assertSessionHas('error', "Stok barang {$barang->nama_barang} tidak mencukupi. Stok tersedia: 3, jumlah yang diminta: 5");
        $this->assertSame(0, Penjualan::where('customer_id', $customer->id)->count());

        $this->actingAs($admin)->post('/admin/penjualan', [
            'customer_id' => $customer->id, 'barang_ids' => [$barang->id], 'jumlah' => [2], 'kondisi' => ['normal'],
            'tanggal_penjualan' => '2026-12-21',
        ])->assertRedirect(route('penjualan.index'))->assertSessionHas('success', 'Penjualan berhasil disimpan.');
        $this->assertSame(1, $barang->fresh()->stok);
        $this->assertSame($admin->id, (int) Penjualan::where('customer_id', $customer->id)->value('user_id'));
    }
}
