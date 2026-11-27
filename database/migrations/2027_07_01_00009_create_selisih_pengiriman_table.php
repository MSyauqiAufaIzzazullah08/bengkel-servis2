<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('selisih_pengiriman')) {
            Schema::create('selisih_pengiriman', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('pengiriman_id');
                $table->unsignedInteger('id_sparepart');
                $table->enum('jenis_masalah', ['kurang','rusak','salah_jenis','lebih','tidak_diterima']);
                $table->integer('jumlah');
                $table->text('keterangan')->nullable();
                $table->enum('status_penyelesaian', ['belum','proses','selesai'])->default('belum');
                $table->unsignedInteger('diselesaikan_oleh')->nullable();
                $table->dateTime('diselesaikan_pada')->nullable();
                $table->text('catatan_penyelesaian')->nullable();
                $table->timestamps();
                $table->foreign('pengiriman_id')->references('id')->on('pengiriman_sparepart')->onDelete('cascade');
                $table->foreign('id_sparepart')->references('id_sparepart')->on('sparepart')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('selisih_pengiriman'); }
};
