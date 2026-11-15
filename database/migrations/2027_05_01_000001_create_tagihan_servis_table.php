<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tagihan_servis')) {
            return;
        }

        Schema::create('tagihan_servis', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('booking_id')->unique();
            $table->unsignedInteger('penugasan_id')->nullable();
            $table->decimal('total_jasa', 15, 2)->default(0);
            $table->decimal('total_sparepart', 15, 2)->default(0);
            $table->decimal('total_diskon', 15, 2)->default(0);
            $table->decimal('total_tagihan', 15, 2)->default(0);
            $table->enum('status', ['draft', 'siap_bayar', 'menunggu_verifikasi', 'lunas', 'dibatalkan'])->default('draft');
            $table->unsignedInteger('dibuat_oleh');
            $table->unsignedInteger('finalisasi_oleh')->nullable();
            $table->dateTime('finalisasi_pada')->nullable();
            $table->timestamps();

            $table->foreign('booking_id')->references('id_booking')->on('bookingservis')->onDelete('restrict');
            $table->foreign('penugasan_id')->references('id_penugasan')->on('penugasanteknisi')->onDelete('set null');
            $table->foreign('dibuat_oleh')->references('id_user')->on('User')->onDelete('restrict');
            $table->foreign('finalisasi_oleh')->references('id_user')->on('User')->onDelete('set null');

            $table->index('booking_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_servis');
    }
};
