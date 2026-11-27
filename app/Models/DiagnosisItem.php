<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiagnosisItem extends Model
{
    protected $table = 'diagnosis_item';
    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'diagnosis_id',
        'jenis_kerusakan_id',
        'nama_kerusakan',
        'tindakan_perbaikan',
        'tarif_jasa',
        'disetujui',
        'catatan',
    ];

    protected $casts = [
        'tarif_jasa' => 'decimal:2',
        'disetujui'  => 'integer',
    ];

    public function diagnosis()
    {
        return $this->belongsTo(DiagnosisServis::class, 'diagnosis_id', 'id');
    }

    public function jenisKerusakan()
    {
        return $this->belongsTo(JenisKerusakan::class, 'jenis_kerusakan_id', 'id');
    }
}
