<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pembayaran_servis')) {
            return;
        }

        Schema::create('pembayaran_servis', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('tagihan_id');
            $table->unsignedInteger('id_metode');
            $table->decimal('jumlah_dibayar', 15, 2);
            $table->decimal('kembalian', 15, 2)->default(0);
            $table->string('bukti', 255)->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status', ['menunggu', 'lunas', 'gagal'])->default('menunggu');
            $table->unsignedInteger('dibayar_oleh_user')->nullable();
            $table->unsignedInteger('dicatat_oleh');
            $table->unsignedInteger('verified_by')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->string('idempotency_key', 64)->unique();
            $table->timestamps();

            $table->foreign('tagihan_id')->references('id')->on('tagihan_servis')->onDelete('restrict');
            $table->foreign('id_metode')->references('id_metode')->on('MetodePembayaran')->onDelete('restrict');
            $table->foreign('dibayar_oleh_user')->references('id_user')->on('User')->onDelete('set null');
            $table->foreign('dicatat_oleh')->references('id_user')->on('User')->onDelete('restrict');
            $table->foreign('verified_by')->references('id_user')->on('User')->onDelete('set null');

            $table->index(['tagihan_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_servis');
    }
};
