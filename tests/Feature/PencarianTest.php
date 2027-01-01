<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\Kategori;
use App\Models\PengajuanTransaksi;
use App\Models\Penjualan;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Diskusi;
use App\Support\HakAksesGudang;
use App\Support\Pencarian;
use App\Support\PesanPribadi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Pencarian semua isi panel (v1.16.3). Data uji dibatalkan lewat transaksi DB clone. */
class PencarianTest extends TestCase
{
    use DatabaseTransactions;

    private User $super;
    private Barang $barang;
    private Customer $customer;
    private Penjualan $jual;

    protected function setUp(): void
    {
        parent::setUp();
        Diskusi::lupakanMemo();
        $this->super = $this->akun('superadmin', 'Zulkarnain Uji');
        $kategori = Kategori::create(['nama_kategori' => 'Zkategori', 'satuan' => 'pcs']);
        $this->barang = Barang::create(['kode_barang' => 'ZQ-901', 'nama_barang' => 'Zantena Grid', 'kategori_id' => $kategori->id,
            'harga_beli' => 77123, 'harga_jual' => 98765, 'stok' => 3, 'stok_minimal' => 1, 'status' => 'aktif']);
        $this->customer = Customer::create(['nama' => 'Zbudi Jaya', 'hp' => '081299887766']);
        $this->jual = Penjualan::create(['customer_id' => $this->customer->id, 'user_id' => $this->super->id, 'tanggal_penjualan' => '2031-02-13', 'total_harga' => 5432100]);
        $this->jual->penjualanBarang()->create(['barang_id' => $this->barang->id, 'jumlah' => 1, 'harga_jual' => 5432100]);
    }

    private function akun(string $role, ?string $nama = null): User
    {
        return User::create(['name' => $nama ?? 'Uji ' . $role, 'email' => uniqid($role) . '@contoh.test', 'password' => bcrypt('rahasia-uji'), 'role' => $role, 'status' => 'aktif']);
    }

    private function izin(string $role, array $kode): void
    {
        $hak = HakAksesGudang::instance();
        $hak->simpan([$role => $kode] + $hak->peta());
    }

    /** @return array<string, string[]> jenis => judul-judul */
    private function cari(string $q, ?User $u = null): array
    {
        return collect($this->actingAs($u ?? $this->super)->getJson('/cari/cepat?q=' . urlencode($q))->assertOk()->json('grup'))
            ->mapWithKeys(fn ($g) => [$g['jenis'] => array_column($g['hasil'], 'judul')])->all();
    }

    public function test_satu_penjualan_ditemukan_dari_berbagai_kata(): void
    {
        $judul = "Penjualan #{$this->jual->id} · Zbudi Jaya";
        foreach (['zbudi', 'ZBUDI zantena', 'zantena 2031', "#{$this->jual->id}", '5432100', 'Rp 5.432.100', '13/02/2031', '13 februari 2031', 'feb 2031', '2031-02-13',
            'penjualan zbudi', 'zq-901', '0812-9988-7766', '+6281299887766', 'zulkarnain zbudi'] as $q) {
            if ($q === 'zantena 2031') {
                $this->assertArrayNotHasKey('penjualan', $this->cari($q)); // angka lepas bukan tanggal: semua kata harus cocok
                continue;
            }
            $this->assertContains($judul, $this->cari($q)['penjualan'] ?? [], $q);
        }
        $this->assertArrayNotHasKey('penjualan', $this->cari('zbudi tidakadayangbegini'));
    }

