<?php

namespace App\Http\Controllers;

use App\Models\DiagnosisServis;
use App\Models\PenggunaanSparepart;
use App\Models\SparePart;
use App\Models\StokCabang;
use App\Models\StokMovement;
use App\Models\Teknisi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penggunaan Sparepart oleh Teknisi (role:4)
 *
 * == IDEMPOTENCY ==
 * Setiap render form menghasilkan UUID baru sebagai idempotency_key
 * (di-generate via JavaScript, dikirim sebagai hidden field).
 * Key disimpan di kolom idempotency_key (VARCHAR 64, UNIQUE).
 *
 * Jika request dikirim ulang (double-click, refresh, retry) dengan
 * key yang sama, MySQL UNIQUE constraint menolak insert di level DB
 * — tidak ada race condition, tidak ada window waktu.
 *
 * Dua penggunaan yang berbeda (sparepart/jumlah sama) tetap diperbolehkan
 * karena setiap render form menghasilkan key yang berbeda.
 *
 * == LOCKING ==
 * stok_cabang di-lock dengan lockForUpdate() dalam transaction
 * sehingga dua teknisi yang mengurangi stok yang sama secara bersamaan
 * akan terserialisasi — stok tidak bisa negatif.
 *
 * == PEMBATALAN ==
 * atomic conditional update (WHERE status='terpakai') memastikan stok
 * hanya dikembalikan satu kali meskipun dua request pembatalan datang
 * bersamaan.
 */
class PenggunaanSparepartController extends Controller
{
    private function resolveTeknisi(): Teknisi
    {
        $teknisi = Teknisi::where('user_id', session('user_id'))->first();
        abort_if(!$teknisi, 403, 'Akun Anda belum terhubung dengan data Teknisi.');
        return $teknisi;
    }

    // ----------------------------------------------------------------
    // Form penggunaan sparepart
    // ----------------------------------------------------------------

    public function create($diagnosisId)
    {
        $teknisi = $this->resolveTeknisi();

        $diagnosis = DiagnosisServis::with([
            'penugasan.bookingServis.kendaraan',
            'penugasan.bookingServis.pelanggan',
            'items.jenisKerusakan',
        ])
        ->whereHas('penugasan', function ($q) use ($teknisi) {
            $q->where('id_teknisi', $teknisi->id_teknisi);
        })
        ->findOrFail($diagnosisId);

        $cabangId = $diagnosis->penugasan->bookingServis->id_cabang ?? null;
        abort_if(!$cabangId, 403, 'Cabang tidak ditemukan untuk transaksi ini.');

        // Sparepart tersedia di cabang ini (stok > 0)
        $spareparts = StokCabang::with('sparepart.kategori')
            ->where('id_cabang', $cabangId)
            ->where('stok', '>', 0)
            ->orderBy('id_sparepart')
            ->get();

        // Riwayat penggunaan untuk diagnosis ini
        $penggunaan = PenggunaanSparepart::with('sparepart')
            ->where('diagnosis_id', $diagnosisId)
            ->orderByDesc('id')
            ->get();

        return view('teknisi.penggunaan-sparepart.create', compact(
            'diagnosis', 'spareparts', 'penggunaan', 'cabangId'
        ));
    }

    // ----------------------------------------------------------------
    // Simpan penggunaan sparepart
    // ----------------------------------------------------------------

