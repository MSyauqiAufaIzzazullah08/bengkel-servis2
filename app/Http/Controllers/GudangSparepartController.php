<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\KategoriSparePart;
use App\Models\SparePart;
use App\Models\StokCabang;
use App\Models\StokMovement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gudang Sparepart Multicabang — Admin Cabang (role:2) & Super Admin (role:1)
 *
 * Admin Cabang hanya melihat/mengelola stok cabangnya sendiri.
 * Super Admin melihat seluruh cabang (read-only untuk stok, bisa lihat semua).
 */
class GudangSparepartController extends Controller
{
    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function resolveCabangId(): int
    {
        $roleId = (int) session('role_id');
        if ($roleId === 1) {
            // Super Admin — bisa pilih cabang via request, atau lihat semua
            return 0;
        }

        $user = User::findOrFail(session('user_id'));
        $cabangId = $user->cabang_id ?? $user->adminCabang?->cabang_id;

        abort_if(!$cabangId, 403, 'Akun Admin Cabang belum terhubung dengan cabang.');

        return (int) $cabangId;
    }

    // ----------------------------------------------------------------
    // Index — daftar stok sparepart per cabang
    // ----------------------------------------------------------------

    public function index(Request $request)
    {
        $roleId  = (int) session('role_id');
        $cabangId = $this->resolveCabangId();

        // Super Admin bisa filter per cabang
        $filterCabang = $cabangId > 0 ? $cabangId : (int) ($request->get('cabang_id') ?? 0);

        $query = StokCabang::with(['sparepart.kategori', 'cabang']);

        if ($filterCabang > 0) {
            $query->where('id_cabang', $filterCabang);
        }

        $stokList = $query->orderBy('id_sparepart')->paginate(30)->withQueryString();

        $cabangList = Cabang::orderBy('nama_cabang')->get();

        return view('gudang.index', compact('stokList', 'cabangList', 'filterCabang', 'roleId'));
    }

    // ----------------------------------------------------------------
    // Stok Masuk
    // ----------------------------------------------------------------

    public function formStokMasuk()
    {
        $cabangId = $this->resolveCabangId();
        if ($cabangId === 0) {
            return redirect()->route('gudang.index')->with('error', 'Super Admin tidak dapat mengubah stok. Pilih cabang melalui akun Admin Cabang.');
        }

        $spareparts = SparePart::orderBy('nama')->get();
        $stokCabang = StokCabang::where('id_cabang', $cabangId)
            ->with('sparepart')
            ->orderBy('id_sparepart')
            ->get();

        return view('gudang.stok-masuk', compact('spareparts', 'stokCabang', 'cabangId'));
    }

    public function storeStokMasuk(Request $request)
    {
        $cabangId = $this->resolveCabangId();
        if ($cabangId === 0) {
            abort(403, 'Super Admin tidak dapat mengubah stok.');
        }

        $data = $request->validate([
            'id_sparepart' => 'required|integer|exists:sparepart,id_sparepart',
            'jumlah'       => 'required|integer|min:1',
            'alasan'       => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($data, $cabangId) {
            $stok = StokCabang::where('id_sparepart', $data['id_sparepart'])
                ->where('id_cabang', $cabangId)
                ->lockForUpdate()
                ->first();

            if (!$stok) {
                // Buat record stok baru jika belum ada
                $stok = StokCabang::create([
                    'id_sparepart'  => $data['id_sparepart'],
                    'id_cabang'     => $cabangId,
                    'stok'          => 0,
                    'stok_minimum'  => 5,
                ]);
                // Re-lock after create
                $stok = StokCabang::where('id_sparepart', $data['id_sparepart'])
                    ->where('id_cabang', $cabangId)
                    ->lockForUpdate()
                    ->first();
            }

            $stokSebelum = $stok->stok;
            $stokSesudah = $stokSebelum + (int) $data['jumlah'];

            $stok->update(['stok' => $stokSesudah]);

            StokMovement::create([
                'id_sparepart'  => $data['id_sparepart'],
                'id_cabang'     => $cabangId,
                'tipe'          => 'masuk',
                'jumlah'        => (int) $data['jumlah'],
                'stok_sebelum'  => $stokSebelum,
                'stok_sesudah'  => $stokSesudah,
                'alasan'        => $data['alasan'] ?? 'Stok masuk manual',
                'tipe_referensi'=> 'manual',
                'dicatat_oleh'  => (int) session('user_id'),
            ]);
        });

        return redirect()->route('gudang.stok-masuk')->with('success', 'Stok masuk berhasil dicatat.');
    }

    // ----------------------------------------------------------------
    // Stok Keluar (non-servis, misal rusak/hilang)
    // ----------------------------------------------------------------

    public function formStokKeluar()
    {
        $cabangId = $this->resolveCabangId();
        if ($cabangId === 0) {
            return redirect()->route('gudang.index')->with('error', 'Super Admin tidak dapat mengubah stok.');
        }

        $stokCabang = StokCabang::with('sparepart')
            ->where('id_cabang', $cabangId)
            ->where('stok', '>', 0)
            ->orderBy('id_sparepart')
            ->get();

        return view('gudang.stok-keluar', compact('stokCabang', 'cabangId'));
    }

    public function storeStokKeluar(Request $request)
    {
        $cabangId = $this->resolveCabangId();
        if ($cabangId === 0) {
            abort(403, 'Super Admin tidak dapat mengubah stok.');
        }

        $data = $request->validate([
            'id_sparepart' => 'required|integer|exists:sparepart,id_sparepart',
            'jumlah'       => 'required|integer|min:1',
            'alasan'       => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($data, $cabangId) {
            $stok = StokCabang::where('id_sparepart', $data['id_sparepart'])
                ->where('id_cabang', $cabangId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($stok->stok < (int) $data['jumlah']) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok tidak mencukupi. Stok saat ini: ' . $stok->stok,
                ]);
            }

            $stokSebelum = $stok->stok;
            $stokSesudah = $stokSebelum - (int) $data['jumlah'];

            $stok->update(['stok' => $stokSesudah]);

            StokMovement::create([
                'id_sparepart'  => $data['id_sparepart'],
                'id_cabang'     => $cabangId,
                'tipe'          => 'keluar',
                'jumlah'        => -(int) $data['jumlah'],
                'stok_sebelum'  => $stokSebelum,
                'stok_sesudah'  => $stokSesudah,
                'alasan'        => $data['alasan'],
                'tipe_referensi'=> 'manual',
                'dicatat_oleh'  => (int) session('user_id'),
            ]);
        });

        return redirect()->route('gudang.stok-keluar')->with('success', 'Stok keluar berhasil dicatat.');
    }

