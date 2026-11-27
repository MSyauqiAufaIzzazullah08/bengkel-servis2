<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanServis extends Model
{
    protected $table = 'laporan_servis';
    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'penugasan_id',
        'booking_id',
        'home_service_id',   // FK eksplisit ke homeservice.id_home_service
        'sumber',
        'keluhan_awal',
        'hasil_diagnosis',
        'tindakan_perbaikan',
        'komponen_digunakan',
        'kondisi_motor_setelah',
        'kendala_pekerjaan',
        'catatan_rekomendasi',
        'tanggal_selesai_pekerjaan',
        'status',
    ];

    protected $casts = [
        'komponen_digunakan' => 'array',
    ];

    // ----------------------------------------------------------------
    // Relations
    // ----------------------------------------------------------------

    public function penugasanTeknisi()
    {
        return $this->belongsTo(PenugasanTeknisi::class, 'penugasan_id', 'id_penugasan');
    }

    /**
     * Relasi ke BookingServis.
     * Hanya valid ketika sumber = 'bengkel'.
     */
    public function bookingServis()
    {
        return $this->belongsTo(BookingServis::class, 'booking_id', 'id_booking');
    }

    /**
     * Relasi ke HomeServis.
     * Menggunakan kolom home_service_id yang terpisah dari booking_id.
     * Hanya valid ketika sumber = 'home_service'.
     */
    public function homeServis()
    {
        return $this->belongsTo(HomeServis::class, 'home_service_id', 'id_home_service');
    }

    public function riwayatVerifikasi()
    {
        return $this->hasMany(RiwayatVerifikasiLaporan::class, 'laporan_id', 'id');
    }
}
