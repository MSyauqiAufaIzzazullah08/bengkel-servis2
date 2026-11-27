<?php

namespace App\Http\Controllers;

use App\Models\BookingServis;
use App\Models\Kendaraan;
use App\Models\LayananServis;
use App\Models\Pelanggan;
use App\Models\PenugasanTeknisi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pelayanan Servis Offline (Walk-in) — Admin Cabang (role:2)
 *
 * Alur:
 * 1. Petugas mencari kendaraan berdasarkan nopol.
 * 2. Jika tidak ditemukan, petugas mendaftarkan kendaraan dan pelanggan baru.
 * 3. Petugas memilih layanan, teknisi yang tersedia di cabang, dan waktu servis.
 * 4. Transaksi langsung dibuat (status = In Progress), penugasan teknisi dibuat seketika.
 * 5. Tidak ada tahapan Pending / konfirmasi booking online.
 */
class BookingOfflineController extends Controller
{
    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function resolveCabangId(): int
    {
        $user = User::findOrFail(session('user_id'));
        $cabangId = $user->cabang_id ?? $user->adminCabang?->cabang_id;

        abort_if(!$cabangId, 403, 'Akun Admin Cabang belum terhubung dengan cabang.');

        return (int) $cabangId;
    }

    // ----------------------------------------------------------------
    // Index — daftar transaksi offline cabang
    // ----------------------------------------------------------------

    public function index()
    {
        $cabangId = $this->resolveCabangId();

        $bookings = DB::table('bookingservis as b')
            ->join('pelanggan as p', 'b.id_pelanggan', '=', 'p.id_pelanggan')
            ->join('kendaraan as k', 'b.id_kendaraan', '=', 'k.id_kendaraan')
            ->leftJoin('layananservis as l', 'b.layanan_id', '=', 'l.id_layanan')
            ->leftJoin('User as u', 'b.didaftarkan_oleh', '=', 'u.id_user')
            ->leftJoin('penugasanteknisi as pt', 'pt.id_booking', '=', 'b.id_booking')
            ->leftJoin('teknisi as t', 'pt.id_teknisi', '=', 't.id_teknisi')
            ->where('b.id_cabang', $cabangId)
            ->where('b.sumber_pendaftaran', 'offline')
            ->select(
                'b.id_booking',
                'b.tanggal_booking',
                'b.waktu_booking',
                'b.status',
                'b.catatan',
                'p.nama as nama_pelanggan',
                'p.no_hp',
                'k.merk',
                'k.model',
                'k.nopol',
                'l.nama_layanan',
                'u.nama as didaftarkan_oleh',
                't.nama as nama_teknisi',
                'pt.status as status_penugasan'
            )
            ->orderByDesc('b.tanggal_booking')
            ->orderByDesc('b.id_booking')
            ->paginate(20);

        return view('booking-offline.index', compact('bookings'));
    }

    // ----------------------------------------------------------------
    // AJAX — pencarian
    // ----------------------------------------------------------------

    /**
     * Cari pelanggan berdasarkan no_hp.
     */
    public function cariPelanggan(Request $request)
    {
        $noHp = trim($request->get('no_hp', ''));

        if (!$noHp) {
            return response()->json(null);
        }

        $pelanggan = DB::table('pelanggan')
            ->where('no_hp', $noHp)
            ->first();

        return response()->json($pelanggan);
    }

    /**
     * Cari kendaraan berdasarkan nopol.
     * Mengembalikan data kendaraan beserta pemilik dan indikasi apakah ditemukan.
     */
    public function cariKendaraan(Request $request)
    {
        $nopol = strtoupper(trim($request->get('nopol', '')));

        if (!$nopol) {
            return response()->json(['ditemukan' => false, 'pesan' => 'Nopol tidak boleh kosong.']);
        }

        $kendaraan = DB::table('kendaraan as k')
            ->join('pelanggan as p', 'k.id_pelanggan', '=', 'p.id_pelanggan')
            ->where('k.nopol', $nopol)
            ->select(
                'k.*',
                'p.nama as nama_pemilik',
                'p.no_hp',
                'p.id_pelanggan',
                'p.email',
                'p.alamat'
            )
            ->first();

        if (!$kendaraan) {
            return response()->json([
                'ditemukan' => false,
                'pesan'     => 'Motor tidak terdaftar.',
                'nopol'     => $nopol,
            ]);
        }

        return response()->json([
            'ditemukan' => true,
            'kendaraan' => $kendaraan,
        ]);
    }

    /**
     * Ambil daftar teknisi aktif di cabang admin yang login.
     * Dipakai AJAX saat form diload.
     */
    public function daftarTeknisi(Request $request)
    {
        $cabangId = $this->resolveCabangId();

        $teknisi = DB::table('teknisi as t')
            ->join('user as u', 't.user_id', '=', 'u.id_user')
            ->where('u.cabang_id', $cabangId)
            ->where('t.status', 'aktif')
            ->select('t.id_teknisi', 't.nama', 't.keahlian', 't.no_hp')
            ->orderBy('t.nama')
            ->get();

        return response()->json($teknisi);
    }

    // ----------------------------------------------------------------
    // Create form
    // ----------------------------------------------------------------

