<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kunci aset bulanan (v1.8.1): satu baris per periode (YYYY-MM) berisi nilai aset gudang
 * saat bulan itu ditutup. Dicatat otomatis oleh command `aset:kunci`; baris yang sudah ada
 * tidak pernah ditimpa, jadi menjadi acuan tetap per bulan. Tabel baru, tidak mengubah tabel lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aset_bulanan')) {
            return;
        }

        Schema::create('aset_bulanan', function (Blueprint $table) {
            $table->id();
            $table->char('periode', 7)->unique();              // YYYY-MM
            $table->decimal('total_aset', 15, 0)->default(0);  // stok normal × harga_beli, barang aktif
            $table->integer('jumlah_stok')->default(0);        // unit stok normal
            $table->integer('jumlah_barang')->default(0);      // item barang aktif
            $table->decimal('total_second', 15, 0)->default(0); // info saja, tidak masuk aset
            $table->integer('jumlah_second')->default(0);
            $table->decimal('total_rusak', 15, 0)->default(0); // stok rusak × harga_beli (kerugian)
            $table->integer('jumlah_rusak')->default(0);
            $table->decimal('total_hilang', 15, 0)->default(0); // mutasi hilang pada periode (kerugian)
            $table->integer('jumlah_hilang')->default(0);
            $table->timestamp('dicatat_pada')->nullable();      // waktu kunci; telat = server mati saat awal bulan
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aset_bulanan');
    }
};
