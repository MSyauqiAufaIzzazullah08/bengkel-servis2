@extends('layouts.app')

@section('title', 'Persetujuan Diagnosis')

@section('breadcrumb')
    <span class="breadcrumb-current">Persetujuan Diagnosis</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Persetujuan Diagnosis</h1>
        <p class="page-subtitle">Daftar diagnosis yang menunggu persetujuan di cabang Anda</p>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Booking</th>
                        <th>Pelanggan</th>
                        <th>Kendaraan</th>
                        <th>Teknisi</th>
                        <th class="text-end">Total Estimasi</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($diagnosa as $d)
                        @php
                            $penugasan = $d->penugasan;
                            $booking   = optional($penugasan?->bookingServis);
                            $pelanggan = optional($booking->pelanggan);
                            $kendaraan = optional($booking->kendaraan);
                            $teknisi   = optional($penugasan?->teknisi);
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>#{{ $booking->id_booking ?? '-' }}</td>
                            <td>{{ $pelanggan->nama ?? '-' }}</td>
                            <td>
                                {{ $kendaraan->merk ?? '' }} {{ $kendaraan->model ?? '' }}
                                <br><small class="text-muted">{{ $kendaraan->nopol ?? '' }}</small>
                            </td>
                            <td>{{ $teknisi->nama ?? '-' }}</td>
                            <td class="text-end fw-semibold">Rp {{ number_format($d->total_estimasi, 0, ',', '.') }}</td>
                            <td>{{ $d->created_at?->format('d/m/Y') }}</td>
                            <td>
                                <a href="{{ route('persetujuan-diagnosis.show', $d->id) }}"
                                   class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Lihat Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                Tidak ada diagnosis yang menunggu persetujuan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