    // ----------------------------------------------------------------
    // Penyesuaian Stok (stock opname)
    // ----------------------------------------------------------------

    public function formPenyesuaian()
    {
        $cabangId = $this->resolveCabangId();
        if ($cabangId === 0) {
            return redirect()->route('gudang.index')->with('error', 'Super Admin tidak dapat mengubah stok.');
        }

        $stokCabang = StokCabang::with('sparepart')
            ->where('id_cabang', $cabangId)
            ->orderBy('id_sparepart')
            ->get();

        return view('gudang.penyesuaian', compact('stokCabang', 'cabangId'));
    }

    public function storePenyesuaian(Request $request)
    {
        $cabangId = $this->resolveCabangId();
        if ($cabangId === 0) {
            abort(403, 'Super Admin tidak dapat mengubah stok.');
        }

        $data = $request->validate([
            'id_sparepart' => 'required|integer|exists:sparepart,id_sparepart',
            'stok_aktual'  => 'required|integer|min:0',
            'alasan'       => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($data, $cabangId) {
            $stok = StokCabang::where('id_sparepart', $data['id_sparepart'])
                ->where('id_cabang', $cabangId)
                ->lockForUpdate()
                ->first();

            if (!$stok) {
                $stok = StokCabang::create([
                    'id_sparepart'  => $data['id_sparepart'],
                    'id_cabang'     => $cabangId,
                    'stok'          => 0,
                    'stok_minimum'  => 5,
                ]);
                $stok = StokCabang::where('id_sparepart', $data['id_sparepart'])
                    ->where('id_cabang', $cabangId)
                    ->lockForUpdate()
                    ->first();
            }

            $stokSebelum = $stok->stok;
            $stokSesudah = (int) $data['stok_aktual'];
            $selisih = $stokSesudah - $stokSebelum;

            $stok->update(['stok' => $stokSesudah]);

            StokMovement::create([
                'id_sparepart'  => $data['id_sparepart'],
                'id_cabang'     => $cabangId,
                'tipe'          => 'penyesuaian',
                'jumlah'        => $selisih,
                'stok_sebelum'  => $stokSebelum,
                'stok_sesudah'  => $stokSesudah,
                'alasan'        => $data['alasan'],
                'tipe_referensi'=> 'manual',
                'dicatat_oleh'  => (int) session('user_id'),
            ]);
        });

        return redirect()->route('gudang.penyesuaian')->with('success', 'Penyesuaian stok berhasil dicatat.');
    }

    // ----------------------------------------------------------------
    // Riwayat Pergerakan Stok
    // ----------------------------------------------------------------

    public function riwayat(Request $request)
    {
        $cabangId = $this->resolveCabangId();

        $query = StokMovement::with(['sparepart.kategori', 'cabang', 'user']);

        if ($cabangId > 0) {
            $query->where('id_cabang', $cabangId);
        }

        if ($request->filled('id_sparepart')) {
            $query->where('id_sparepart', $request->id_sparepart);
        }

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->tipe);
        }

        $movements = $query->orderByDesc('created_at')->paginate(30)->withQueryString();

        $spareparts = SparePart::orderBy('nama')->get();
        $cabangList = Cabang::orderBy('nama_cabang')->get();

        return view('gudang.riwayat', compact('movements', 'spareparts', 'cabangList', 'cabangId'));
    }

    // ----------------------------------------------------------------
    // Atur Stok Minimum
    // ----------------------------------------------------------------

    public function setStokMinimum(Request $request)
    {
        $cabangId = $this->resolveCabangId();
        if ($cabangId === 0) {
            abort(403, 'Super Admin tidak dapat mengubah stok.');
        }

        $data = $request->validate([
            'id_sparepart' => 'required|integer|exists:sparepart,id_sparepart',
            'stok_minimum' => 'required|integer|min:0',
        ]);

        $stok = StokCabang::where('id_sparepart', $data['id_sparepart'])
            ->where('id_cabang', $cabangId)
            ->first();

        if (!$stok) {
            $stok = StokCabang::create([
                'id_sparepart'  => $data['id_sparepart'],
                'id_cabang'     => $cabangId,
                'stok'          => 0,
                'stok_minimum'  => $data['stok_minimum'],
            ]);
        } else {
            $stok->update(['stok_minimum' => $data['stok_minimum']]);
        }

        return back()->with('success', 'Stok minimum diperbarui.');
    }
}
