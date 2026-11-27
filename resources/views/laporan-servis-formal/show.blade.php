@extends('layouts.app')

@section('title', 'Laporan Servis — #{{ $booking->id_booking }}')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Servis Formal</h1>
        <p class="page-subtitle">
            Booking #{{ $booking->id_booking }} —
            {{ $booking->kendaraan->nopol ?? '-' }}
        </p>
    </div>
    <div style="display:flex;gap:.5rem">
        <a href="{{ route('laporan-servis-formal.pdf', $booking->id_booking) }}"
           class="btn btn-primary" target="_blank">
            <i class="fas fa-file-pdf"></i> Unduh PDF
        </a>
        <a href="javascript:history.back()" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

{{-- INFORMASI CABANG & TRANSAKSI --}}
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-store" style="color:var(--color-accent);margin-right:6px"></i> Informasi Cabang</h3>
    </div>
    <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;font-size:.9rem">
        <div>
            <strong>Cabang:</strong> {{ $booking->cabang->nama_cabang ?? '-' }}<br>
            <strong>No. Transaksi:</strong> #{{ $booking->id_booking }}<br>
            <strong>Tanggal Servis:</strong> {{ \Carbon\Carbon::parse($booking->tanggal_booking)->format('d M Y') }}<br>
            <strong>Layanan:</strong> {{ $booking->layananServis->nama_layanan ?? '-' }}<br>
        </div>
        <div>
            <strong>Status Booking:</strong>
            <span class="badge badge-{{ strtolower($booking->status) === 'paid' ? 'success' : 'warning' }}">
                {{ $booking->status }}
            </span><br>
            <strong>Sumber:</strong> {{ ucfirst($booking->sumber_pendaftaran ?? 'online') }}<br>
            @if ($booking->penugasanTeknisi->first())
                <strong>Teknisi:</strong> {{ $booking->penugasanTeknisi->first()->teknisi->nama ?? '-' }}<br>
            @endif
        </div>
    </div>
</div>

{{-- PELANGGAN & KENDARAAN --}}
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-user" style="color:var(--color-accent);margin-right:6px"></i> Pelanggan & Kendaraan</h3>
    </div>
    <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;font-size:.9rem">
        <div>
            <strong>Nama:</strong> {{ $booking->pelanggan->nama ?? '-' }}<br>
            <strong>No. HP:</strong> {{ $booking->pelanggan->no_hp ?? '-' }}<br>
            @if($booking->pelanggan->alamat)
                <strong>Alamat:</strong> {{ $booking->pelanggan->alamat }}<br>
            @endif
        </div>
        <div>
            <strong>Kendaraan:</strong> {{ $booking->kendaraan->merk ?? '-' }} {{ $booking->kendaraan->model ?? '' }}<br>
            <strong>Nomor Polisi:</strong> <strong>{{ $booking->kendaraan->nopol ?? '-' }}</strong><br>
            <strong>Tahun:</strong> {{ $booking->kendaraan->tahun ?? '-' }}<br>
        </div>
    </div>
    @if ($booking->catatan)
        <div class="card-body" style="border-top:1px solid var(--color-border,#e5e7eb);font-size:.875rem">
            <strong>Keluhan Pelanggan:</strong> {{ $booking->catatan }}
        </div>
    @endif
</div>

{{-- DIAGNOSIS --}}
@if ($diagnosis)
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-stethoscope" style="color:var(--color-accent);margin-right:6px"></i> Diagnosis & Tindakan</h3>
    </div>
    <div class="card-body">
        @if ($diagnosis->keluhan_pelanggan)
            <p style="margin-bottom:12px;font-size:.875rem"><strong>Keluhan:</strong> {{ $diagnosis->keluhan_pelanggan }}</p>
        @endif

        @if ($diagnosisItems->isNotEmpty())
            <div class="table-container">
                <table class="table" style="font-size:.875rem">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kerusakan</th>
                            <th>Tindakan Perbaikan</th>
                            <th>Tarif Jasa</th>
                            <th>Disetujui</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($diagnosisItems as $i => $item)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $item->nama_kerusakan }}</td>
                                <td>{{ $item->tindakan_perbaikan ?? '-' }}</td>
                                <td>Rp {{ number_format($item->tarif_jasa, 0, ',', '.') }}</td>
                                <td>
                                    @if ($item->disetujui)
                                        <span class="badge badge-success">Ya</span>
                                    @else
                                        <span class="badge badge-secondary">Tidak</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($diagnosis->catatan_tambahan)
            <p style="margin-top:12px;font-size:.875rem"><strong>Catatan Teknisi:</strong> {{ $diagnosis->catatan_tambahan }}</p>
        @endif
    </div>
