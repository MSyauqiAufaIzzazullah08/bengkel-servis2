@extends('layouts.app')

@section('title', 'Detail Persetujuan Diagnosis')

@section('breadcrumb')
    <a href="{{ route('persetujuan-diagnosis.index') }}">Persetujuan Diagnosis</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Detail</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Detail Persetujuan Diagnosis</h1>
        <p class="page-subtitle">Tinjau item kerusakan dan setujui/tolak sebelum penagihan</p>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@php
    $penugasan = $diagnosis->penugasan;
    $booking   = optional($penugasan?->bookingServis);
    $pelanggan = optional($booking->pelanggan);
    $kendaraan = optional($booking->kendaraan);
    $layanan   = optional($booking->layananServis);
    $teknisi   = optional($penugasan?->teknisi);

    $warnaStatus = match($diagnosis->status) {
        'draft'                 => 'secondary',
        'menunggu_persetujuan'  => 'warning',
        'disetujui'             => 'success',
        'ditolak'               => 'danger',
        default                 => 'secondary',
    };
    $labelStatus = match($diagnosis->status) {
        'draft'                 => 'Draft',
        'menunggu_persetujuan'  => 'Menunggu Persetujuan',
        'disetujui'             => 'Disetujui',
        'ditolak'               => 'Ditolak',
        default                 => $diagnosis->status,
    };
@endphp

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-info-circle text-primary me-2"></i>Informasi Transaksi</strong>
        <span class="badge bg-{{ $warnaStatus }} fs-6">{{ $labelStatus }}</span>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Booking</dt>
            <dd class="col-sm-9">#{{ $booking->id_booking ?? '-' }}</dd>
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
            <dt class="col-sm-3">Teknisi</dt>
            <dd class="col-sm-9">{{ $teknisi->nama ?? '-' }}</dd>
        </dl>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <strong><i class="fas fa-stethoscope text-warning me-2"></i>Keluhan &amp; Catatan</strong>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Keluhan Pelanggan</dt>
            <dd class="col-sm-9">{{ $diagnosis->keluhan_pelanggan ?: '-' }}</dd>
            <dt class="col-sm-3">Catatan Tambahan</dt>
            <dd class="col-sm-9">{{ $diagnosis->catatan_tambahan ?: '-' }}</dd>
        </dl>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-list-ul text-danger me-2"></i>Daftar Kerusakan &amp; Estimasi</strong>
        @if (in_array($diagnosis->status, ['menunggu_persetujuan', 'disetujui'], true))
            <small class="text-muted">Centang item yang disetujui pelanggan</small>
        @endif
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kerusakan</th>
                        <th>Tindakan Perbaikan</th>
                        <th class="text-end">Tarif Jasa</th>
                        <th>Catatan</th>
                        <th class="text-center">Disetujui</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($diagnosis->items as $item)
                        <tr data-item-id="{{ $item->id }}">
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->nama_kerusakan }}</td>
                            <td>{{ $item->tindakan_perbaikan ?: '-' }}</td>
                            <td class="text-end tarif-jasa">Rp {{ number_format($item->tarif_jasa, 0, ',', '.') }}</td>
                            <td>{{ $item->catatan ?: '-' }}</td>
                            <td class="text-center">
                                @if (in_array($diagnosis->status, ['menunggu_persetujuan', 'disetujui'], true))
                                    <div class="form-check d-inline-block">
                                        <input type="checkbox"
                                               class="form-check-input checkbox-item"
                                               data-item-id="{{ $item->id }}"
                                               data-tarif="{{ $item->tarif_jasa }}"
                                               {{ $item->disetujui ? 'checked' : '' }}>
                                    </div>
                                @else
                                    @if ($item->disetujui)
                                        <span class="badge bg-success">Disetujui</span>
                                    @else
                                        <span class="badge bg-secondary">Ditolak</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold border-top">
                        <td colspan="3" class="text-end">Total Estimasi</td>
                        <td class="text-end text-primary" id="totalEstimasi">Rp {{ number_format($diagnosis->total_estimasi, 0, ',', '.') }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

@if (in_array($diagnosis->status, ['menunggu_persetujuan', 'disetujui'], true))
    <div class="d-flex gap-2">
        <form action="{{ route('persetujuan-diagnosis.setujui', $diagnosis->id) }}" method="POST"
              onsubmit="return confirm('Setujui diagnosis ini? Estimasi akan dihitung dari item yang dicentang.')">
            @csrf
            @method('PUT')
            <button type="submit" class="btn btn-success">
                <i class="fas fa-check-double"></i> Setujui Semua
            </button>
        </form>
        <form action="{{ route('persetujuan-diagnosis.tolak', $diagnosis->id) }}" method="POST"
              onsubmit="return confirm('Tolak diagnosis ini?')">
            @csrf
            @method('PUT')
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-times"></i> Tolak Semua
            </button>
        </form>
    </div>
@endif

<a href="{{ route('persetujuan-diagnosis.index') }}" class="btn btn-outline-secondary mt-2">Kembali</a>
@endsection

@section('scripts')
<script>
(function () {
    const checkboxes = document.querySelectorAll('.checkbox-item');
    const totalEl = document.getElementById('totalEstimasi');

    function formatRupiah(val) {
        return 'Rp ' + (parseFloat(val) || 0).toLocaleString('id-ID');
    }

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', function () {
            const itemId = this.dataset.itemId;
            const disetujui = this.checked ? 1 : 0;

            fetch('{{ route('persetujuan-diagnosis.toggle-item', '__ITEM__') }}'.replace('__ITEM__', itemId), {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ disetujui: disetujui })
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) {
                    totalEl.textContent = formatRupiah(data.total_estimasi);
                } else {
                    alert(data.message || 'Gagal memperbarui item.');
                    cb.checked = !cb.checked;
                }
            })
            .catch(function () {
                alert('Terjadi kesalahan koneksi.');
                cb.checked = !cb.checked;
            });
        });
    });
})();
</script>
@endsection
