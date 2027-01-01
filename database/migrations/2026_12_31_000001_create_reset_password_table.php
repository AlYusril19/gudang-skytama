<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan reset password oleh superadmin. Tabel terpisah (bukan kolom di users) supaya respons API yang mengirim data user
 * ke teknisi/billing tidak berubah. Password tidak pernah disimpan di sini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reset_password', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('oleh')->nullable()->constrained('users')->nullOnDelete(); // null = lewat perintah di server
            $table->timestamp('direset_pada')->useCurrent();
            $table->timestamp('diganti_pada')->nullable(); // null = user belum mengganti password sementara
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reset_password');
    }
};
