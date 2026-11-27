<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('diagnosis_item')) {
            Schema::create('diagnosis_item', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('diagnosis_id');
                $table->unsignedInteger('jenis_kerusakan_id')->nullable();
                $table->string('nama_kerusakan', 150);
                $table->text('tindakan_perbaikan')->nullable();
                $table->decimal('tarif_jasa', 15, 2)->default(0);
                $table->tinyInteger('disetujui')->default(1);
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->foreign('diagnosis_id')
                      ->references('id')
                      ->on('diagnosis_servis')
                      ->onDelete('cascade');

                $table->foreign('jenis_kerusakan_id')
                      ->references('id')
                      ->on('jenis_kerusakan')
                      ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnosis_item');
    }
};