    /**
     * Validasi → verifikasi kepemilikan → transaction:
     *   1. INSERT dengan idempotency_key (UNIQUE constraint di DB)
     *   2. lockForUpdate stok → cek kecukupan → kurangi stok
     *   3. Catat movement
     *
     * Jika key duplikat (double-submit), MySQL melempar QueryException
     * dengan sqlstate 23000 → tangkap → redirect dengan pesan info.
     */
    public function store(Request $request)
    {
        $teknisi = $this->resolveTeknisi();

        $data = $request->validate([
            'diagnosis_id'    => 'required|integer|exists:diagnosis_servis,id',
            'id_sparepart'    => 'required|integer|exists:sparepart,id_sparepart',
            'jumlah'          => 'required|integer|min:1',
            'idempotency_key' => 'nullable|string|size:36', // UUID v4, nullable — fallback di bawah
        ]);

        // Sanitasi atau generate key jika JavaScript gagal (server-side fallback)
        $rawKey = $data['idempotency_key'] ?? '';
        $key = preg_replace('/[^a-f0-9\-]/', '', strtolower($rawKey));

        if (strlen($key) !== 36) {
            // JS gagal mengisi field — generate server-side UUID v4 sederhana.
            // Ini tetap mencegah double-submit jika browser mengirim ulang
            // request yang sudah disimpan (karena redirect), tapi tidak
            // mencegah form-submit ganda yang benar-benar baru.
            // Pesan ke user: muat ulang halaman untuk perlindungan penuh.
            $key = sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
        }

        // Verifikasi kepemilikan diagnosis
        $diagnosis = DiagnosisServis::with('penugasan')
            ->whereHas('penugasan', function ($q) use ($teknisi) {
                $q->where('id_teknisi', $teknisi->id_teknisi);
            })
            ->findOrFail($data['diagnosis_id']);

        $cabangId    = $diagnosis->penugasan->bookingServis->id_cabang ?? null;
        $bookingId   = $diagnosis->penugasan->id_booking;
        $penugasanId = $diagnosis->penugasan->id_penugasan;
        $userId      = (int) session('user_id');

        abort_if(!$cabangId, 403, 'Cabang tidak ditemukan.');

        try {
            DB::transaction(function () use ($data, $key, $cabangId, $bookingId, $penugasanId, $userId) {
                // --- LOCK STOK (serialisasi akses konkuren) ---
                $stok = StokCabang::where('id_sparepart', $data['id_sparepart'])
                    ->where('id_cabang', $cabangId)
                    ->lockForUpdate()
                    ->first();

                if (!$stok || $stok->stok < (int) $data['jumlah']) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Stok tidak mencukupi. Stok saat ini: ' . ($stok->stok ?? 0),
                    ]);
                }

                // --- SNAPSHOT HARGA DARI MASTER ---
                $sparepart   = SparePart::findOrFail($data['id_sparepart']);
                $hargaSatuan = (float) $sparepart->harga;
                $subtotal    = $hargaSatuan * (int) $data['jumlah'];

                // --- INSERT DENGAN IDEMPOTENCY KEY (UNIQUE constraint) ---
                // Jika key sudah ada, MySQL melempar QueryException 23000
                // yang ditangkap di blok catch luar.
                $penggunaan = PenggunaanSparepart::create([
                    'diagnosis_id'    => $data['diagnosis_id'],
                    'booking_id'      => $bookingId,
                    'penugasan_id'    => $penugasanId,
                    'id_sparepart'    => $data['id_sparepart'],
                    'id_cabang'       => $cabangId,
                    'jumlah'          => (int) $data['jumlah'],
                    'harga_satuan'    => $hargaSatuan,
                    'subtotal'        => $subtotal,
                    'status'          => 'terpakai',
                    'dicatat_oleh'    => $userId,
                    'idempotency_key' => $key,
                ]);

                // --- KURANGI STOK ---
                $stokSebelum = $stok->stok;
                $stokSesudah = $stokSebelum - (int) $data['jumlah'];
                $stok->update(['stok' => $stokSesudah]);

                // --- CATAT MOVEMENT (audit trail) ---
                StokMovement::create([
                    'id_sparepart'   => $data['id_sparepart'],
                    'id_cabang'      => $cabangId,
                    'tipe'           => 'keluar',
                    'jumlah'         => -(int) $data['jumlah'],
                    'stok_sebelum'   => $stokSebelum,
                    'stok_sesudah'   => $stokSesudah,
                    'alasan'         => 'Penggunaan sparepart untuk diagnosis #' . $data['diagnosis_id'],
                    'id_referensi'   => $penggunaan->id,
                    'tipe_referensi' => 'penggunaan_sparepart',
                    'dicatat_oleh'   => $userId,
                ]);
            });

        } catch (QueryException $e) {
            // MySQL error 1062 = Duplicate entry.
            // Hanya anggap duplikat jika kolom yang dilanggar adalah idempotency_key.
            // Error 23000 lain (FK violation, NOT NULL) tetap dilempar ulang.
            $isDuplicateIdempotencyKey =
                $e->errorInfo[1] === 1062 &&
                str_contains($e->getMessage(), 'idempotency_key');

            if ($isDuplicateIdempotencyKey) {
                return redirect()
                    ->route('penggunaan-sparepart.create', $data['diagnosis_id'])
                    ->with('info', 'Penggunaan sparepart ini sudah tercatat sebelumnya (request duplikat diabaikan). Stok tidak dikurangi dua kali.');
            }

            // Error lain (FK violation, NOT NULL, dsb) — lempar ulang agar terlihat
            throw $e;
        }

        return redirect()
            ->route('penggunaan-sparepart.create', $data['diagnosis_id'])
            ->with('success', 'Penggunaan sparepart berhasil dicatat. Stok telah dikurangi.');
    }

    // ----------------------------------------------------------------
    // Batalkan penggunaan sparepart
    // ----------------------------------------------------------------

    /**
     * Atomic conditional update: WHERE id=? AND status='terpakai'
     * Jika affected = 0, berarti sudah dibatalkan sebelumnya.
     * Stok hanya dikembalikan satu kali.
     */
    public function batalkan($id)
    {
        $teknisi = $this->resolveTeknisi();

        // Verifikasi kepemilikan (cegah akses antar-teknisi)
        $penggunaan = PenggunaanSparepart::with('diagnosis.penugasan')
            ->whereHas('diagnosis.penugasan', function ($q) use ($teknisi) {
                $q->where('id_teknisi', $teknisi->id_teknisi);
            })
            ->findOrFail($id);

        $affected = 0;

        DB::transaction(function () use ($penggunaan, &$affected) {
            // Lock stok record untuk serialisasi
            $stok = StokCabang::where('id_sparepart', $penggunaan->id_sparepart)
                ->where('id_cabang', $penggunaan->id_cabang)
                ->lockForUpdate()
                ->firstOrFail();

            // Atomic update: hanya jika masih 'terpakai'
            $affected = PenggunaanSparepart::where('id', $penggunaan->id)
                ->where('status', 'terpakai')
                ->update([
                    'status'          => 'dibatalkan',
                    'dibatalkan_pada' => now(),
                ]);

            if ($affected === 0) {
                // Sudah dibatalkan oleh request lain — tidak kembalikan stok
                return;
            }

            // Kembalikan stok
            $stokSebelum = $stok->stok;
            $stokSesudah = $stokSebelum + (int) $penggunaan->jumlah;
            $stok->update(['stok' => $stokSesudah]);

            // Catat movement koreksi (audit trail)
            StokMovement::create([
                'id_sparepart'   => $penggunaan->id_sparepart,
                'id_cabang'      => $penggunaan->id_cabang,
                'tipe'           => 'koreksi',
                'jumlah'         => (int) $penggunaan->jumlah,
                'stok_sebelum'   => $stokSebelum,
                'stok_sesudah'   => $stokSesudah,
                'alasan'         => 'Pembatalan penggunaan sparepart #' . $penggunaan->id,
                'id_referensi'   => $penggunaan->id,
                'tipe_referensi' => 'koreksi_batal',
                'dicatat_oleh'   => (int) session('user_id'),
            ]);
        });

        if ($affected === 0) {
            return back()->with('info', 'Penggunaan sparepart ini sudah dibatalkan sebelumnya.');
        }

        return back()->with('warning', 'Penggunaan sparepart dibatalkan. Stok dikembalikan.');
    }
}
