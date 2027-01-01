<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\FormKedaluwarsa;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * "Page Expired" (419) pada form dialihkan ke halaman GET, sehingga Refresh tidak mengulang 419.
 * CSRF dimatikan Laravel saat test, jadi 419 ditiru dengan abort(419).
 */
class FormKedaluwarsaTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Route::middleware('web')->post('/_uji/419', fn () => abort(419));
        Route::middleware('web')->post('/_uji/katalog-419', fn () => abort(419))->name('katalog.uji');
        $this->withHeader('Accept', 'text/html');
    }

    public function test_tamu_ke_login_lalu_kembali_ke_halaman_asal(): void
    {
        $this->from(url('/barang'))->post('/_uji/419', ['email' => 'a@contoh.test', 'password' => 'rahasia'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => FormKedaluwarsa::PESAN_LOGIN])
            ->assertSessionHasInput('email', 'a@contoh.test')->assertSessionMissing('_old_input.password')
            ->assertSessionHas('url.intended', url('/barang'));
        $this->get('/login')->assertOk()->assertSee(FormKedaluwarsa::PESAN_LOGIN)
            ->assertSee('data-login-segar', false)->assertSee('js/login-segar.js', false);
    }

    public function test_form_login_tidak_menjadi_tujuan_setelah_login(): void
    {
        foreach (['/login', '/'] as $asal) {
            $this->from(url($asal))->post('/_uji/419')->assertRedirect(route('login'))->assertSessionMissing('url.intended');
        }
    }

    public function test_masih_login_kembali_ke_form_dengan_isian(): void
    {
        $u = User::create(['name' => 'Uji 419', 'email' => uniqid('k') . '@contoh.test', 'password' => bcrypt('rahasia-uji'),
            'role' => 'superadmin', 'status' => 'aktif']);
        $this->actingAs($u)->from(url('/panduan'))->post('/_uji/419', ['nama' => 'Kabel', 'password' => 'x', '_token' => 'lama'])
            ->assertRedirect(url('/panduan'))->assertSessionHas('error', FormKedaluwarsa::PESAN_ULANG)
            ->assertSessionHasInput('nama', 'Kabel')
            ->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input._token');
        $this->from('https://situs-lain.test/x')->post('/_uji/419')->assertRedirect(route('login'));
    }

    public function test_katalog_kembali_ke_katalog_bukan_login_panel(): void
    {
        $this->from(url('/katalog/masuk'))->post('/_uji/katalog-419')->assertRedirect(url('/katalog/masuk'))
            ->assertSessionHas('error', FormKedaluwarsa::PESAN_ULANG);
        $this->flushHeaders()->withHeader('Accept', 'text/html')->post('/_uji/katalog-419')->assertRedirect(route('katalog.index'));
    }

    public function test_ajax_dan_fetch_tetap_419(): void
    {
        $this->postJson('/_uji/419')->assertStatus(419);
        $this->post('/_uji/419', [], ['Accept' => '*/*'])->assertStatus(419);
        $this->post('/_uji/419', [], ['Accept' => 'text/html', 'Sec-Fetch-Mode' => 'cors'])->assertStatus(419);
        $this->post('/_uji/419', [], ['Accept' => 'text/html', 'X-Requested-With' => 'XMLHttpRequest'])->assertStatus(419);
    }
}
