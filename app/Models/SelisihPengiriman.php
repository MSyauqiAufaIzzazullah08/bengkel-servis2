<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SelisihPengiriman extends Model {
    protected $table = 'selisih_pengiriman';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $fillable = ['pengiriman_id','id_sparepart','jenis_masalah','jumlah','keterangan','status_penyelesaian','diselesaikan_oleh','diselesaikan_pada','catatan_penyelesaian'];
    protected $casts = ['diselesaikan_pada'=>'datetime'];
    public function pengiriman() { return $this->belongsTo(PengirimanSparepart::class,'pengiriman_id'); }
    public function sparepart() { return $this->belongsTo(SparePart::class,'id_sparepart','id_sparepart'); }
    public function diselesaikanOleh() { return $this->belongsTo(User::class,'diselesaikan_oleh','id_user'); }
}
