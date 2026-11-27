<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SparePart extends Model
{
    protected $table = 'sparepart'; // DB aktual lowercase
    protected $primaryKey = 'id_sparepart';

    public $timestamps = false;

    protected $fillable = [
        'kategori_id',
        'nama',
        'kode',
        'satuan',
        'harga',
        'stok',
        'deskripsi',
        'gambar',
    ];

    public function kategori()
    {
        return $this->belongsTo(
            KategoriSparePart::class,
            'kategori_id',
            'id_kategori'
        );
    }

    // [DISABLED - toko online dihapus] orderDetail tidak digunakan
    public function orderDetail()
    {
        return $this->hasMany(
            OrderDetail::class,
            'id_sparepart',
            'id_sparepart'
        );
    }

    /**
     * Stok sparepart ini per cabang.
     */
    public function stokCabang()
    {
        return $this->hasMany(StokCabang::class, 'id_sparepart', 'id_sparepart');
    }

    /**
     * Penggunaan sparepart dalam transaksi servis.
     */
    public function penggunaanSparepart()
    {
        return $this->hasMany(PenggunaanSparepart::class, 'id_sparepart', 'id_sparepart');
    }

    public function stokPusat() {
        return $this->hasOne(StokPusat::class, 'id_sparepart', 'id_sparepart');
    }
    public function permintaanDetail() {
        return $this->hasMany(PermintaanSparepartDetail::class, 'id_sparepart', 'id_sparepart');
    }
    public function pengirimanDetail() {
        return $this->hasMany(PengirimanSparepartDetail::class, 'id_sparepart', 'id_sparepart');
    }
}