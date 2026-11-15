@extends('layouts.app')

@section('title', 'Laporan Servis Formal (Admin Cabang)')

@section('breadcrumb')
    <a href="{{ route('admin.laporan-servis.index') }}">Laporan Servis</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Laporan Formal</span>
@endsection

@section('content')
<div class="page-header">
    <h1 class="page-title">Laporan Servis Resmi — Salinan Admin Cabang</h1>
    <div>
        <a href="{{ route('admin.laporan-servis.pdf-formal', $laporan->id) }}"
           class="btn btn-primary">
            <i class="fas fa-file-pdf"></i> Download PDF Formal
        </a>
        <a href="{{ route('admin.laporan-servis.index') }}" class="btn btn-outline-secondary">Kembali ke Daftar</a>
    </div>
</div>

@php
    $penugasan = optional($laporan->penugasanTeknisi);
    $booking   = optional($penugasan->bookingServis);
    $kendaraan = optional($booking->kendaraan);
    $layanan   = optional($booking->layananServis);
    $cabang    = optional($booking->cabang);
    $teknisi   = optional($penugasan->teknisi);
@endphp

<div class="card mb-4">
    <div class="card-header">
        <strong>LAPORAN SERVIS KENDARAAN — SALINAN ADMIN CABANG</strong>
        — Nomor: LS-{{ str_pad($laporan->id, 6, '0', STR_PAD_LEFT) }}
    </div>
    <div class="card-body">

        {{-- Info Bengkel --}}
        <div class="mb-4">
            <h5>{{ $cabang->nama_cabang ?? 'BengkelServis' }}</h5>
            @if ($cabang->alamat ?? null)
                <p class="text-muted mb-0">{{ $cabang->alamat }}</p>
            @endif
            @if ($cabang->telepon ?? null)
                <p class="text-muted mb-0">Telp: {{ $cabang->telepon }}</p>
            @endif
        </div>
        <hr>

        {{-- Nomor & Tanggal --}}
        <div class="row mb-3">
            <div class="col-md-6">
                <table class="table table-sm">
                    <tr><th style="width:45%">Nomor Laporan</th><td>LS-{{ str_pad($laporan->id, 6, '0', STR_PAD_LEFT) }}</td></tr>
                    <tr><th>Tanggal Selesai</th><td>{{ $laporan->tanggal_selesai_pekerjaan ?? '-' }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Data Pelanggan --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Data Pelanggan</strong></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th style="width:35%">Nama</th><td>{{ optional($pelanggan)->nama ?? '-' }}</td></tr>
                    <tr><th>No. HP</th><td>{{ optional($pelanggan)->no_hp ?? '-' }}</td></tr>
                    <tr><th>Alamat</th><td>{{ optional($pelanggan)->alamat ?? 'N/A' }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Data Kendaraan --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Data Kendaraan</strong></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th style="width:35%">Merk</th><td>{{ $kendaraan->merk ?? '-' }}</td></tr>
                    <tr><th>Model</th><td>{{ $kendaraan->model ?? '-' }}</td></tr>
                    <tr><th>Tahun</th><td>{{ $kendaraan->tahun ?? '-' }}</td></tr>
                    <tr><th>No. Polisi</th><td>{{ $kendaraan->nopol ?? '-' }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Detail Servis --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Detail Servis</strong></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><th style="width:35%">Layanan</th><td>{{ $layanan->nama_layanan ?? '-' }}</td></tr>
                    <tr><th>Teknisi</th><td>{{ $teknisi->nama ?? '-' }}</td></tr>
                    <tr><th>Cabang</th><td>{{ $cabang->nama_cabang ?? '-' }}</td></tr>
                    <tr><th>Tanggal Masuk</th><td>{{ $booking->tanggal_booking ?? '-' }}</td></tr>
                    <tr><th>Tanggal Selesai</th><td>{{ $laporan->tanggal_selesai_pekerjaan ?? '-' }}</td></tr>
                </table>
            </div>
        </div>

        {{-- Keluhan --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Keluhan Pelanggan</strong></div>
            <div class="card-body">
                <p class="mb-0">{{ $laporan->keluhan_awal ?? '-' }}</p>
            </div>
        </div>

        {{-- Hasil Diagnosis --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Hasil Diagnosis</strong></div>
            <div class="card-body">
                @if ($diagnosisItems->isEmpty())
                    <p class="text-muted mb-0">{{ $laporan->hasil_diagnosis ?? 'Data tidak tersedia.' }}</p>
                @else
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr><th>Item</th><th>Tarif</th></tr>
                        </thead>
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
        </div>

        {{-- Tindakan Perbaikan --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Tindakan Perbaikan yang Dilakukan</strong></div>
            <div class="card-body">
                <p class="mb-0">{{ $laporan->tindakan_perbaikan ?? '-' }}</p>
            </div>
        </div>

        {{-- Sparepart --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Sparepart Digunakan</strong></div>
            <div class="card-body">
                @if ($penggunaanSparepart->isEmpty())
                    <p class="text-muted mb-0">Tidak ada sparepart yang digunakan.</p>
                @else
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr><th>Nama Sparepart</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($penggunaanSparepart as $sp)
                                <tr>
                                    <td>{{ $sp->nama_sparepart ?? $sp->id_sparepart ?? '-' }}</td>
                                    <td>{{ $sp->jumlah ?? '-' }}</td>
                                    <td>Rp {{ number_format($sp->harga_satuan ?? 0, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($sp->subtotal ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        {{-- Rincian Biaya --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Rincian Biaya</strong></div>
            <div class="card-body">
                @if ($tagihan)
                    <table class="table table-sm mb-0">
                        <tr><th style="width:40%">Total Jasa</th><td>Rp {{ number_format($tagihan->total_jasa, 0, ',', '.') }}</td></tr>
                        <tr><th>Total Sparepart</th><td>Rp {{ number_format($tagihan->total_sparepart, 0, ',', '.') }}</td></tr>
                        @if ((float)$tagihan->total_diskon > 0)
                            <tr><th>Diskon</th><td>- Rp {{ number_format($tagihan->total_diskon, 0, ',', '.') }}</td></tr>
                        @endif
                        <tr class="table-active">
                            <th><strong>Total Tagihan</strong></th>
                            <td><strong>Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</strong></td>
                        </tr>
                        <tr>
                            <th>Status Pembayaran</th>
                            <td>
                                @php
                                    $bc = match($tagihan->status) {
                                        'lunas'               => 'badge-success',
                                        'menunggu_verifikasi' => 'badge-warning',
                                        'siap_bayar'          => 'badge-primary',
                                        'dibatalkan'          => 'badge-danger',
                                        default               => 'badge-secondary',
                                    };
                                @endphp
                                <span class="badge {{ $bc }}">{{ ucfirst(str_replace('_', ' ', $tagihan->status)) }}</span>
                            </td>
                        </tr>
                        @if ($pembayaran)
                            <tr><th>Tanggal Lunas</th><td>{{ $pembayaran->verified_at ? \Carbon\Carbon::parse($pembayaran->verified_at)->format('d/m/Y H:i') : '-' }}</td></tr>
                        @endif
                    </table>
                @else
                    <p class="text-muted mb-0">Tagihan belum tersedia.</p>
                @endif
            </div>
        </div>

        {{-- Catatan Teknisi --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Catatan Teknisi</strong></div>
            <div class="card-body">
                <p class="mb-0">{{ $laporan->catatan_rekomendasi ?? '-' }}</p>
            </div>
        </div>

        {{-- Verifikasi --}}
        <div class="card mb-3">
            <div class="card-header bg-light"><strong>Verifikasi</strong></div>
            <div class="card-body">
                @php
                    $riwayatSetujui = optional($laporan->riwayatVerifikasi)->where('aksi', 'disetujui')->first();
                @endphp
                <table class="table table-sm mb-0">
                    <tr>
                        <th style="width:40%">Admin Cabang</th>
                        <td>{{ optional($riwayatSetujui)->nama_admin ?? '-' }}</td>
                    </tr>
                    <tr>
                        <th>Tanggal Verifikasi</th>
                        <td>{{ optional($riwayatSetujui)->created_at ?? '-' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- Footer --}}
        <div class="text-center text-muted mt-4" style="font-size:0.85rem;">
            Terima kasih telah mempercayakan kendaraan Anda kepada kami.
        </div>

    </div>
</div>
@endsection
