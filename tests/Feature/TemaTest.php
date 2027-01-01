<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Tema;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Tema tampilan per user (v1.16). Data uji dibatalkan lewat transaksi DB clone. */
class TemaTest extends TestCase
{
    use DatabaseTransactions;

    private function akun(string $role): User
    {
        return User::create(['name' => 'Uji ' . $role, 'email' => uniqid($role) . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => $role, 'status' => 'aktif']);
    }

    public function test_tersimpan_per_user_dan_bisa_dikembalikan(): void
    {
        $lain = $this->akun('superadmin');
        foreach ([['superadmin', '/admin/dashboard'], ['admin', '/panduan'], ['staff', '/staff']] as [$role, $url]) {
            $u = $this->akun($role);
            // belum memilih: panel ada, tampilan lama tidak disentuh
            $this->actingAs($u)->get($url)->assertOk()->assertSee('id="temaPanel"', false)->assertSee('data-tema-buka', false)
                ->assertDontSee('id="temaCss"', false)->assertDontSee('data-sisi=', false);
            $this->putJson('/tema', ['tema' => 'gelap', 'menu' => 'ciut'])->assertOk()->assertJsonPath('isi.tema', 'gelap');
            $this->putJson('/tema', ['warna' => '#0F8A5F'])->assertOk()->assertJsonPath('isi.tema', 'gelap')->assertJsonPath('isi.warna', '#0f8a5f');
            $this->get($url)->assertOk()->assertSee('id="temaCss"', false)->assertSee('data-tema="gelap"', false)
                ->assertSee('data-menu="ciut"', false)->assertSee('--tm-u:15,138,95;', false);
        }
        $this->actingAs($lain)->get('/panduan')->assertOk()->assertDontSee('id="temaCss"', false);

        $this->actingAs($u)->putJson('/tema', ['bawaan' => true])->assertOk()->assertJsonPath('isi', Tema::BAWAAN);
        $this->get('/panduan')->assertDontSee('id="temaCss"', false);
        $this->assertSame(0, DB::table('tema_pengguna')->where('user_id', $u->id)->count());
    }

    public function test_tanpa_login_ditolak(): void
    {
        $this->putJson('/tema', ['tema' => 'gelap'])->assertUnauthorized();
    }

    public function test_nilai_asing_ditolak(): void
    {
        $u = $this->akun('admin');
        foreach ([['tema' => 'neon'], ['warna' => 'red;}'], ['warna' => '#fff'], ['bar' => ['a']], ['menu' => 'x'], ['isi' => 'x']] as $isi) {
            $this->actingAs($u)->putJson('/tema', $isi)->assertStatus(422);
        }
        // isi tabel rusak: kembali ke bawaan, bukan error
        DB::table('tema_pengguna')->insert(['user_id' => $u->id, 'isi' => '{"tema":"\"><script>","warna":5']);
        $this->get('/panduan')->assertOk()->assertDontSee('id="temaCss"', false);
    }

    public function test_hapus_user_ikut_menghapus_temanya(): void
    {
        $u = $this->akun('admin');
        Tema::simpan($u->id, ['tema' => 'gelap']);
        $u->delete();
        $this->assertSame(0, DB::table('tema_pengguna')->where('user_id', $u->id)->count());
    }

    public function test_tabel_belum_ada_halaman_tetap_jalan(): void
    {
        DB::shouldReceive('table')->with('tema_pengguna')->andThrow(new \RuntimeException('tidak ada tabel'));
        $this->assertSame(Tema::BAWAAN, Tema::milik(1));
    }

    public function test_warna_apa_pun_tetap_terbaca(): void
    {
        foreach (array_merge(array_keys(Tema::WARNA), ['#ffffff', '#000000', '#ffff00', '#00ff00', '#ff0000', '#c0c0c0', '#0000ff']) as $hex) {
            $t = Tema::turunan($hex);
            $this->assertGreaterThanOrEqual(3.0, Tema::kontras($t['u'], [255, 255, 255]), $hex);
            $this->assertGreaterThanOrEqual(4.0, Tema::kontras($t['ut'], [255, 255, 255]), $hex);
            $this->assertGreaterThanOrEqual(5.5, Tema::kontras($t['utg'], [43, 47, 66]), $hex);
        }
        $this->assertSame([105, 108, 255], Tema::turunan(Tema::BAWAAN['warna'])['u']); // ungu bawaan tidak bergeser
    }

    public function test_css_tema_sesuai_dengan_sumbernya(): void
    {
        // CSS Sneat diubah tanpa `php artisan tema:css` = mode gelap tertinggal
        $css = public_path('css/tema.css');
        $lama = file_get_contents($css);
        try {
            $this->artisan('tema:css')->assertSuccessful();
            $this->assertSame(md5($lama), md5(file_get_contents($css)), 'jalankan: php artisan tema:css');
        } finally {
            file_put_contents($css, $lama);
        }
    }
}
