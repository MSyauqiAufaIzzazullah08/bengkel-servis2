<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('pengiriman_sparepart')) {
            Schema::create('pengiriman_sparepart', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('nomor', 30)->unique();
                $table->unsignedBigInteger('permintaan_id')->nullable();
                $table->unsignedInteger('id_cabang_tujuan');
                $table->enum('status', ['draft','disiapkan','dikirim','menunggu_penerimaan','diterima_sebagian','diterima','ada_selisih','selesai','dibatalkan'])->default('draft');
                $table->date('tanggal_kirim')->nullable();
                $table->string('kurir', 100)->nullable();
                $table->string('no_resi', 100)->nullable();
                $table->text('catatan')->nullable();
                $table->unsignedInteger('dikirim_oleh');
                $table->string('idempotency_key', 64)->unique();
                $table->timestamps();
                $table->foreign('permintaan_id')->references('id')->on('permintaan_sparepart')->onDelete('set null');
                $table->foreign('id_cabang_tujuan')->references('id_cabang')->on('cabang')->onDelete('cascade');
                $table->foreign('dikirim_oleh')->references('id_user')->on('User')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('pengiriman_sparepart'); }
};
