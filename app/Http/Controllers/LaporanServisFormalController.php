<?php

namespace App\Http\Controllers;

use App\Models\BookingServis;
use App\Models\TagihanServis;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laporan Servis Formal (Tahap 6)
 *
 * Berbeda dari laporan_servis (teks diagnosis Tahap 2), controller ini
 * menghasilkan laporan yang menggabungkan:
 * - Data booking & kendaraan
 * - Diagnosis terstruktur (diagnosis_item, Tahap 3) jika migration sudah dijalankan
 * - Sparepart yang digunakan (penggunaan_sparepart, Tahap 4) jika migration sudah dijalankan
 * - Tagihan & pembayaran (Tahap 5)
 *
 * Hak akses:
 * - role:4 (Teknisi): hanya laporan penugasannya
 * - role:2 (Admin Cabang): hanya laporan cabangnya
 * - role:1 (Super Admin): semua laporan
 * - role:6 (Pelanggan): hanya laporan miliknya
 */
class LaporanServisFormalController extends Controller
{
    /**
     * Ambil semua data yang diperlukan untuk satu laporan formal berdasarkan booking_id.
     * Graceful terhadap tabel yang belum ada (migration pending).
     */
    private function ambilDataLaporan(int $bookingId): array
    {
        $booking = BookingServis::with([
            'pelanggan',
            'kendaraan',
            'layananServis',
            'cabang',
            'penugasanTeknisi.teknisi',
        ])->findOrFail($bookingId);

        $diagnosis      = null;
        $diagnosisItems = collect();
        $penggunaan     = collect();
        $tagihan        = null;
        $pembayaran     = null;

        // Diagnosis (Tahap 3) — graceful jika tabel belum ada
        if (Schema::hasTable('diagnosis_servis')) {
            $diagnosis = DB::table('diagnosis_servis')
                ->where('booking_id', $bookingId)
                ->orderByDesc('id')
                ->first();

            if ($diagnosis && Schema::hasTable('diagnosis_item')) {
                $diagnosisItems = DB::table('diagnosis_item')
                    ->where('diagnosis_id', $diagnosis->id)
                    ->orderBy('id')
                    ->get();
            }
        }

        // Penggunaan sparepart (Tahap 4) — graceful
        if (Schema::hasTable('penggunaan_sparepart')) {
            $penggunaan = DB::table('penggunaan_sparepart as ps')
                ->join('sparepart as sp', 'ps.id_sparepart', '=', 'sp.id_sparepart')
                ->where('ps.booking_id', $bookingId)
                ->where('ps.status', 'terpakai')
                ->select('ps.*', 'sp.nama as nama_sparepart')
                ->orderBy('ps.id')
                ->get();
        }

        // Tagihan & pembayaran (Tahap 5) — graceful
        if (Schema::hasTable('tagihan_servis')) {
            $tagihan = DB::table('tagihan_servis')
                ->where('booking_id', $bookingId)
                ->first();

            if ($tagihan && Schema::hasTable('pembayaran_servis')) {
                $pembayaran = DB::table('pembayaran_servis as ps')
                    ->leftJoin('MetodePembayaran as mp', 'ps.id_metode', '=', 'mp.id_metode')
                    ->leftJoin('user as u', 'ps.verified_by', '=', 'u.id_user')
                    ->where('ps.tagihan_id', $tagihan->id)
                    ->where('ps.status', 'lunas')
                    ->select('ps.*', 'mp.nama_metode', 'u.nama as nama_verifikator')
                    ->first();
            }
        }

        return compact('booking', 'diagnosis', 'diagnosisItems', 'penggunaan', 'tagihan', 'pembayaran');
    }

    /**
     * Verifikasi akses berdasarkan role.
     */
    private function verifikasiAkses(BookingServis $booking): void
    {
        $roleId = (int) session('role_id');

        if ($roleId === 4) {
            // Teknisi: hanya jika booking punya penugasan untuk teknisi ini
            $teknisi = DB::table('teknisi')->where('user_id', session('user_id'))->first();
            abort_if(!$teknisi, 403, 'Akun tidak terhubung dengan data teknisi.');
            $punya = DB::table('penugasanteknisi')
                ->where('id_booking', $booking->id_booking)
                ->where('id_teknisi', $teknisi->id_teknisi)
                ->exists();
            abort_if(!$punya, 403, 'Laporan ini bukan milik penugasan Anda.');
        } elseif ($roleId === 2) {
            $user = User::findOrFail(session('user_id'));
            abort_if(
                (int) $booking->id_cabang !== (int) $user->cabang_id,
                403,
                'Laporan ini bukan milik cabang Anda.'
            );
        } elseif ($roleId === 6) {
            $pelanggan = DB::table('pelanggan')
                ->where('user_id', session('user_id'))
                ->first();
            abort_if(!$pelanggan, 403, 'Data pelanggan tidak ditemukan.');
            abort_if(
                (int) $booking->id_pelanggan !== (int) $pelanggan->id_pelanggan,
                403,
                'Laporan ini bukan milik Anda.'
            );
        }
        // role:1 (Super Admin) — akses semua
    }

    /**
     * Tampil laporan formal (web).
     */
    public function show(int $bookingId)
    {
        $data = $this->ambilDataLaporan($bookingId);
        $this->verifikasiAkses($data['booking']);
        return view('laporan-servis-formal.show', $data);
    }

    /**
     * Download PDF laporan formal.
     */
    public function pdf(int $bookingId)
    {
        $data = $this->ambilDataLaporan($bookingId);
        $this->verifikasiAkses($data['booking']);

        $pdf = Pdf::loadView('laporan-servis-formal.pdf', $data)
            ->setPaper('a4', 'portrait');

        $nopol = $data['booking']->kendaraan->nopol ?? $bookingId;
        $nopol = preg_replace('/[^A-Za-z0-9]/', '', $nopol);

        return $pdf->download("laporan-servis-{$nopol}-{$bookingId}.pdf");
    }
}
