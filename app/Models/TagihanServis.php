<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagihanServis extends Model
{
    protected $table = 'tagihan_servis';

    protected $fillable = [
        'booking_id',
        'penugasan_id',
        'total_jasa',
        'total_sparepart',
        'total_diskon',
        'total_tagihan',
        'status',
        'dibuat_oleh',
        'finalisasi_oleh',
        'finalisasi_pada',
    ];

    protected $casts = [
        'finalisasi_pada' => 'datetime',
    ];

    public function bookingServis()
    {
        return $this->belongsTo(BookingServis::class, 'booking_id', 'id_booking');
    }

    public function penugasanTeknisi()
    {
        return $this->belongsTo(PenugasanTeknisi::class, 'penugasan_id', 'id_penugasan');
    }

    public function pembayaranServis()
    {
        return $this->hasMany(PembayaranServis::class, 'tagihan_id', 'id');
    }

    public function dibuatOleh()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh', 'id_user');
    }

    public function finalisasiOleh()
    {
        return $this->belongsTo(User::class, 'finalisasi_oleh', 'id_user');
    }
}