</div>
@else
<div class="card" style="margin-bottom:16px">
    <div class="card-body">
        <p style="color:var(--color-text-muted);font-size:.875rem">
            <i class="fas fa-info-circle"></i>
            Data diagnosis belum tersedia untuk transaksi ini.
            @if ($diagnosisItems->isEmpty())
                (Mungkin migration Tahap 3 belum dijalankan, atau diagnosis belum dibuat.)
            @endif
        </p>
    </div>
</div>
@endif

{{-- SPAREPART --}}
@if ($penggunaan->isNotEmpty())
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-tools" style="color:var(--color-accent);margin-right:6px"></i> Sparepart Digunakan</h3>
    </div>
    <div class="table-container">
        <table class="table" style="font-size:.875rem">
            <thead>
                <tr><th>#</th><th>Sparepart</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr>
            </thead>
            <tbody>
                @php $totalSp = 0 @endphp
                @foreach ($penggunaan as $i => $p)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $p->nama_sparepart ?? '-' }}</td>
                        <td>{{ $p->jumlah }}</td>
                        <td>Rp {{ number_format($p->harga_satuan, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($p->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @php $totalSp += (float) $p->subtotal @endphp
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align:right;font-weight:600">Total Sparepart:</td>
                    <td style="font-weight:700">Rp {{ number_format($totalSp, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endif

{{-- TAGIHAN & PEMBAYARAN --}}
@if ($tagihan)
<div class="card" style="margin-bottom:16px">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-receipt" style="color:var(--color-accent);margin-right:6px"></i> Tagihan & Pembayaran</h3>
    </div>
    <div class="card-body" style="font-size:.9rem">
        <div style="max-width:400px;margin:0 auto">
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #e5e7eb">
                <span>Total Jasa</span>
                <span>Rp {{ number_format($tagihan->total_jasa, 0, ',', '.') }}</span>
            </div>
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #e5e7eb">
                <span>Total Sparepart</span>
                <span>Rp {{ number_format($tagihan->total_sparepart, 0, ',', '.') }}</span>
            </div>
            @if ($tagihan->total_diskon > 0)
            <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #e5e7eb;color:#16a34a">
                <span>Diskon</span>
                <span>- Rp {{ number_format($tagihan->total_diskon, 0, ',', '.') }}</span>
            </div>
            @endif
            <div style="display:flex;justify-content:space-between;padding:10px 0;font-weight:700;font-size:1.05rem">
                <span>TOTAL TAGIHAN</span>
                <span style="color:var(--color-accent)">Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</span>
            </div>
        </div>

        @if ($pembayaran)
            <div style="margin-top:16px;padding:12px;background:#f0fdf4;border-radius:8px;font-size:.875rem">
                <strong>✓ Sudah Dibayar</strong><br>
                Metode: {{ $pembayaran->nama_metode ?? '-' }}<br>
                Diverifikasi oleh: {{ $pembayaran->nama_verifikator ?? 'Sistem' }}<br>
                Waktu: {{ $pembayaran->verified_at ? \Carbon\Carbon::parse($pembayaran->verified_at)->format('d M Y H:i') : '-' }}
            </div>
        @else
            <div style="margin-top:16px;padding:12px;background:#fef9c3;border-radius:8px;font-size:.875rem">
                Status Tagihan: <strong>{{ str_replace('_', ' ', ucfirst($tagihan->status)) }}</strong>
            </div>
        @endif
    </div>
</div>
@endif

@endsection
