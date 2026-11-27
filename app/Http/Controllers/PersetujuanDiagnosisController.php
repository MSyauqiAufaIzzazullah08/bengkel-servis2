<?php

namespace App\Http\Controllers;

use App\Models\DiagnosisItem;
use App\Models\DiagnosisServis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PersetujuanDiagnosisController extends Controller
{
    /**
     * Verifikasi akses cabang — diagnosis harus milik cabang user yang login.
     */
    private function verifyCabang(DiagnosisServis $diagnosis): void
    {
        $cabangId = session('cabang_id');

        $bookingCabang = optional(optional($diagnosis->penugasan)->bookingServis)->id_cabang;

        abort_if(
            (int) $bookingCabang !== (int) $cabangId,
            403,
            'Anda tidak memiliki akses ke diagnosis cabang lain.'
        );
    }

    /**
     * Daftar diagnosis menunggu persetujuan milik cabang.
     */
    public function index()
    {
        $cabangId = session('cabang_id');

        $diagnosa = DiagnosisServis::with([
            'penugasan.teknisi.user',
            'penugasan.bookingServis.pelanggan',
            'penugasan.bookingServis.kendaraan',
        ])
            ->where('status', 'menunggu_persetujuan')
            ->whereHas('penugasan.bookingServis', function ($q) use ($cabangId) {
                $q->where('id_cabang', $cabangId);
            })
            ->orderByDesc('updated_at')
            ->get();

        return view('persetujuan-diagnosis.index', compact('diagnosa'));
    }

    /**
     * Detail diagnosis untuk proses persetujuan.
     */
    public function show($id)
    {
        $diagnosis = DiagnosisServis::with([
            'items.jenisKerusakan',
            'penugasan.teknisi.user',
            'penugasan.bookingServis.pelanggan',
            'penugasan.bookingServis.kendaraan',
            'penugasan.bookingServis.layananServis',
            'dicatatOleh',
        ])->findOrFail($id);

        $this->verifyCabang($diagnosis);

        return view('persetujuan-diagnosis.show', compact('diagnosis'));
    }

    /**
     * Setujui diagnosis.
     */
    public function setujui($id)
    {
        $diagnosis = DiagnosisServis::with(['penugasan.bookingServis', 'items'])->findOrFail($id);

        $this->verifyCabang($diagnosis);

        if ($diagnosis->status !== 'menunggu_persetujuan') {
            return redirect()->route('persetujuan-diagnosis.index')
                ->with('error', 'Diagnosis tidak dalam status menunggu persetujuan.');
        }

        // Hitung ulang total dari item yang disetujui
        $totalEstimasi = $diagnosis->items
            ->where('disetujui', 1)
            ->sum('tarif_jasa');

        DB::transaction(function () use ($diagnosis, $totalEstimasi) {
            $diagnosis->update([
                'status'             => 'disetujui',
                'disetujui_oleh'     => session('user_id'),
                'waktu_persetujuan'  => now(),
                'total_estimasi'     => $totalEstimasi,
            ]);
        });

        return redirect()->route('persetujuan-diagnosis.index')
            ->with('success', 'Diagnosis berhasil disetujui.');
    }

    /**
     * Toggle persetujuan item (AJAX).
     */
    public function toggleItem(Request $request, $id_item)
    {
        $request->validate([
            'disetujui' => 'required|boolean',
        ]);

        $item = DiagnosisItem::findOrFail($id_item);

        $diagnosis = DiagnosisServis::with(['penugasan.bookingServis', 'items'])->findOrFail($item->diagnosis_id);

        $this->verifyCabang($diagnosis);

        // Toggle hanya boleh saat masih menunggu atau sudah disetujui
        if (!in_array($diagnosis->status, ['menunggu_persetujuan', 'disetujui'], true)) {
            return response()->json(['success' => false, 'message' => 'Status diagnosis tidak mengizinkan perubahan.'], 422);
        }

        DB::transaction(function () use ($item, $request, $diagnosis) {
            $item->update(['disetujui' => $request->disetujui ? 1 : 0]);

            // Recalculate total dari DB (fresh load setelah update)
            $totalEstimasi = DiagnosisItem::where('diagnosis_id', $diagnosis->id)
                ->where('disetujui', 1)
                ->sum('tarif_jasa');

            $diagnosis->update(['total_estimasi' => $totalEstimasi]);
        });

        $diagnosis->refresh();

        return response()->json([
            'success'        => true,
            'disetujui'      => (int) $request->disetujui,
            'total_estimasi' => number_format($diagnosis->total_estimasi, 0, ',', '.'),
        ]);
    }

    /**
     * Tolak diagnosis.
     */
    public function tolak($id)
    {
        $diagnosis = DiagnosisServis::with(['penugasan.bookingServis'])->findOrFail($id);

        $this->verifyCabang($diagnosis);

        $diagnosis->update(['status' => 'ditolak']);

        return redirect()->route('persetujuan-diagnosis.index')
            ->with('success', 'Diagnosis telah ditolak.');
    }
}
