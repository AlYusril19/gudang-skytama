<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\KasRekening;
use App\Models\KatalogOrder;
use App\Models\KlienFinance;
use App\Models\Pembelian;
use App\Models\PembayaranTransaksi;
use App\Models\Penjualan;
use App\Models\Supplier;
use App\Models\User;
use App\Support\Katalog;
use App\Support\Pembayaran;
use App\Support\TransaksiGudang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Pembayaran milik gudang & API finance (v1.15). Data uji dibatalkan lewat transaksi DB clone. */
class PembayaranGudangTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = $this->akun('admin');
        $this->super = $this->akun('superadmin');
    }

    private function akun(string $role): User
    {
        return User::create(['name' => 'Uji ' . $role, 'email' => uniqid($role) . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => $role, 'status' => 'aktif']);
    }

    private function barang(): Barang
    {
        return Barang::create(['kode_barang' => uniqid('UJI'), 'nama_barang' => 'Uji ' . uniqid(),
            'harga_beli' => 10000, 'harga_jual' => 15000, 'stok' => 100, 'status' => 'aktif']);
    }

    private function customer(?int $mitraId = null): Customer
    {
        return Customer::create(['nama' => 'Cust Uji ' . uniqid(), 'mitra_id' => $mitraId]);
    }

    /** Total 30.000 */
    private function penjualan(?Customer $c = null): Penjualan
    {
        return TransaksiGudang::catatPenjualan($this->admin->id, ($c ?? $this->customer())->id, now()->toDateString(), [$this->barang()->id], [2]);
    }

    /** Total 50.000 */
    private function pembelian(): Pembelian
    {
        $s = Supplier::create(['nama' => 'Supplier Uji ' . uniqid()]);

        return TransaksiGudang::catatPembelian($this->admin->id, $s->id, now()->toDateString(), [$this->barang()->id], [5], [10000]);
    }

    /** Total 30.000 + ongkir 5.000 */
    private function order(?User $mitra = null, array $ubah = []): KatalogOrder
    {
        $b = $this->barang();
        $o = KatalogOrder::create($ubah + ['kode' => 'UJI-' . Str::random(10), 'user_id' => $mitra?->id, 'nama' => 'Pembeli Uji', 'hp' => '081234567890',
            'alamat' => 'Alamat', 'kota' => 'Kota', 'pengiriman' => 'kurir', 'ongkir' => 5000, 'subtotal' => 30000, 'total_diskon' => 0, 'total' => 35000,
            'metode_bayar' => $mitra ? 'tempo' : 'transfer', 'status_bayar' => 'belum', 'status' => 'baru']);
        $o->barang()->create(['barang_id' => $b->id, 'nama_barang' => $b->nama_barang, 'jumlah' => 2, 'harga_normal' => 15000,
            'diskon_persen' => 0, 'harga_satuan' => 15000, 'subtotal' => 30000]);

        return $o->fresh();
    }

    private function bank(): KasRekening
    {
        return KasRekening::firstOrCreate(['nama' => 'Bank Uji'], ['jenis' => 'bank', 'nama_bank' => 'BCA', 'nomor_rekening' => '99900011122', 'atas_nama' => 'Uji', 'aktif' => true]);
    }

    private function bayar(string $jenis, Model $t, int $nominal, array $ubah = [], ?User $oleh = null)
    {
        return $this->actingAs($oleh ?? $this->admin)->post("/admin/pembayaran/{$jenis}/{$t->id}", $ubah + [
            'kunci_kirim' => (string) Str::uuid(), 'jenis' => 'bayar', 'metode' => 'transfer', 'kas_rekening_id' => $this->bank()->id,
            'nominal' => $nominal, 'waktu_bayar' => now()->format('Y-m-d\TH:i'), 'nomor_referensi' => 'REF1',
        ]);
    }

    private function statusBayar(Model $t): ?string
    {
        return Pembayaran::untuk($t->fresh())['status'] ?? null;
    }

    public function test_cicilan_sampai_lunas_dan_kelebihan_ditolak(): void
    {
        $p = $this->penjualan();
        $this->assertSame('belum', $this->statusBayar($p));
        $this->bayar('penjualan', $p, 10000)->assertSessionHas('success');
        $this->assertSame('sebagian', $this->statusBayar($p));
        $this->bayar('penjualan', $p, 20001)->assertSessionHas('error');
        $this->bayar('penjualan', $p, 20000)->assertSessionHas('success');
        $this->assertSame('lunas', $this->statusBayar($p));
        $b = PembayaranTransaksi::where('transaksi_id', $p->id)->where('jenis_transaksi', 'penjualan')->first();
        $this->assertSame(['masuk', $this->admin->id, 'REF1'], [$b->arah, (int) $b->dicatat_oleh, $b->nomor_referensi]);
        $this->actingAs($this->admin)->get("/admin/penjualan/{$p->id}")->assertOk()->assertSee('Lunas');
    }

    public function test_pembelian_uang_keluar_dan_total_tidak_boleh_di_bawah_yang_dibayar(): void
    {
        $p = $this->pembelian();
        $kas = KasRekening::where('nama', 'Cash Finance')->firstOrFail();
        $this->bayar('pembelian', $p, 40000, ['metode' => 'tunai', 'kas_rekening_id' => $kas->id, 'nomor_referensi' => null])->assertSessionHas('success');
        $this->assertSame('keluar', PembayaranTransaksi::where('jenis_transaksi', 'pembelian')->where('transaksi_id', $p->id)->value('arah'));

        $barang = $p->pembelianBarang()->first()->barang_id;
        $ubah = fn (int $jumlah) => $this->actingAs($this->admin)->put("/admin/pembelian/{$p->id}", ['supplier_id' => $p->supplier_id,
            'barang_ids' => [$barang], 'jumlah' => [$jumlah], 'harga_beli' => [10000], 'tanggal_pembelian' => now()->toDateString()]);
        $stok = Barang::find($barang)->stok;
        $ubah(3)->assertSessionHas('error');
        $this->assertSame($stok, Barang::find($barang)->stok);
        $this->assertEquals(50000, $p->fresh()->total_harga);
        $ubah(4)->assertSessionHas('success');
        $this->assertSame('lunas', $this->statusBayar($p));

        $this->actingAs($this->super)->delete("/admin/supplier/{$p->supplier_id}")->assertSessionHas('error');
        $this->assertNotNull($p->fresh());
    }

    public function test_metode_kas_dan_bukti_diperiksa_server(): void
    {
        $p = $this->penjualan();
        $tunai = KasRekening::where('jenis', 'tunai')->first()->id;
        $this->bayar('penjualan', $p, 1000, ['kas_rekening_id' => $tunai])->assertSessionHas('error');
        $this->bayar('penjualan', $p, 1000, ['metode' => 'tunai'])->assertSessionHas('error');
        $this->bayar('penjualan', $p, 1000, ['nomor_referensi' => null])->assertSessionHas('error');
        $this->bayar('penjualan', $p, 1000, ['waktu_bayar' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors('waktu_bayar');
        $this->bayar('penjualan', $p, 0)->assertSessionHasErrors('nominal');
        $this->bayar('penjualan', $p, 1000, ['bukti' => UploadedFile::fake()->create('x.php', 5)])->assertSessionHasErrors('bukti');
        // Berkas dari kiriman yang ditolak tidak tertinggal.
        $this->bayar('penjualan', $p, 99999999, ['bukti' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertSessionHas('error');
        $this->assertSame([], Storage::disk('local')->allFiles(Pembayaran::FOLDER_BUKTI));
        $this->assertSame('belum', $this->statusBayar($p));
    }

    public function test_kirim_dua_kali_hanya_tercatat_sekali(): void
    {
        $p = $this->penjualan();
        $kunci = (string) Str::uuid();
        $this->bayar('penjualan', $p, 10000, ['kunci_kirim' => $kunci]);
        $this->bayar('penjualan', $p, 10000, ['kunci_kirim' => $kunci])->assertSessionHas('success');
        $this->assertSame(10000, Pembayaran::untuk($p)['dibayar']);
    }

    public function test_batal_dan_pengembalian(): void
    {
        $p = $this->penjualan();
        $this->bayar('penjualan', $p, 30000);
        $b = PembayaranTransaksi::where('transaksi_id', $p->id)->latest('id')->first();
        $this->actingAs($this->admin)->post("/admin/pembayaran/{$b->id}/batal", ['alasan_batal' => 'x'])->assertForbidden();
        $this->actingAs($this->super)->post("/admin/pembayaran/{$b->id}/batal", ['alasan_batal' => ''])->assertSessionHasErrors('alasan_batal');

        $this->bayar('penjualan', $p, 30001, ['jenis' => 'pengembalian'])->assertSessionHas('error');
        $this->bayar('penjualan', $p, 10000, ['jenis' => 'pengembalian'])->assertSessionHas('success');
        $kembali = PembayaranTransaksi::where('transaksi_id', $p->id)->where('jenis', 'pengembalian')->first();
        $this->assertSame('keluar', $kembali->arah);
        $this->assertSame(20000, Pembayaran::untuk($p)['dibayar']);

        // Pembayaran yang sebagian sudah dikembalikan tidak bisa dibatalkan lebih dulu.
        $this->actingAs($this->super)->post("/admin/pembayaran/{$b->id}/batal", ['alasan_batal' => 'salah'])->assertSessionHas('error');
        $this->post("/admin/pembayaran/{$kembali->id}/batal", ['alasan_batal' => 'salah'])->assertSessionHas('success');
        $this->post("/admin/pembayaran/{$b->id}/batal", ['alasan_batal' => 'salah'])->assertSessionHas('success');
        $this->post("/admin/pembayaran/{$b->id}/batal", ['alasan_batal' => 'lagi'])->assertSessionHas('error');
        $this->assertSame('salah', $b->fresh()->alasan_batal);
        $this->assertSame('belum', $this->statusBayar($p));
    }

    public function test_hapus_transaksi_menunggu_uang_kembali_dan_riwayat_tetap_ada(): void
    {
        $p = $this->penjualan();
        $barang = $p->penjualanBarang()->first()->barang_id;
        $this->bayar('penjualan', $p, 30000);
        $this->actingAs($this->admin)->delete("/admin/penjualan/{$p->id}")->assertSessionHas('error');
        $this->assertSame(98, Barang::find($barang)->stok);
        $this->bayar('penjualan', $p, 30000, ['jenis' => 'pengembalian']);
        $this->delete("/admin/penjualan/{$p->id}")->assertSessionHas('success');
        $this->assertSame(100, Barang::find($barang)->stok);
        $riwayat = PembayaranTransaksi::where('jenis_transaksi', 'penjualan')->where('transaksi_id', $p->id)->get();
        $this->assertCount(2, $riwayat);
        // Transaksinya sudah tidak ada: pengembalian tidak boleh dibatalkan.
        $this->actingAs($this->super)->post('/admin/pembayaran/' . $riwayat->firstWhere('jenis', 'pengembalian')->id . '/batal', ['alasan_batal' => 'x'])->assertSessionHas('error');
    }

    public function test_milik_teknisi_ditolak_dan_tidak_dikirim_ke_finance(): void
    {
        $mitra = $this->akun('mitra');
        $keMitra = $this->penjualan($this->customer($mitra->id));
        $laporan = $this->penjualan();
        $laporan->update(['kegiatan' => 'mitra', 'laporan_id' => 987654321]);
        $sendiri = $this->penjualan();
        foreach ([$keMitra, $laporan] as $p) {
            $this->assertNull(Pembayaran::untuk($p));
            $this->bayar('penjualan', $p, 1000)->assertSessionHas('error');
            $this->get("/admin/penjualan/{$p->id}")->assertOk()->assertSee('web teknisi')->assertDontSee('Catat pembayaran');
        }
        $ids = $this->withToken($this->token())->getJson('/api/finance/v1/tagihan/penjualan/aktif')->assertOk()->json('data');
        $this->assertContains($sendiri->id, $ids);
        $this->assertNotContains($keMitra->id, $ids);
        $this->assertNotContains($laporan->id, $ids);

        // Sudah dibayar di gudang, lalu customernya menjadi mitra: tetap milik gudang.
        $this->bayar('penjualan', $sendiri, 1000);
        $sendiri->customer->update(['mitra_id' => $mitra->id]);
        $this->assertSame('sebagian', $this->statusBayar($sendiri));
    }

    /** G1: teknisi diberi tahu penjualan mana yang tetap ditagih gudang; field lain tidak berubah. */
    public function test_api_penjualan_mitra_menandai_yang_ditagih_gudang(): void
    {
        $mitra = $this->akun('mitra');
        $c = $this->customer();
        [$dibayar, $dikembalikan, $belum] = [$this->penjualan($c), $this->penjualan($c), $this->penjualan($c)];
        $this->bayar('penjualan', $dibayar, 10000)->assertSessionHas('success');
        $this->bayar('penjualan', $dikembalikan, 30000)->assertSessionHas('success');
        PembayaranTransaksi::where('transaksi_id', $dikembalikan->id)->where('jenis_transaksi', 'penjualan')->firstOrFail()->update(['status' => 'batal']);
        $ambil = fn () => collect($this->actingAs($mitra, 'sanctum')
            ->getJson("/api/get-penjualan-mitra/{$c->id}?bulan=" . now()->month . '&tahun=' . now()->year)->assertOk()->json())->keyBy('id');

        // masih customer biasa: semuanya ditagih gudang
        $this->assertSame([true, true, true], $ambil()->pluck('ditagih_gudang')->all());

        $c->update(['mitra_id' => $mitra->id]);
        $data = $ambil();
        $this->assertSame([$dibayar->id => true, $dikembalikan->id => false, $belum->id => false], $data->map(fn ($p) => $p['ditagih_gudang'])->all());

        // respons lama tetap sama persis, hanya bertambah satu field
        $lama = Penjualan::with('penjualanBarang.barang.kategori')->find($belum->id)->toArray();
        $baru = $data[$belum->id];
        unset($baru['ditagih_gudang']);
        $this->assertSame(json_decode(json_encode($lama), true), $baru);
        $this->getJson("/api/get-penjualan-mitra/{$c->id}?bulan=1&tahun=2001")->assertOk()->assertExactJson([]);
    }

    public function test_transaksi_lama_tidak_dianggap_belum_dibayar(): void
    {
        $p = $this->penjualan();
        DB::table('penjualan')->where('id', $p->id)->update(['created_at' => '2025-01-01 00:00:00']);
        $this->assertSame('tidak_dicatat', $this->statusBayar($p));
        $this->assertFalse(Pembayaran::belumLunas('penjualan')->whereKey($p->id)->exists());
        $this->bayar('penjualan', $p, 10000)->assertSessionHas('success');
        $this->assertSame('sebagian', $this->statusBayar($p));
    }

    public function test_order_tamu_dibayar_lalu_dikonfirmasi_tidak_tercatat_dua_kali(): void
    {
        $o = $this->order();
        Storage::disk('local')->put('katalog_bukti/uji.jpg', 'isi');
        $o->update(['bukti_bayar' => 'katalog_bukti/uji.jpg']);
        $this->bayar('order', $o, 35000, ['nomor_referensi' => null, 'pakai_bukti_order' => 1])->assertSessionHas('success');
        $this->assertSame('lunas', $o->fresh()->status_bayar);
        $b = PembayaranTransaksi::where('katalog_order_id', $o->id)->firstOrFail();
        Storage::disk('local')->delete('katalog_bukti/uji.jpg');
        $this->actingAs($this->admin)->get("/admin/pembayaran/{$b->id}/bukti")->assertOk();
        $this->actingAs($this->akun('operator'))->get("/admin/pembayaran/{$b->id}/bukti")->assertForbidden();

        $this->actingAs($this->admin)->post("/admin/order/{$o->id}/batal", ['alasan' => 'x'])->assertSessionHas('error');
        KatalogOrder::whereKey($o->id)->update(['created_at' => now()->subDays(30)]);
        $this->artisan('katalog:batal-kedaluwarsa');
        $this->assertSame('baru', $o->fresh()->status);

        $baris = $o->barang()->first()->id;
        $konfirmasi = fn (Customer $c) => $this->actingAs($this->admin)->post("/admin/order/{$o->id}/konfirmasi", ['customer_id' => $c->id, 'jumlah' => [$baris => 2]]);
        $konfirmasi($this->customer($this->akun('mitra')->id))->assertSessionHas('error');
        $konfirmasi($this->customer())->assertSessionHas('success');
        $o->refresh();
        $this->assertSame(1, PembayaranTransaksi::where('katalog_order_id', $o->id)->count());
        $this->assertSame($o->penjualan_id, $b->fresh()->transaksi_id);
        $r = Pembayaran::untuk($o->penjualan);
        $this->assertSame([35000, 5000, 35000, 'lunas'], [$r['total'], $r['ongkir'], $r['dibayar'], $r['status']]);
        $this->get("/admin/order/{$o->id}")->assertOk()->assertSee('Lunas');

        // Ongkir turun setelah dibayar: kelebihan terlihat dan bisa dikembalikan.
        $this->put("/admin/order/{$o->id}", ['ongkir' => 3000])->assertSessionHas('success');
        $this->assertSame('lebih_bayar', $this->statusBayar($o->penjualan));
        $this->bayar('order', $o, 2000, ['jenis' => 'pengembalian'])->assertSessionHas('success');
        $this->assertSame('lunas', $this->statusBayar($o->penjualan));
    }

    public function test_order_mitra_selalu_ke_teknisi(): void
    {
        $mitra = $this->akun('mitra');
        $o = $this->order($mitra, ['metode_bayar' => 'transfer']);
        $this->bayar('order', $o, 1000)->assertSessionHas('error');
        $this->get('/admin/tagihan')->assertOk()->assertSee($o->kode);

        $barang = $this->barang();
        $kirim = fn (string $metode) => $this->actingAs($mitra, 'katalog')->withSession([Katalog::KERANJANG => [$barang->id => 1]])
            ->post(route('katalog.checkout.simpan'), ['nama' => 'M', 'hp' => '081234567890', 'alamat' => 'A', 'kota' => 'K', 'pengiriman' => 'kurir', 'metode_bayar' => $metode]);
        $this->actingAs($mitra, 'katalog')->withSession([Katalog::KERANJANG => [$barang->id => 1]])->get(route('katalog.checkout'))
            ->assertOk()->assertSee('Masuk tagihan bulanan')->assertDontSee('Transfer bank');
        $kirim('transfer')->assertSessionHasErrors('metode_bayar');
        $kirim('tempo')->assertSessionHasNoErrors();
        $this->assertSame('tempo', KatalogOrder::where('user_id', $mitra->id)->latest('id')->value('metode_bayar'));

        // Halaman order mitra lama yang dulu memilih transfer: tidak lagi meminta transfer atau bukti.
        $this->get(route('katalog.order', $o->kode))->assertOk()->assertSee('tagihan bulanan')->assertDontSee('name="bukti"', false);
        // Tamu tetap transfer.
        auth('katalog')->logout();
        $this->withSession([Katalog::KERANJANG => [$barang->id => 1]])->get(route('katalog.checkout'))->assertOk()->assertSee('Transfer bank')->assertDontSee('Masuk tagihan bulanan');
    }

    public function test_mitra_tanpa_ongkir_tamu_tetap(): void
    {
        $mitra = $this->akun('mitra');
        $zona = \App\Models\KatalogOngkirZona::create(['nama' => 'Zona Uji ' . uniqid(), 'tarif' => 15000, 'kirim_mandiri' => true, 'tarif_mandiri' => 7000, 'aktif' => true]);
        $barang = $this->barang();
        $isi = [Katalog::KERANJANG => [$barang->id => 1]];
        $data = ['nama' => 'M', 'hp' => '081234567890', 'alamat' => 'A'];

        // Mitra: tarif zona diabaikan, cara kirim & kota tetap tercatat; kota di luar zona tidak menunggu admin.
        $this->actingAs($mitra, 'katalog')->withSession($isi)->get(route('katalog.checkout'))->assertOk()->assertDontSee('id="ringkasOngkir"', false);
        $this->withSession($isi)->get(route('katalog.keranjang'))->assertOk()->assertDontSee('belum termasuk ongkir');
        foreach ([[['zona_id' => $zona->id, 'pengiriman' => 'mandiri'], 'mandiri'], [['zona_id' => $zona->id, 'pengiriman' => 'kurir'], 'kurir'], [['kota' => 'Jauh', 'pengiriman' => 'kurir'], 'kurir']] as [$kirim, $harap]) {
            $this->withSession($isi)->post(route('katalog.checkout.simpan'), $data + $kirim + ['metode_bayar' => 'tempo'])->assertSessionHas('baru');
            $o = KatalogOrder::where('user_id', $mitra->id)->latest('id')->firstOrFail();
            $this->assertSame([0, (int) $o->subtotal, $harap], [(int) $o->ongkir, (int) $o->total, $o->pengiriman]);
            $this->assertNotNull($o->ongkir);
            $this->assertStringNotContainsString('Ongkir', Katalog::pesanOrderBaru($o));
        }
        $this->get(route('katalog.order', $o->kode))->assertOk()->assertDontSee('Ongkir');

        // Panel: isian ongkir hilang, dan kiriman langsung diabaikan.
        $cust = $this->customer($mitra->id);
        $this->actingAs($this->admin)->get("/admin/order/{$o->id}")->assertOk()->assertDontSee('name="ongkir"', false);
        $this->put("/admin/order/{$o->id}", ['ongkir' => 9000, 'catatan_admin' => 'catat'])->assertSessionHas('success');
        $this->assertSame([0, 'catat'], [(int) $o->fresh()->ongkir, $o->fresh()->catatan_admin]);
        $this->post("/admin/order/{$o->id}/konfirmasi", ['customer_id' => $cust->id, 'ongkir' => 9000, 'jumlah' => $o->barang->pluck('jumlah', 'id')->all()])->assertSessionHas('success');
        $o->refresh();
        $this->assertSame([0, (int) $o->subtotal], [(int) $o->ongkir, (int) $o->total]);

        // Order mitra lama yang masih baru dibersihkan saat konfirmasi; order tamu ke customer mitra juga.
        foreach ([$this->order($mitra), $this->order()] as $lama) {
            $this->post("/admin/order/{$lama->id}/konfirmasi", ['customer_id' => $cust->id, 'jumlah' => $lama->barang->pluck('jumlah', 'id')->all()])->assertSessionHas('success');
            $this->assertSame([0, 30000], [(int) $lama->fresh()->ongkir, (int) $lama->fresh()->total]);
        }
        // Order mitra lama yang sudah berjalan: nilainya tidak berubah saat catatan disimpan, dan tetap terlihat.
        $jalan = $this->order($mitra, ['status' => 'selesai']);
        $this->put("/admin/order/{$jalan->id}", ['catatan_admin' => 'x']);
        $this->assertSame([5000, 35000], [(int) $jalan->fresh()->ongkir, (int) $jalan->fresh()->total]);
        $this->get("/admin/order/{$jalan->id}")->assertOk()->assertSee('Tagih ongkir ini secara manual');

        // Tamu tidak berubah.
        auth('katalog')->logout();
        $this->withSession($isi)->get(route('katalog.checkout'))->assertOk()->assertSee('id="ringkasOngkir"', false);
        $this->withSession($isi)->post(route('katalog.checkout.simpan'), $data + ['zona_id' => $zona->id, 'pengiriman' => 'kurir', 'metode_bayar' => 'transfer'])->assertSessionHas('baru');
        $t = KatalogOrder::whereNull('user_id')->latest('id')->firstOrFail();
        $this->assertSame([15000, 30000], [(int) $t->ongkir, (int) $t->total]);
        $this->withSession($isi)->post(route('katalog.checkout.simpan'), $data + ['kota' => 'Jauh', 'pengiriman' => 'kurir', 'metode_bayar' => 'transfer'])->assertSessionHas('baru');
        $t = KatalogOrder::whereNull('user_id')->latest('id')->firstOrFail();
        $this->assertSame([null, 'konfirmasi'], [$t->ongkir, $t->pengiriman]);
        $this->actingAs($this->admin)->get("/admin/order/{$t->id}")->assertOk()->assertSee('name="ongkir"', false);
    }

    public function test_halaman_dan_izin(): void
    {
        // Izin bawaan, supaya hasil tidak bergantung pada pengaturan panel Hak Akses di DB clone (ikut dibatalkan).
        $izin = fn (array $kode) => DB::table('permissions')->whereIn('kode', $kode)->pluck('id');
        DB::table('role_permissions')->where('role', 'admin')->whereIn('permission_id', $izin(['kas_rekening.kelola']))->delete();
        DB::table('role_permissions')->where('role', 'operator')->whereIn('permission_id', $izin(['pembayaran.lihat', 'pembayaran.catat']))->delete();
        app(\App\Support\HakAksesGudang::class)->lupakan();
        $this->pembelian();
        foreach (['/admin/tagihan', '/admin/tagihan?jenis=pembelian&tampil=semua&search=uji', '/admin/penjualan', '/admin/pembelian', '/panduan'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        foreach (['/admin/kas-rekening', '/admin/integrasi-finance'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertForbidden();
            $this->actingAs($this->super)->get($url)->assertOk();
        }
        $operator = $this->akun('operator');
        $this->actingAs($operator)->get('/admin/tagihan')->assertForbidden();
        $this->bayar('penjualan', $p = $this->penjualan(), 1000, [], $operator)->assertForbidden();
        $this->get("/admin/penjualan/{$p->id}")->assertOk()->assertDontSee('id="pembayaran"', false);
    }

    public function test_kas_rekening_terpakai_terkunci(): void
    {
        $this->actingAs($this->super)->post('/admin/kas-rekening', ['jenis' => 'bank', 'nama' => 'BRI Uji', 'nama_bank' => 'BRI', 'nomor_rekening' => '1234-5678', 'atas_nama' => 'PT'])->assertSessionHas('success');
        $k = KasRekening::where('nomor_rekening', '12345678')->firstOrFail();
        $ubah = ['jenis' => 'bank', 'nama' => 'BRI Uji', 'nama_bank' => 'BRI', 'atas_nama' => 'PT', 'nomor_rekening' => '111'];
        $this->bayar('penjualan', $this->penjualan(), 1000, ['kas_rekening_id' => $k->id])->assertSessionHas('success');
        $this->actingAs($this->super)->put("/admin/kas-rekening/{$k->id}", $ubah)->assertSessionHas('error');
        $this->delete("/admin/kas-rekening/{$k->id}")->assertSessionHas('error');
        $this->put("/admin/kas-rekening/{$k->id}", ['nomor_rekening' => '12345678'] + $ubah)->assertSessionHas('success'); // tanpa aktif = dinonaktifkan
        $this->bayar('penjualan', $this->penjualan(), 1000, ['kas_rekening_id' => $k->id])->assertSessionHas('error');
    }

    private function token(?string $ip = null): string
    {
        return KlienFinance::buat('Uji', $ip, $this->super->id)[1];
    }

    public function test_token_finance_hanya_untuk_api_finance(): void
    {
        $url = '/api/finance/v1/rekening';
        $this->getJson($url)->assertUnauthorized();
        $this->withToken($this->super->createToken('uji')->plainTextToken)->getJson($url)->assertUnauthorized();
        $token = $this->token();
        $this->withToken($token)->getJson($url)->assertOk()->assertJsonFragment(['nama' => 'Cash Finance']);
        $this->withToken($token)->getJson('/api/get-customer')->assertUnauthorized();
        $this->withToken($this->token('203.0.113.9'))->getJson($url)->assertForbidden();
        $this->actingAs($this->super)->post('/admin/integrasi-finance/' . KlienFinance::dariToken($token)->id . '/cabut')->assertSessionHas('success');
        $this->withToken($token)->getJson($url)->assertUnauthorized();
        $this->post('/admin/integrasi-finance', ['nama' => 'Baru', 'ip_diizinkan' => 'bukan-ip'])->assertSessionHasErrors('ip_diizinkan');
        $this->post('/admin/integrasi-finance', ['nama' => 'Baru'])->assertSessionHas('token_baru');
    }

    public function test_api_finance_isi_kursor_dan_bukti(): void
    {
        $token = $this->token();
        $p = $this->penjualan();
        $b = $this->pembelian();
        foreach ([1000, 2000, 3000] as $n) {
            $this->bayar('penjualan', $p, $n, ['bukti' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')]);
        }
        $this->bayar('pembelian', $b, 5000);
        $ambil = fn (string $u) => $this->withToken($token)->getJson("/api/finance/v1/{$u}");

        $semua = [];
        $kursor = '';
        do {
            $r = $ambil('uang-masuk?per_halaman=2' . ($kursor ? "&kursor={$kursor}" : ''))->assertOk()->json();
            $semua = array_merge($semua, $r['data']);
        } while ($kursor = $r['kursor_berikut']);
        $punya = array_values(array_filter($semua, fn ($x) => $x['transaksi']['id'] === $p->id));
        $this->assertSame([1000, 2000, 3000], array_column($punya, 'jumlah'));
        $this->assertSame(count($semua), count(array_unique(array_column($semua, 'id'))));
        $this->assertSame('99900011122', $punya[0]['rekening_tujuan']['nomor']);

        $satu = $ambil('uang-masuk/' . $punya[0]['id'])->assertOk()->json('data');
        $this->flushHeaders()->get($satu['url_bukti'])->assertOk();
        $this->get(strtok($satu['url_bukti'], '?'))->assertForbidden();
        $ambil('uang-keluar/' . $punya[0]['id'])->assertNotFound();
        $this->assertContains(5000, array_column($ambil('uang-keluar?per_halaman=500')->json('data'), 'jumlah'));

        $t = collect($ambil('tagihan/penjualan?per_halaman=500&dari=' . now()->toDateString())->assertOk()->json('data'))->firstWhere('id', $p->id);
        $this->assertSame([30000, 6000, 24000, 'sebagian'], [$t['total_tagihan'], $t['terbayar'], $t['sisa'], $t['status']]);
        $ambil('tagihan/pembelian')->assertOk();
        $ambil('uang-masuk?kursor=ngawur')->assertStatus(422);

        $this->actingAs($this->super)->post('/admin/pembayaran/' . $punya[0]['id'] . '/batal', ['alasan_batal' => 'salah']);
        $this->assertSame(['dibatalkan', 'salah'], [($x = $ambil('uang-masuk/' . $punya[0]['id'])->json('data'))['status'], $x['dibatalkan']['alasan']]);
    }

    public function test_akun_pencatat_pembayaran_tidak_bisa_dihapus(): void
    {
        $pencatat = $this->akun('admin');
        $pembatal = $this->akun('superadmin');
        $baru = $this->akun('admin');
        $this->bayar('penjualan', $p = $this->penjualan(), 1000, [], $pencatat)->assertSessionHas('success');
        $b = PembayaranTransaksi::where('transaksi_id', $p->id)->where('jenis_transaksi', 'penjualan')->firstOrFail();
        $this->actingAs($pembatal)->post("/admin/pembayaran/{$b->id}/batal", ['alasan_batal' => 'salah'])->assertSessionHas('success');
        KlienFinance::buat('Uji', null, $pembatal->id);

        $hapus = fn (User $u) => $this->actingAs($this->super)->delete(route('users.destroy', $u->id));
        $hapus($pencatat)->assertSessionHas('error', fn ($x) => str_contains($x, '1 pembayaran yang dicatat') && str_contains($x, 'Arsip'));
        $hapus($pembatal)->assertSessionHas('error', fn ($x) => str_contains($x, 'pembayaran yang dibatalkan') && str_contains($x, 'token finance yang dibuat'));
        $hapus($baru)->assertSessionMissing('error');
        $this->assertSame([true, true, false], [User::whereKey($pencatat->id)->exists(), User::whereKey($pembatal->id)->exists(), User::whereKey($baru->id)->exists()]);
    }

    public function test_ringkasan_sama_dengan_daftar_dan_finance_cek(): void
    {
        $this->getJson('/api/finance/v1/ringkasan')->assertUnauthorized();
        $token = $this->token();
        $hari = '2001-02-03'; // periode tanpa data asli
        $waktu = ['waktu_bayar' => "{$hari}T10:00"];
        $p = $this->penjualan();
        $this->bayar('penjualan', $p, 5000, $waktu);
        $this->bayar('penjualan', $p, 5000, $waktu);
        $this->bayar('penjualan', $p, 7000, $waktu);
        $batal = PembayaranTransaksi::where('transaksi_id', $p->id)->where('nominal', 7000)->firstOrFail();
        $this->actingAs($this->super)->post("/admin/pembayaran/{$batal->id}/batal", ['alasan_batal' => 'salah'])->assertSessionHas('success');
        $this->bayar('penjualan', $p, 2000, $waktu + ['jenis' => 'pengembalian'])->assertSessionHas('success');
        $this->bayar('penjualan', $p, 1000, ['waktu_bayar' => '2001-02-04T00:00']); // di luar periode
        $this->bayar('pembelian', $this->pembelian(), 9000, $waktu)->assertSessionHas('success');

        $r = $this->withToken($token)->getJson("/api/finance/v1/ringkasan?dari={$hari}&sampai={$hari}")->assertOk()->json('data');
        $this->assertSame([2, 10000, ['jumlah' => 1, 'total' => 7000]], [$r['uang_masuk']['jumlah'], $r['uang_masuk']['total'], $r['uang_masuk']['dibatalkan']]);
        $this->assertSame([['rekening_id' => $this->bank()->id, 'nama' => 'Bank Uji', 'jenis' => 'bank', 'jumlah' => 2, 'total' => 11000]], $r['uang_keluar']['per_rekening']);
        $daftar = collect($this->withToken($token)->getJson("/api/finance/v1/uang-masuk?dari={$hari}&sampai={$hari}")->json('data'));
        $this->assertSame($r['uang_masuk']['total'], $daftar->where('status', 'dikonfirmasi')->sum('jumlah'));
        $this->withToken($token)->getJson('/api/finance/v1/ringkasan?dari=ngawur')->assertStatus(422);

        $sebelum = [PembayaranTransaksi::max('updated_at'), PembayaranTransaksi::count(), DB::table('log_api_finance')->count()];
        $this->artisan("finance:cek --dari={$hari} --sampai={$hari}")->expectsOutputToContain('Mirip ganda, uang masuk')->expectsOutputToContain('tidak ada galat')->assertSuccessful();
        $this->artisan('finance:cek --dari=2001-02-04 --sampai=2001-02-03')->assertExitCode(2);
        $this->assertSame($sebelum, [PembayaranTransaksi::max('updated_at'), PembayaranTransaksi::count(), DB::table('log_api_finance')->count()]);
    }

    public function test_hapus_penjualan_yang_ditagih_teknisi_ditolak(): void
    {
        // Tiruan DB teknisi di memori; DB teknisi yang dipakai tidak disentuh.
        config(['database.connections.teknisi' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('teknisi');
        $tek = DB::connection('teknisi');
        $tek->getSchemaBuilder()->create('penjualan', function ($t) {
            $t->id();
            $t->string('penjualan_id');
            $t->unsignedBigInteger('penagihan_id');
        });
        $hapus = fn (Penjualan $p) => $this->actingAs($this->super)->delete(route('penjualan.destroy', $p->id));
        $stok = fn (Penjualan $p) => (int) Barang::find($p->penjualanBarang()->first()->barang_id)->stok;
        $custMitra = $this->customer($this->akun('mitra')->id);

        // Mitra maupun non-mitra (tagihan lama, B28) ditolak selama masih ditagih; stok tetap.
        foreach ([$this->penjualan($custMitra), $this->penjualan()] as $p) {
            $tek->table('penjualan')->insert(['penjualan_id' => (string) $p->id, 'penagihan_id' => 210]);
            $hapus($p)->assertSessionHas('error', fn ($x) => str_contains($x, 'id 210'));
            $this->assertSame([true, 98], [Penjualan::whereKey($p->id)->exists(), $stok($p)]);
            $tek->table('penjualan')->where('penjualan_id', (string) $p->id)->delete(); // tagihan dibatalkan di teknisi
            $barang = $p->penjualanBarang()->first()->barang_id;
            $hapus($p)->assertSessionHas('success');
            $this->assertSame([false, 100], [Penjualan::whereKey($p->id)->exists(), (int) Barang::find($barang)->stok]);
        }

        // API pembatalan laporan dari teknisi tidak ikut diperiksa.
        $laporan = $this->penjualan($custMitra);
        $laporan->forceFill(['laporan_id' => 987654321])->save();
        $tek->table('penjualan')->insert(['penjualan_id' => (string) $laporan->id, 'penagihan_id' => 211]);
        \Laravel\Sanctum\Sanctum::actingAs($this->admin);
        $this->postJson('/api/penjualan-destroy', ['laporan_id' => 987654321])->assertOk()->assertExactJson(['success' => true, 'message' => 'Data penjualan berhasil dihapus.']);

        // DB teknisi tidak terbaca: hanya yang bisa ditagih teknisi yang ditolak.
        config(['database.connections.teknisi.database' => null]);
        DB::purge('teknisi');
        $hapus($m = $this->penjualan($custMitra))->assertSessionHas('error', fn ($x) => str_contains($x, 'tidak bisa diperiksa'));
        $this->assertTrue(Penjualan::whereKey($m->id)->exists());
        $hapus($this->penjualan())->assertSessionHas('success');
        $keluar = $this->penjualan();
        $keluar->forceFill(['customer_id' => null, 'kegiatan' => 'perbaikan'])->save();
        $hapus($keluar)->assertSessionHas('success');
    }
}
