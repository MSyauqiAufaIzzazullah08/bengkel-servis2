<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('penerimaan_sparepart')) {
            Schema::create('penerimaan_sparepart', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('pengiriman_id')->unique();
                $table->unsignedInteger('id_cabang');
                $table->enum('status', ['draft','sebagian','lengkap','ada_masalah'])->default('draft');
                $table->text('catatan')->nullable();
                $table->unsignedInteger('diterima_oleh');
                $table->dateTime('diterima_pada');
                $table->string('idempotency_key', 64)->unique();
                $table->timestamps();
                $table->foreign('pengiriman_id')->references('id')->on('pengiriman_sparepart')->onDelete('cascade');
                $table->foreign('id_cabang')->references('id_cabang')->on('cabang')->onDelete('cascade');
                $table->foreign('diterima_oleh')->references('id_user')->on('User')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('penerimaan_sparepart'); }
};
