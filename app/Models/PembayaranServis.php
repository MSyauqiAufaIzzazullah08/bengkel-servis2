<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranServis extends Model
{
    protected $table = 'pembayaran_servis';

    protected $fillable = [
        'tagihan_id',
        'id_metode',
        'jumlah_dibayar',
        'kembalian',
        'bukti',
        'catatan',
        'status',
        'dibayar_oleh_user',
        'dicatat_oleh',
        'verified_by',
        'verified_at',
        'idempotency_key',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function tagihan()
    {
        return $this->belongsTo(TagihanServis::class, 'tagihan_id', 'id');
    }

    public function metodePembayaran()
    {
        return $this->belongsTo(MetodePembayaran::class, 'id_metode', 'id_metode');
    }

    public function dicatatOleh()
    {
        return $this->belongsTo(User::class, 'dicatat_oleh', 'id_user');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by', 'id_user');
    }
}