    public function create()
    {
        $cabangId = $this->resolveCabangId();
        $layanans = LayananServis::orderBy('nama_layanan')->get();

        // Teknisi aktif di cabang ini
        $teknisiList = DB::table('teknisi as t')
            ->join('user as u', 't.user_id', '=', 'u.id_user')
            ->where('u.cabang_id', $cabangId)
            ->where('t.status', 'aktif')
            ->select('t.id_teknisi', 't.nama', 't.keahlian')
            ->orderBy('t.nama')
            ->get();

        return view('booking-offline.create', compact('layanans', 'cabangId', 'teknisiList'));
    }

    // ----------------------------------------------------------------
    // Store — transaksi walk-in langsung
    // ----------------------------------------------------------------

    /**
     * Simpan transaksi servis offline.
     *
     * Alur:
     * 1. Validasi input.
     * 2. Cari atau buat pelanggan (by no_hp).
     * 3. Cari atau buat kendaraan (by nopol).
     * 4. Buat BookingServis sumber=offline, status=In Progress.
     * 5. Jika teknisi dipilih, langsung buat PenugasanTeknisi.
     * 6. Redirect ke index dengan pesan sukses.
     */
    public function store(Request $request)
    {
        $cabangId = $this->resolveCabangId();

        // Validasi layanan Lainnya
        $layananDipilih = LayananServis::find($request->layanan_id);
        $isLainnya = $layananDipilih &&
            strtolower(trim($layananDipilih->nama_layanan)) === 'lainnya';

        $request->validate([
            'nama_pelanggan'  => 'required|string|max:100',
            'no_hp'           => 'required|string|max:20',
            'alamat'          => 'nullable|string|max:255',
            'merk'            => 'required|string|max:50',
            'model'           => 'required|string|max:50',
            'tahun'           => 'required|integer|min:1980|max:' . (date('Y') + 1),
            'nopol'           => 'required|string|max:15',
            'layanan_id'      => 'required|integer|exists:layananservis,id_layanan',
            'tanggal_booking' => 'required|date',
            'waktu_booking'   => 'required',
            'catatan'         => ($isLainnya ? 'required' : 'nullable') . '|string|max:500',
            'id_teknisi'      => 'nullable|integer|exists:teknisi,id_teknisi',
        ], [
            'catatan.required' => 'Deskripsi keluhan wajib diisi jika memilih layanan "Lainnya".',
        ]);

        // Pastikan teknisi yang dipilih berasal dari cabang ini
        if ($request->filled('id_teknisi')) {
            $valid = DB::table('teknisi as t')
                ->join('user as u', 't.user_id', '=', 'u.id_user')
                ->where('t.id_teknisi', $request->id_teknisi)
                ->where('u.cabang_id', $cabangId)
                ->where('t.status', 'aktif')
                ->exists();

            abort_if(!$valid, 422, 'Teknisi tidak terdaftar aktif di cabang ini.');
        }

        $nopol = strtoupper(trim($request->nopol));

        DB::transaction(function () use ($request, $cabangId, $nopol) {
            // --- Pelanggan ---
            $pelanggan = Pelanggan::where('no_hp', $request->no_hp)->first();

            if (!$pelanggan) {
                $pelanggan = Pelanggan::create([
                    'nama'           => $request->nama_pelanggan,
                    'no_hp'          => $request->no_hp,
                    'alamat'         => $request->alamat,
                    'email'          => null,
                    'tanggal_daftar' => now()->toDateString(),
                    'user_id'        => null,
                ]);
            }

            // --- Kendaraan ---
            $kendaraan = Kendaraan::where('nopol', $nopol)->first();

            if (!$kendaraan) {
                $kendaraan = Kendaraan::create([
                    'id_pelanggan' => $pelanggan->id_pelanggan,
                    'merk'         => $request->merk,
                    'model'        => $request->model,
                    'tahun'        => $request->tahun,
                    'nopol'        => $nopol,
                ]);
            }

            // --- BookingServis ---
            // Status: In Progress jika ada teknisi, Pending jika belum ada
            $statusBooking = $request->filled('id_teknisi') ? 'In Progress' : 'Pending';

            $booking = BookingServis::create([
                'id_pelanggan'       => $pelanggan->id_pelanggan,
                'id_kendaraan'       => $kendaraan->id_kendaraan,
                'id_cabang'          => $cabangId,
                'layanan_id'         => $request->layanan_id,
                'tanggal_booking'    => $request->tanggal_booking,
                'waktu_booking'      => $request->waktu_booking,
                'status'             => $statusBooking,
                'catatan'            => $request->catatan,
                'sumber_pendaftaran' => 'offline',
                'didaftarkan_oleh'   => (int) session('user_id'),
            ]);

            // --- Penugasan Teknisi (opsional) ---
            if ($request->filled('id_teknisi')) {
                // Cegah duplikasi penugasan untuk booking yang sama
                $sudahAda = PenugasanTeknisi::where('id_booking', $booking->id_booking)->exists();

                if (!$sudahAda) {
                    PenugasanTeknisi::create([
                        'id_booking'       => $booking->id_booking,
                        'id_teknisi'       => (int) $request->id_teknisi,
                        'tanggal'          => $request->tanggal_booking,
                        'status'           => 'Assigned',
                        'metode_pemilihan' => 'pilihan_pelanggan',
                        'ditetapkan_oleh'  => (int) session('user_id'),
                    ]);
                }
            }
        });

        return redirect()
            ->route('booking-offline.index')
            ->with('success', 'Transaksi servis offline berhasil dibuat.');
    }
}
