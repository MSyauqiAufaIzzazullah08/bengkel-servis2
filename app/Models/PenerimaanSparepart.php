<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PenerimaanSparepart extends Model {
    protected $table = 'penerimaan_sparepart';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $fillable = ['pengiriman_id','id_cabang','status','catatan','diterima_oleh','diterima_pada','idempotency_key'];
    protected $casts = ['diterima_pada'=>'datetime'];
    public function pengiriman() { return $this->belongsTo(PengirimanSparepart::class,'pengiriman_id'); }
    public function cabang() { return $this->belongsTo(Cabang::class,'id_cabang','id_cabang'); }
    public function diterimaOleh() { return $this->belongsTo(User::class,'diterima_oleh','id_user'); }
    public function detail() { return $this->hasMany(PenerimaanSparepartDetail::class,'penerimaan_id'); }
}
