@extends('layouts.app')

@section('title', 'Kuitansi Pembayaran')

@section('breadcrumb')
    <a href="{{ route('tagihan-servis.index') }}">Tagihan Servis</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Kuitansi</span>
@endsection

@section('content')
<div class="page-header">
    <h1 class="page-title">Kuitansi Pembayaran</h1>
    <div>
        <button onclick="window.print()" class="btn btn-outline-secondary">
            <i class="fas fa-print"></i> Cetak
        </button>
        <a href="{{ route('kuitansi.pdf', $pembayaran->id) }}" class="btn btn-primary">
            <i class="fas fa-file-pdf"></i> Download PDF
        </a>
        <a href="{{ route('tagihan-servis.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('info'))
    <div class="alert alert-info">{{ session('info') }}</div>
@endif

@php
    $tagihan   = optional($pembayaran->tagihan);
    $booking   = optional($tagihan->bookingServis);
    $pelanggan = optional($booking->pelanggan);
    $kendaraan = optional($booking->kendaraan);
    $cabang    = optional($booking->cabang);
    $layanan   = optional($booking->layananServis);
    $metode    = optional($pembayaran->metodePembayaran);
    $kasir     = optional($pembayaran->dicatatOleh);
    $verif     = optional($pembayaran->verifiedBy);

    $badgeClass = match($pembayaran->status) {
        'menunggu' => 'badge-warning',
        'lunas'    => 'badge-success',
        'gagal'    => 'badge-danger',
        default    => 'badge-secondary',
    };
@endphp

<div class="card" style="max-width:700px; margin: 0 auto;">
    <div class="card-body p-4">
        <div class="text-center mb-4">
            <h2 style="font-size:1.5rem; font-weight:700;">BengkelServis</h2>
            <p class="text-muted mb-0">{{ $cabang->nama_cabang ?? 'Multi-Cabang' }}</p>
            <hr>
            <h3 style="font-size:1.1rem;">KUITANSI PEMBAYARAN SERVIS</h3>
        </div>

        <table class="table table-sm table-borderless">
            <tr>
                <th style="width:40%">Nomor Transaksi</th>
                <td>PS-{{ str_pad($pembayaran->id, 6, '0', STR_PAD_LEFT) }}</td>
            </tr>
            <tr>
                <th>Tanggal Pembayaran</th>
                <td>{{ $pembayaran->created_at ? $pembayaran->created_at->format('d/m/Y H:i') : '-' }}</td>
            </tr>
            <tr><td colspan="2"><hr class="my-1"></td></tr>
            <tr>
                <th>Nama Pelanggan</th>
                <td>{{ $pelanggan->nama ?? '-' }}</td>
            </tr>
            <tr>
                <th>Kendaraan</th>
                <td>{{ $kendaraan->merk ?? '' }} {{ $kendaraan->model ?? '' }}</td>
            </tr>
            <tr>
                <th>No. Polisi</th>
                <td>{{ $kendaraan->nopol ?? '-' }}</td>
            </tr>
            <tr>
                <th>Layanan</th>
                <td>{{ $layanan->nama_layanan ?? '-' }}</td>
            </tr>
            <tr><td colspan="2"><hr class="my-1"></td></tr>
            <tr>
                <th>Total Tagihan</th>
                <td>Rp {{ number_format($tagihan->total_tagihan ?? 0, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <th>Jumlah Dibayar</th>
                <td>Rp {{ number_format($pembayaran->jumlah_dibayar, 0, ',', '.') }}</td>
            </tr>
            @if ((float)$pembayaran->kembalian > 0)
            <tr>
                <th>Kembalian</th>
                <td>Rp {{ number_format($pembayaran->kembalian, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <th>Metode Pembayaran</th>
                <td>{{ $metode->nama_metode ?? '-' }}</td>
            </tr>
            <tr>
                <th>Status</th>
                <td><span class="badge {{ $badgeClass }}">{{ ucfirst($pembayaran->status) }}</span></td>
            </tr>
            <tr><td colspan="2"><hr class="my-1"></td></tr>
            <tr>
                <th>Dicatat Oleh</th>
                <td>{{ $kasir->nama ?? '-' }}</td>
            </tr>
            @if ($verif->nama ?? null)
            <tr>
                <th>Diverifikasi Oleh</th>
                <td>{{ $verif->nama }} — {{ $pembayaran->verified_at ? $pembayaran->verified_at->format('d/m/Y H:i') : '-' }}</td>
            </tr>
            @endif
        </table>

        <div class="text-center text-muted mt-3" style="font-size:0.8rem;">
            Dicetak: {{ now()->format('d/m/Y H:i') }} | BengkelServis
        </div>
    </div>
</div>
@endsection
