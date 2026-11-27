<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Riwayat pergerakan stok sparepart per cabang.
 * Setiap perubahan stok (masuk, keluar, penyesuaian, koreksi) dicatat.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stok_movements')) {
            Schema::create('stok_movements', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('id_sparepart');
                $table->unsignedInteger('id_cabang');
                $table->enum('tipe', ['masuk', 'keluar', 'penyesuaian', 'koreksi']);
                $table->integer('jumlah');              // + untuk masuk, - untuk keluar
                $table->integer('stok_sebelum');
                $table->integer('stok_sesudah');
                $table->string('alasan', 255)->nullable();
                $table->unsignedBigInteger('id_referensi')->nullable();
                $table->string('tipe_referensi', 50)->nullable(); // 'penggunaan_sparepart', 'manual', 'koreksi_batal'
                $table->unsignedInteger('dicatat_oleh');
                $table->timestamp('created_at')->useCurrent();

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

                $table->index(['id_cabang', 'created_at']);
                $table->index('id_sparepart');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_movements');
    }
};
