<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan kolom home_service_id ke laporan_servis untuk menghilangkan
 * dual-purpose pada kolom booking_id (yang sebelumnya digunakan untuk
 * menyimpan id_home_service ketika sumber='home_service').
 *
 * CATATAN: Sudah dijalankan via ALTER TABLE pada 2026-10-29.
 * Migration ini untuk sinkronisasi environment lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE `laporan_servis`
            ADD COLUMN IF NOT EXISTS `home_service_id` INT(10) UNSIGNED NULL AFTER `booking_id`
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE `laporan_servis`
            DROP COLUMN IF EXISTS `home_service_id`
        ");
    }
};
