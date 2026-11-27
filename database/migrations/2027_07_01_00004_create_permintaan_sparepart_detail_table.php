<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('permintaan_sparepart_detail')) {
            Schema::create('permintaan_sparepart_detail', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('permintaan_id');
                $table->unsignedInteger('id_sparepart');
                $table->integer('jumlah_diminta');
                $table->integer('jumlah_disetujui')->nullable();
                $table->text('catatan')->nullable();
                $table->foreign('permintaan_id')->references('id')->on('permintaan_sparepart')->onDelete('cascade');
                $table->foreign('id_sparepart')->references('id_sparepart')->on('sparepart')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('permintaan_sparepart_detail'); }
};
