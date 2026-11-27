<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PengirimanSparepartDetail extends Model {
    protected $table = 'pengiriman_sparepart_detail';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = ['pengiriman_id','id_sparepart','jumlah_kirim','jumlah_diterima','jumlah_rusak'];
    protected $casts = ['jumlah_kirim'=>'integer','jumlah_diterima'=>'integer','jumlah_rusak'=>'integer'];
    public function getJumlahSelisihAttribute(): int {
        return $this->jumlah_kirim - ($this->jumlah_diterima ?? 0) - ($this->jumlah_rusak ?? 0);
    }
    public function pengiriman() { return $this->belongsTo(PengirimanSparepart::class,'pengiriman_id'); }
    public function sparepart() { return $this->belongsTo(SparePart::class,'id_sparepart','id_sparepart'); }
    public function penerimaanDetail() { return $this->hasOne(PenerimaanSparepartDetail::class,'pengiriman_detail_id'); }
}
