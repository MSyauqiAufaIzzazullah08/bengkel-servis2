<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PenerimaanSparepartDetail extends Model {
    protected $table = 'penerimaan_sparepart_detail';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = ['penerimaan_id','pengiriman_detail_id','id_sparepart','jumlah_diterima','jumlah_rusak','catatan'];
    public function penerimaan() { return $this->belongsTo(PenerimaanSparepart::class,'penerimaan_id'); }
    public function pengirimanDetail() { return $this->belongsTo(PengirimanSparepartDetail::class,'pengiriman_detail_id'); }
    public function sparepart() { return $this->belongsTo(SparePart::class,'id_sparepart','id_sparepart'); }
}
