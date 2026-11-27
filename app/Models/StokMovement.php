<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMovement extends Model
{
    protected $table = 'stok_movements';
    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'id_sparepart',
        'id_cabang',
        'tipe',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'alasan',
        'id_referensi',
        'tipe_referensi',
        'dicatat_oleh',
    ];

    protected $casts = [
        'jumlah'        => 'integer',
        'stok_sebelum'  => 'integer',
        'stok_sesudah'  => 'integer',
        'created_at'    => 'datetime',
    ];

    public function sparepart()
    {
        return $this->belongsTo(SparePart::class, 'id_sparepart', 'id_sparepart');
    }

    public function cabang()
    {
        return $this->belongsTo(Cabang::class, 'id_cabang', 'id_cabang');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'id_user');
    }
}
