<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v1.10 (panel web saja, API tidak berubah):
 * - pesan_percakapan + pesan: pesan pribadi 1-lawan-1. Isi pesan disimpan terenkripsi (cast `encrypted`,
 *   APP_KEY). APP_KEY jangan diganti: Laravel 10 tidak bisa membaca pesan lama dengan kunci baru.
 * - komentar + komentar_mention: diskusi terbuka pada data (polymorphic; mulai dari barang) dengan @mention.
 * - notifications: tabel bawaan Laravel (channel database) untuk lonceng notifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_percakapan', function (Blueprint $table) {
            $table->id();
            // Pasangan disimpan urut (user_satu_id < user_dua_id) → satu percakapan per pasangan.
            $table->foreignId('user_satu_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_dua_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('terakhir_at')->nullable();
            $table->timestamps();

            $table->unique(['user_satu_id', 'user_dua_id']);
            $table->index('user_dua_id');
        });

        Schema::create('pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')->constrained('pesan_percakapan')->cascadeOnDelete();
            $table->foreignId('pengirim_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi'); // terenkripsi
            $table->timestamp('dibaca_at')->nullable(); // dibaca lawan bicara
            $table->timestamps();

            $table->index(['percakapan_id', 'id']);
            $table->index(['percakapan_id', 'pengirim_id', 'dibaca_at']);
        });

        Schema::create('komentar', function (Blueprint $table) {
            $table->id();
            $table->morphs('komentar'); // komentar_type (alias, mis. "barang") + komentar_id
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['komentar_type', 'komentar_id', 'created_at']);
        });

        Schema::create('komentar_mention', function (Blueprint $table) {
            $table->id();
            $table->foreignId('komentar_id')->constrained('komentar')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['komentar_id', 'user_id']);
            $table->index('user_id');
        });

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('komentar_mention');
        Schema::dropIfExists('komentar');
        Schema::dropIfExists('pesan');
        Schema::dropIfExists('pesan_percakapan');
    }
};
