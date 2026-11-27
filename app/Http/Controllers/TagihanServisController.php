<?php

namespace App\Http\Controllers;

use App\Models\BookingServis;
use App\Models\TagihanServis;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TagihanServisController extends Controller
{
    public function index()
    {
        $roleId = (int) session('role_id');

        $query = TagihanServis::with([
            'bookingServis.pelanggan',
            'bookingServis.cabang',
        ]);

        if ($roleId === 2) {
            $user   = User::findOrFail(session('user_id'));
            $cabangId = $user->cabang_id;
            if ($cabangId) {
                $query->whereHas('bookingServis', function ($q) use ($cabangId) {
                    $q->where('id_cabang', $cabangId);
                });
            }
        }

        $tagihan = $query->orderByDesc('created_at')->get();

        return view('tagihan-servis.index', compact('tagihan'));
    }

    public function show($id)
    {
        $roleId = (int) session('role_id');
        $tagihan = TagihanServis::with([
            'bookingServis.pelanggan',
            'bookingServis.kendaraan',
            'bookingServis.cabang',
            'bookingServis.layananServis',
            'penugasanTeknisi.teknisi',
            'pembayaranServis.metodePembayaran',
            'pembayaranServis.dicatatOleh',
            'pembayaranServis.verifiedBy',
        ])->findOrFail($id);

        if ($roleId === 2) {
            $user     = User::findOrFail(session('user_id'));
            $cabangId = $user->cabang_id;
            abort_if(
                (int) optional($tagihan->bookingServis)->id_cabang !== (int) $cabangId,
                403,
                'Tagihan ini bukan milik cabang Anda.'
            );
        }

        $diagnosisItems    = collect();
        $penggunaanSparepart = collect();

        if (Schema::hasTable('diagnosis_servis') && Schema::hasTable('diagnosis_item')) {
            $bookingId = $tagihan->booking_id;
            $diagnosis = DB::table('diagnosis_servis')
                ->where('booking_id', $bookingId)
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
                ->where('booking_id', $tagihan->booking_id)
                ->where('status', 'terpakai')
                ->get();
        }

        return view('tagihan-servis.show', compact('tagihan', 'diagnosisItems', 'penggunaanSparepart'));
    }

    public function hitung($booking_id)
    {
        $roleId = (int) session('role_id');

        $booking = BookingServis::findOrFail($booking_id);

        if ($roleId === 2) {
            $user = User::findOrFail(session('user_id'));
            abort_if(
                (int) $booking->id_cabang !== (int) $user->cabang_id,
                403,
                'Booking ini bukan milik cabang Anda.'
            );
        }

        [$totalJasa, $totalSparepart, $pesanGrace] = $this->hitungTotals($booking_id);

        $totalTagihan = $totalJasa + $totalSparepart;

        return response()->json([
            'total_jasa'       => $totalJasa,
            'total_sparepart'  => $totalSparepart,
            'total_tagihan'    => $totalTagihan,
            'pesan_grace'      => $pesanGrace,
        ]);
    }

    public function indexPelanggan()
    {
        $pelanggan = DB::table('pelanggan')
            ->where('user_id', session('user_id'))
            ->first();

        abort_if(!$pelanggan, 403, 'Data pelanggan tidak ditemukan.');

        $tagihan = TagihanServis::with([
            'bookingServis.cabang',
            'bookingServis.layananServis',
        ])
            ->whereHas('bookingServis', function ($q) use ($pelanggan) {
                $q->where('id_pelanggan', $pelanggan->id_pelanggan);
            })
            ->orderByDesc('created_at')
            ->get();

        return view('tagihan-servis.index-pelanggan', compact('tagihan'));
    }

    public function finalisasi($booking_id)
    {
        $roleId = (int) session('role_id');

        if ($roleId === 2) {
            $user    = User::findOrFail(session('user_id'));
            $booking = BookingServis::findOrFail($booking_id);
            abort_if(
                (int) $booking->id_cabang !== (int) $user->cabang_id,
                403,
                'Bukan booking cabang Anda.'
            );
        }

        try {
            DB::transaction(function () use ($booking_id) {
                // Lock booking row first to serialize concurrent finalisasi requests.
                $booking = BookingServis::where('id_booking', $booking_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Check for existing tagihan inside the transaction after the lock.
                if (TagihanServis::where('booking_id', $booking_id)->lockForUpdate()->exists()) {
                    abort(422, 'Tagihan untuk booking ini sudah ada.');
                }

                [$totalJasa, $totalSparepart, $pesanGrace] = $this->hitungTotals($booking_id);

                $totalTagihan = $totalJasa + $totalSparepart;

                $penugasanId = DB::table('penugasanteknisi')
                    ->where('id_booking', $booking_id)
                    ->value('id_penugasan');

                TagihanServis::create([
                    'booking_id'      => $booking_id,
                    'penugasan_id'    => $penugasanId,
                    'total_jasa'      => $totalJasa,
                    'total_sparepart' => $totalSparepart,
                    'total_diskon'    => 0,
                    'total_tagihan'   => $totalTagihan,
                    'status'          => 'siap_bayar',
                    'dibuat_oleh'     => session('user_id'),
                    'finalisasi_oleh' => session('user_id'),
                    'finalisasi_pada' => now(),
                ]);
            });
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Illuminate\Database\QueryException $e) {
            // booking_id UNIQUE violation — concurrent request already created the tagihan.
            if ($e->errorInfo[1] === 1062 && str_contains($e->getMessage(), 'booking_id')) {
                return redirect()->back()->with('error', 'Tagihan untuk booking ini sudah ada.');
            }
            return redirect()->back()->with('error', 'Gagal membuat tagihan: ' . $e->getMessage());
        } catch (\Exception $e) {
            if ($e->getCode() === 422) {
                return redirect()->back()->with('error', $e->getMessage());
            }
            return redirect()->back()->with('error', 'Gagal membuat tagihan: ' . $e->getMessage());
        }

        $tagihan = TagihanServis::where('booking_id', $booking_id)->first();

        return redirect()->route('tagihan-servis.show', $tagihan->id)
            ->with('success', 'Tagihan berhasil dibuat dan siap dibayar.');
    }

    /**
     * Hitung total jasa dan sparepart dari tabel Tahap 3-4.
     * Semua query dibungkus Schema::hasTable() agar graceful jika tabel belum ada.
     *
     * @return array [totalJasa, totalSparepart, pesanGrace]
     */
    private function hitungTotals($booking_id): array
    {
        $totalJasa       = 0;
        $totalSparepart  = 0;
        $pesanGrace      = '';

        $tablesReady = Schema::hasTable('diagnosis_servis')
            && Schema::hasTable('diagnosis_item')
            && Schema::hasTable('penggunaan_sparepart');

        if (!$tablesReady) {
            $pesanGrace = 'Data diagnosis/sparepart belum tersedia — jalankan migration Tahap 3–4 terlebih dahulu.';
        }

        if (Schema::hasTable('diagnosis_servis') && Schema::hasTable('diagnosis_item')) {
            $diagnosis = DB::table('diagnosis_servis')
                ->where('booking_id', $booking_id)
                ->where('status', 'disetujui')
                ->first();

            if ($diagnosis) {
                $totalJasa = (float) DB::table('diagnosis_item')
                    ->where('diagnosis_id', $diagnosis->id)
                    ->where('disetujui', 1)
                    ->sum('tarif_jasa');
            }
        }

        if (Schema::hasTable('penggunaan_sparepart')) {
            $totalSparepart = (float) DB::table('penggunaan_sparepart')
                ->where('booking_id', $booking_id)
                ->where('status', 'terpakai')
                ->sum('subtotal');
        }

        return [$totalJasa, $totalSparepart, $pesanGrace];
    }
}
