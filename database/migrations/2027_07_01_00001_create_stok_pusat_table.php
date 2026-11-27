<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('stok_pusat')) {
            Schema::create('stok_pusat', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('id_sparepart')->unique();
                $table->integer('stok')->default(0);
                $table->integer('stok_minimum')->default(10);
                $table->integer('stok_dialokasi')->default(0);
                $table->timestamps();
                $table->foreign('id_sparepart')->references('id_sparepart')->on('sparepart')->onDelete('cascade');
            });
        }
    }
    public function down(): void { Schema::dropIfExists('stok_pusat'); }
};
