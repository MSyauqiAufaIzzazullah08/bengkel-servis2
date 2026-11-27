<?php

namespace App\Http\Controllers;

use App\Models\JenisKerusakan;
use Illuminate\Http\Request;

class JenisKerusakanController extends Controller
{
    public function index()
    {
        $data = JenisKerusakan::orderBy('kategori')->orderBy('nama_kerusakan')->paginate(15);

        return view('jenis-kerusakan.index', compact('data'));
    }

    public function create()
    {
        return view('jenis-kerusakan.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kerusakan' => 'required|string|max:150',
            'tarif_jasa'     => 'required|numeric|min:0',
            'kategori'       => 'nullable|string|max:100',
            'deskripsi'      => 'nullable|string',
            'rekomendasi'    => 'nullable|string',
            'status_aktif'   => 'nullable|boolean',
        ]);

        $validated['status_aktif'] = $request->has('status_aktif') ? 1 : 0;

        JenisKerusakan::create($validated);

        return redirect()->route('jenis-kerusakan.index')
            ->with('success', 'Jenis kerusakan berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $jenisKerusakan = JenisKerusakan::findOrFail($id);

        return view('jenis-kerusakan.edit', compact('jenisKerusakan'));
    }

    public function update(Request $request, $id)
    {
        $jenisKerusakan = JenisKerusakan::findOrFail($id);

        $validated = $request->validate([
            'nama_kerusakan' => 'required|string|max:150',
            'tarif_jasa'     => 'required|numeric|min:0',
            'kategori'       => 'nullable|string|max:100',
            'deskripsi'      => 'nullable|string',
            'rekomendasi'    => 'nullable|string',
            'status_aktif'   => 'nullable|boolean',
        ]);

        $validated['status_aktif'] = $request->has('status_aktif') ? 1 : 0;

        $jenisKerusakan->update($validated);

        return redirect()->route('jenis-kerusakan.index')
            ->with('success', 'Jenis kerusakan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $jenisKerusakan = JenisKerusakan::findOrFail($id);

        // Jika sudah dipakai di diagnosis item, nonaktifkan saja
        if ($jenisKerusakan->diagnosisItems()->exists()) {
            $jenisKerusakan->update(['status_aktif' => 0]);

            return redirect()->route('jenis-kerusakan.index')
                ->with('success', 'Jenis kerusakan dinonaktifkan karena sudah digunakan dalam diagnosis.');
        }

        $jenisKerusakan->delete();

        return redirect()->route('jenis-kerusakan.index')
            ->with('success', 'Jenis kerusakan berhasil dihapus.');
    }
}
