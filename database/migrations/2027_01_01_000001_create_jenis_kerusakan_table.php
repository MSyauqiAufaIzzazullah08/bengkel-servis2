<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jenis_kerusakan')) {
            Schema::create('jenis_kerusakan', function (Blueprint $table) {
                $table->increments('id');
                $table->string('nama_kerusakan', 150);
                $table->text('deskripsi')->nullable();
                $table->text('rekomendasi')->nullable();
                $table->decimal('tarif_jasa', 15, 2)->default(0);
                $table->string('kategori', 100)->nullable();
                $table->tinyInteger('status_aktif')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_kerusakan');
    }
};
