<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v1.15: pembayaran transaksi milik gudang + API finance (docs/RANCANGAN_PEMBAYARAN.md).
 * Hanya tabel baru; penjualan/pembelian/katalog_order tidak diubah, jadi respons API lama tetap sama.
 * pembayaran_transaksi sengaja tanpa FK ke transaksi dan user: riwayat uang tidak boleh ikut terhapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kas_rekening', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('jenis', 10); // bank / tunai
            $table->string('nama_bank', 60)->nullable();
            $table->string('kode_bank', 20)->nullable(); // untuk pemetaan di web finance, mis. bca
            $table->string('nomor_rekening', 40)->nullable();
            $table->string('atas_nama', 100)->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('pembayaran_transaksi', function (Blueprint $table) {
            $table->id();
            $table->uuid('kunci_kirim')->nullable()->unique(); // cegah tombol Simpan tertekan dua kali
            $table->string('jenis_transaksi', 20); // penjualan / pembelian
            $table->unsignedBigInteger('transaksi_id')->nullable(); // kosong selama order katalog belum dikonfirmasi
            $table->unsignedBigInteger('katalog_order_id')->nullable();
            $table->string('arah', 10);  // masuk / keluar
            $table->string('jenis', 15); // bayar / pengembalian
            $table->string('metode', 10); // tunai / transfer
            $table->foreignId('kas_rekening_id')->constrained('kas_rekening')->restrictOnDelete();
            $table->decimal('nominal', 15, 0);
            $table->dateTime('waktu_bayar');
            $table->string('pihak_nama', 150)->nullable(); // customer / supplier
            $table->string('pihak_bank', 60)->nullable();
            $table->string('pihak_rekening', 40)->nullable();
            $table->string('pihak_atas_nama', 100)->nullable();
            $table->string('nomor_referensi', 64)->nullable();
            $table->string('bukti')->nullable(); // disk local (privat)
            $table->string('catatan', 255)->nullable();
            $table->string('label_transaksi', 191); // salinan, tetap terbaca bila transaksinya dihapus
            $table->decimal('total_transaksi', 15, 0)->default(0);
            $table->unsignedBigInteger('dicatat_oleh')->nullable();
            $table->string('status', 12)->default('sah'); // sah / dibatalkan
            $table->unsignedBigInteger('dibatalkan_oleh')->nullable();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->string('alasan_batal', 255)->nullable();
            $table->timestamps();

            $table->index(['jenis_transaksi', 'transaksi_id', 'status']);
            $table->index(['katalog_order_id', 'status']);
            $table->index(['arah', 'updated_at']);
        });

        // Pemilik token API finance. Bukan token Sanctum: token ini tidak boleh bisa dipakai di API lama.
        Schema::create('klien_finance', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('token_hash', 64)->unique();
            $table->text('ip_diizinkan')->nullable(); // kosong = semua IP
            $table->boolean('aktif')->default(true);
            $table->dateTime('terakhir_dipakai')->nullable();
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->unsignedBigInteger('dicabut_oleh')->nullable();
            $table->dateTime('dicabut_pada')->nullable();
            $table->timestamps();
        });

        Schema::create('log_api_finance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('klien_id')->nullable();
            $table->string('endpoint', 120);
            $table->json('parameter')->nullable();
            $table->unsignedInteger('jumlah_baris')->default(0);
            $table->unsignedSmallInteger('status_http')->default(200);
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        $now = now();
        foreach (['Cash Finance', 'Kas Brankas'] as $i => $nama) {
            DB::table('kas_rekening')->insert(['nama' => $nama, 'jenis' => 'tunai', 'urutan' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }

        // Transaksi sebelum waktu ini yang tidak punya pembayaran berstatus "tidak dicatat", bukan "belum dibayar".
        settings()->set('pembayaran_mulai', $now->format('Y-m-d H:i:s'));
    }

    public function down(): void
    {
        Schema::dropIfExists('log_api_finance');
        Schema::dropIfExists('klien_finance');
        Schema::dropIfExists('pembayaran_transaksi');
        Schema::dropIfExists('kas_rekening');
        settings()->remove('pembayaran_mulai');
    }
};
