@extends('layouts.app')

@section('title', 'Pelayanan Servis Offline')

@section('styles')
<style>
    .form-card {
        background: #fff;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 1px 4px rgba(0,0,0,.08);
        margin-bottom: 1.5rem;
    }
    .form-card h2 {
        font-size: 1rem;
        font-weight: 700;
        margin-bottom: 1rem;
        padding-bottom: .5rem;
        border-bottom: 2px solid #e5e7eb;
    }
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }
    @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }

    .kendaraan-found {
        display: none;
        background: #dcfce7;
        border: 1px solid #86efac;
        border-radius: 8px;
        padding: .75rem 1rem;
        margin-top: .75rem;
        font-size: .875rem;
        color: #166534;
    }
    .kendaraan-not-found {
        display: none;
        background: #fef2f2;
        border: 1px solid #fca5a5;
        border-radius: 8px;
        padding: .75rem 1rem;
        margin-top: .75rem;
        font-size: .875rem;
        color: #991b1b;
    }
    .found-badge {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        background: #dcfce7;
        color: #166534;
        border-radius: 6px;
        padding: 3px 10px;
        font-size: .78rem;
        font-weight: 600;
        margin-top: .25rem;
    }
    .info-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        padding: .75rem 1rem;
        font-size: .85rem;
        color: #1e40af;
        margin-bottom: 1rem;
    }
    #section-data-kendaraan { display: none; }
</style>
@endsection

