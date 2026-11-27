<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('penerimaan_sparepart_detail')) {
            Schema::create('penerimaan_sparepart_detail', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('penerimaan_id');
                $table->unsignedBigInteger('pengiriman_detail_id');
                $table->unsignedInteger('id_sparepart');
                $table->integer('jumlah_diterima')->default(0);
                $table->integer('jumlah_rusak')->default(0);
                $table->text('catatan')->nullable();
                $table->foreign('penerimaan_id')->references('id')->on('penerimaan_sparepart')->onDelete('cascade');
                $table->foreign('pengiriman_detail_id')->references('id')->on('pengiriman_sparepart_detail')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('penerimaan_sparepart_detail'); }
};
