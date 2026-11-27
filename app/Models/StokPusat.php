<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StokPusat extends Model {
    protected $table = 'stok_pusat';
    protected $primaryKey = 'id';
    public $timestamps = true;
    protected $fillable = ['id_sparepart','stok','stok_minimum','stok_dialokasi'];
    protected $casts = ['stok'=>'integer','stok_minimum'=>'integer','stok_dialokasi'=>'integer'];
    public function sparepart() { return $this->belongsTo(SparePart::class,'id_sparepart','id_sparepart'); }
    public function movements() { return $this->hasMany(StokPusatMovement::class,'id_sparepart','id_sparepart'); }
    public function getStokTersediaAttribute(): int { return $this->stok - $this->stok_dialokasi; }
    public function getStokRendahAttribute(): bool { return ($this->stok - $this->stok_dialokasi) <= $this->stok_minimum; }
}
