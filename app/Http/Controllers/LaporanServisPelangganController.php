<?php

namespace App\Http\Controllers;

use App\Models\LaporanServis;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LaporanServisPelangganController extends Controller
{
    /**
     * Resolve pelanggan dari user_id session (untuk pelanggan online).
     */
    private function resolvePelanggan()
    {
        $pelanggan = DB::table('pelanggan')
            ->where('user_id', session('user_id'))
            ->first();

        abort_if(!$pelanggan, 403, 'Data pelanggan tidak ditemukan.');

        return $pelanggan;
    }

    /**
     * Riwayat semua servis pelanggan yang sudah disetujui (booking + home service).
     * Role 6 — pelanggan.
     */
    public function index()
    {
        $pelanggan = $this->resolvePelanggan();

        // Laporan dari booking bengkel.
        $laporanBengkel = DB::table('laporan_servis as ls')
            ->join('bookingservis as b', 'ls.booking_id', '=', 'b.id_booking')
            ->leftJoin('kendaraan as k', 'b.id_kendaraan', '=', 'k.id_kendaraan')
            ->leftJoin('cabang as c', 'b.id_cabang', '=', 'c.id_cabang')
            ->leftJoin('layananservis as l', 'b.layanan_id', '=', 'l.id_layanan')
            ->where('b.id_pelanggan', $pelanggan->id_pelanggan)
            ->where('ls.status', 'disetujui')
            ->select(
                'ls.id',
                'ls.tanggal_selesai_pekerjaan',
                'ls.status',
                'ls.tindakan_perbaikan',
                'b.tanggal_booking',
                'k.merk',
                'k.model',
                'k.nopol',
                'c.nama_cabang',
                'l.nama_layanan',
                DB::raw("'Servis Bengkel' as jenis")
            )
            ->get();

        // Riwayat Home Service pelanggan (alur terpisah dari booking bengkel).
        $homeServiceHistory = DB::table('homeservice')
            ->leftJoin('layananservis', 'homeservice.id_layanan_servis', '=', 'layananservis.id_layanan')
            ->leftJoin('kendaraan', 'homeservice.id_kendaraan', '=', 'kendaraan.id_kendaraan')
            ->where('homeservice.id_pelanggan', $pelanggan->id_pelanggan)
            ->select(
                'homeservice.id_home_service',
                'homeservice.tanggal',
                'homeservice.status',
                'homeservice.alamat',
                'layananservis.nama_layanan',
                'kendaraan.merk',
                'kendaraan.model',
                'kendaraan.nopol'
            )
            ->orderByDesc('homeservice.tanggal')
            ->get();

        return view('pelanggan.laporan-servis.index', compact('pelanggan', 'laporanBengkel', 'homeServiceHistory'));
    }

    /**
     * Detail satu laporan servis (hanya yang sudah disetujui).
     * Role 6 — pelanggan.
     */
    public function show($id)
    {
        $pelanggan = $this->resolvePelanggan();

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.bookingServis.layananServis',
            'penugasanTeknisi.bookingServis.cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($id);

        abort_if($laporan->status !== 'disetujui', 403, 'Laporan belum tersedia.');

        // Pastikan laporan milik pelanggan ini.
        $idPelangganLaporan = optional(
            optional($laporan->penugasanTeknisi)->bookingServis
        )->id_pelanggan;

        abort_if(
            (int) $idPelangganLaporan !== (int) $pelanggan->id_pelanggan,
            403,
            'Laporan ini bukan milik Anda.'
        );

        return view('pelanggan.laporan-servis.show', compact('laporan', 'pelanggan'));
    }

    /**
     * Download PDF laporan servis (pelanggan — role 6).
     */
    public function downloadPdf($id)
    {
        $pelanggan = $this->resolvePelanggan();

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.bookingServis.layananServis',
            'penugasanTeknisi.bookingServis.cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($id);

        abort_if($laporan->status !== 'disetujui', 403, 'Laporan belum tersedia.');

        $idPelangganLaporan = optional(
            optional($laporan->penugasanTeknisi)->bookingServis
        )->id_pelanggan;

        abort_if(
            (int) $idPelangganLaporan !== (int) $pelanggan->id_pelanggan,
            403,
            'Laporan ini bukan milik Anda.'
        );

        $pdf = Pdf::loadView('pelanggan.laporan-servis.pdf', compact('laporan', 'pelanggan'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-servis-' . $laporan->id . '.pdf');
    }

    /**
     * Daftar laporan di cabang Admin Cabang (role 2) — untuk cetak offline.
     */
    public function indexAdmin()
    {
        $user = User::findOrFail(session('user_id'));
        $cabangId = $user->cabang_id ?? $user->adminCabang?->cabang_id;

        abort_if(!$cabangId, 403, 'Akun Admin Cabang belum terhubung dengan cabang.');

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.teknisi',
        ])
            ->where('status', 'disetujui')
            ->whereHas('penugasanTeknisi.bookingServis', function ($q) use ($cabangId) {
                $q->where('id_cabang', $cabangId);
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.laporan-servis.index', compact('laporan'));
    }

    /**
     * Download PDF laporan servis (Admin Cabang — role 2 cetak offline).
     */
    public function downloadPdfAdmin($id)
    {
        $user = User::findOrFail(session('user_id'));
        $cabangId = $user->cabang_id ?? $user->adminCabang?->cabang_id;

        abort_if(!$cabangId, 403, 'Akun Admin Cabang belum terhubung dengan cabang.');

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.bookingServis.layananServis',
            'penugasanTeknisi.bookingServis.cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($id);

        abort_if($laporan->status !== 'disetujui', 403, 'Laporan belum tersedia.');

        $idCabangLaporan = optional(
            optional($laporan->penugasanTeknisi)->bookingServis
        )->id_cabang;

        abort_if((int) $idCabangLaporan !== (int) $cabangId, 403, 'Laporan bukan milik cabang Anda.');

        $pelanggan = optional(optional($laporan->penugasanTeknisi)->bookingServis)->pelanggan;

        $pdf = Pdf::loadView('pelanggan.laporan-servis.pdf', compact('laporan', 'pelanggan'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('laporan-servis-' . $laporan->id . '.pdf');
    }

    /**
     * Laporan servis formal untuk pelanggan (role:6).
     */
    public function showFormal($id)
    {
        $pelanggan = $this->resolvePelanggan();

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.bookingServis.layananServis',
            'penugasanTeknisi.bookingServis.cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($id);

        abort_if($laporan->status !== 'disetujui', 403, 'Laporan belum tersedia.');

        $idPelangganLaporan = optional(optional($laporan->penugasanTeknisi)->bookingServis)->id_pelanggan;
        abort_if((int) $idPelangganLaporan !== (int) $pelanggan->id_pelanggan, 403, 'Laporan ini bukan milik Anda.');

        $diagnosisItems      = collect();
        $penggunaanSparepart = collect();
        $tagihan             = null;
        $pembayaran          = null;

        if (Schema::hasTable('diagnosis_servis') && Schema::hasTable('diagnosis_item')) {
            $diagnosis = DB::table('diagnosis_servis')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'disetujui')
                ->first();
            if ($diagnosis) {
                $diagnosisItems = DB::table('diagnosis_item')
                    ->where('diagnosis_id', $diagnosis->id)
                    ->where('disetujui', 1)
                    ->get();
            }
        }

        if (Schema::hasTable('penggunaan_sparepart')) {
            $penggunaanSparepart = DB::table('penggunaan_sparepart')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'terpakai')
                ->get();
        }

        if (Schema::hasTable('tagihan_servis')) {
            $tagihan = DB::table('tagihan_servis')
                ->where('booking_id', $laporan->booking_id)
                ->first();
            if ($tagihan && Schema::hasTable('pembayaran_servis')) {
                $pembayaran = DB::table('pembayaran_servis')
                    ->where('tagihan_id', $tagihan->id)
                    ->where('status', 'lunas')
                    ->first();
            }
        }

        return view('pelanggan.laporan-servis.show-formal', compact(
            'laporan', 'pelanggan', 'diagnosisItems', 'penggunaanSparepart', 'tagihan', 'pembayaran'
        ));
    }

    /**
     * Download PDF laporan servis formal untuk pelanggan (role:6).
     */
    public function downloadPdfFormal($id)
    {
        $pelanggan = $this->resolvePelanggan();

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.bookingServis.layananServis',
            'penugasanTeknisi.bookingServis.cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($id);

        abort_if($laporan->status !== 'disetujui', 403, 'Laporan belum tersedia.');

        $idPelangganLaporan = optional(optional($laporan->penugasanTeknisi)->bookingServis)->id_pelanggan;
        abort_if((int) $idPelangganLaporan !== (int) $pelanggan->id_pelanggan, 403, 'Laporan ini bukan milik Anda.');

        $diagnosisItems      = collect();
        $penggunaanSparepart = collect();
        $tagihan             = null;
        $pembayaran          = null;

        if (Schema::hasTable('diagnosis_servis') && Schema::hasTable('diagnosis_item')) {
            $diagnosis = DB::table('diagnosis_servis')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'disetujui')
                ->first();
            if ($diagnosis) {
                $diagnosisItems = DB::table('diagnosis_item')
                    ->where('diagnosis_id', $diagnosis->id)
                    ->where('disetujui', 1)
                    ->get();
            }
        }

        if (Schema::hasTable('penggunaan_sparepart')) {
            $penggunaanSparepart = DB::table('penggunaan_sparepart')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'terpakai')
                ->get();
        }

        if (Schema::hasTable('tagihan_servis')) {
            $tagihan = DB::table('tagihan_servis')
                ->where('booking_id', $laporan->booking_id)
                ->first();
            if ($tagihan && Schema::hasTable('pembayaran_servis')) {
                $pembayaran = DB::table('pembayaran_servis')
                    ->where('tagihan_id', $tagihan->id)
                    ->where('status', 'lunas')
                    ->first();
            }
        }

        $pdf = Pdf::loadView('pelanggan.laporan-servis.pdf-formal', compact(
            'laporan', 'pelanggan', 'diagnosisItems', 'penggunaanSparepart', 'tagihan', 'pembayaran'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('laporan-formal-' . $laporan->id . '.pdf');
    }

    /**
     * Laporan servis formal untuk Admin Cabang (role:2).
     */
    public function showFormalAdmin($id)
    {
        $user     = User::findOrFail(session('user_id'));
        $cabangId = $user->cabang_id;

        abort_if(!$cabangId, 403, 'Akun Admin Cabang belum terhubung dengan cabang.');

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.bookingServis.layananServis',
            'penugasanTeknisi.bookingServis.cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($id);

        abort_if($laporan->status !== 'disetujui', 403, 'Laporan belum tersedia.');

        $idCabangLaporan = optional(optional($laporan->penugasanTeknisi)->bookingServis)->id_cabang;
        abort_if((int) $idCabangLaporan !== (int) $cabangId, 403, 'Laporan bukan milik cabang Anda.');

        $pelanggan = optional(optional($laporan->penugasanTeknisi)->bookingServis)->pelanggan;

        $diagnosisItems      = collect();
        $penggunaanSparepart = collect();
        $tagihan             = null;
        $pembayaran          = null;

        if (Schema::hasTable('diagnosis_servis') && Schema::hasTable('diagnosis_item')) {
            $diagnosis = DB::table('diagnosis_servis')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'disetujui')
                ->first();
            if ($diagnosis) {
                $diagnosisItems = DB::table('diagnosis_item')
                    ->where('diagnosis_id', $diagnosis->id)
                    ->where('disetujui', 1)
                    ->get();
            }
        }

        if (Schema::hasTable('penggunaan_sparepart')) {
            $penggunaanSparepart = DB::table('penggunaan_sparepart')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'terpakai')
                ->get();
        }

        if (Schema::hasTable('tagihan_servis')) {
            $tagihan = DB::table('tagihan_servis')
                ->where('booking_id', $laporan->booking_id)
                ->first();
            if ($tagihan && Schema::hasTable('pembayaran_servis')) {
                $pembayaran = DB::table('pembayaran_servis')
                    ->where('tagihan_id', $tagihan->id)
                    ->where('status', 'lunas')
                    ->first();
            }
        }

        return view('admin.laporan-servis.show-formal', compact(
            'laporan', 'pelanggan', 'diagnosisItems', 'penggunaanSparepart', 'tagihan', 'pembayaran'
        ));
    }

    /**
     * Download PDF laporan servis formal untuk Admin Cabang (role:2).
     */
    public function downloadPdfFormalAdmin($id)
    {
        $user     = User::findOrFail(session('user_id'));
        $cabangId = $user->cabang_id;

        abort_if(!$cabangId, 403, 'Akun Admin Cabang belum terhubung dengan cabang.');

        $laporan = LaporanServis::with([
            'penugasanTeknisi.bookingServis.pelanggan',
            'penugasanTeknisi.bookingServis.kendaraan',
            'penugasanTeknisi.bookingServis.layananServis',
            'penugasanTeknisi.bookingServis.cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($id);

        abort_if($laporan->status !== 'disetujui', 403, 'Laporan belum tersedia.');

        $idCabangLaporan = optional(optional($laporan->penugasanTeknisi)->bookingServis)->id_cabang;
        abort_if((int) $idCabangLaporan !== (int) $cabangId, 403, 'Laporan bukan milik cabang Anda.');

        $pelanggan = optional(optional($laporan->penugasanTeknisi)->bookingServis)->pelanggan;

        $diagnosisItems      = collect();
        $penggunaanSparepart = collect();
        $tagihan             = null;
        $pembayaran          = null;

        if (Schema::hasTable('diagnosis_servis') && Schema::hasTable('diagnosis_item')) {
            $diagnosis = DB::table('diagnosis_servis')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'disetujui')
                ->first();
            if ($diagnosis) {
                $diagnosisItems = DB::table('diagnosis_item')
                    ->where('diagnosis_id', $diagnosis->id)
                    ->where('disetujui', 1)
                    ->get();
            }
        }

        if (Schema::hasTable('penggunaan_sparepart')) {
            $penggunaanSparepart = DB::table('penggunaan_sparepart')
                ->where('booking_id', $laporan->booking_id)
                ->where('status', 'terpakai')
                ->get();
        }

        if (Schema::hasTable('tagihan_servis')) {
            $tagihan = DB::table('tagihan_servis')
                ->where('booking_id', $laporan->booking_id)
                ->first();
            if ($tagihan && Schema::hasTable('pembayaran_servis')) {
                $pembayaran = DB::table('pembayaran_servis')
                    ->where('tagihan_id', $tagihan->id)
                    ->where('status', 'lunas')
                    ->first();
            }
        }

        $pdf = Pdf::loadView('pelanggan.laporan-servis.pdf-formal', compact(
            'laporan', 'pelanggan', 'diagnosisItems', 'penggunaanSparepart', 'tagihan', 'pembayaran'
        ))->setPaper('a4', 'portrait');

        return $pdf->download('laporan-formal-admin-' . $laporan->id . '.pdf');
    }
}
