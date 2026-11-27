<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tagihan Servis — satu tagihan per booking servis.
 *
 * Tagihan dibuat setelah servis selesai (status booking Completed).
 * Total tagihan terdiri dari total_jasa (dari diagnosis_item disetujui)
 * + total_sparepart (dari penggunaan_sparepart terpakai).
 * Nilai disimpan sebagai snapshot agar tidak berubah jika master diubah.
 *
 * booking_id UNIQUE: satu booking hanya boleh punya satu tagihan aktif.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tagihan_servis')) {
            Schema::create('tagihan_servis', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('booking_id');
                $table->unsignedInteger('penugasan_id')->nullable();
                $table->decimal('total_jasa', 15, 2)->default(0);
                $table->decimal('total_sparepart', 15, 2)->default(0);
                $table->decimal('total_diskon', 15, 2)->default(0);
                $table->decimal('total_tagihan', 15, 2)->default(0);
                $table->enum('status', ['siap_bayar', 'menunggu_verifikasi', 'lunas', 'dibatalkan'])
                      ->default('siap_bayar');
                $table->unsignedInteger('dibuat_oleh')->nullable();
                $table->unsignedInteger('finalisasi_oleh')->nullable();
                $table->dateTime('finalisasi_pada')->nullable();
                $table->timestamps();

                $table->unique('booking_id');  // satu tagihan per booking

                $table->foreign('booking_id')
                      ->references('id_booking')
                      ->on('bookingservis')
                      ->onDelete('restrict');

                $table->foreign('penugasan_id')
                      ->references('id_penugasan')
                      ->on('penugasanteknisi')
                      ->onDelete('set null');

                $table->foreign('dibuat_oleh')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('set null');

                $table->foreign('finalisasi_oleh')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_servis');
    }
};
