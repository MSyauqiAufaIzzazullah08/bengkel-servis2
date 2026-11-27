<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PermintaanSparepartDetail extends Model {
    protected $table = 'permintaan_sparepart_detail';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $fillable = ['permintaan_id','id_sparepart','jumlah_diminta','jumlah_disetujui','catatan'];
    public function permintaan() { return $this->belongsTo(PermintaanSparepart::class,'permintaan_id'); }
    public function sparepart() { return $this->belongsTo(SparePart::class,'id_sparepart','id_sparepart'); }
}
