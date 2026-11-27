@extends('layouts.app')

@section('title', 'Buat Diagnosis Servis')

@section('breadcrumb')
    <a href="{{ route('dashboard.teknisi') }}">Dashboard</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Buat Diagnosis</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Buat Diagnosis Servis</h1>
        <p class="page-subtitle">Catat kerusakan yang ditemukan dan estimasi biaya perbaikan</p>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    </div>
@endif

@php
    $booking   = optional($penugasan->bookingServis);
    $pelanggan = optional($booking->pelanggan);
    $kendaraan = optional($booking->kendaraan);
    $layanan   = optional($booking->layananServis);
@endphp

{{-- Info Penugasan --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <strong><i class="fas fa-info-circle text-primary me-2"></i>Informasi Penugasan</strong>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Pelanggan</dt>
            <dd class="col-sm-9">{{ $pelanggan->nama ?? '-' }}</dd>
            <dt class="col-sm-3">Kendaraan</dt>
            <dd class="col-sm-9">
                {{ $kendaraan->merk ?? '' }} {{ $kendaraan->model ?? '' }}
                @if ($kendaraan->nopol ?? false)
                    &mdash; <strong>{{ $kendaraan->nopol }}</strong>
                @endif
            </dd>
            <dt class="col-sm-3">Layanan</dt>
            <dd class="col-sm-9">{{ $layanan->nama_layanan ?? '-' }}</dd>
            <dt class="col-sm-3">Tanggal</dt>
            <dd class="col-sm-9">{{ $penugasan->tanggal }}</dd>
            @if ($booking->catatan)
                <dt class="col-sm-3">Catatan Booking</dt>
                <dd class="col-sm-9">{{ $booking->catatan }}</dd>
            @endif
        </dl>
    </div>
</div>

{{-- Form Diagnosis --}}
<form action="{{ route('diagnosis.store') }}" method="POST" id="formDiagnosis">
    @csrf
    <input type="hidden" name="penugasan_id" value="{{ $penugasan->id_penugasan }}">

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <strong><i class="fas fa-stethoscope text-warning me-2"></i>Keluhan Pelanggan</strong>
        </div>
        <div class="card-body">
            <textarea name="keluhan_pelanggan" class="form-control" rows="3"
                      placeholder="Deskripsikan keluhan yang disampaikan pelanggan...">{{ old('keluhan_pelanggan', $booking->catatan) }}</textarea>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <strong><i class="fas fa-list-ul text-danger me-2"></i>Daftar Kerusakan</strong>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnTambahItem">
                <i class="fas fa-plus"></i> Tambah Item
            </button>
        </div>
        <div class="card-body">
            <div id="itemsContainer">
                {{-- Baris pertama selalu ada --}}
                <div class="item-baris border rounded p-3 mb-3" data-index="0">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong class="text-muted">Item #1</strong>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-item" style="display:none">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Jenis Kerusakan</label>
                            <select name="items[0][jenis_kerusakan_id]" class="form-select select-jenis" data-index="0">
                                <option value="">— Input Manual —</option>
                                @foreach ($jenisKerusakan as $jk)
                                    <option value="{{ $jk->id }}"
                                            data-nama="{{ $jk->nama_kerusakan }}"
                                            data-tarif="{{ $jk->tarif_jasa }}">
                                        {{ $jk->kategori ? '[' . $jk->kategori . '] ' : '' }}{{ $jk->nama_kerusakan }}
                                        — Rp {{ number_format($jk->tarif_jasa, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Kerusakan <span class="text-danger">*</span></label>
                            <input type="text" name="items[0][nama_kerusakan]"
                                   class="form-control input-nama" data-index="0"
                                   placeholder="Nama kerusakan yang ditemukan" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tindakan Perbaikan</label>
                            <input type="text" name="items[0][tindakan_perbaikan]"
                                   class="form-control"
                                   placeholder="Tindakan yang akan dilakukan">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tarif Jasa (Rp) <span class="text-danger">*</span></label>
                            <input type="number" name="items[0][tarif_jasa]"
                                   class="form-control input-tarif" data-index="0"
                                   value="0" min="0" step="1000" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Catatan</label>
                            <input type="text" name="items[0][catatan]"
                                   class="form-control"
                                   placeholder="Catatan opsional">
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-end mt-3 pt-3 border-top">
                <span class="fw-bold fs-5">
                    Total Estimasi:
                    <span class="text-primary" id="totalEstimasi">Rp 0</span>
                </span>
                <small class="d-block text-muted">*Total dihitung ulang oleh server saat disimpan</small>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <strong><i class="fas fa-sticky-note text-secondary me-2"></i>Catatan Tambahan</strong>
        </div>
        <div class="card-body">
            <textarea name="catatan_tambahan" class="form-control" rows="3"
                      placeholder="Catatan tambahan untuk petugas atau admin...">{{ old('catatan_tambahan') }}</textarea>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Simpan sebagai Draft
        </button>
        <a href="{{ route('dashboard.teknisi') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection

@section('scripts')
<script>
(function () {
    let itemCount = 1;

    function formatRupiah(val) {
        const n = parseFloat(val) || 0;
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    function hitungTotal() {
        let total = 0;
        document.querySelectorAll('.input-tarif').forEach(function (el) {
            total += parseFloat(el.value) || 0;
        });
        document.getElementById('totalEstimasi').textContent = formatRupiah(total);
    }

    function buatBaris(index) {
        const jenisOptions = document.querySelector('.select-jenis').innerHTML;
        const html = `
<div class="item-baris border rounded p-3 mb-3" data-index="${index}">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <strong class="text-muted">Item #${index + 1}</strong>
        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-item">
            <i class="fas fa-trash"></i>
        </button>
    </div>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Jenis Kerusakan</label>
            <select name="items[${index}][jenis_kerusakan_id]" class="form-select select-jenis" data-index="${index}">
                ${jenisOptions}
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Nama Kerusakan <span class="text-danger">*</span></label>
            <input type="text" name="items[${index}][nama_kerusakan]"
                   class="form-control input-nama" data-index="${index}"
                   placeholder="Nama kerusakan yang ditemukan" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Tindakan Perbaikan</label>
            <input type="text" name="items[${index}][tindakan_perbaikan]"
                   class="form-control"
                   placeholder="Tindakan yang akan dilakukan">
        </div>
        <div class="col-md-3">
            <label class="form-label">Tarif Jasa (Rp) <span class="text-danger">*</span></label>
            <input type="number" name="items[${index}][tarif_jasa]"
                   class="form-control input-tarif" data-index="${index}"
                   value="0" min="0" step="1000" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Catatan</label>
            <input type="text" name="items[${index}][catatan]"
                   class="form-control"
                   placeholder="Catatan opsional">
        </div>
    </div>
</div>`;
        return html;
    }

    // Tambah item
    document.getElementById('btnTambahItem').addEventListener('click', function () {
        const container = document.getElementById('itemsContainer');
        container.insertAdjacentHTML('beforeend', buatBaris(itemCount));
        itemCount++;

        // Tampilkan tombol hapus semua baris
        document.querySelectorAll('.btn-hapus-item').forEach(function (btn) {
            btn.style.display = '';
        });

        attachEvents();
        hitungTotal();
    });

    // Attach events ke semua select/input (dipanggil ulang tiap tambah baris)
    function attachEvents() {
        document.querySelectorAll('.select-jenis').forEach(function (sel) {
            sel.onchange = function () {
                const idx = this.dataset.index;
                const opt = this.options[this.selectedIndex];
                if (opt.dataset.nama) {
                    document.querySelector(`[name="items[${idx}][nama_kerusakan]"]`).value = opt.dataset.nama;
                    document.querySelector(`[name="items[${idx}][tarif_jasa]"]`).value = opt.dataset.tarif || 0;
                    hitungTotal();
                }
            };
        });

        document.querySelectorAll('.input-tarif').forEach(function (inp) {
            inp.oninput = hitungTotal;
        });

        document.querySelectorAll('.btn-hapus-item').forEach(function (btn) {
            btn.onclick = function () {
                const baris = this.closest('.item-baris');
                baris.remove();
                // Renumber labels
                document.querySelectorAll('.item-baris').forEach(function (b, i) {
                    b.querySelector('strong').textContent = 'Item #' + (i + 1);
                });
                // Sembunyikan hapus jika hanya sisa 1
                const semua = document.querySelectorAll('.btn-hapus-item');
                if (semua.length === 1) {
                    semua[0].style.display = 'none';
                }
                hitungTotal();
            };
        });
    }

    attachEvents();
    hitungTotal();
})();
</script>
@endsection
