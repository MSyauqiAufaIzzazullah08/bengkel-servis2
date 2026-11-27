<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('diagnosis_servis')) {
            Schema::create('diagnosis_servis', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('penugasan_id');
                $table->unsignedInteger('booking_id');
                $table->text('keluhan_pelanggan')->nullable();
                $table->text('catatan_tambahan')->nullable();
                $table->decimal('total_estimasi', 15, 2)->default(0);
                $table->enum('status', ['draft', 'menunggu_persetujuan', 'disetujui', 'ditolak'])
                      ->default('draft');
                $table->unsignedInteger('disetujui_oleh')->nullable();
                $table->dateTime('waktu_persetujuan')->nullable();
                $table->unsignedInteger('dicatat_oleh');
                $table->timestamps();

                $table->unique('penugasan_id');

                $table->foreign('penugasan_id')
                      ->references('id_penugasan')
                      ->on('penugasanteknisi')
                      ->onDelete('restrict');

                $table->foreign('booking_id')
                      ->references('id_booking')
                      ->on('bookingservis')
                      ->onDelete('restrict');

                $table->foreign('disetujui_oleh')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('set null');

                $table->foreign('dicatat_oleh')
                      ->references('id_user')
                      ->on('user')
                      ->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosis_servis');
    }
};
