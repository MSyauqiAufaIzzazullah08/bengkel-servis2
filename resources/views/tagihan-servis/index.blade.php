@extends('layouts.app')

@section('title', 'Daftar Tagihan Servis')

@section('breadcrumb')
    <span>Tagihan Servis</span>
@endsection

@section('content')
<div class="page-header">
    <h1 class="page-title">Tagihan Servis</h1>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No. Booking</th>
                        <th>Pelanggan</th>
                        <th>Cabang</th>
                        <th>Total Tagihan</th>
                        <th>Status</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tagihan as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ optional($item->bookingServis)->id_booking ?? '-' }}</td>
                            <td>{{ optional(optional($item->bookingServis)->pelanggan)->nama ?? '-' }}</td>
                            <td>{{ optional(optional($item->bookingServis)->cabang)->nama_cabang ?? '-' }}</td>
                            <td>Rp {{ number_format($item->total_tagihan, 0, ',', '.') }}</td>
                            <td>
                                @php
                                    $badgeClass = match($item->status) {
                                        'draft'               => 'badge-secondary',
                                        'siap_bayar'          => 'badge-primary',
                                        'menunggu_verifikasi' => 'badge-warning',
                                        'lunas'               => 'badge-success',
                                        'dibatalkan'          => 'badge-danger',
                                        default               => 'badge-secondary',
                                    };
                                    $statusLabel = match($item->status) {
                                        'draft'               => 'Draft',
                                        'siap_bayar'          => 'Siap Bayar',
                                        'menunggu_verifikasi' => 'Menunggu Verifikasi',
                                        'lunas'               => 'Lunas',
                                        'dibatalkan'          => 'Dibatalkan',
                                        default               => $item->status,
                                    };
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span>
                            </td>
                            <td>{{ $item->created_at ? $item->created_at->format('d/m/Y') : '-' }}</td>
                            <td>
                                <a href="{{ route('tagihan-servis.show', $item->id) }}"
                                   class="btn btn-sm btn-outline-primary">Detail</a>
                                @if ($item->status === 'siap_bayar')
                                    <a href="{{ route('pembayaran-servis.form', $item->id) }}"
                                       class="btn btn-sm btn-success">Bayar</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted">Belum ada tagihan servis.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
