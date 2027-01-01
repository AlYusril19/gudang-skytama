<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tema tampilan per user (App\Support\Tema, v1.16). Tabel baru; tabel lain tidak disentuh. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tema_pengguna')) {
            Schema::create('tema_pengguna', function (Blueprint $table) {
                // cascade aman: isinya hanya pilihan tampilan, bukan data kerja
                $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
                $table->text('isi');
                $table->timestamp('updated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tema_pengguna');
    }
};
