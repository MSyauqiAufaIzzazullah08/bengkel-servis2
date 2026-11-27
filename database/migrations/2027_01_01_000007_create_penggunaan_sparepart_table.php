<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel penggunaan sparepart dalam transaksi servis.
 *
 * Idempotency:
 *   Kolom idempotency_key (VARCHAR 64, UNIQUE) mencegah double-insert.
 *   Setiap render form menghasilkan UUID baru (via JS di Blade).
 *   Jika request dikirim ulang dengan key yang sama, MySQL UNIQUE
 *   constraint menolak insert kedua di level database — tidak bergantung
 *   pada window waktu atau logika aplikasi.
 *
 *   Dua penggunaan yang berbeda (meski sparepart/jumlah/teknisi/waktu sama)
 *   tetap diperbolehkan karena keduanya membawa key yang berbeda.
 *
 * Harga_satuan disimpan saat konfirmasi agar historis tidak berubah
 * jika harga master diubah kemudian.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('penggunaan_sparepart')) {
            Schema::create('penggunaan_sparepart', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('diagnosis_id')->nullable();
                $table->unsignedInteger('booking_id');
                $table->unsignedInteger('penugasan_id')->nullable();
                $table->unsignedInteger('id_sparepart');
                $table->unsignedInteger('id_cabang');
                $table->integer('jumlah');
                $table->decimal('harga_satuan', 15, 2);  // snapshot harga saat konfirmasi
                $table->decimal('subtotal', 15, 2);      // jumlah × harga_satuan
                $table->enum('status', ['terpakai', 'dibatalkan'])->default('terpakai');
                $table->unsignedInteger('dicatat_oleh');
                $table->string('idempotency_key', 64)->unique();  // cegah double-submit
                $table->timestamp('created_at')->useCurrent();
                $table->datetime('dibatalkan_pada')->nullable();

                $table->foreign('diagnosis_id')
                      ->references('id')
                      ->on('diagnosis_servis')
                      ->onDelete('set null');

                $table->foreign('booking_id')
                      ->references('id_booking')
                      ->on('bookingservis')
                      ->onDelete('restrict');

                $table->foreign('penugasan_id')
                      ->references('id_penugasan')
                      ->on('penugasanteknisi')
                      ->onDelete('set null');

                $table->foreign('id_sparepart')
                      ->references('id_sparepart')
                      ->on('sparepart')
                      ->onDelete('restrict');

                $table->foreign('id_cabang')
                      ->references('id_cabang')
                      ->on('cabang')
                      ->onDelete('restrict');

                $table->foreign('dicatat_oleh')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('restrict');

                $table->index(['booking_id', 'status']);
                $table->index(['diagnosis_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan_sparepart');
    }
};
