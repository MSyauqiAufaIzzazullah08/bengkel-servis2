<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran Servis — satu pembayaran per tagihan (aktif).
 *
 * idempotency_key UNIQUE: mencegah double-submit.
 * Metode tunai → langsung lunas saat dicatat.
 * QRIS/Transfer → status menunggu, dikonfirmasi petugas.
 * Pembayaran gagal/dibatalkan bisa dihapus (tagihan kembali ke siap_bayar).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pembayaran_servis')) {
            Schema::create('pembayaran_servis', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tagihan_id');
                $table->unsignedInteger('id_metode');
                $table->decimal('jumlah_dibayar', 15, 2);
                $table->decimal('kembalian', 15, 2)->default(0);
                $table->string('bukti', 255)->nullable();     // URL/nomor referensi
                $table->text('catatan')->nullable();
                $table->enum('status', ['menunggu', 'lunas', 'gagal'])
                      ->default('menunggu');
                $table->unsignedInteger('dibayar_oleh_user')->nullable();
                $table->unsignedInteger('dicatat_oleh')->nullable();
                $table->unsignedInteger('verified_by')->nullable();
                $table->dateTime('verified_at')->nullable();
                $table->string('idempotency_key', 64)->unique();
                $table->timestamps();

                $table->foreign('tagihan_id')
                      ->references('id')
                      ->on('tagihan_servis')
                      ->onDelete('cascade');

                $table->foreign('id_metode')
                      ->references('id_metode')
                      ->on('metodepembayaran')  // nama tabel lowercase sesuai DB aktual
                      ->onDelete('restrict');

                $table->foreign('dibayar_oleh_user')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('set null');

                $table->foreign('dicatat_oleh')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('set null');

                $table->foreign('verified_by')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('set null');

                $table->index(['tagihan_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_servis');
    }
};
