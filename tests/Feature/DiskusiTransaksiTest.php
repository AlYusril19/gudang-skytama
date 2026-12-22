<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\Komentar;
use App\Models\Penjualan;
use App\Models\PengajuanTransaksi;
use App\Models\User;
use App\Notifications\KomentarBaru;
use App\Support\Diskusi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Diskusi + tag @user pada penjualan, pembelian, dan pengajuan (v1.14).
 * Memakai izin dari DB clone. Data uji dibatalkan lewat transaksi.
 */
class DiskusiTransaksiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Diskusi::lupakanMemo();
    }

    private function akun(string $role, string $nama = null): User
    {
        return User::create([
            'name' => $nama ?? 'Uji ' . $role . ' ' . uniqid(), 'username' => 'uji' . $role . uniqid(), 'email' => uniqid($role) . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => $role, 'status' => 'aktif',
        ]);
    }

    private function penjualan(User $pembuat): Penjualan
    {
        $barang = Barang::create([
            'kode_barang' => uniqid('UJI'), 'nama_barang' => 'Barang Uji ' . uniqid(),
            'harga_beli' => 1000, 'harga_jual' => 1500, 'stok' => 10, 'status' => 'aktif',
        ]);
        $p = Penjualan::create([
            'customer_id' => Customer::create(['nama' => 'Customer Uji ' . uniqid()])->id,
            'tanggal_penjualan' => '2026-12-21', 'total_harga' => 3000, 'user_id' => $pembuat->id,
        ]);
        $p->penjualanBarang()->create(['barang_id' => $barang->id, 'jumlah' => 2, 'harga_jual' => 1500, 'kondisi' => 'normal']);

        return $p;
    }

    public function test_detail_penjualan_tampil_dengan_diskusi_dan_tag_cepat_pembuat(): void
    {
        $pembuat = $this->akun('admin', 'Pembuat Uji ' . uniqid());
        $admin = $this->akun('admin');
        $p = $this->penjualan($pembuat);

        $this->actingAs($admin)->get(route('penjualan.show', $p->id))
            ->assertOk()->assertSee('Penjualan #' . $p->id)->assertSee('Diskusi')
            ->assertSee('Tag cepat')->assertSee('Tandai ' . $pembuat->name . ' (pembuat data ini)');
    }

    public function test_tag_pembuat_penjualan_mengirim_notifikasi_mention(): void
    {
        $pembuat = $this->akun('admin');
        $admin = $this->akun('admin');
        $p = $this->penjualan($pembuat);

        $this->actingAs($admin)->from(route('penjualan.show', $p->id))
            ->post(route('komentar.store', ['penjualan', $p->id]), ['isi' => '@' . $pembuat->name . ' harganya benar?', 'mention' => [$pembuat->id]])
            ->assertRedirect()->assertSessionHas('success');

        $k = Komentar::where('komentar_type', 'penjualan')->where('komentar_id', $p->id)->firstOrFail();
        $this->assertSame([$pembuat->id], $k->mention()->pluck('users.id')->all());
        $n = $pembuat->notifications()->where('type', KomentarBaru::class)->firstOrFail();
        $this->assertSame('mention', $n->data['jenis']);
        $this->assertStringContainsString('/komentar/penjualan/' . $p->id, $n->data['url']);
    }

    public function test_user_tanpa_izin_lihat_penjualan_tidak_bisa_ditag_atau_berkomentar(): void
    {
        $admin = $this->akun('admin');
        $staff = $this->akun('staff');
        $p = $this->penjualan($admin);

        $this->actingAs($admin)->post(route('komentar.store', ['penjualan', $p->id]), ['isi' => '@' . $staff->name . ' cek', 'mention' => [$staff->id]])
            ->assertSessionHasErrors('isi');
        $this->assertSame(0, Komentar::where('komentar_type', 'penjualan')->where('komentar_id', $p->id)->count());
    }

    public function test_diskusi_pengajuan_hanya_untuk_pengaju_dan_penyetuju(): void
    {
        $admin = $this->akun('admin');
        $operator = $this->akun('operator');
        $operatorLain = $this->akun('operator');
        $p = PengajuanTransaksi::create([
            'jenis' => 'penjualan', 'user_id' => $operator->id, 'status' => 'menunggu', 'total' => 0,
            'data' => ['customer_id' => null, 'tanggal' => '2026-12-21', 'barang' => []],
        ]);

        $this->assertTrue(Diskusi::bolehLihat($operator, $p));
        $this->assertTrue(Diskusi::bolehLihat($admin, $p));
        $this->assertFalse(Diskusi::bolehLihat($operatorLain, $p));
        $this->assertFalse(Diskusi::idPelihat($p)->contains($operatorLain->id));

        $this->actingAs($operatorLain)->get(route('komentar.show', ['pengajuan', $p->id]))->assertForbidden();
        $this->actingAs($operatorLain)->post(route('komentar.store', ['pengajuan', $p->id]), ['isi' => 'halo'])->assertForbidden();

        // Operator men-tag admin dari tombol tag cepat → admin dapat notifikasi mention.
        $this->assertTrue(Diskusi::tagCepat($p, $operator)->pluck('id')->contains($admin->id));
        $this->actingAs($operator)->from(route('pengajuan.show', $p->id))
            ->post(route('komentar.store', ['pengajuan', $p->id]), ['isi' => '@' . $admin->name . ' mohon dicek', 'mention' => [$admin->id]])
            ->assertSessionHas('success');
        $this->assertSame(1, $admin->notifications()->where('type', KomentarBaru::class)->count());
        $this->actingAs($operator)->get(route('pengajuan.show', $p->id))->assertOk()->assertSee('mohon dicek');
    }

    public function test_daftar_penjualan_menampilkan_jumlah_komentar(): void
    {
        $admin = $this->akun('admin');
        $p = $this->penjualan($admin);
        Diskusi::kirim($admin, $p, 'catatan uji');

        $this->actingAs($admin)->get(route('penjualan.index', ['search' => $p->customer->nama]))
            ->assertOk()->assertSee('Buka diskusi (1 komentar)')->assertSee('catatan uji')->assertSee('Lihat detail')->assertSee('data-diskusi-url', false)->assertSee('id="modalDiskusi"', false);
    }

    public function test_kirim_privat_menjadi_pesan_pribadi_dengan_tautan_dan_tidak_masuk_diskusi(): void
    {
        $pembuat = $this->akun('admin');
        $admin = $this->akun('admin');
        $p = $this->penjualan($pembuat);

        $res = $this->actingAs($admin)->from(route('penjualan.show', $p->id))
            ->post(route('komentar.store', ['penjualan', $p->id]), [
                'isi' => '@' . $pembuat->name . ' diskonnya kebesaran', 'mention' => [$pembuat->id], 'privat' => '1',
            ]);

        $percakapan = \App\Support\PesanPribadi::percakapan($admin->id, $pembuat->id);
        $res->assertRedirect(route('pesan.show', $percakapan) . '#akhir')->assertSessionHas('success');
        $this->assertSame(0, Komentar::where('komentar_type', 'penjualan')->where('komentar_id', $p->id)->count());

        $pesan = $percakapan->pesan()->firstOrFail();
        $this->assertStringContainsString('Perihal: Penjualan #' . $p->id, $pesan->isi);
        $this->assertStringContainsString('/admin/penjualan/' . $p->id, $pesan->isi);
        $this->assertStringContainsString('diskonnya kebesaran', $pesan->isi);

        // Penerima melihat tautan yang bisa diklik, isi lain tetap di-escape.
        $this->actingAs($pembuat)->get(route('pesan.show', $percakapan))
            ->assertOk()->assertSee('<a href="/admin/penjualan/' . $p->id . '">', false);
    }

    public function test_kirim_privat_tanpa_tag_ditolak(): void
    {
        $admin = $this->akun('admin');
        $p = $this->penjualan($admin);

        $this->actingAs($admin)->post(route('komentar.store', ['penjualan', $p->id]), ['isi' => 'rahasia', 'privat' => '1'])
            ->assertSessionHasErrors('isi');
        $this->assertSame(0, Komentar::where('komentar_type', 'penjualan')->where('komentar_id', $p->id)->count());
    }

    public function test_isi_pesan_tetap_di_escape_saat_tautan_dibuat(): void
    {
        $html = \App\Support\PesanPribadi::isiHtml("<script>x</script>\n🔗 /admin/penjualan/5 lihat https://jahat.test/admin/x");
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('<a href="/admin/penjualan/5">', $html);
        $this->assertStringNotContainsString('href="https://jahat.test', $html);
    }

    public function test_popup_diskusi_memuat_mengirim_dan_menghapus_lewat_json(): void
    {
        $admin = $this->akun('admin');
        $p = $this->penjualan($admin);
        $url = route('komentar.show', ['penjualan', $p->id]);

        $this->actingAs($admin)->getJson($url)
            ->assertOk()->assertJson(['jumlah' => 0, 'label' => $p->labelDiskusi()])
            ->assertJsonPath('url_data', route('penjualan.show', $p->id));

        $res = $this->actingAs($admin)->postJson(route('komentar.store', ['penjualan', $p->id]), ['isi' => 'dari popup'])
            ->assertOk()->assertJson(['jumlah' => 1, 'pesan' => 'Komentar terkirim.']);
        $this->assertStringContainsString('dari popup', $res->json('html'));
        $this->assertStringContainsString('data-ajax', $res->json('html'));

        $k = Komentar::where('komentar_type', 'penjualan')->where('komentar_id', $p->id)->firstOrFail();
        $this->actingAs($admin)->deleteJson(route('komentar.destroy', $k->id))
            ->assertOk()->assertJson(['jumlah' => 0, 'pesan' => 'Komentar dihapus.']);
    }

    public function test_popup_privat_mengarahkan_ke_chat_pribadi(): void
    {
        $pembuat = $this->akun('admin');
        $admin = $this->akun('admin');
        $p = $this->penjualan($pembuat);

        $this->actingAs($admin)->postJson(route('komentar.store', ['penjualan', $p->id]), [
            'isi' => '@' . $pembuat->name . ' cek diam-diam', 'mention' => [$pembuat->id], 'privat' => '1',
        ])->assertOk()->assertJson([
            'redirect' => route('pesan.show', \App\Support\PesanPribadi::percakapan($admin->id, $pembuat->id)) . '#akhir',
        ]);
        $this->assertSame(0, Komentar::where('komentar_type', 'penjualan')->where('komentar_id', $p->id)->count());
    }

    public function test_popup_validasi_dan_akses_ditolak_dalam_json(): void
    {
        $admin = $this->akun('admin');
        $staff = $this->akun('staff');
        $p = $this->penjualan($admin);

        $this->actingAs($admin)->postJson(route('komentar.store', ['penjualan', $p->id]), ['isi' => 'rahasia', 'privat' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors('isi');
        $this->actingAs($staff)->getJson(route('komentar.show', ['penjualan', $p->id]))->assertForbidden();
    }
}
