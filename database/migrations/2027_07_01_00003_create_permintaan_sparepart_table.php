<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('permintaan_sparepart')) {
            Schema::create('permintaan_sparepart', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('nomor', 30)->unique();
                $table->unsignedInteger('id_cabang');
                $table->enum('status', ['draft','diajukan','diproses','disetujui','disetujui_sebagian','ditolak','selesai','dibatalkan'])->default('draft');
                $table->enum('prioritas', ['normal','mendesak'])->default('normal');
                $table->text('catatan')->nullable();
                $table->text('alasan_tolak')->nullable();
                $table->unsignedInteger('dibuat_oleh');
                $table->unsignedInteger('diproses_oleh')->nullable();
                $table->dateTime('diproses_pada')->nullable();
                $table->timestamps();
                $table->foreign('id_cabang')->references('id_cabang')->on('cabang')->onDelete('cascade');
                $table->foreign('dibuat_oleh')->references('id_user')->on('User')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('permintaan_sparepart'); }
};
