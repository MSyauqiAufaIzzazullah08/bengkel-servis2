@extends('layouts.app')

@section('title', 'Detail Diagnosis Servis')

@section('breadcrumb')
    <a href="{{ route('dashboard.teknisi') }}">Dashboard</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Detail Diagnosis</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Detail Diagnosis Servis</h1>
        <p class="page-subtitle">Hasil pemeriksaan dan estimasi biaya perbaikan</p>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if (session('info'))
    <div class="alert alert-info">{{ session('info') }}</div>
@endif

@php
    $penugasan = $diagnosis->penugasan;
    $booking   = optional($penugasan->bookingServis);
    $pelanggan = optional($booking->pelanggan);
    $kendaraan = optional($booking->kendaraan);
    $layanan   = optional($booking->layananServis);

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
            <dt class="col-sm-3">Tanggal Penugasan</dt>
            <dd class="col-sm-9">{{ $penugasan->tanggal }}</dd>
            <dt class="col-sm-3">Dicatat oleh</dt>
            <dd class="col-sm-9">{{ $diagnosis->dicatatOleh?->nama ?? '-' }}</dd>
        </dl>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <strong><i class="fas fa-stethoscope text-warning me-2"></i>Diagnosis</strong>
        <span class="badge bg-{{ $warnaStatus }} fs-6">{{ $labelStatus }}</span>
    </div>
    <div class="card-body">
        <dl class="row mb-3">
            <dt class="col-sm-3">Keluhan Pelanggan</dt>
            <dd class="col-sm-9">{{ $diagnosis->keluhan_pelanggan ?: '-' }}</dd>
            <dt class="col-sm-3">Catatan Tambahan</dt>
            <dd class="col-sm-9">{{ $diagnosis->catatan_tambahan ?: '-' }}</dd>
        </dl>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <strong><i class="fas fa-list-ul text-danger me-2"></i>Daftar Kerusakan &amp; Estimasi</strong>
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
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($diagnosis->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $item->nama_kerusakan }}</td>
                            <td>{{ $item->tindakan_perbaikan ?: '-' }}</td>
                            <td class="text-end">Rp {{ number_format($item->tarif_jasa, 0, ',', '.') }}</td>
                            <td>{{ $item->catatan ?: '-' }}</td>
                            <td>
                                @if ($item->disetujui)
                                    <span class="badge bg-success">Disetujui</span>
                                @else
                                    <span class="badge bg-secondary">Ditolak</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold border-top">
                        <td colspan="3" class="text-end">Total Estimasi</td>
                        <td class="text-end text-primary">Rp {{ number_format($diagnosis->total_estimasi, 0, ',', '.') }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

@if ($diagnosis->status === 'disetujui' && $diagnosis->disetujuiOleh)
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Disetujui oleh</dt>
                <dd class="col-sm-9">{{ $diagnosis->disetujuiOleh->nama ?? '-' }}</dd>
                <dt class="col-sm-3">Waktu Persetujuan</dt>
                <dd class="col-sm-9">{{ $diagnosis->waktu_persetujuan ? $diagnosis->waktu_persetujuan->format('d/m/Y H:i') : '-' }}</dd>
            </dl>
        </div>
    </div>
@endif

<div class="d-flex gap-2">
    @if ($diagnosis->status === 'draft')
        <a href="{{ route('diagnosis.edit', $diagnosis->id) }}" class="btn btn-outline-primary">
            <i class="fas fa-edit"></i> Edit Diagnosis
        </a>
        <form action="{{ route('diagnosis.ajukan', $diagnosis->id) }}" method="POST"
              onsubmit="return confirm('Ajukan diagnosis ini untuk persetujuan? Setelah diajukan tidak bisa diedit.')">
            @csrf
            @method('PUT')
            <button type="submit" class="btn btn-success">
                <i class="fas fa-paper-plane"></i> Ajukan Persetujuan
            </button>
        </form>
    @endif
    @if (in_array($diagnosis->status, ['draft', 'menunggu_persetujuan', 'disetujui']))
        <a href="{{ route('penggunaan-sparepart.create', $diagnosis->id) }}" class="btn btn-primary">
            <i class="fas fa-tools"></i> Sparepart Digunakan
        </a>
    @endif
    <a href="{{ route('dashboard.teknisi') }}" class="btn btn-outline-secondary">Kembali</a>
</div>
@endsection
