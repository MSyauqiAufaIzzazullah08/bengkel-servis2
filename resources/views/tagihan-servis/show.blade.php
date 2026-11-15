@extends('layouts.app')

@section('title', 'Detail Tagihan Servis')

@section('breadcrumb')
    <a href="{{ route('tagihan-servis.index') }}">Tagihan Servis</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Detail</span>
@endsection

@section('content')
<div class="page-header">
    <h1 class="page-title">Detail Tagihan Servis #{{ $tagihan->id }}</h1>
    <a href="{{ route('tagihan-servis.index') }}" class="btn btn-outline-secondary">Kembali</a>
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
    $booking   = optional($tagihan->bookingServis);
    $pelanggan = optional($booking->pelanggan);
    $kendaraan = optional($booking->kendaraan);
    $cabang    = optional($booking->cabang);
    $layanan   = optional($booking->layananServis);
    $teknisi   = optional(optional($tagihan->penugasanTeknisi)->teknisi);
    $badgeClass = match($tagihan->status) {
        'draft'               => 'badge-secondary',
        'siap_bayar'          => 'badge-primary',
        'menunggu_verifikasi' => 'badge-warning',
        'lunas'               => 'badge-success',
        'dibatalkan'          => 'badge-danger',
        default               => 'badge-secondary',
    };
    $statusLabel = match($tagihan->status) {
        'draft'               => 'Draft',
        'siap_bayar'          => 'Siap Bayar',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'lunas'               => 'Lunas',
        'dibatalkan'          => 'Dibatalkan',
        default               => $tagihan->status,
    };
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header">Informasi Booking &amp; Pelanggan</div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr><th style="width:40%">No. Booking</th><td>{{ $booking->id_booking ?? '-' }}</td></tr>
                    <tr><th>Pelanggan</th><td>{{ $pelanggan->nama ?? '-' }}</td></tr>
                    <tr><th>Kendaraan</th><td>{{ $kendaraan->merk ?? '' }} {{ $kendaraan->model ?? '' }} — {{ $kendaraan->nopol ?? '-' }}</td></tr>
                    <tr><th>Cabang</th><td>{{ $cabang->nama_cabang ?? '-' }}</td></tr>
                    <tr><th>Layanan</th><td>{{ $layanan->nama_layanan ?? '-' }}</td></tr>
                    <tr><th>Teknisi</th><td>{{ $teknisi->nama ?? '-' }}</td></tr>
                    <tr><th>Status Tagihan</th><td><span class="badge {{ $badgeClass }}">{{ $statusLabel }}</span></td></tr>
                    <tr><th>Dibuat</th><td>{{ $tagihan->created_at ? $tagihan->created_at->format('d/m/Y H:i') : '-' }}</td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header">Rincian Biaya</div>
            <div class="card-body">
                <div class="alert alert-warning" style="font-size:0.85rem">
                    Data rincian jasa dan sparepart belum tersedia jika migration Tahap 3–4 belum dijalankan.
                </div>

                <div class="mb-3">
                    <strong>Rincian Jasa (dari diagnosis yang disetujui):</strong>
                    @if ($diagnosisItems->isEmpty())
                        <p class="text-muted mt-1">Data rincian jasa belum tersedia (menunggu migration Tahap 3-4).</p>
                    @else
                        <table class="table table-sm mt-1">
                            <thead><tr><th>Item</th><th>Tarif</th></tr></thead>
                            <tbody>
                                @foreach ($diagnosisItems as $item)
                                    <tr>
                                        <td>{{ $item->nama_item ?? ($item->keterangan ?? '-') }}</td>
                                        <td>Rp {{ number_format($item->tarif ?? 0, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                <div class="mb-3">
                    <strong>Sparepart Digunakan:</strong>
                    @if ($penggunaanSparepart->isEmpty())
                        <p class="text-muted mt-1">Tidak ada sparepart yang digunakan atau data belum tersedia.</p>
                    @else
                        <table class="table table-sm mt-1">
                            <thead><tr><th>Sparepart</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
                            <tbody>
                                @foreach ($penggunaanSparepart as $sp)
                                    <tr>
                                        <td>{{ $sp->nama_sparepart ?? $sp->id_sparepart ?? '-' }}</td>
                                        <td>{{ $sp->jumlah ?? '-' }}</td>
                                        <td>Rp {{ number_format($sp->subtotal ?? 0, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                <table class="table table-sm">
                    <tr><th>Total Jasa</th><td class="text-right">Rp {{ number_format($tagihan->total_jasa, 0, ',', '.') }}</td></tr>
                    <tr><th>Total Sparepart</th><td class="text-right">Rp {{ number_format($tagihan->total_sparepart, 0, ',', '.') }}</td></tr>
                    <tr><th>Total Diskon</th><td class="text-right">- Rp {{ number_format($tagihan->total_diskon, 0, ',', '.') }}</td></tr>
                    <tr class="table-active">
                        <th><strong>Total Tagihan</strong></th>
                        <td class="text-right"><strong>Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</strong></td>
                    </tr>
                </table>

                <div class="mt-3">
                    @if ($tagihan->status === 'draft')
                        <form action="{{ route('tagihan-servis.finalisasi', $tagihan->booking_id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary"
                                    onclick="return confirm('Finalisasi tagihan ini? Tagihan akan siap untuk dibayar.')">
                                Finalisasi Tagihan
                            </button>
                        </form>
                    @elseif ($tagihan->status === 'siap_bayar')
                        <a href="{{ route('pembayaran-servis.form', $tagihan->id) }}" class="btn btn-success">
                            <i class="fas fa-money-bill-wave"></i> Bayar Sekarang
                        </a>
                    @elseif ($tagihan->status === 'lunas')
                        @foreach ($tagihan->pembayaranServis->where('status', 'lunas') as $bayar)
                            <a href="{{ route('kuitansi.show', $bayar->id) }}" class="btn btn-outline-success">
                                <i class="fas fa-receipt"></i> Lihat Kuitansi
                            </a>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@if ($tagihan->pembayaranServis->isNotEmpty())
<div class="card">
    <div class="card-header">Riwayat Pembayaran</div>
    <div class="card-body">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Metode</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Verifikator</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tagihan->pembayaranServis as $bayar)
                    <tr>
                        <td>{{ $bayar->created_at ? $bayar->created_at->format('d/m/Y H:i') : '-' }}</td>
                        <td>{{ optional($bayar->metodePembayaran)->nama_metode ?? '-' }}</td>
                        <td>Rp {{ number_format($bayar->jumlah_dibayar, 0, ',', '.') }}</td>
                        <td>
                            @php
                                $bc = match($bayar->status) {
                                    'menunggu' => 'badge-warning',
                                    'lunas'    => 'badge-success',
                                    'gagal'    => 'badge-danger',
                                    default    => 'badge-secondary',
                                };
                            @endphp
                            <span class="badge {{ $bc }}">{{ ucfirst($bayar->status) }}</span>
                        </td>
                        <td>{{ optional($bayar->verifiedBy)->nama ?? '-' }}</td>
                        <td>
                            @if ($bayar->status === 'lunas')
                                <a href="{{ route('kuitansi.show', $bayar->id) }}" class="btn btn-xs btn-outline-success">Kuitansi</a>
                            @endif
                            @if ($bayar->status === 'menunggu' && in_array((int)session('role_id'), [2, 3]))
                                <form action="{{ route('pembayaran-servis.verifikasi', $bayar->id) }}" method="POST" style="display:inline">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-xs btn-success"
                                            onclick="return confirm('Verifikasi pembayaran ini?')">Verifikasi</button>
                                </form>
                                <form action="{{ route('pembayaran-servis.batalkan', $bayar->id) }}" method="POST" style="display:inline">
                                    @csrf @method('PUT')
                                    <button type="submit" class="btn btn-xs btn-danger"
                                            onclick="return confirm('Batalkan pembayaran ini?')">Batalkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
