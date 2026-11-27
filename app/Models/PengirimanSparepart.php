<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PengirimanSparepart extends Model {
    protected $table = 'pengiriman_sparepart';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $fillable = ['nomor','permintaan_id','id_cabang_tujuan','status','tanggal_kirim','kurir','no_resi','catatan','dikirim_oleh','idempotency_key'];
    protected $casts = ['tanggal_kirim'=>'date'];
    public function cabangTujuan() { return $this->belongsTo(Cabang::class,'id_cabang_tujuan','id_cabang'); }
    public function permintaan() { return $this->belongsTo(PermintaanSparepart::class,'permintaan_id'); }
    public function detail() { return $this->hasMany(PengirimanSparepartDetail::class,'pengiriman_id'); }
    public function penerimaan() { return $this->hasOne(PenerimaanSparepart::class,'pengiriman_id'); }
    public function selisih() { return $this->hasMany(SelisihPengiriman::class,'pengiriman_id'); }
    public function dikirimOleh() { return $this->belongsTo(User::class,'dikirim_oleh','id_user'); }
}
