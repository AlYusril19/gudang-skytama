<?php

use App\Support\HakAksesGudang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Izin (permission) per role untuk panel web gudang.
 * Seed awal = peta akses lama (HakAksesGudang::BAWAAN), jadi setelah migrate tidak ada akses yang berubah.
 * Tabel baru saja; tabel users & API tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 64)->unique();
            $table->string('nama', 191);
            $table->string('grup', 50);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 30)->index();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['role', 'permission_id']);
        });

        HakAksesGudang::sinkronKatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
    }
};
