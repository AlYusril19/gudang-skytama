<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\ResetPassword;
use Illuminate\Console\Command;

/** Jalan keluar bila superadmin sendiri tidak bisa login: dijalankan langsung di server. */
class ResetPasswordUser extends Command
{
    protected $signature = 'user:reset-password {email : Email akun}';

    protected $description = 'Reset password satu akun dan tampilkan password sementaranya sekali';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Akun dengan email itu tidak ditemukan.');

            return self::FAILURE;
        }
        if (! $this->confirm("Reset password {$user->name} ({$user->role})? Semua login akun ini akan berakhir.", ! $this->input->isInteractive())) {
            return self::FAILURE;
        }

        $this->info('Password sementara: ' . ResetPassword::reset($user, null));
        $this->line('Hanya tampil sekali. Setelah login ke web gudang, akun ini diminta membuat password baru.');
        if ($user->status !== 'aktif') {
            $this->warn("Status akun ini {$user->status}, jadi belum bisa login sampai diaktifkan.");
        }

        return self::SUCCESS;
    }
}
