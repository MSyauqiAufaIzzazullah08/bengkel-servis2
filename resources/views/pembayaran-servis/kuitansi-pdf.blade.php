<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kuitansi Pembayaran Servis</title>
    <style>
        /* Inline CSS only — DomPDF tidak dapat memuat CDN external */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #222; padding: 24px; }
        h1 { font-size: 20px; text-align: center; font-weight: 700; margin-bottom: 2px; }
        h2 { font-size: 14px; text-align: center; font-weight: 400; color: #555; margin-bottom: 2px; }
        h3 { font-size: 13px; text-align: center; font-weight: 700; margin: 8px 0 4px; text-transform: uppercase; letter-spacing: 1px; }
        hr { border: none; border-top: 2px solid #333; margin: 10px 0; }
        hr.thin { border-top: 1px solid #ccc; margin: 6px 0; }
        .section { margin-bottom: 12px; }
        .section-title { font-size: 11px; font-weight: bold; background: #f0f0f0; padding: 3px 8px; border-left: 4px solid #333; margin-bottom: 6px; text-transform: uppercase; }
        table.dl { width: 100%; border-collapse: collapse; }
        table.dl td { padding: 3px 6px; vertical-align: top; }
        table.dl td.label { width: 38%; font-weight: bold; color: #444; }
        table.dl td.value { width: 62%; }
        table.biaya { width: 100%; border-collapse: collapse; }
        table.biaya th, table.biaya td { border: 1px solid #ddd; padding: 5px 8px; }
        table.biaya th { background: #f5f5f5; font-weight: bold; }
        table.biaya tr.total td { font-weight: bold; background: #f0f0f0; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 3px; font-size: 11px; font-weight: bold; }
        .badge-lunas { background: #28a745; color: #fff; }
        .badge-menunggu { background: #ffc107; color: #333; }
        .badge-gagal { background: #dc3545; color: #fff; }
        .footer { margin-top: 24px; text-align: center; font-size: 10px; color: #888; }
        .sign-box { border: 1px solid #bbb; width: 160px; height: 60px; display: inline-block; margin-top: 6px; }
        .sign-wrap { margin-top: 20px; }
        .sign-wrap td { width: 50%; padding: 6px; vertical-align: bottom; }
    </style>
</head>
<body>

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
        'lunas'    => 'badge-lunas',
        'menunggu' => 'badge-menunggu',
        default    => 'badge-gagal',
    };
@endphp

<h1>BengkelServis</h1>
<h2>{{ $cabang->nama_cabang ?? 'Multi-Cabang' }}</h2>
@if ($cabang->alamat ?? null)
    <p style="text-align:center; font-size:11px; color:#555;">{{ $cabang->alamat }}</p>
@endif
<hr>
<h3>Kuitansi Pembayaran Servis</h3>
<p style="text-align:center; font-size:11px; color:#555;">
    No: PS-{{ str_pad($pembayaran->id, 6, '0', STR_PAD_LEFT) }}
    &nbsp;&nbsp;|&nbsp;&nbsp;
    Tanggal: {{ $pembayaran->created_at ? $pembayaran->created_at->format('d/m/Y H:i') : '-' }}
</p>
<hr>

<div class="section">
    <div class="section-title">Data Pelanggan &amp; Kendaraan</div>
    <table class="dl">
        <tr>
            <td class="label">Nama Pelanggan</td>
            <td class="value">{{ $pelanggan->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">No. HP</td>
            <td class="value">{{ $pelanggan->no_hp ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kendaraan</td>
            <td class="value">{{ $kendaraan->merk ?? '' }} {{ $kendaraan->model ?? '' }}</td>
        </tr>
        <tr>
            <td class="label">No. Polisi</td>
            <td class="value">{{ $kendaraan->nopol ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Layanan</td>
            <td class="value">{{ $layanan->nama_layanan ?? '-' }}</td>
        </tr>
    </table>
</div>

<div class="section">
    <div class="section-title">Rincian Pembayaran</div>
    <table class="biaya">
        <thead>
            <tr>
                <th>Keterangan</th>
                <th style="text-align:right; width:40%">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Total Jasa Servis</td>
                <td style="text-align:right">Rp {{ number_format($tagihan->total_jasa ?? 0, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Total Sparepart</td>
                <td style="text-align:right">Rp {{ number_format($tagihan->total_sparepart ?? 0, 0, ',', '.') }}</td>
            </tr>
            @if ((float)($tagihan->total_diskon ?? 0) > 0)
            <tr>
                <td>Diskon</td>
                <td style="text-align:right">- Rp {{ number_format($tagihan->total_diskon, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr class="total">
                <td><strong>Total Tagihan</strong></td>
                <td style="text-align:right"><strong>Rp {{ number_format($tagihan->total_tagihan ?? 0, 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td>Jumlah Dibayar</td>
                <td style="text-align:right">Rp {{ number_format($pembayaran->jumlah_dibayar, 0, ',', '.') }}</td>
            </tr>
            @if ((float)$pembayaran->kembalian > 0)
            <tr>
                <td>Kembalian</td>
                <td style="text-align:right">Rp {{ number_format($pembayaran->kembalian, 0, ',', '.') }}</td>
            </tr>
            @endif
        </tbody>
    </table>
</div>

<div class="section">
    <div class="section-title">Informasi Pembayaran</div>
    <table class="dl">
        <tr>
            <td class="label">Metode Pembayaran</td>
            <td class="value">{{ $metode->nama_metode ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Status</td>
            <td class="value"><span class="badge {{ $badgeClass }}">{{ strtoupper($pembayaran->status) }}</span></td>
        </tr>
        <tr>
            <td class="label">Dicatat Oleh</td>
            <td class="value">{{ $kasir->nama ?? '-' }}</td>
        </tr>
        @if ($verif->nama ?? null)
        <tr>
            <td class="label">Diverifikasi Oleh</td>
            <td class="value">{{ $verif->nama }} ({{ $pembayaran->verified_at ? $pembayaran->verified_at->format('d/m/Y H:i') : '-' }})</td>
        </tr>
        @endif
    </table>
</div>

<table class="sign-wrap" style="width:100%; margin-top:20px;">
    <tr>
        <td style="width:50%; vertical-align:bottom; padding:6px;">
            <p style="font-size:11px;">Pelanggan,</p>
            <div class="sign-box"></div>
            <p style="font-size:11px; margin-top:4px;">( {{ $pelanggan->nama ?? '_______________' }} )</p>
        </td>
        <td style="width:50%; vertical-align:bottom; padding:6px; text-align:right;">
            <p style="font-size:11px;">Petugas Kasir,</p>
            <div class="sign-box" style="float:right"></div>
            <p style="font-size:11px; margin-top:4px; text-align:right">( {{ $kasir->nama ?? '_______________' }} )</p>
        </td>
    </tr>
</table>

<div class="footer">
    Dicetak: {{ now()->format('d/m/Y H:i') }} | BengkelServis &mdash; Terima kasih atas kepercayaan Anda.
</div>

</body>
</html>
