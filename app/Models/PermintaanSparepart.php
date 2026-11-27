<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PermintaanSparepart extends Model {
    protected $table = 'permintaan_sparepart';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $fillable = ['nomor','id_cabang','status','prioritas','catatan','alasan_tolak','dibuat_oleh','diproses_oleh','diproses_pada'];
    protected $casts = ['diproses_pada'=>'datetime'];
    public function cabang() { return $this->belongsTo(Cabang::class,'id_cabang','id_cabang'); }
    public function dibuatOleh() { return $this->belongsTo(User::class,'dibuat_oleh','id_user'); }
    public function diprosesOleh() { return $this->belongsTo(User::class,'diproses_oleh','id_user'); }
    public function detail() { return $this->hasMany(PermintaanSparepartDetail::class,'permintaan_id'); }
    public function pengiriman() { return $this->hasMany(PengirimanSparepart::class,'permintaan_id'); }
}
