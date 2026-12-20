<?php

namespace Tests\Feature;

use App\Http\Middleware\SesiDiam;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Logout otomatis saat diam (v1.12.0). Data uji dibatalkan lewat transaksi. */
class SesiDiamTest extends TestCase
{
    use DatabaseTransactions;

    private function superadmin(): User
    {
        return User::create([
            'name' => 'Uji Sesi Diam', 'username' => 'ujisesidiam' . uniqid(), 'email' => uniqid('sesi') . '@contoh.test',
            'password' => bcrypt('rahasia-uji'), 'role' => 'superadmin', 'status' => 'aktif',
        ]);
    }

    public function test_aktif_dalam_batas_tetap_masuk_dan_cap_diperbarui(): void
    {
        config(['session.batas_diam' => 600]);
        $this->actingAs($this->superadmin())
            ->withSession([SesiDiam::KUNCI => time() - 300])
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('js/sesi-diam.js', false)
            ->assertSessionHas(SesiDiam::KUNCI, fn ($t) => $t >= time() - 2);
    }

    public function test_diam_melewati_batas_dikeluarkan(): void
    {
        config(['session.batas_diam' => 600]);
        $this->actingAs($this->superadmin())
            ->withSession([SesiDiam::KUNCI => time() - 600 - SesiDiam::KELONGGARAN - 5])
            ->get('/admin/dashboard')
            ->assertRedirect('login')
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_diam_melewati_batas_ajax_dapat_401(): void
    {
        config(['session.batas_diam' => 600]);
        $this->actingAs($this->superadmin())
            ->withSession([SesiDiam::KUNCI => time() - 2000])
            ->getJson('/sesi/detak')
            ->assertStatus(401)
            ->assertJson(['sesi_habis' => true]);
    }

    public function test_request_latar_tidak_memperpanjang_sesi(): void
    {
        config(['session.batas_diam' => 600]);
        $lama = time() - 300;
        $this->actingAs($this->superadmin())
            ->withSession([SesiDiam::KUNCI => $lama])
            ->getJson('/sesi/detak', ['X-Sesi-Latar' => '1'])
            ->assertOk()
            ->assertSessionHas(SesiDiam::KUNCI, $lama);
    }

    public function test_detak_mengembalikan_token(): void
    {
        $this->actingAs($this->superadmin())
            ->getJson('/sesi/detak')
            ->assertOk()
            ->assertJsonStructure(['token', 'batas']);
    }

    public function test_batas_nol_mematikan_fitur(): void
    {
        config(['session.batas_diam' => 0]);
        $this->actingAs($this->superadmin())
            ->withSession([SesiDiam::KUNCI => time() - 99999])
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_habis_tanpa_csrf_mengeluarkan_ke_login(): void
    {
        $this->actingAs($this->superadmin())
            ->post('/sesi/habis')
            ->assertRedirect('login')
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }
}
