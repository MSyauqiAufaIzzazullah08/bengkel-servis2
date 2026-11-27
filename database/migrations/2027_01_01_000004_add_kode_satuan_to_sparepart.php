<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan kolom kode dan satuan ke tabel sparepart yang sudah ada.
 * Non-destruktif: menggunakan ADD COLUMN IF NOT EXISTS.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE `sparepart`
            ADD COLUMN IF NOT EXISTS `kode` VARCHAR(50) NULL UNIQUE AFTER `id_sparepart`,
            ADD COLUMN IF NOT EXISTS `satuan` VARCHAR(20) NOT NULL DEFAULT 'pcs' AFTER `nama`
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE `sparepart`
            DROP COLUMN IF EXISTS `kode`,
            DROP COLUMN IF EXISTS `satuan`
        ");
    }
};
