<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('stok_pusat_movements')) {
            Schema::create('stok_pusat_movements', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('id_sparepart');
                $table->enum('tipe', ['masuk','keluar','alokasi','lepas_alokasi','koreksi']);
                $table->integer('jumlah');
                $table->integer('stok_sebelum');
                $table->integer('stok_sesudah');
                $table->string('alasan', 255)->nullable();
                $table->unsignedBigInteger('id_referensi')->nullable();
                $table->string('tipe_referensi', 50)->nullable();
                $table->unsignedInteger('dicatat_oleh');
                $table->timestamp('created_at')->useCurrent();
                $table->foreign('id_sparepart')->references('id_sparepart')->on('sparepart')->onDelete('cascade');
                $table->foreign('dicatat_oleh')->references('id_user')->on('User')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('stok_pusat_movements'); }
};
