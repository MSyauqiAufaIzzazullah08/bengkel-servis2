<?php

namespace App\Http\Controllers;

use App\Models\KategoriSparePart;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Master Data Sparepart — Super Admin (role:1) & Admin Cabang (role:2)
 *
 * Ini adalah manajemen INVENTARIS bengkel, bukan toko online.
 * Penjualan online, keranjang, checkout tetap dinonaktifkan.
 *
 * Super Admin: lihat & kelola semua sparepart.
 * Admin Cabang: lihat semua sparepart tapi tidak bisa hapus
 *               (pengelolaan stok per cabang ada di /gudang).
 */
class SparePartController extends Controller
{
    private function isSuperAdmin(): bool
    {
        return (int) session('role_id') === 1;
    }

    public function index()
    {
        $spareParts = SparePart::with('kategori')
            ->orderBy('nama')
            ->paginate(30);

        return view('sparepart.index', compact('spareParts'));
    }

    public function create()
    {
        // Hanya Super Admin yang boleh tambah master data sparepart
        abort_if(!$this->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menambah master data sparepart.');

        $kategori = KategoriSparePart::orderBy('nama_kategori')->get();

        return view('sparepart.create', compact('kategori'));
    }

    public function store(Request $request)
    {
        abort_if(!$this->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menambah master data sparepart.');

        $data = $request->validate([
            'kategori_id' => 'required|integer|exists:KategoriSparePart,id_kategori',
            'nama'        => 'required|string|max:150',
            'kode'        => 'nullable|string|max:50|unique:sparepart,kode',
            'satuan'      => 'nullable|string|max:20',
            'harga'       => 'required|numeric|min:0',
            'deskripsi'   => 'nullable|string',
            'gambar'      => 'nullable|string|max:255',
        ]);

        SparePart::create($data);

        return redirect()->route('sparepart.index')
            ->with('success', 'Master data sparepart berhasil ditambahkan.');
    }

    public function edit($id)
    {
        abort_if(!$this->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengedit master data sparepart.');

        $sparePart = SparePart::findOrFail($id);
        $kategori  = KategoriSparePart::orderBy('nama_kategori')->get();

        return view('sparepart.edit', compact('sparePart', 'kategori'));
    }

    public function update(Request $request, $id)
    {
        abort_if(!$this->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat mengubah master data sparepart.');

        $sparePart = SparePart::findOrFail($id);

        $data = $request->validate([
            'kategori_id' => 'required|integer|exists:KategoriSparePart,id_kategori',
            'nama'        => 'required|string|max:150',
            'kode'        => 'nullable|string|max:50|unique:sparepart,kode,' . $id . ',id_sparepart',
            'satuan'      => 'nullable|string|max:20',
            'harga'       => 'required|numeric|min:0',
            'deskripsi'   => 'nullable|string',
            'gambar'      => 'nullable|string|max:255',
        ]);

        $sparePart->update($data);

        return redirect()->route('sparepart.index')
            ->with('success', 'Master data sparepart berhasil diperbarui.');
    }

    public function destroy($id)
    {
        abort_if(!$this->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menghapus master data sparepart.');

        $sparePart = SparePart::findOrFail($id);
        $sparePart->delete();

        return redirect()->route('sparepart.index')
            ->with('success', 'Master data sparepart berhasil dihapus.');
    }
}
