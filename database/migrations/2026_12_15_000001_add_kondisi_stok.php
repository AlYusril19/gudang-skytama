<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kondisi stok (v1.8): barang kembali normal/rusak/second, stok second, barang hilang.
 * Aditif: semua kolom berdefault, data lama = kondisi 'normal' dan stok rusak/second 0,
 * jadi perilaku stok lama tidak berubah. Kolom baru di barang & detail disembunyikan dari JSON
 * (model $hidden) supaya respons API yang dipakai teknisi tetap identik.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('barang', 'stok_rusak')) {
            Schema::table('barang', function (Blueprint $table) {
                $table->integer('stok_rusak')->default(0)->after('stok');
                $table->integer('stok_second')->default(0)->after('stok_rusak');
                $table->decimal('harga_second', 15, 0)->nullable()->after('harga_lama');
            });
        }
        if (! Schema::hasColumn('pembelian_barang', 'kondisi')) {
            Schema::table('pembelian_barang', function (Blueprint $table) {
                $table->string('kondisi', 10)->default('normal')->after('jumlah');
            });
        }
        if (! Schema::hasColumn('penjualan_barang', 'kondisi')) {
            Schema::table('penjualan_barang', function (Blueprint $table) {
                $table->string('kondisi', 10)->default('normal')->after('jumlah');
            });
        }
        if (! Schema::hasTable('mutasi_stok')) {
            Schema::create('mutasi_stok', function (Blueprint $table) {
                $table->id();
                $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
                $table->string('jenis', 20); // hilang, second_masuk, perbaikan, tandai_rusak, afkir, second_keluar
                $table->string('dari', 10)->nullable(); // kondisi asal: normal / rusak / second; null = dari luar
                $table->string('ke', 10)->nullable();   // kondisi tujuan; null = keluar dari gudang
                $table->integer('jumlah');
                $table->decimal('harga_beli', 15, 0)->default(0); // harga beli saat dicatat (nilai kerugian hilang)
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('tanggal');
                $table->text('keterangan')->nullable();
                $table->timestamps();
                $table->index(['jenis', 'tanggal']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok');
        foreach (['penjualan_barang', 'pembelian_barang'] as $tabel) {
            if (Schema::hasColumn($tabel, 'kondisi')) {
                Schema::table($tabel, fn (Blueprint $table) => $table->dropColumn('kondisi'));
            }
        }
        if (Schema::hasColumn('barang', 'stok_rusak')) {
            Schema::table('barang', fn (Blueprint $table) => $table->dropColumn(['stok_rusak', 'stok_second', 'harga_second']));
        }
    }
};
