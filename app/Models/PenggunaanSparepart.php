<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenggunaanSparepart extends Model
{
    protected $table = 'penggunaan_sparepart';
    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'diagnosis_id',
        'booking_id',
        'penugasan_id',
        'id_sparepart',
        'id_cabang',
        'jumlah',
        'harga_satuan',
        'subtotal',
        'status',
        'dicatat_oleh',
        'idempotency_key',
        'dibatalkan_pada',
    ];

    protected $casts = [
        'jumlah'       => 'integer',
        'harga_satuan' => 'decimal:2',
        'subtotal'     => 'decimal:2',
        'created_at'   => 'datetime',
        'dibatalkan_pada' => 'datetime',
    ];

    public function sparepart()
    {
        return $this->belongsTo(SparePart::class, 'id_sparepart', 'id_sparepart');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    public function diagnosis()
    {
        return $this->belongsTo(DiagnosisServis::class, 'diagnosis_id', 'id');
    }

    public function booking()
    {
        return $this->belongsTo(BookingServis::class, 'booking_id', 'id_booking');
    }

    /**
     * Scope: hanya yang berstatus terpakai (belum dibatalkan).
     */
    public function scopeTerpakai($query)
    {
        return $query->where('status', 'terpakai');
    }
}
