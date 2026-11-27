<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisKerusakan extends Model
{
    protected $table = 'jenis_kerusakan';
    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'nama_kerusakan',
        'deskripsi',
        'rekomendasi',
        'tarif_jasa',
        'kategori',
        'status_aktif',
    ];

    protected $casts = [
        'tarif_jasa'   => 'decimal:2',
        'status_aktif' => 'integer',
    ];

    public function scopeAktif($query)
    {
        return $query->where('status_aktif', 1);
    }

    public function diagnosisItems()
    {
        return $this->hasMany(DiagnosisItem::class, 'jenis_kerusakan_id', 'id');
    }
}
