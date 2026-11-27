@extends('layouts.app')

@section('title', 'Penggunaan Sparepart')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Penggunaan Sparepart</h1>
        <p class="page-subtitle">
            Diagnosis #{{ $diagnosis->id }} —
            {{ $diagnosis->penugasan->bookingServis->kendaraan->merk ?? '' }}
            {{ $diagnosis->penugasan->bookingServis->kendaraan->model ?? '' }}
            ({{ $diagnosis->penugasan->bookingServis->kendaraan->nopol ?? '' }})
        </p>
    </div>
    <a href="{{ route('diagnosis.show', $diagnosis->id) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Kembali ke Diagnosis
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px">
        @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success" style="margin-bottom:20px">{{ session('success') }}</div>
@endif

@if (session('warning'))
    <div class="alert alert-warning" style="margin-bottom:20px">{{ session('warning') }}</div>
@endif

{{-- FORM TAMBAH SPAREPART --}}
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-tools" style="color:var(--color-accent);margin-right:6px"></i> Tambah Sparepart yang Digunakan</h3>
    </div>
    <div class="card-body">
        @if ($spareparts->isEmpty())
            <div style="padding:20px;text-align:center;color:var(--color-text-muted)">
                <i class="fas fa-boxes fa-2x" style="margin-bottom:10px"></i>
                <p>Stok sparepart di cabang ini masih kosong atau habis.</p>
                <p style="font-size:.82rem">Hubungi Admin Cabang untuk menambah stok gudang.</p>
            </div>
        @else
            <form action="{{ route('penggunaan-sparepart.store') }}" method="POST" id="formPenggunaan">
                @csrf
                <input type="hidden" name="diagnosis_id" value="{{ $diagnosis->id }}">
                {{--
                    Idempotency key: UUID v4 di-generate JavaScript saat halaman dimuat.
                    Key baru dibuat setiap render halaman (bukan setiap submit),
                    sehingga double-click / refresh setelah submit membawa key yang SAMA
                    → ditolak DB UNIQUE constraint (tidak simpan ganda).
                    Submit baru setelah halaman di-reload membawa key yang BEDA → diterima.
                --}}
                <input type="hidden" name="idempotency_key" id="idempotency_key">

                <div class="form-row" style="display:grid;grid-template-columns:2fr 1fr auto;gap:1rem;align-items:end">
                    <div>
                        <label class="form-label">Sparepart dari Stok Cabang <span style="color:red">*</span></label>
                        <select name="id_sparepart" class="form-control" required>
                            <option value="">— Pilih Sparepart —</option>
                            @foreach ($spareparts as $sc)
                                <option value="{{ $sc->id_sparepart }}"
                                        data-harga="{{ $sc->sparepart->harga }}"
                                        data-stok="{{ $sc->stok }}"
                                        data-satuan="{{ $sc->sparepart->satuan ?? 'pcs' }}">
                                    {{ $sc->sparepart->nama }}
                                    — Stok: {{ $sc->stok }} {{ $sc->sparepart->satuan ?? 'pcs' }}
                                    — Rp {{ number_format($sc->sparepart->harga, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Jumlah <span style="color:red">*</span></label>
                        <input type="number" name="jumlah" id="input_jumlah" class="form-control" required min="1" value="1">
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary" id="btnSubmit">
                            <i class="fas fa-plus"></i> Tambah
                        </button>
                    </div>
                </div>

                <div id="estimasi" style="margin-top:12px;padding:12px;background:#f8fafc;border-radius:8px;font-size:.85rem;display:none">
                    <strong>Estimasi subtotal:</strong>
                    <span id="estimasi_text" style="color:var(--color-accent)"></span>
                </div>
            </form>
        @endif
    </div>
</div>

{{-- DAFTAR SPAREPART SUDAH DIGUNAKAN --}}
<div class="card" style="margin-top:20px">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list" style="color:var(--color-accent);margin-right:6px"></i>
            Sparepart yang Digunakan
            <span class="badge badge-primary" style="margin-left:8px;font-size:.75rem">{{ $penggunaan->count() }} item</span>
        </h3>
    </div>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Sparepart</th>
                    <th>Jumlah</th>
                    <th>Harga Satuan</th>
                    <th>Subtotal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php $totalSparepart = 0; @endphp
                @forelse ($penggunaan as $p)
                    <tr>
                        <td>{{ $p->id }}</td>
                        <td style="font-size:.85rem">{{ $p->sparepart->nama ?? '-' }}</td>
                        <td>{{ $p->jumlah }} {{ $p->sparepart->satuan ?? 'pcs' }}</td>
                        <td>Rp {{ number_format($p->harga_satuan, 0, ',', '.') }}</td>
                        <td style="font-weight:600">Rp {{ number_format($p->subtotal, 0, ',', '.') }}</td>
                        <td>
                            @if ($p->status === 'terpakai')
                                <span class="badge badge-success">Terpakai</span>
                            @else
                                <span class="badge badge-secondary">Dibatalkan</span>
                            @endif
                        </td>
                        <td>
                            @if ($p->status === 'terpakai')
                                <form action="{{ route('penggunaan-sparepart.batalkan', $p->id) }}" method="POST"
                                      onsubmit="return confirm('Batalkan penggunaan sparepart ini? Stok akan dikembalikan.')">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fas fa-undo"></i> Batalkan
                                    </button>
                                </form>
                            @else
                                <span style="color:var(--color-text-muted);font-size:.78rem">—</span>
                            @endif
                        </td>
                    </tr>
                    @if ($p->status === 'terpakai') $totalSparepart += (float) $p->subtotal; @endphp
                @empty
                    <tr><td colspan="7"><div class="table-empty"><p>Belum ada sparepart yang digunakan untuk diagnosis ini.</p></div></td></tr>
                @endforelse
            </tbody>
            @if ($penggunaan->isNotEmpty() && $penggunaan->where('status','terpakai')->count() > 0)
            <tfoot>
                <tr style="border-top:2px solid var(--color-border,#e5e7eb)">
                    <td colspan="4" style="text-align:right;font-weight:600">Total Sparepart:</td>
                    <td style="font-weight:700;color:var(--color-accent)">Rp {{ number_format($totalSparepart, 0, ',', '.') }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- RINGKASAN BIAYA --}}
@if ($penggunaan->where('status','terpakai')->count() > 0)
<div class="card" style="margin-top:20px">
    <div class="card-header">
        <h3 class="card-title">Ringkasan Biaya Diagnosis</h3>
    </div>
    <div class="card-body" style="font-size:.9rem;line-height:1.8">
        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
            <span>Total Jasa (dari diagnosis items yang disetujui):</span>
            <strong>Rp {{ number_format($diagnosis->total_estimasi ?? 0, 0, ',', '.') }}</strong>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:6px">
            <span>Total Sparepart:</span>
            <strong>Rp {{ number_format($totalSparepart, 0, ',', '.') }}</strong>
        </div>
        <div style="display:flex;justify-content:space-between;padding-top:8px;border-top:2px solid #e5e7eb">
            <span style="font-weight:700">Total Keseluruhan:</span>
            <strong style="font-size:1.1rem;color:var(--color-accent)">
                Rp {{ number_format(($diagnosis->total_estimasi ?? 0) + $totalSparepart, 0, ',', '.') }}
            </strong>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
// --- Generate UUID v4 untuk idempotency key ---
// Key baru dibuat setiap render halaman (DOMContentLoaded),
// bukan setiap submit — ini sengaja.
// Alur:
//   - Load halaman → key baru dibuat
//   - Submit pertama → key dikirim, insert berhasil
//   - Double-click / klik lagi tanpa reload → key sama → DB tolak (duplikat)
//   - Reload halaman → key baru → submit berikutnya diterima
function generateUUID() {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    // Fallback untuk browser lama
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    // Set idempotency key satu kali saat halaman dimuat
    const keyField = document.getElementById('idempotency_key');
    if (keyField) {
        keyField.value = generateUUID();
    }

    const select = document.querySelector('select[name="id_sparepart"]');
    const inputJumlah = document.getElementById('input_jumlah');
    const estimasi = document.getElementById('estimasi');
    const estimasiText = document.getElementById('estimasi_text');
    const btn = document.getElementById('btnSubmit');
    const form = document.getElementById('formPenggunaan');

    function hitung() {
        if (!select || !select.value) { estimasi.style.display = 'none'; return; }
        const opt = select.options[select.selectedIndex];
        const harga = parseFloat(opt.dataset.harga || 0);
        const stok = parseInt(opt.dataset.stok || 0);
        const satuan = opt.dataset.satuan || 'pcs';
        const jumlah = parseInt(inputJumlah.value || 0);

        if (jumlah > stok) {
            estimasi.style.display = 'block';
            estimasiText.textContent = 'Stok tidak mencukupi (tersedia: ' + stok + ' ' + satuan + ')';
            estimasiText.style.color = '#dc2626';
            btn.disabled = true;
            return;
        }

        const sub = harga * jumlah;
        estimasi.style.display = 'block';
        estimasiText.textContent = 'Rp ' + Math.round(sub).toLocaleString('id-ID') +
            ' (' + jumlah + ' × Rp ' + Math.round(harga).toLocaleString('id-ID') + ')';
        estimasiText.style.color = 'var(--color-accent)';
        btn.disabled = false;
    }

    if (select) {
        select.addEventListener('change', hitung);
        inputJumlah.addEventListener('input', hitung);
    }

    // Cegah submit ganda (layer kedua setelah UNIQUE key)
    if (form) {
        form.addEventListener('submit', function () {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        });
    }
});
</script>
@endsection
