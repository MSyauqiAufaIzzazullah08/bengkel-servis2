@extends('layouts.app')

@section('title', 'Pelayanan Offline')

@section('styles')
<style>
    .page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
        gap: .75rem;
    }
    .page-header h1 {
        font-size: 1.35rem;
        font-weight: 700;
        color: var(--color-text, #111827);
        margin: 0;
    }
    .table-card {
        background: #fff;
        border-radius: 12px;
        padding: 1.25rem 1.5rem;
        box-shadow: 0 1px 4px rgba(0,0,0,.08);
        overflow-x: auto;
    }
    .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .75rem; font-weight: 600; }
    .badge-pending    { background: #fef9c3; color: #92400e; }
    .badge-progress   { background: #dbeafe; color: #1e40af; }
    .badge-complete   { background: #dcfce7; color: #166534; }
    .badge-paid       { background: #d1fae5; color: #065f46; }
    .badge-other      { background: #f3f4f6; color: #374151; }
    .badge-assigned   { background: #e0f2fe; color: #0369a1; }
    .badge-inprog     { background: #fce7f3; color: #9d174d; }
    .badge-done       { background: #dcfce7; color: #166534; }
</style>
@endsection

@section('content')
<div class="main-content">
    <div class="page-header">
        <h1><i class="fas fa-wrench me-2"></i> Pelayanan Servis Offline</h1>
        <a href="{{ route('booking-offline.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Layani Pelanggan Baru
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    <div class="table-card">
        <h2 style="font-size:1rem;font-weight:700;margin-bottom:1rem;">
            Riwayat Servis Offline Cabang
            <span style="font-weight:400;color:#6b7280;font-size:.85rem">({{ $bookings->total() }} transaksi)</span>
        </h2>

        @if ($bookings->isEmpty())
            <p style="color:#6b7280;">Belum ada transaksi servis offline yang terdaftar.</p>
        @else
        <table class="table table-hover" style="font-size:.875rem;">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Pelanggan</th>
                    <th>Kendaraan</th>
                    <th>Layanan</th>
                    <th>Teknisi</th>
                    <th>Tanggal & Waktu</th>
                    <th>Status Booking</th>
                    <th>Status Pengerjaan</th>
                    <th>Didaftarkan Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bookings as $b)
                <tr>
                    <td style="color:#6b7280;">{{ $b->id_booking }}</td>
                    <td>
                        {{ $b->nama_pelanggan }}
                        <div style="font-size:.75rem;color:#6b7280">{{ $b->no_hp }}</div>
                    </td>
                    <td>
                        {{ $b->merk }} {{ $b->model }}
                        <div style="font-size:.75rem;color:#6b7280">{{ $b->nopol }}</div>
                    </td>
                    <td>{{ $b->nama_layanan ?? '—' }}</td>
                    <td>{{ $b->nama_teknisi ?? '<span style="color:#9ca3af">Belum ditugaskan</span>' }}</td>
                    <td style="white-space:nowrap">
                        {{ \Carbon\Carbon::parse($b->tanggal_booking)->format('d M Y') }}
                        <div style="font-size:.75rem;color:#6b7280">{{ substr($b->waktu_booking ?? '', 0, 5) }}</div>
                    </td>
                    <td>
                        @php $st = strtolower($b->status ?? ''); @endphp
                        @if ($st === 'pending')
                            <span class="badge badge-pending">Pending</span>
                        @elseif ($st === 'in progress')
                            <span class="badge badge-progress">In Progress</span>
                        @elseif ($st === 'completed')
                            <span class="badge badge-complete">Completed</span>
                        @elseif ($st === 'paid')
                            <span class="badge badge-paid">Paid</span>
                        @else
                            <span class="badge badge-other">{{ $b->status }}</span>
                        @endif
                    </td>
                    <td>
                        @if ($b->status_penugasan)
                            @php $sp = strtolower($b->status_penugasan); @endphp
                            @if ($sp === 'assigned')
                                <span class="badge badge-assigned">Assigned</span>
                            @elseif ($sp === 'in progress')
                                <span class="badge badge-inprog">In Progress</span>
                            @elseif ($sp === 'completed')
                                <span class="badge badge-done">Completed</span>
                            @else
                                <span class="badge badge-other">{{ $b->status_penugasan }}</span>
                            @endif
                        @else
                            <span style="color:#9ca3af;font-size:.78rem">—</span>
                        @endif
                    </td>
                    <td style="font-size:.78rem;color:#6b7280">{{ $b->didaftarkan_oleh ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="mt-3">
            {{ $bookings->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