    public function test_semua_jenis_data_ditemukan(): void
    {
        Notification::fake();
        $u = $this->super;
        $lawan = $this->akun('admin', 'Zlawan Bicara');
        Supplier::create(['nama' => 'Zpemasok']);
        $beli = \App\Models\Pembelian::create(['supplier_id' => Supplier::where('nama', 'Zpemasok')->value('id'), 'user_id' => $u->id, 'tanggal_pembelian' => '2031-01-01', 'total_harga' => 1]);
        Penjualan::create(['user_id' => $u->id, 'tanggal_penjualan' => '2031-01-01', 'total_harga' => 1, 'kegiatan' => 'zpasang', 'laporan_id' => 987654]);
        \App\Models\Pembelian::create(['user_id' => $u->id, 'tanggal_pembelian' => '2031-01-01', 'total_harga' => 1, 'kegiatan' => 'zkembali', 'laporan_id' => 987655]);
        PengajuanTransaksi::create(['jenis' => 'penjualan', 'user_id' => $lawan->id, 'status' => 'menunggu', 'total' => 1,
            'data' => ['customer_id' => $this->customer->id, 'tanggal' => '2031-01-01', 'barang' => [['barang_id' => $this->barang->id, 'jumlah' => 1, 'kondisi' => 'normal']]]]);
        $order = \App\Models\KatalogOrder::create(['kode' => 'SKY-310101-ZZZ1', 'nama' => 'Zpembeli', 'hp' => '0877', 'alamat' => 'x', 'pengiriman' => 'kurir', 'subtotal' => 1, 'total' => 1, 'metode_bayar' => 'transfer', 'status' => 'baru']);
        $order->barang()->create(['barang_id' => $this->barang->id, 'nama_barang' => 'Zantena Grid', 'jumlah' => 1, 'harga_normal' => 1, 'harga_satuan' => 1, 'subtotal' => 1]);
        $kas = \App\Models\KasRekening::create(['nama' => 'Zbank', 'jenis' => 'bank', 'nomor_rekening' => '99001122']);
        \App\Models\PembayaranTransaksi::create(['jenis_transaksi' => 'penjualan', 'transaksi_id' => $this->jual->id, 'arah' => 'masuk', 'jenis' => 'bayar', 'metode' => 'transfer', 'kas_rekening_id' => $kas->id,
            'nominal' => 4321, 'waktu_bayar' => now(), 'nomor_referensi' => 'ZREF7', 'label_transaksi' => 'Penjualan', 'status' => 'sah']);
        foreach (['tandai_rusak', 'hilang'] as $j) {
            \App\Models\MutasiStok::create(['barang_id' => $this->barang->id, 'jenis' => $j, 'jumlah' => 1, 'harga_beli' => 1, 'user_id' => $u->id, 'tanggal' => '2031-01-01', 'keterangan' => 'zcatatan']);
        }
        \App\Models\KatalogOngkirZona::create(['nama' => 'Zkota', 'tarif' => 5000]);
        Diskusi::kirim($u, $this->barang, 'zkomentar 100% <b>aneh</b>', []);
        PesanPribadi::kirim($u, PesanPribadi::percakapan($u->id, $lawan->id), 'zrahasia');
        DB::table('notifications')->insert(['id' => (string) \Illuminate\Support\Str::uuid(), 'type' => 'x', 'notifiable_type' => $u->getMorphClass(), 'notifiable_id' => $u->id,
            'data' => json_encode(['judul' => 'Zkabar Baru', 'isi' => 'y', 'url' => '/zurl']), 'created_at' => now(), 'updated_at' => now()]);

        foreach (['kategori' => 'zkategori', 'barang' => 'zq-901', 'customer' => 'zbudi', 'supplier' => 'zpemasok', 'pembelian' => 'zpemasok', 'barangKeluar' => '987654', 'barangMasuk' => 'zkembali',
            'order' => 'zantena', 'pembayaran' => 'zref7', 'stokKondisi' => 'zcatatan', 'barangHilang' => 'zantena zcatatan', 'akun' => 'zlawan', 'kas' => '99001122', 'zona' => 'zkota',
            'diskusi' => '100%', 'pesan' => 'zlawan', 'notifikasi' => 'zkabar', 'panduan' => 'ongkir', 'halaman' => 'setting bot'] as $jenis => $q) {
            $this->assertArrayHasKey($jenis, $this->cari($q), "{$jenis} ← {$q}");
            $this->actingAs($u)->get('/cari?jenis=' . $jenis . '&q=' . urlencode($q))->assertOk()->assertSee('<mark>', false)->assertDontSee('<b>aneh</b>', false);
        }
        $this->assertArrayHasKey('pengajuan', $this->cari('zlawan zbudi zantena'));
        $this->assertSame([], $this->cari('zrahasia'), 'isi pesan pribadi tidak boleh bisa dicari');
        $this->assertSame([], $this->cari('zurl'), 'hanya judul & isi notifikasi');
        $this->assertArrayNotHasKey('barang', $this->cari('100%'), '% adalah huruf biasa');

        // Setiap tautan hasil bisa dibuka.
        foreach (['z', 'zantena', 'zlawan', 'zcatatan', 'zref7', 'zkota', '987654', 'daftar'] as $q) {
            foreach ($this->getJson('/cari/cepat?q=' . $q)->json('grup') as $g) {
                foreach ($g['hasil'] as $h) {
                    $r = $this->get(strtok($h['url'], '#'));
                    $this->assertContains($r->status(), $g['jenis'] === 'notifikasi' ? [302] : [200], $h['url']);
                }
            }
        }
    }

