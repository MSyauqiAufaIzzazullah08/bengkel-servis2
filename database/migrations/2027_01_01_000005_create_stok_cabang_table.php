<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel stok sparepart per cabang.
 * Satu baris per sparepart per cabang.
 * Stok global lama (sparepart.stok) tetap ada untuk kompatibilitas historis.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stok_cabang')) {
            Schema::create('stok_cabang', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('id_sparepart');
                $table->unsignedInteger('id_cabang');
                $table->integer('stok')->default(0);
                $table->integer('stok_minimum')->default(5);
                $table->timestamps();

                $table->foreign('id_sparepart')
                      ->references('id_sparepart')
                      ->on('sparepart')
                      ->onDelete('cascade');

                $table->foreign('id_cabang')
                      ->references('id_cabang')
                      ->on('cabang')
                      ->onDelete('cascade');

                $table->unique(['id_sparepart', 'id_cabang']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_cabang');
    }
};
