<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StokPusatMovement extends Model {
    protected $table = 'stok_pusat_movements';
    protected $primaryKey = 'id';
    public $timestamps = false;
    const CREATED_AT = 'created_at';
    protected $fillable = ['id_sparepart','tipe','jumlah','stok_sebelum','stok_sesudah','alasan','id_referensi','tipe_referensi','dicatat_oleh'];
    protected $casts = ['created_at'=>'datetime','jumlah'=>'integer','stok_sebelum'=>'integer','stok_sesudah'=>'integer'];
    public function sparepart() { return $this->belongsTo(SparePart::class,'id_sparepart','id_sparepart'); }
    public function user() { return $this->belongsTo(User::class,'dicatat_oleh','id_user'); }
}
