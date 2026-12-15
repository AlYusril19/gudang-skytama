<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index tambahan untuk kolom yang sering dipakai filter/sort oleh panel admin
 * dan API teknisi/billing. Hanya menambah index; tidak mengubah data/kolom.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->index('laporan_id', 'penjualan_laporan_id_index');            // get-penjualan, penjualan-destroy
            $table->index('tanggal_penjualan', 'penjualan_tanggal_penjualan_index'); // daftar & dashboard
        });

        Schema::table('pembelian', function (Blueprint $table) {
            $table->index('laporan_id', 'pembelian_laporan_id_index');            // get-pembelian, pembelian-destroy
            $table->index('tanggal_pembelian', 'pembelian_tanggal_pembelian_index');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->index('status', 'barang_status_index');                       // filter arsip/aktif
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'status'], 'users_role_status_index');         // get-teknisi, get-helper, get-user-admin
        });
    }

    public function down(): void
    {
        Schema::table('penjualan', function (Blueprint $table) {
            $table->dropIndex('penjualan_laporan_id_index');
            $table->dropIndex('penjualan_tanggal_penjualan_index');
        });

        Schema::table('pembelian', function (Blueprint $table) {
            $table->dropIndex('pembelian_laporan_id_index');
            $table->dropIndex('pembelian_tanggal_pembelian_index');
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropIndex('barang_status_index');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_status_index');
        });
    }
};
