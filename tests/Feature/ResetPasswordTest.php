<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Reset password oleh superadmin (v1.16.5). Data uji dibatalkan lewat transaksi DB clone. */
class ResetPasswordTest extends TestCase
{
    use DatabaseTransactions;

    private function akun(string $role, string $status = 'aktif'): User
    {
        return User::create(['name' => 'Uji ' . $role, 'email' => uniqid($role) . '@contoh.test',
            'password' => bcrypt('rahasia-lama'), 'role' => $role, 'status' => $status])->fresh();
    }

    /** Request berikutnya dianggap datang dari browser lain. */
    private function browserBaru(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web'); // auth:sanctum mengganti guard bawaan untuk sisa proses uji
        $this->app['session']->flush();
    }

    public function test_superadmin_mereset_dan_semua_login_lama_berakhir(): void
    {
        $bos = $this->akun('superadmin');
        $u = $this->akun('admin');
        $token = $u->createToken('teknisi')->plainTextToken;
        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
        $this->withoutToken()->browserBaru();

        $r = $this->actingAs($bos)->postJson("/admin/users/{$u->id}/reset-password")->assertOk();
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        $sementara = $r->json('password');
        $this->assertMatchesRegularExpression('/^[a-z2-9]{4}(-[a-z2-9]{4}){2}$/', $sementara);

        $u->refresh();
        $this->assertTrue(Hash::check($sementara, $u->password));
        $this->assertFalse(Hash::check('rahasia-lama', $u->password));
        $this->assertSame(0, $u->tokens()->count());
        $catatan = DB::table('reset_password')->where('user_id', $u->id)->first();
        $this->assertSame($bos->id, (int) $catatan->oleh);
        $this->assertStringNotContainsString($sementara, json_encode($catatan));
        $this->get('/admin/users')->assertOk()->assertSee('Password sementara</span>', false);

        // API yang dipakai teknisi & billing: password lama ditolak, yang baru diterima, bentuk data user tetap
        $this->browserBaru();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
        $this->withoutToken()->browserBaru();
        $this->postJson('/api/login', ['email' => $u->email, 'password' => 'rahasia-lama'])->assertUnauthorized();
        $data = $this->postJson('/api/login', ['email' => $u->email, 'password' => $sementara])->assertOk()->json('user');
        $this->assertSame([], array_diff(array_keys($data), \Schema::getColumnListing('users')));
    }

    public function test_wajib_membuat_password_sendiri_di_panel(): void
    {
        $u = $this->akun('admin');
        $sementara = ResetPassword::reset($u, null);

        $this->post('/login', ['email' => $u->email, 'password' => $sementara])->assertRedirect('/admin/dashboard');
        $profil = route('profil.edit', ['menu' => 'security']);
        $this->get('/admin/dashboard')->assertRedirect($profil);
        $this->get('/admin/barang')->assertRedirect($profil);
        $this->get($profil)->assertOk()->assertSee('baru saja direset');

        $this->from($profil)->put('/profil/password', ['password_lama' => $sementara, 'password' => 'punya-sendiri', 'password_confirmation' => 'punya-sendiri'])
            ->assertRedirect($profil)->assertSessionHas('success');
        $this->get('/admin/dashboard')->assertOk();
        $this->get($profil)->assertOk()->assertDontSee('baru saja direset');
    }

    public function test_mengganti_lewat_api_teknisi_juga_dihitung(): void
    {
        $u = $this->akun('staff');
        ResetPassword::reset($u, null);
        $this->assertContains($u->id, ResetPassword::belumDiganti());
        $this->withToken($u->createToken('teknisi')->plainTextToken)
            ->putJson('/api/user/update', ['password' => 'punya-sendiri', 'password_confirmation' => 'punya-sendiri'])->assertOk();
        $this->assertNotContains($u->id, ResetPassword::belumDiganti());
    }

    public function test_sesi_web_yang_sedang_terbuka_dikeluarkan(): void
    {
        $u = $this->akun('admin');
        $this->post('/login', ['email' => $u->email, 'password' => 'rahasia-lama']);
        $this->get('/admin/dashboard')->assertOk();
        ResetPassword::reset(User::find($u->id), null);
        $this->app['auth']->forgetGuards();
        $this->get('/admin/dashboard')->assertRedirect('login');
        $this->assertGuest('web');
    }

    public function test_sesi_katalog_mitra_ikut_berakhir(): void
    {
        $u = $this->akun('mitra');
        $this->post(route('katalog.masuk.proses'), ['akun' => $u->email, 'login' => $u->email, 'email' => $u->email, 'password' => 'rahasia-lama']);
        $this->assertNotNull(\App\Support\Katalog::mitra());
        ResetPassword::reset(User::find($u->id), null);
        $this->assertNull(\App\Support\Katalog::mitra());
    }

    public function test_hanya_superadmin(): void
    {
        $u = $this->akun('staff');
        $lama = $u->password;
        $this->postJson("/admin/users/{$u->id}/reset-password")->assertUnauthorized();
        foreach (['admin', 'operator', 'staff'] as $role) {
            $r = $this->actingAs($this->akun($role))->post("/admin/users/{$u->id}/reset-password");
            $this->assertNotSame(200, $r->status(), $role);
        }
        $this->actingAs($this->akun('admin'))->get('/admin/users')->assertOk()->assertDontSee('data-reset-url="', false)->assertDontSee('modalReset');
        $this->assertSame($lama, $u->fresh()->password);
    }

    public function test_akun_sendiri_dan_arsip_ditolak(): void
    {
        $bos = $this->akun('superadmin');
        $arsip = $this->akun('staff', 'arsip');
        $this->actingAs($bos)->postJson("/admin/users/{$bos->id}/reset-password")->assertStatus(422);
        $this->postJson("/admin/users/{$arsip->id}/reset-password")->assertStatus(422);
        $this->assertSame(0, DB::table('reset_password')->whereIn('user_id', [$bos->id, $arsip->id])->count());
    }

    public function test_perintah_server_untuk_superadmin_yang_terkunci(): void
    {
        $bos = $this->akun('superadmin');
        $this->artisan('user:reset-password', ['email' => $bos->email])->expectsConfirmation("Reset password {$bos->name} (superadmin)? Semua login akun ini akan berakhir.", 'yes')
            ->expectsOutputToContain('Password sementara:')->assertSuccessful();
        $this->assertFalse(Hash::check('rahasia-lama', $bos->fresh()->password));
        $this->artisan('user:reset-password', ['email' => 'tidak-ada@contoh.test'])->assertFailed();
    }

    public function test_halaman_login_mengarahkan_ke_superadmin_selama_email_belum_diatur(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.username' => null]);
        $this->get('/login')->assertOk()->assertSee('Hubungi superadmin')->assertDontSee('password/reset');
        config(['mail.mailers.smtp.username' => 'uji', 'mail.from.address' => 'gudang@contoh.test']);
        $this->get('/login')->assertSee('password/reset', false)->assertDontSee('Hubungi superadmin');
    }
}
