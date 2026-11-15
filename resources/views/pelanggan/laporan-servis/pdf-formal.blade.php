<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Servis Formal</title>
    <style>
        /* Inline CSS only — DomPDF tidak dapat memuat CDN external */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #222; padding: 24px; }
        h1 { font-size: 18px; text-align: center; font-weight: 700; margin-bottom: 2px; }
        h2 { font-size: 13px; text-align: center; font-weight: 400; color: #555; margin-bottom: 2px; }
        h3 { font-size: 13px; text-align: center; font-weight: 700; margin: 8px 0 4px; text-transform: uppercase; letter-spacing: 1px; }
        hr { border: none; border-top: 2px solid #333; margin: 8px 0; }
        hr.thin { border-top: 1px solid #ccc; margin: 5px 0; }
        .section { margin-bottom: 10px; }
        .section-title { font-size: 10px; font-weight: bold; background: #f0f0f0; padding: 3px 8px; border-left: 4px solid #333; margin-bottom: 5px; text-transform: uppercase; }
        table.dl { width: 100%; border-collapse: collapse; }
        table.dl td { padding: 3px 5px; vertical-align: top; }
        table.dl td.label { width: 36%; font-weight: bold; color: #444; }
        table.dl td.value { width: 64%; }
        table.detail { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.detail th, table.detail td { border: 1px solid #ccc; padding: 4px 6px; font-size: 10px; }
        table.detail th { background: #f5f5f5; font-weight: bold; }
        table.detail tr.total td { font-weight: bold; background: #f0f0f0; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 3px; font-size: 10px; font-weight: bold; }
        .badge-lunas { background: #28a745; color: #fff; }
        .badge-menunggu { background: #ffc107; color: #333; }
        .badge-draft { background: #6c757d; color: #fff; }
        .footer { margin-top: 20px; text-align: center; font-size: 9px; color: #888; }
        .sign-wrap td { width: 50%; padding: 6px; vertical-align: bottom; }
        .sign-box { border: 1px solid #bbb; width: 140px; height: 55px; margin-top: 4px; }
    </style>
</head>
<body>

@php
    $penugasan = optional($laporan->penugasanTeknisi);
    $booking   = optional($penugasan->bookingServis);
    $kendaraan = optional($booking->kendaraan);
    $layanan   = optional($booking->layananServis);
    $cabang    = optional($booking->cabang);
    $teknisi   = optional($penugasan->teknisi);
    $riwayatSetujui = optional($laporan->riwayatVerifikasi)->where('aksi', 'disetujui')->first();
@endphp

{{-- 1. Header --}}
<h1>BengkelServis</h1>
<h2>{{ $cabang->nama_cabang ?? 'Multi-Cabang' }}</h2>
@if ($cabang->alamat ?? null)
    <p style="text-align:center; font-size:10px; color:#555;">{{ $cabang->alamat }}</p>
@endif
@if ($cabang->telepon ?? null)
    <p style="text-align:center; font-size:10px; color:#555;">Telp: {{ $cabang->telepon }}</p>
@endif

<hr>

{{-- 2. Sub-header --}}
<h3>Laporan Servis Kendaraan</h3>

{{-- 3. Nomor & Tanggal --}}
<p style="text-align:center; font-size:10px; color:#555;">
    Nomor: LS-{{ str_pad($laporan->id, 6, '0', STR_PAD_LEFT) }}-{{ date('Ymd') }}
    &nbsp;|&nbsp;
    Tanggal: {{ $laporan->tanggal_selesai_pekerjaan ?? date('Y-m-d') }}
</p>
<hr class="thin">

{{-- 4. Data Pelanggan --}}
<div class="section">
    <div class="section-title">Data Pelanggan</div>
    <table class="dl">
        <tr>
            <td class="label">Nama</td>
            <td class="value">{{ optional($pelanggan)->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">No. HP</td>
            <td class="value">{{ optional($pelanggan)->no_hp ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Alamat</td>
            <td class="value">{{ optional($pelanggan)->alamat ?? 'N/A' }}</td>
        </tr>
    </table>
</div>

{{-- 5. Data Kendaraan --}}
<div class="section">
    <div class="section-title">Data Kendaraan</div>
    <table class="dl">
        <tr><td class="label">Merk / Model</td><td class="value">{{ $kendaraan->merk ?? '-' }} {{ $kendaraan->model ?? '' }}</td></tr>
        <tr><td class="label">Tahun</td><td class="value">{{ $kendaraan->tahun ?? '-' }}</td></tr>
        <tr><td class="label">No. Polisi</td><td class="value">{{ $kendaraan->nopol ?? '-' }}</td></tr>
    </table>
</div>

{{-- 6. Detail Servis --}}
<div class="section">
    <div class="section-title">Detail Servis</div>
    <table class="dl">
        <tr><td class="label">Layanan Utama</td><td class="value">{{ $layanan->nama_layanan ?? '-' }}</td></tr>
        <tr><td class="label">Teknisi</td><td class="value">{{ $teknisi->nama ?? '-' }}</td></tr>
        <tr><td class="label">Cabang Penerima</td><td class="value">{{ $cabang->nama_cabang ?? '-' }}</td></tr>
        <tr><td class="label">Tanggal Masuk</td><td class="value">{{ $booking->tanggal_booking ?? '-' }}</td></tr>
        <tr><td class="label">Tanggal Selesai</td><td class="value">{{ $laporan->tanggal_selesai_pekerjaan ?? '-' }}</td></tr>
    </table>
</div>

{{-- 7. Keluhan --}}
<div class="section">
    <div class="section-title">Keluhan Pelanggan</div>
    <p style="padding:0 4px;">{{ $laporan->keluhan_awal ?? '-' }}</p>
</div>

{{-- 8. Hasil Diagnosis --}}
<div class="section">
    <div class="section-title">Hasil Diagnosis</div>
    @if ($diagnosisItems->isEmpty())
        <p style="padding:0 4px; color:#555;">{{ $laporan->hasil_diagnosis ?? 'Data tidak tersedia.' }}</p>
    @else
        <table class="detail">
            <thead>
                <tr><th>Item / Kerusakan</th><th style="width:30%; text-align:right;">Tarif</th></tr>
            </thead>
            <tbody>
                @foreach ($diagnosisItems as $item)
                    <tr>
                        <td>{{ $item->nama_item ?? ($item->keterangan ?? '-') }}</td>
                        <td style="text-align:right;">Rp {{ number_format($item->tarif ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- 9. Tindakan Perbaikan --}}
<div class="section">
    <div class="section-title">Tindakan Perbaikan yang Dilakukan</div>
    <p style="padding:0 4px;">{{ $laporan->tindakan_perbaikan ?? '-' }}</p>
</div>

{{-- 10. Sparepart --}}
<div class="section">
    <div class="section-title">Sparepart Digunakan</div>
    @if ($penggunaanSparepart->isEmpty())
        <p style="padding:0 4px; color:#555;">Tidak ada sparepart yang digunakan.</p>
    @else
        <table class="detail">
            <thead>
                <tr><th>Nama Sparepart</th><th>Jml</th><th style="text-align:right;">Harga Satuan</th><th style="text-align:right;">Subtotal</th></tr>
            </thead>
            <tbody>
                @foreach ($penggunaanSparepart as $sp)
                    <tr>
                        <td>{{ $sp->nama_sparepart ?? $sp->id_sparepart ?? '-' }}</td>
                        <td>{{ $sp->jumlah ?? '-' }}</td>
                        <td style="text-align:right;">Rp {{ number_format($sp->harga_satuan ?? 0, 0, ',', '.') }}</td>
                        <td style="text-align:right;">Rp {{ number_format($sp->subtotal ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- 11. Rincian Biaya --}}
<div class="section">
    <div class="section-title">Rincian Biaya</div>
    @if ($tagihan)
        <table class="detail">
            <tbody>
                <tr><td>Biaya Jasa</td><td style="text-align:right;">Rp {{ number_format($tagihan->total_jasa, 0, ',', '.') }}</td></tr>
                <tr><td>Biaya Sparepart</td><td style="text-align:right;">Rp {{ number_format($tagihan->total_sparepart, 0, ',', '.') }}</td></tr>
                @if ((float)$tagihan->total_diskon > 0)
                    <tr><td>Diskon</td><td style="text-align:right;">- Rp {{ number_format($tagihan->total_diskon, 0, ',', '.') }}</td></tr>
                @endif
                <tr class="total"><td><strong>Total Tagihan</strong></td><td style="text-align:right;"><strong>Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</strong></td></tr>
                <tr>
                    <td>Status Pembayaran</td>
                    <td>
                        @php
                            $bc = match($tagihan->status ?? '') {
                                'lunas'   => 'badge-lunas',
                                'draft', 'siap_bayar' => 'badge-draft',
                                default   => 'badge-menunggu',
                            };
                        @endphp
                        <span class="badge {{ $bc }}">{{ strtoupper(str_replace('_', ' ', $tagihan->status)) }}</span>
                    </td>
                </tr>
                @if ($pembayaran)
                    <tr><td>Tanggal Lunas</td><td>{{ $pembayaran->verified_at ? \Carbon\Carbon::parse($pembayaran->verified_at)->format('d/m/Y H:i') : '-' }}</td></tr>
                @endif
            </tbody>
        </table>
    @else
        <p style="padding:0 4px; color:#555;">Tagihan belum tersedia.</p>
    @endif
</div>

{{-- 12. Catatan Teknisi --}}
<div class="section">
    <div class="section-title">Catatan Teknisi</div>
    <p style="padding:0 4px;">{{ $laporan->catatan_rekomendasi ?? '-' }}</p>
</div>

{{-- 13. Verifikasi --}}
<div class="section">
    <div class="section-title">Verifikasi Admin Cabang</div>
    <table class="dl">
        <tr>
            <td class="label">Admin Cabang</td>
            <td class="value">{{ optional($riwayatSetujui)->nama_admin ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Verifikasi</td>
            <td class="value">{{ optional($riwayatSetujui)->created_at ?? '-' }}</td>
        </tr>
    </table>
</div>

<table class="sign-wrap" style="width:100%; margin-top:16px;">
    <tr>
        <td style="width:50%; vertical-align:bottom; padding:6px;">
            <p style="font-size:10px;">Pelanggan,</p>
            <div class="sign-box"></div>
            <p style="font-size:10px; margin-top:4px;">( {{ optional($pelanggan)->nama ?? '_______________' }} )</p>
        </td>
        <td style="width:50%; vertical-align:bottom; padding:6px; text-align:right;">
            <p style="font-size:10px;">Admin Cabang,</p>
            <div class="sign-box" style="float:right;"></div>
            <p style="font-size:10px; margin-top:4px; text-align:right;">( {{ optional($riwayatSetujui)->nama_admin ?? '_______________' }} )</p>
        </td>
    </tr>
</table>

{{-- 14. Footer --}}
<div class="footer">
    Terima kasih telah mempercayakan kendaraan Anda kepada kami. &nbsp;|&nbsp; Dicetak: {{ now()->format('d/m/Y H:i') }}
</div>

</body>
</html>
