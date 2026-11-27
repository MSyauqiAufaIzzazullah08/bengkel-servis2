<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('pengiriman_sparepart_detail')) {
            Schema::create('pengiriman_sparepart_detail', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('pengiriman_id');
                $table->unsignedInteger('id_sparepart');
                $table->integer('jumlah_kirim');
                $table->integer('jumlah_diterima')->nullable();
                $table->integer('jumlah_rusak')->default(0);
                $table->foreign('pengiriman_id')->references('id')->on('pengiriman_sparepart')->onDelete('cascade');
                $table->foreign('id_sparepart')->references('id_sparepart')->on('sparepart')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('pengiriman_sparepart_detail'); }
};