    public function test_hasil_mengikuti_izin(): void
    {
        $this->izin('operator', ['penjualan.ajukan']);
        $op = $this->akun('operator');
        $isi = ['jenis' => 'penjualan', 'status' => 'menunggu', 'total' => 1, 'catatan' => 'zmilik', 'data' => ['customer_id' => $this->customer->id, 'barang' => []]];
        $milik = PengajuanTransaksi::create($isi + ['user_id' => $op->id]);
        PengajuanTransaksi::create($isi + ['user_id' => $this->super->id]);

        $this->assertSame(["Pengajuan Penjualan #{$milik->id}"], $this->cari('zmilik', $op)['pengajuan']);
        $this->assertSame([], array_diff(array_keys($this->cari('zantena', $op)), ['pengajuan']));
        $this->assertSame([], array_diff(array_keys($this->cari('zbudi', $op)), ['pengajuan']));
        $this->actingAs($op)->get('/cari?jenis=barang&q=zantena')->assertOk()->assertDontSee('ZQ-901'); // jenis terlarang lewat URL
        $menu = $this->cari('barang', $op)['halaman'] ?? [];
        $this->assertNotContains('Daftar Barang', $menu);
        $this->assertNotContains('Hak Akses Role', $this->cari('hak akses', $op)['halaman'] ?? []);

        // Barang keluar tanpa izin detail: diarahkan ke daftar yang boleh dibuka
        Penjualan::create(['user_id' => $op->id, 'tanggal_penjualan' => '2031-01-01', 'total_harga' => 1, 'kegiatan' => 'zpasang', 'laporan_id' => 987654]);
        $this->izin('operator', ['barang_keluar.lihat']);
        $url = $this->actingAs($op)->getJson('/cari/cepat?q=zpasang')->json('grup.0.hasil.0.url');
        $this->assertStringContainsString('/admin/barang-keluar?search=987654', $url);
        $this->get($url)->assertOk()->assertSee('987654');
    }

    public function test_harga_modal_tidak_pernah_tampil(): void
    {
        $this->assertStringNotContainsString('77.123', $this->actingAs($this->super)->getJson('/cari/cepat?q=zantena')->assertOk()->getContent());
        $this->assertArrayNotHasKey('barang', $this->cari('77123'));
    }

    public function test_menu_sidebar_semua_bisa_dicari(): void
    {
        preg_match_all("/href=\"\{\{ route\('([\w.-]+)'\)/", file_get_contents(resource_path('views/layouts/partials/menu_sidebar.blade.php')), $m);
        $this->assertGreaterThan(20, count($m[1]));
        $this->assertSame([], array_values(array_diff($m[1], array_column(Pencarian::HALAMAN, 2))));
    }

    public function test_masukan_aneh_dan_tamu(): void
    {
        foreach (['', 'a', '%', '\\', "'", '#', '__', '((', '32/13/2031', str_repeat('kata ', 60), "x\xff\xfe", '99999999999999999999', '🙂🙂'] as $q) {
            $this->actingAs($this->super)->getJson('/cari/cepat?q=' . rawurlencode($q))->assertOk();
            $this->get('/cari?q=' . rawurlencode($q))->assertOk();
        }
        $this->get('/cari?q[]=x&jenis[]=y')->assertOk();
        $this->get('/cari?q=<script>x')->assertOk()->assertDontSee('<script>x', false);
        auth()->logout();
        $this->getJson('/cari/cepat?q=zantena')->assertUnauthorized();
        $this->get('/cari?q=zantena')->assertRedirect('/login');
    }

    public function test_beranda_staff_punya_kotak_cari(): void
    {
        $this->izin('staff', ['beranda.staff']);
        $this->actingAs($this->akun('staff'))->get('/staff')->assertOk()->assertSee('data-cari-global', false);
    }
}