@section('content')
<div class="main-content">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:.75rem;">
        <h1 style="font-size:1.35rem;font-weight:700;margin:0;">
            <i class="fas fa-wrench me-2"></i> Pelayanan Servis Offline
        </h1>
        <a href="{{ route('booking-offline.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="info-box">
        <i class="fas fa-info-circle"></i>
        Pelayanan walk-in langsung. Transaksi dibuat seketika — tidak perlu konfirmasi booking online.
        Petugas dapat memilihkan teknisi dari cabang ini untuk langsung memulai servis.
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0" style="padding-left:1.2rem;">
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ================================================================
         LANGKAH 1: Pencarian Kendaraan berdasarkan Nopol
         ================================================================ --}}
    <div class="form-card">
        <h2><i class="fas fa-search me-2 text-primary"></i> Langkah 1 — Cari Kendaraan</h2>

        <div style="display:flex;gap:.5rem;align-items:flex-start;">
            <div style="flex:1;max-width:260px;">
                <label class="form-label">Nomor Polisi <span class="text-danger">*</span></label>
                <input type="text" id="input_nopol_cari"
                       class="form-control"
                       placeholder="Contoh: B 1234 ABC"
                       style="text-transform:uppercase;"
                       value="{{ old('nopol') }}" />
            </div>
            <div style="padding-top:1.9rem;">
                <button type="button" class="btn btn-primary" onclick="cariKendaraan()">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
        </div>

        {{-- Hasil: ditemukan --}}
        <div id="box-ditemukan" class="kendaraan-found">
            <i class="fas fa-check-circle me-1"></i>
            <strong>Kendaraan ditemukan.</strong>
            <span id="label-kendaraan-ditemukan"></span>
        </div>

        {{-- Hasil: tidak ditemukan --}}
        <div id="box-tidak-ditemukan" class="kendaraan-not-found">
            <i class="fas fa-times-circle me-1"></i>
            <strong>Motor tidak terdaftar.</strong>
            Nomor polisi <strong id="label-nopol-baru"></strong> belum ada di sistem.
            Isi data di bawah untuk mendaftarkan motor baru.
            <div style="margin-top:.5rem;">
                <button type="button" class="btn btn-sm btn-warning"
                        onclick="tampilkanFormBaru()">
                    <i class="fas fa-plus"></i> Daftarkan Motor Baru
                </button>
            </div>
        </div>
    </div>

    {{-- ================================================================
         LANGKAH 2+: Form lengkap — muncul setelah pencarian
         ================================================================ --}}
    <form method="POST" action="{{ route('booking-offline.store') }}" id="formBookingOffline">
        @csrf

        <div id="section-data-kendaraan">

            {{-- DATA PELANGGAN --}}
            <div class="form-card">
                <h2><i class="fas fa-user me-2 text-primary"></i> Data Pelanggan</h2>

                <div class="mb-3">
                    <label class="form-label">No. HP Pelanggan <span class="text-danger">*</span></label>
                    <div style="display:flex;gap:.5rem;">
                        <input type="text" id="input_no_hp" name="no_hp"
                               class="form-control @error('no_hp') is-invalid @enderror"
                               value="{{ old('no_hp') }}"
                               placeholder="08xxxxxxxxxx"
                               style="max-width:260px;" required />
                        <button type="button" class="btn btn-secondary" onclick="cariPelanggan()">
                            <i class="fas fa-search"></i> Cari
                        </button>
                    </div>
                    @error('no_hp')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <div id="pelanggan_found" style="display:none;" class="found-badge mt-1">
                        <i class="fas fa-check-circle"></i>
                        <span id="pelanggan_found_label"></span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">Nama Pelanggan <span class="text-danger">*</span></label>
                        <input type="text" id="input_nama_pelanggan" name="nama_pelanggan"
                               class="form-control @error('nama_pelanggan') is-invalid @enderror"
                               value="{{ old('nama_pelanggan') }}"
                               placeholder="Nama lengkap" required />
                        @error('nama_pelanggan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <input type="text" id="input_alamat" name="alamat"
                               class="form-control @error('alamat') is-invalid @enderror"
                               value="{{ old('alamat') }}"
                               placeholder="Opsional" />
                        @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- DATA KENDARAAN --}}
            <div class="form-card">
                <h2><i class="fas fa-motorcycle me-2 text-primary"></i> Data Kendaraan</h2>

                {{-- Nopol hidden — dikirim ke backend --}}
                <input type="hidden" id="input_nopol" name="nopol" value="{{ old('nopol') }}" />

                <div class="mb-2" id="nopol-display"
                     style="font-size:.9rem;padding:.4rem .75rem;background:#f1f5f9;border-radius:6px;display:inline-block;">
                    Nopol: <strong id="nopol-display-text">—</strong>
                </div>

                <div class="form-row mt-2">
                    <div class="mb-3">
                        <label class="form-label">Merk <span class="text-danger">*</span></label>
                        <input type="text" id="input_merk" name="merk"
                               class="form-control @error('merk') is-invalid @enderror"
                               value="{{ old('merk') }}"
                               placeholder="Contoh: Honda" required />
                        @error('merk')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Model <span class="text-danger">*</span></label>
                        <input type="text" id="input_model" name="model"
                               class="form-control @error('model') is-invalid @enderror"
                               value="{{ old('model') }}"
                               placeholder="Contoh: Vario 125" required />
                        @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tahun <span class="text-danger">*</span></label>
                        <input type="number" id="input_tahun" name="tahun"
                               class="form-control @error('tahun') is-invalid @enderror"
                               value="{{ old('tahun') }}"
                               min="1980" max="{{ date('Y') + 1 }}"
                               placeholder="{{ date('Y') }}" required />
                        @error('tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- DATA SERVIS --}}
            <div class="form-card">
                <h2><i class="fas fa-clipboard-list me-2 text-primary"></i> Data Servis</h2>

                <div class="form-row">
                    <div class="mb-3">
                        <label class="form-label">Layanan <span class="text-danger">*</span></label>
                        <select name="layanan_id" class="form-control @error('layanan_id') is-invalid @enderror"
                                id="select_layanan_offline" required
                                onchange="toggleCatatanRequired(this)">
                            <option value="">— Pilih Layanan —</option>
                            @foreach ($layanans as $l)
                                <option value="{{ $l->id_layanan }}"
                                    data-nama="{{ strtolower($l->nama_layanan) }}"
                                    {{ old('layanan_id') == $l->id_layanan ? 'selected' : '' }}>
                                    {{ $l->nama_layanan }}
                                    @if ($l->harga > 0)
                                        (Rp {{ number_format($l->harga, 0, ',', '.') }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @error('layanan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Teknisi <small style="color:#6b7280">(opsional)</small></label>
                        <select name="id_teknisi" id="select_teknisi"
                                class="form-control @error('id_teknisi') is-invalid @enderror">
                            <option value="">— Pilih Teknisi (opsional) —</option>
                            @foreach ($teknisiList as $t)
                                <option value="{{ $t->id_teknisi }}"
                                    {{ old('id_teknisi') == $t->id_teknisi ? 'selected' : '' }}>
                                    {{ $t->nama }}
                                    @if ($t->keahlian) — {{ $t->keahlian }} @endif
                                </option>
                            @endforeach
                        </select>
                        @error('id_teknisi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small style="color:#6b7280;font-size:.78rem">
                            @if ($teknisiList->isEmpty())
                                Belum ada teknisi aktif di cabang ini.
                            @else
                                Jika dipilih, transaksi langsung berstatus <em>In Progress</em>.
                            @endif
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_booking"
                               class="form-control @error('tanggal_booking') is-invalid @enderror"
                               value="{{ old('tanggal_booking', date('Y-m-d')) }}" required />
                        @error('tanggal_booking')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Waktu <span class="text-danger">*</span></label>
                        <input type="time" name="waktu_booking"
                               class="form-control @error('waktu_booking') is-invalid @enderror"
                               value="{{ old('waktu_booking', date('H:i')) }}" required />
                        @error('waktu_booking')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" id="label_catatan">
                        Keluhan / Catatan
                        <span id="catatan_required_mark" style="display:none;color:#dc3545"> *</span>
                    </label>
                    <textarea name="catatan" id="catatan_offline" rows="3"
                              class="form-control @error('catatan') is-invalid @enderror"
                              placeholder="Deskripsikan keluhan atau kebutuhan servis pelanggan">{{ old('catatan') }}</textarea>
                    @error('catatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div id="catatan_hint" style="display:none;font-size:.78rem;color:#6c757d;margin-top:.25rem">
                        <i class="fas fa-info-circle"></i>
                        Layanan "Lainnya" dipilih — wajib jelaskan keluhan secara spesifik.
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:.75rem;justify-content:flex-end;">
                <a href="{{ route('booking-offline.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check"></i> Buat Transaksi Servis
                </button>
            </div>

        </div>{{-- /section-data-kendaraan --}}
    </form>
</div>
@endsection

@section('scripts')
<script>
// ----------------------------------------------------------------
// Pencarian kendaraan berdasarkan nopol
// ----------------------------------------------------------------
function cariKendaraan() {
    const nopol = document.getElementById('input_nopol_cari').value.trim().toUpperCase();
    if (!nopol) { alert('Masukkan nomor polisi terlebih dahulu.'); return; }

    fetch('/booking-offline/cari-kendaraan?nopol=' + encodeURIComponent(nopol), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        const boxFound    = document.getElementById('box-ditemukan');
        const boxNotFound = document.getElementById('box-tidak-ditemukan');
        const section     = document.getElementById('section-data-kendaraan');
        const nopolHidden = document.getElementById('input_nopol');
        const nopolDisplay = document.getElementById('nopol-display-text');

        // Set nopol ke hidden field dan display
        nopolHidden.value  = nopol;
        nopolDisplay.textContent = nopol;

        if (data.ditemukan) {
            const k = data.kendaraan;
            boxFound.style.display    = 'block';
            boxNotFound.style.display = 'none';
            document.getElementById('label-kendaraan-ditemukan').textContent =
                ' ' + k.merk + ' ' + k.model + ' (' + k.nopol + ') — Pemilik: ' + k.nama_pemilik;

            // Isi data kendaraan
            document.getElementById('input_merk').value  = k.merk  || '';
            document.getElementById('input_model').value = k.model || '';
            document.getElementById('input_tahun').value = k.tahun || '';
            // Kunci field kendaraan karena sudah terdaftar
            setKendaraanReadonly(true);

            // Isi data pelanggan dari pemilik kendaraan
            document.getElementById('input_no_hp').value           = k.no_hp    || '';
            document.getElementById('input_nama_pelanggan').value  = k.nama_pemilik || '';
            document.getElementById('input_alamat').value          = k.alamat   || '';
            document.getElementById('pelanggan_found_label').textContent =
                'Pelanggan ditemukan: ' + k.nama_pemilik;
            document.getElementById('pelanggan_found').style.display = 'inline-flex';

            section.style.display = 'block';

        } else {
            boxFound.style.display    = 'none';
            boxNotFound.style.display = 'block';
            document.getElementById('label-nopol-baru').textContent = nopol;
            // Reset form kendaraan
            setKendaraanReadonly(false);
            section.style.display = 'none';
        }
    })
    .catch(() => alert('Gagal melakukan pencarian. Silakan coba lagi.'));
}

function tampilkanFormBaru() {
    // Tampilkan form untuk mendaftarkan motor baru
    const nopol = document.getElementById('input_nopol_cari').value.trim().toUpperCase();
    document.getElementById('input_nopol').value = nopol;
    document.getElementById('nopol-display-text').textContent = nopol;
    document.getElementById('input_merk').value  = '';
    document.getElementById('input_model').value = '';
    document.getElementById('input_tahun').value = '';
    document.getElementById('input_no_hp').value = '';
    document.getElementById('input_nama_pelanggan').value = '';
    document.getElementById('input_alamat').value = '';
    document.getElementById('pelanggan_found').style.display = 'none';
    setKendaraanReadonly(false);
    document.getElementById('section-data-kendaraan').style.display = 'block';
    document.getElementById('input_no_hp').focus();
}

function setKendaraanReadonly(readonly) {
    ['input_merk','input_model','input_tahun'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.readOnly = readonly;
    });
}

// ----------------------------------------------------------------
// Pencarian pelanggan berdasarkan no_hp
// ----------------------------------------------------------------
function cariPelanggan() {
    const noHp = document.getElementById('input_no_hp').value.trim();
    if (!noHp) { alert('Masukkan nomor HP terlebih dahulu.'); return; }

    fetch('/booking-offline/cari-pelanggan?no_hp=' + encodeURIComponent(noHp), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (data) {
            document.getElementById('input_nama_pelanggan').value = data.nama  || '';
            document.getElementById('input_alamat').value         = data.alamat || '';
            document.getElementById('pelanggan_found_label').textContent = 'Pelanggan ditemukan: ' + data.nama;
            document.getElementById('pelanggan_found').style.display = 'inline-flex';
        } else {
            document.getElementById('pelanggan_found').style.display = 'none';
            document.getElementById('input_nama_pelanggan').value = '';
            document.getElementById('input_alamat').value = '';
            alert('Pelanggan tidak ditemukan. Data baru akan dibuat saat transaksi disimpan.');
        }
    })
    .catch(() => alert('Gagal mencari pelanggan.'));
}

// ----------------------------------------------------------------
// Toggle wajib catatan untuk layanan Lainnya
// ----------------------------------------------------------------
function toggleCatatanRequired(selectEl) {
    const isLainnya = selectEl.options[selectEl.selectedIndex]
        ?.getAttribute('data-nama') === 'lainnya';
    const textarea = document.getElementById('catatan_offline');
    const hint     = document.getElementById('catatan_hint');
    const mark     = document.getElementById('catatan_required_mark');
    if (isLainnya) {
        textarea.required = true;
        hint.style.display = 'block';
        mark.style.display = 'inline';
    } else {
        textarea.required = false;
        hint.style.display = 'none';
        mark.style.display = 'none';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Init toggle Lainnya
    const sel = document.getElementById('select_layanan_offline');
    if (sel) toggleCatatanRequired(sel);

    // Jika ada old input (validation error), tampilkan form sekalian
    @if (old('nopol'))
        document.getElementById('input_nopol_cari').value = "{{ old('nopol') }}";
        document.getElementById('input_nopol').value      = "{{ old('nopol') }}";
        document.getElementById('nopol-display-text').textContent = "{{ old('nopol') }}";
        document.getElementById('section-data-kendaraan').style.display = 'block';
    @endif
});
</script>
@endsection
