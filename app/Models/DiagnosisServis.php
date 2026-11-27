<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiagnosisServis extends Model
{
    protected $table = 'diagnosis_servis';
    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'penugasan_id',
        'booking_id',
        'keluhan_pelanggan',
        'catatan_tambahan',
        'total_estimasi',
        'status',
        'disetujui_oleh',
        'waktu_persetujuan',
        'dicatat_oleh',
    ];

    protected $casts = [
        'total_estimasi'    => 'decimal:2',
        'waktu_persetujuan' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(DiagnosisItem::class, 'diagnosis_id', 'id');
    }

    public function penugasan()
    {
        return $this->belongsTo(PenugasanTeknisi::class, 'penugasan_id', 'id_penugasan');
    }

    public function booking()
    {
        return $this->belongsTo(BookingServis::class, 'booking_id', 'id_booking');
    }

    public function dicatatOleh()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'id_user');
    }

    public function disetujuiOleh()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh', 'id_user');
    }
}
