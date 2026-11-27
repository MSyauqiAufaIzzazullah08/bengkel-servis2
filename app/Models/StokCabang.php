<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokCabang extends Model
{
    protected $table = 'stok_cabang';
    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'id_sparepart',
        'id_cabang',
        'stok',
        'stok_minimum',
    ];

    protected $casts = [
        'stok'         => 'integer',
        'stok_minimum' => 'integer',
    ];

    public function sparepart()
    {
        return $this->belongsTo(SparePart::class, 'id_sparepart', 'id_sparepart');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    /**
     * Scope: hanya stok milik cabang tertentu.
     */
    public function scopeCabang($query, int $cabangId)
    {
        return $query->where('id_cabang', $cabangId);
    }

    /**
     * Cek apakah stok di bawah minimum.
     */
    public function getStokRendahAttribute(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }
}
