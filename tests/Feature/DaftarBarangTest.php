<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\User;
use App\Support\HakAksesGudang;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Daftar Barang + pembaruan stok otomatis (v1.16.2). Data uji dibatalkan lewat transaksi DB clone. */
class DaftarBarangTest extends TestCase
{
    use DatabaseTransactions;

    private function masuk(array $izin): User
    {
        $hak = HakAksesGudang::instance();
        $hak->simpan(['operator' => $izin] + $hak->peta());
        $u = User::create(['name' => 'Uji operator', 'email' => uniqid('op') . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => 'operator', 'status' => 'aktif']);
        $this->actingAs($u);

        return $u;
    }

    private function barang(string $nama, array $isi = []): Barang
    {
        return Barang::create($isi + ['kode_barang' => uniqid('UJI-'), 'nama_barang' => $nama, 'harga_beli' => 1000, 'harga_jual' => 1500,
            'stok' => 10, 'stok_minimal' => 2, 'populer' => 0, 'status' => 'aktif']);
    }

    public function test_segar_hanya_melaporkan_baris_yang_berubah(): void
    {
        $this->masuk(['barang.lihat']);
        $a = $this->barang('Zuji Alfa');
        $b = $this->barang('Zuji Beta');
        $url = '/admin/barang?search=Zuji&segar=1';

        $sidik = $this->get('/admin/barang?search=Zuji')->assertOk()->assertSee('Zuji Alfa')->viewData('sidik');
        $this->getJson("$url&sidik=$sidik")->assertOk()->assertExactJson(['sama' => true]);

        $sebelum = collect($this->getJson($url)->json('baris'))->pluck(1, 0);
        // tanpa menyentuh updated_at: perubahan stok lewat query biasa pun harus terbaca
        Barang::whereKey($a->id)->toBase()->update(['stok' => 1]);
        $d = $this->getJson("$url&sidik=$sidik")->assertOk()->assertJsonPath('jumlah.restok', 1)->json();
        $sesudah = collect($d['baris'])->pluck(1, 0);
        $this->assertNotSame($sebelum[$a->id], $sesudah[$a->id]);
        $this->assertSame($sebelum[$b->id], $sesudah[$b->id]);

        $html = $this->getJson("$url&ambil={$a->id}")->assertOk()->json('html');
        $this->assertSame([$a->id], array_keys($html));
        $this->assertStringContainsString('Menipis', $html[$a->id]);
        $this->assertStringContainsString('data-sidik="' . $sesudah[$a->id] . '"', $html[$a->id]);
    }

    public function test_segar_memakai_filter_yang_sedang_dibuka(): void
    {
        $this->masuk(['barang.lihat']);
        $a = $this->barang('Zuji Alfa');
        $b = $this->barang('Zuji Beta', ['status' => 'arsip']);
        $this->getJson('/admin/barang?search=Zuji&status=aktif&segar=1')->assertOk()
            ->assertJsonPath('jumlah', ['semua' => 2, 'aktif' => 1, 'arsip' => 1, 'restok' => 0, 'tampil' => 1])
            ->assertJsonPath('baris.0.0', $a->id);
        // baris di luar filter tidak ikut dikirim walau diminta
        $this->assertSame([], $this->getJson("/admin/barang?search=Zuji&status=aktif&segar=1&ambil={$b->id}")->json('html'));
    }

    public function test_urutan_kolom_dipakai_dan_filter_tidak_hilang(): void
    {
        $this->masuk(['barang.lihat']);
        $this->barang('Zuji Laris', ['stok' => 50, 'populer' => 99]);
        $this->barang('Zuji Sepi', ['stok' => 5]);
        $nama = fn (string $q) => $this->get('/admin/barang?search=Zuji' . $q)->assertOk()->viewData('barangs')->pluck('nama_barang')->all();
        $this->assertSame(['Zuji Laris', 'Zuji Sepi'], $nama(''));
        $this->assertSame(['Zuji Sepi', 'Zuji Laris'], $nama('&order_by=stok&direction=asc'));
        $this->get('/admin/barang?search=Zuji&status=aktif')->assertSee('order_by=stok&amp;direction=asc&amp;search=Zuji&amp;status=aktif', false);
    }

    public function test_isi_baris_mengikuti_izin(): void
    {
        $this->masuk(['barang.lihat']);
        $a = $this->barang('Zuji Alfa', ['stok' => 0, 'stok_rusak' => 3]);
        $this->get('/admin/barang?search=Zuji')->assertOk()->assertSee('Habis')->assertDontSee('Rusak 3')
            ->assertDontSee('data-ubah="status"', false)->assertDontSee('Tambah Barang');
        $this->masuk(['barang.lihat', 'barang.kelola', 'stok_kondisi.lihat']);
        $this->get('/admin/barang?search=Zuji')->assertOk()->assertSee('Rusak 3')->assertSee('data-ubah="status"', false)->assertSee('Tambah Barang');
        $this->masuk(['dashboard.lihat']);
        $this->getJson("/admin/barang?segar=1&ambil={$a->id}")->assertForbidden();
    }

    public function test_polling_tidak_memperpanjang_sesi(): void
    {
        $this->masuk(['barang.lihat']);
        $lama = time() - 300;
        $this->withSession([\App\Http\Middleware\SesiDiam::KUNCI => $lama])
            ->getJson('/admin/barang?segar=1', ['X-Sesi-Latar' => '1'])->assertOk()->assertSessionHas(\App\Http\Middleware\SesiDiam::KUNCI, $lama);
    }
}
