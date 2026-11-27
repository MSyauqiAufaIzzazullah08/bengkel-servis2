<?php

namespace App\Http\Controllers;

use App\Models\MetodePembayaran;
use App\Models\PembayaranServis;
use App\Models\TagihanServis;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembayaranServisController extends Controller
{
    public function formBayar($tagihan_id)
    {
        $roleId = (int) session('role_id');

        $tagihan = TagihanServis::with([
            'bookingServis.pelanggan',
            'bookingServis.kendaraan',
            'bookingServis.cabang',
            'bookingServis.layananServis',
        ])->findOrFail($tagihan_id);

        if ($tagihan->status !== 'siap_bayar') {
            return redirect()->route('tagihan-servis.show', $tagihan->id)
                ->with('error', 'Tagihan tidak dalam status siap bayar.');
        }

        // Role 6 (pelanggan): hanya bisa bayar tagihan miliknya
        if ($roleId === 6) {
            $pelanggan = DB::table('pelanggan')
                ->where('user_id', session('user_id'))
                ->first();
            abort_if(!$pelanggan, 403, 'Data pelanggan tidak ditemukan.');
            abort_if(
                (int) optional($tagihan->bookingServis)->id_pelanggan !== (int) $pelanggan->id_pelanggan,
                403,
                'Tagihan ini bukan milik Anda.'
            );
        }

        // Role 2 (Admin Cabang): hanya bisa bayar tagihan cabangnya
        if ($roleId === 2) {
            $user = User::findOrFail(session('user_id'));
            abort_if(
                (int) optional($tagihan->bookingServis)->id_cabang !== (int) $user->cabang_id,
                403,
                'Tagihan ini bukan milik cabang Anda.'
            );
        }

        $metodePembayaran = MetodePembayaran::all();
        $idempotencyKey   = (string) Str::uuid();

        return view('pembayaran-servis.form', compact('tagihan', 'metodePembayaran', 'idempotencyKey'));
    }

    public function store(Request $request)
    {
        // Validate base fields first (before we know the metode).
        $request->validate([
            'tagihan_id'       => 'required|integer|exists:tagihan_servis,id',
            'id_metode'        => 'required|integer|exists:MetodePembayaran,id_metode',
            'idempotency_key'  => 'required|string|max:64',
            'catatan'          => 'nullable|string|max:1000',
        ]);

        // Determine tunai status before bukti validation.
        $metode  = MetodePembayaran::findOrFail($request->input('id_metode'));
        $isTunai = str_contains(strtolower($metode->nama_metode ?? ''), 'tunai');

        // Server-side: bukti required for non-tunai methods.
        $validated = $request->validate([
            'tagihan_id'       => 'required|integer|exists:tagihan_servis,id',
            'id_metode'        => 'required|integer|exists:MetodePembayaran,id_metode',
            'idempotency_key'  => 'required|string|max:64',
            'bukti'            => $isTunai ? 'nullable|string|max:255' : 'required|string|max:255',
            'catatan'          => 'nullable|string|max:1000',
        ]);

        $roleId        = (int) session('role_id');
        $idempotencyKey = $validated['idempotency_key'];

        $tagihan = TagihanServis::with(['bookingServis'])->findOrFail($validated['tagihan_id']);

        // Role 6: pastikan tagihan milik pelanggan login
        if ($roleId === 6) {
            $pelanggan = DB::table('pelanggan')
                ->where('user_id', session('user_id'))
                ->first();
            abort_if(!$pelanggan, 403, 'Data pelanggan tidak ditemukan.');
            abort_if(
                (int) optional($tagihan->bookingServis)->id_pelanggan !== (int) $pelanggan->id_pelanggan,
                403,
                'Tagihan ini bukan milik Anda.'
            );
        }

        // Nominal diambil dari tagihan, bukan dari input form
        $jumlahDibayar = (float) $tagihan->total_tagihan;

        $pembayaran = null;

        try {
            DB::transaction(function () use (
                $tagihan, $validated, $idempotencyKey,
                $isTunai, $jumlahDibayar, $roleId, &$pembayaran
            ) {
                // Lock tagihan untuk mencegah race condition
                $tagihan = TagihanServis::where('id', $tagihan->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($tagihan->status !== 'siap_bayar') {
                    abort(422, 'Tagihan tidak dalam status siap bayar.');
                }

                // Cek duplikasi (pembayaran aktif sudah ada)
                $sudahAda = PembayaranServis::where('tagihan_id', $tagihan->id)
                    ->whereIn('status', ['menunggu', 'lunas'])
                    ->exists();

                if ($sudahAda) {
                    abort(422, 'Pembayaran untuk tagihan ini sudah diproses.');
                }

                $statusPembayaran = ($isTunai && in_array($roleId, [2, 3], true)) ? 'lunas' : 'menunggu';
                // Tunai hanya langsung lunas jika yang mencatat adalah petugas/Admin Cabang (role 2 atau 3).
                // Pelanggan (role 6) yang memilih tunai tetap menunggu konfirmasi penerimaan uang oleh petugas.
                $verifiedBy       = ($statusPembayaran === 'lunas') ? session('user_id') : null;
                $verifiedAt       = ($statusPembayaran === 'lunas') ? now() : null;

                $pembayaran = PembayaranServis::create([
                    'tagihan_id'       => $tagihan->id,
                    'id_metode'        => $validated['id_metode'],
                    'jumlah_dibayar'   => $jumlahDibayar,
                    'kembalian'        => 0,
                    'bukti'            => $validated['bukti'] ?? null,
                    'catatan'          => $validated['catatan'] ?? null,
                    'status'           => $statusPembayaran,
                    'dibayar_oleh_user' => session('user_id'),
                    'dicatat_oleh'     => session('user_id'),
                    'verified_by'      => $verifiedBy,
                    'verified_at'      => $verifiedAt,
                    'idempotency_key'  => $idempotencyKey,
                ]);

                // Update status tagihan
                if ($statusPembayaran === 'lunas') {
                    $tagihan->update(['status' => 'lunas']);
                    $tagihan->bookingServis()->update(['status' => 'Paid']);
                } else {
                    $tagihan->update(['status' => 'menunggu_verifikasi']);
                }
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] === 1062 && str_contains($e->getMessage(), 'idempotency_key')) {
                $existing = PembayaranServis::where('idempotency_key', $idempotencyKey)->first();
                return redirect()->route('kuitansi.show', $existing?->id)
                    ->with('info', 'Pembayaran sudah diproses.');
            }
            throw $e;
        }

        if ($pembayaran && $pembayaran->status === 'lunas') {
            return redirect()->route('kuitansi.show', $pembayaran->id)
                ->with('success', 'Pembayaran berhasil dicatat.');
        }

        return redirect()->route('tagihan-servis.show', $tagihan->id)
            ->with('success', 'Pembayaran menunggu verifikasi.');
    }

    public function verifikasi($id)
    {
        $roleId = (int) session('role_id');

        try {
            DB::transaction(function () use ($id, $roleId) {
                $pembayaran = PembayaranServis::with(['tagihan.bookingServis'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($roleId === 2) {
                    $user = User::findOrFail(session('user_id'));
                    abort_if(
                        (int) optional(optional($pembayaran->tagihan)->bookingServis)->id_cabang !== (int) $user->cabang_id,
                        403,
                        'Pembayaran ini bukan milik cabang Anda.'
                    );
                }

                abort_if($pembayaran->status === 'lunas', 422, 'Pembayaran sudah lunas.');
                abort_if($pembayaran->status !== 'menunggu', 422, 'Hanya pembayaran berstatus menunggu yang dapat diverifikasi.');

                $pembayaran->update([
                    'status'      => 'lunas',
                    'verified_by' => session('user_id'),
                    'verified_at' => now(),
                ]);

                if ($pembayaran->tagihan) {
                    $pembayaran->tagihan->update(['status' => 'lunas']);
                    if ($pembayaran->tagihan->bookingServis) {
                        $pembayaran->tagihan->bookingServis->update(['status' => 'Paid']);
                    }
                }
            });
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal verifikasi: ' . $e->getMessage());
        }

        return redirect()->route('kuitansi.show', $id)
            ->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    public function batalkan($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $pembayaran = PembayaranServis::with(['tagihan'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                abort_if($pembayaran->status !== 'menunggu', 422, 'Hanya pembayaran berstatus menunggu yang dapat dibatalkan.');

                $pembayaran->update(['status' => 'gagal']);

                if ($pembayaran->tagihan) {
                    $pembayaran->tagihan->update(['status' => 'siap_bayar']);
                }
            });
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }

        return redirect()->back()->with('success', 'Pembayaran berhasil dibatalkan.');
    }

    public function kuitansi($id)
    {
        $roleId = (int) session('role_id');

        $pembayaran = PembayaranServis::with([
            'tagihan.bookingServis.pelanggan',
            'tagihan.bookingServis.kendaraan',
            'tagihan.bookingServis.layananServis',
            'tagihan.bookingServis.cabang',
            'metodePembayaran',
            'dicatatOleh',
            'verifiedBy',
        ])->findOrFail($id);

        if ($roleId === 6) {
            $pelanggan = DB::table('pelanggan')
                ->where('user_id', session('user_id'))
                ->first();
            abort_if(!$pelanggan, 403, 'Data pelanggan tidak ditemukan.');
            abort_if(
                (int) optional(optional($pembayaran->tagihan)->bookingServis)->id_pelanggan !== (int) $pelanggan->id_pelanggan,
                403,
                'Kuitansi ini bukan milik Anda.'
            );
        }

        return view('pembayaran-servis.kuitansi', compact('pembayaran'));
    }

    public function kuitansiPdf($id)
    {
        $roleId = (int) session('role_id');

        $pembayaran = PembayaranServis::with([
            'tagihan.bookingServis.pelanggan',
            'tagihan.bookingServis.kendaraan',
            'tagihan.bookingServis.layananServis',
            'tagihan.bookingServis.cabang',
            'metodePembayaran',
            'dicatatOleh',
            'verifiedBy',
        ])->findOrFail($id);

        if ($roleId === 6) {
            $pelanggan = DB::table('pelanggan')
                ->where('user_id', session('user_id'))
                ->first();
            abort_if(!$pelanggan, 403, 'Data pelanggan tidak ditemukan.');
            abort_if(
                (int) optional(optional($pembayaran->tagihan)->bookingServis)->id_pelanggan !== (int) $pelanggan->id_pelanggan,
                403,
                'Kuitansi ini bukan milik Anda.'
            );
        }

        $pdf = Pdf::loadView('pembayaran-servis.kuitansi-pdf', compact('pembayaran'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('kuitansi-PS-' . $id . '.pdf');
    }
}
