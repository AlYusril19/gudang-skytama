<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\KasRekening;
use App\Models\KatalogOrder;
use App\Models\PembayaranTransaksi;
use App\Models\Penjualan;
use App\Models\User;
use App\Support\Pembayaran;
use App\Support\TransaksiGudang;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Cetak struk penjualan lunas (v1.16.4). Data uji dibatalkan lewat transaksi DB clone. */
class StrukPenjualanTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->akun('admin');
    }

    private function akun(string $role): User
    {
        return User::create(['name' => 'Uji ' . $role, 'email' => uniqid($role) . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => $role, 'status' => 'aktif']);
    }

    /** Total 30.000 (2 x 15.000), harga beli 12.345 */
    private function penjualan(?int $mitraId = null): Penjualan
    {
        $b = Barang::create(['kode_barang' => uniqid('UJI'), 'nama_barang' => 'Router Uji ' . uniqid(),
            'harga_beli' => 12345, 'harga_jual' => 15000, 'stok' => 100, 'status' => 'aktif']);
        $c = Customer::create(['nama' => 'Cust Uji ' . uniqid(), 'mitra_id' => $mitraId]);

        return TransaksiGudang::catatPenjualan($this->admin->id, $c->id, now()->toDateString(), [$b->id], [2]);
    }

    private function bayar(Penjualan $p, int $nominal, string $jenis = 'bayar'): PembayaranTransaksi
    {
        return Pembayaran::catat($p, ['kunci_kirim' => (string) Str::uuid(), 'jenis' => $jenis, 'metode' => 'tunai',
            'kas_rekening_id' => KasRekening::where('jenis', 'tunai')->where('aktif', true)->value('id'),
            'nominal' => $nominal, 'waktu_bayar' => now()->format('Y-m-d H:i:s')], $this->admin);
    }

    /** Struk ditolak server, dan tombolnya tidak ada di detail maupun daftar. */
    private function assertDitolak(Penjualan $p, string $pesan): void
    {
        $url = route('penjualan.struk', $p->id);
        $this->actingAs($this->admin)->get($url)->assertRedirect(route('penjualan.show', $p->id))
            ->assertSessionHas('error', fn ($x) => str_contains($x, $pesan));
        $this->get(route('penjualan.show', $p->id))->assertOk()->assertDontSee($url);
        $this->get(route('penjualan.index', ['search' => $p->customer->nama]))->assertOk()->assertSee('#' . $p->id)->assertDontSee($url);
    }

    private function assertTercetak(Penjualan $p)
    {
        $url = route('penjualan.struk', $p->id);
        $this->actingAs($this->admin)->get(route('penjualan.show', $p->id))->assertOk()->assertSee($url);
        $this->get(route('penjualan.index', ['search' => $p->customer->nama]))->assertOk()->assertSee($url);

        return $this->get($url)->assertOk()->assertSee('LUNAS');
    }

    public function test_hanya_lunas_yang_bisa_dicetak(): void
    {
        $p = $this->penjualan();
        $this->assertDitolak($p, 'Rp 30.000');
        $this->bayar($p, 10000);
        $this->assertDitolak($p, 'Rp 20.000');
        $this->bayar($p, 20000);

        $this->assertTercetak($p)
            ->assertSee([$p->customer->nama, $this->admin->name, 'Router Uji', '2 x Rp 15.000', 'Rp 30.000', 'Bayar tunai', 'Total dibayar', config('katalog.nama_toko')])
            ->assertDontSee('12.345')->assertDontSee('Ongkir');
    }

    public function test_pembayaran_batal_dan_pengembalian(): void
    {
        $p = $this->penjualan();
        $salah = $this->bayar($p, 30000);
        $this->assertTercetak($p);
        Pembayaran::batalkan($salah, 'salah catat', $this->admin);
        $this->assertDitolak($p, 'belum' === Pembayaran::untuk($p)['status'] ? 'Rp 30.000' : '-');

        $this->bayar($p, 30000);
        $this->bayar($p, 5000, 'pengembalian');
        $this->assertDitolak($p, 'Rp 5.000');
        $this->bayar($p, 5000);
        // Baris yang dibatalkan tidak ikut: 2 bayar + 1 pengembalian, jumlahnya sama dengan total.
        $html = $this->assertTercetak($p)->assertSee('-Rp 5.000')->getContent();
        $this->assertSame([2, 1], [substr_count($html, 'Bayar tunai'), substr_count($html, 'Pengembalian tunai')]);
    }

    public function test_lebih_bayar_dan_data_lama_ditolak(): void
    {
        $p = $this->penjualan();
        $this->bayar($p, 30000);
        $p->forceFill(['total_harga' => 25000])->save();
        $this->assertDitolak($p, 'melebihi tagihan');

        $lama = $this->penjualan();
        $lama->forceFill(['created_at' => '2020-01-01 00:00:00'])->save();
        $this->assertDitolak($lama, 'tidak dicatat');
    }

    public function test_mitra_dan_kegiatan_teknisi_ditolak(): void
    {
        $this->assertDitolak($this->penjualan($this->akun('mitra')->id), 'web teknisi');

        $keluar = $this->penjualan();
        $keluar->forceFill(['customer_id' => null, 'kegiatan' => 'perbaikan'])->save();
        $this->actingAs($this->admin)->get(route('penjualan.struk', $keluar->id))->assertSessionHas('error', fn ($x) => str_contains($x, 'web teknisi'));
        $this->get('/admin/penjualan/999999999/struk')->assertNotFound();
    }

    public function test_order_tamu_termasuk_ongkir(): void
    {
        $p = $this->penjualan();
        $order = KatalogOrder::create(['kode' => 'UJI-' . Str::random(10), 'nama' => 'Tamu', 'hp' => '081234567890', 'alamat' => 'A', 'kota' => 'K',
            'pengiriman' => 'kurir', 'ongkir' => 5000, 'subtotal' => 30000, 'total_diskon' => 0, 'total' => 35000, 'metode_bayar' => 'transfer',
            'status_bayar' => 'belum', 'status' => 'dikonfirmasi', 'penjualan_id' => $p->id, 'customer_id' => $p->customer_id]);
        $this->bayar($p, 30000);
        $this->assertDitolak($p, 'Rp 5.000');
        $this->bayar($p, 5000);
        $this->assertTercetak($p)->assertSeeInOrder(['Subtotal barang', 'Rp 30.000', 'Ongkir', 'Rp 5.000', 'TOTAL', 'Rp 35.000']);
        $this->get(route('katalog-order.show', $order->id))->assertOk()->assertSee(route('penjualan.struk', $p->id));

        // Ongkir belum diisi = tagihan belum final, walau barangnya sudah terbayar.
        $order->update(['ongkir' => null, 'total' => 30000]);
        $this->bayar($p, 5000, 'pengembalian');
        $this->assertDitolak($p, 'Ongkir');
    }

    public function test_izin(): void
    {
        $p = $this->penjualan();
        $this->bayar($p, 30000);
        $url = route('penjualan.struk', $p->id);
        $this->get($url)->assertRedirect(route('login'));
        // Operator boleh melihat penjualan, tetapi bawaannya tidak boleh melihat pembayaran.
        $operator = $this->akun('operator');
        $this->actingAs($operator)->get(route('penjualan.show', $p->id))->assertOk()->assertDontSee($url);
        $this->assertNotSame(200, $this->actingAs($operator)->get($url)->getStatusCode());
        $this->assertNotSame(200, $this->actingAs($this->akun('mitra'))->get($url)->getStatusCode());
    }
}
