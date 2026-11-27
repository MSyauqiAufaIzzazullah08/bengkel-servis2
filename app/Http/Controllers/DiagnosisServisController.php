<?php

namespace App\Http\Controllers;

use App\Models\DiagnosisItem;
use App\Models\DiagnosisServis;
use App\Models\JenisKerusakan;
use App\Models\PenugasanTeknisi;
use App\Models\Teknisi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DiagnosisServisController extends Controller
{
    /**
     * Resolve Teknisi milik user yang sedang login.
     */
    private function resolveTeknisi(): Teknisi
    {
        $teknisi = Teknisi::where('user_id', session('user_id'))->first();

        abort_if(!$teknisi, 403, 'Akun Anda belum terhubung dengan data Teknisi.');

        return $teknisi;
    }

    /**
     * Form buat diagnosis baru untuk penugasan tertentu.
     */
    public function create($id_penugasan)
    {
        $teknisi = $this->resolveTeknisi();

        $penugasan = PenugasanTeknisi::with([
            'bookingServis.pelanggan',
            'bookingServis.kendaraan',
            'bookingServis.layananServis',
            'diagnosisServis',
        ])
            ->where('id_penugasan', $id_penugasan)
            ->where('id_teknisi', $teknisi->id_teknisi)
            ->firstOrFail();

        // Diagnosis hanya bisa dibuat saat penugasan In Progress
        if ($penugasan->status !== 'In Progress') {
            return redirect()->route('dashboard.teknisi')
                ->with('error', 'Mulai pengerjaan terlebih dahulu sebelum membuat diagnosis.');
        }

        // Jika sudah ada diagnosis, redirect ke show
        if ($penugasan->diagnosisServis) {
            return redirect()->route('diagnosis.show', $penugasan->diagnosisServis->id)
                ->with('info', 'Diagnosis untuk penugasan ini sudah ada.');
        }

        $jenisKerusakan = JenisKerusakan::aktif()
            ->orderBy('kategori')
            ->orderBy('nama_kerusakan')
            ->get();

        return view('teknisi.diagnosis.create', compact('penugasan', 'jenisKerusakan'));
    }

    /**
     * Simpan diagnosis baru.
     */
    public function store(Request $request)
    {
        $teknisi = $this->resolveTeknisi();

        $request->validate([
            'penugasan_id'               => 'required|integer',
            'keluhan_pelanggan'          => 'nullable|string',
            'catatan_tambahan'           => 'nullable|string',
            'items'                      => 'required|array|min:1',
            'items.*.jenis_kerusakan_id' => 'nullable|integer|exists:jenis_kerusakan,id',
            'items.*.nama_kerusakan'     => 'required|string|max:150',
            'items.*.tindakan_perbaikan' => 'nullable|string',
            'items.*.tarif_jasa'         => 'required|numeric|min:0',
            'items.*.catatan'            => 'nullable|string',
        ]);

        $penugasanId = (int) $request->penugasan_id;

        // Verifikasi kepemilikan
        $penugasan = PenugasanTeknisi::where('id_penugasan', $penugasanId)
            ->where('id_teknisi', $teknisi->id_teknisi)
            ->firstOrFail();

        // Cegah duplikat
        $existing = DiagnosisServis::where('penugasan_id', $penugasanId)->first();
        if ($existing) {
            return redirect()->route('diagnosis.show', $existing->id)
                ->with('info', 'Diagnosis untuk penugasan ini sudah ada.');
        }

        $diagnosis = DB::transaction(function () use ($request, $penugasan, $teknisi) {
            $diagnosis = DiagnosisServis::create([
                'penugasan_id'      => $penugasan->id_penugasan,
                'booking_id'        => $penugasan->id_booking,
                'keluhan_pelanggan' => $request->keluhan_pelanggan,
                'catatan_tambahan'  => $request->catatan_tambahan,
                'total_estimasi'    => 0,
                'status'            => 'draft',
                'dicatat_oleh'      => session('user_id'),
            ]);

            $totalEstimasi = 0;

            foreach ($request->items as $item) {
                $tarif = (float) $item['tarif_jasa'];
                $totalEstimasi += $tarif;

                DiagnosisItem::create([
                    'diagnosis_id'       => $diagnosis->id,
                    'jenis_kerusakan_id' => $item['jenis_kerusakan_id'] ?: null,
                    'nama_kerusakan'     => $item['nama_kerusakan'],
                    'tindakan_perbaikan' => $item['tindakan_perbaikan'] ?? null,
                    'tarif_jasa'         => $tarif,
                    'disetujui'          => 1,
                    'catatan'            => $item['catatan'] ?? null,
                ]);
            }

            $diagnosis->update(['total_estimasi' => $totalEstimasi]);

            return $diagnosis;
        });

        return redirect()->route('diagnosis.show', $diagnosis->id)
            ->with('success', 'Diagnosis berhasil disimpan sebagai draft.');
    }

    /**
     * Detail diagnosis.
     */
    public function show($id)
    {
        $teknisi = $this->resolveTeknisi();

        $diagnosis = DiagnosisServis::with([
            'items.jenisKerusakan',
            'penugasan.bookingServis.pelanggan',
            'penugasan.bookingServis.kendaraan',
            'penugasan.bookingServis.layananServis',
            'dicatatOleh',
            'disetujuiOleh',
        ])->findOrFail($id);

        // Cek kepemilikan: teknisi pemilik
        abort_if(
            (int) optional($diagnosis->penugasan)->id_teknisi !== (int) $teknisi->id_teknisi,
            403,
            'Diagnosis ini bukan milik Anda.'
        );

        return view('teknisi.diagnosis.show', compact('diagnosis'));
    }

    /**
     * Form edit diagnosis (hanya draft).
     */
    public function edit($id)
    {
        $teknisi = $this->resolveTeknisi();

        $diagnosis = DiagnosisServis::with([
            'items',
            'penugasan.bookingServis.pelanggan',
            'penugasan.bookingServis.kendaraan',
            'penugasan.bookingServis.layananServis',
        ])->findOrFail($id);

        abort_if(
            (int) optional($diagnosis->penugasan)->id_teknisi !== (int) $teknisi->id_teknisi,
            403,
            'Diagnosis ini bukan milik Anda.'
        );

        if ($diagnosis->status !== 'draft') {
            return redirect()->route('diagnosis.show', $id)
                ->with('error', 'Diagnosis sudah diajukan dan tidak dapat diedit.');
        }

        $jenisKerusakan = JenisKerusakan::aktif()
            ->orderBy('kategori')
            ->orderBy('nama_kerusakan')
            ->get();

        return view('teknisi.diagnosis.edit', compact('diagnosis', 'jenisKerusakan'));
    }

    /**
     * Update diagnosis (hanya draft).
     */
    public function update(Request $request, $id)
    {
        $teknisi = $this->resolveTeknisi();

        $diagnosis = DiagnosisServis::with('penugasan')->findOrFail($id);

        abort_if(
            (int) optional($diagnosis->penugasan)->id_teknisi !== (int) $teknisi->id_teknisi,
            403,
            'Diagnosis ini bukan milik Anda.'
        );

        if ($diagnosis->status !== 'draft') {
            return redirect()->route('diagnosis.show', $id)
                ->with('error', 'Diagnosis sudah diajukan dan tidak dapat diedit.');
        }

        $request->validate([
            'keluhan_pelanggan'          => 'nullable|string',
            'catatan_tambahan'           => 'nullable|string',
            'items'                      => 'required|array|min:1',
            'items.*.jenis_kerusakan_id' => 'nullable|integer|exists:jenis_kerusakan,id',
            'items.*.nama_kerusakan'     => 'required|string|max:150',
            'items.*.tindakan_perbaikan' => 'nullable|string',
            'items.*.tarif_jasa'         => 'required|numeric|min:0',
            'items.*.catatan'            => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $diagnosis) {
            $diagnosis->update([
                'keluhan_pelanggan' => $request->keluhan_pelanggan,
                'catatan_tambahan'  => $request->catatan_tambahan,
            ]);

            // Hapus items lama, insert ulang
            DiagnosisItem::where('diagnosis_id', $diagnosis->id)->delete();

            $totalEstimasi = 0;

            foreach ($request->items as $item) {
                $tarif = (float) $item['tarif_jasa'];
                $totalEstimasi += $tarif;

                DiagnosisItem::create([
                    'diagnosis_id'       => $diagnosis->id,
                    'jenis_kerusakan_id' => $item['jenis_kerusakan_id'] ?: null,
                    'nama_kerusakan'     => $item['nama_kerusakan'],
                    'tindakan_perbaikan' => $item['tindakan_perbaikan'] ?? null,
                    'tarif_jasa'         => $tarif,
                    'disetujui'          => 1,
                    'catatan'            => $item['catatan'] ?? null,
                ]);
            }

            $diagnosis->update(['total_estimasi' => $totalEstimasi]);
        });

        return redirect()->route('diagnosis.show', $id)
            ->with('success', 'Diagnosis berhasil diperbarui.');
    }

    /**
     * Ajukan diagnosis ke persetujuan.
     */
    public function ajukanPersetujuan($id)
    {
        $teknisi = $this->resolveTeknisi();

        $diagnosis = DiagnosisServis::with(['penugasan', 'items'])->findOrFail($id);

        abort_if(
            (int) optional($diagnosis->penugasan)->id_teknisi !== (int) $teknisi->id_teknisi,
            403,
            'Diagnosis ini bukan milik Anda.'
        );

        if ($diagnosis->status !== 'draft') {
            return redirect()->route('diagnosis.show', $id)
                ->with('error', 'Diagnosis tidak dapat diajukan dari status saat ini.');
        }

        if ($diagnosis->items->isEmpty()) {
            return redirect()->route('diagnosis.show', $id)
                ->with('error', 'Tambahkan minimal satu item kerusakan sebelum mengajukan.');
        }

        $diagnosis->update(['status' => 'menunggu_persetujuan']);

        return redirect()->route('diagnosis.show', $id)
            ->with('success', 'Diagnosis berhasil diajukan untuk persetujuan.');
    }
}
