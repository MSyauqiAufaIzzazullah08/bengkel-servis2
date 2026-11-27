<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Servis #{{ $booking->id_booking }}</title>
    <style>
        /* DomPDF: inline CSS only, no external CDN */
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; padding: 20px; }

        /* KOP */
        .kop { text-align: center; margin-bottom: 14px; border-bottom: 3px solid #102B55; padding-bottom: 10px; }
        .kop-nama { font-size: 20px; font-weight: 900; color: #102B55; letter-spacing: 1px; }
        .kop-sub { font-size: 11px; color: #444; margin-top: 2px; }
        .kop-cabang { font-size: 12px; font-weight: 700; color: #102B55; margin-top: 4px; }

        /* NOMOR & TANGGAL */
        .meta { display: table; width: 100%; margin-bottom: 12px; font-size: 11px; }
        .meta-row { display: table-row; }
        .meta-left { display: table-cell; width: 50%; }
        .meta-right { display: table-cell; width: 50%; text-align: right; }
        .no-laporan { font-size: 13px; font-weight: 700; color: #102B55; }

        /* SECTION */
        .section { margin-bottom: 12px; }
        .section-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px;
                         background: #102B55; color: #fff; padding: 3px 8px; margin-bottom: 6px; }

        /* TABEL DL */
        table.dl { width: 100%; border-collapse: collapse; }
        table.dl td { padding: 3px 6px; vertical-align: top; }
        table.dl td.lbl { width: 32%; font-weight: 700; color: #333; }
        table.dl td.val { width: 68%; }

        /* TABEL DATA */
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th { background: #102B55; color: #fff; padding: 4px 6px; font-size: 10px; text-align: left; }
        table.data td { padding: 4px 6px; border-bottom: 1px solid #ddd; font-size: 10px; }
        table.data tfoot td { font-weight: 700; padding: 4px 6px; border-top: 2px solid #102B55; }

        /* TOTAL BOX */
        .total-box { width: 55%; margin-left: auto; border: 1px solid #ddd; border-radius: 4px; padding: 8px 12px; margin-top: 8px; }
        .total-row { display: flex; justify-content: space-between; padding: 3px 0; font-size: 11px; }
        .total-row.final { font-weight: 700; font-size: 13px; color: #102B55; border-top: 1px solid #ddd; padding-top: 6px; margin-top: 2px; }

        /* STATUS BADGE */
        .badge-lunas { background: #dcfce7; color: #166534; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; }
        .badge-pending { background: #fef9c3; color: #854d0e; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; }

        /* TTD */
        .ttd-area { margin-top: 30px; display: table; width: 100%; }
        .ttd-cell { display: table-cell; width: 33%; text-align: center; font-size: 10px; }
        .ttd-box { border-top: 1px solid #333; margin-top: 50px; padding-top: 4px; }

        /* FOOTER */
        .footer { margin-top: 20px; text-align: center; font-size: 9px; color: #888;
                  border-top: 1px solid #ddd; padding-top: 6px; }
    </style>
</head>
<body>

{{-- KOP --}}
<div class="kop">
    <div class="kop-nama">🔧 BENGKEL SERVIS</div>
    <div class="kop-sub">Sistem Manajemen Bengkel Motor Multi-Cabang</div>
    <div class="kop-cabang">Cabang: {{ $booking->cabang->nama_cabang ?? 'Pusat' }}</div>
</div>

{{-- META --}}
<div class="meta">
    <div class="meta-row">
        <div class="meta-left">
            <div class="no-laporan">LAPORAN SERVIS KENDARAAN</div>
            <div>No. Transaksi: <strong>#{{ $booking->id_booking }}</strong></div>
            <div>Sumber: {{ ucfirst($booking->sumber_pendaftaran ?? 'online') }}</div>
        </div>
        <div class="meta-right">
            <div>Tanggal Servis: <strong>{{ \Carbon\Carbon::parse($booking->tanggal_booking)->format('d M Y') }}</strong></div>
            <div>Dicetak: {{ now()->format('d M Y H:i') }}</div>
        </div>
    </div>
</div>

{{-- PELANGGAN & KENDARAAN --}}
<div class="section">
    <div class="section-title">Identitas Pelanggan &amp; Kendaraan</div>
    <table class="dl">
        <tr>
            <td class="lbl">Nama Pelanggan</td>
            <td class="val">{{ $booking->pelanggan->nama ?? '-' }}</td>
            <td class="lbl">Nomor Polisi</td>
            <td class="val"><strong>{{ $booking->kendaraan->nopol ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">No. HP</td>
            <td class="val">{{ $booking->pelanggan->no_hp ?? '-' }}</td>
            <td class="lbl">Kendaraan</td>
            <td class="val">{{ ($booking->kendaraan->merk ?? '-') . ' ' . ($booking->kendaraan->model ?? '') }}
                ({{ $booking->kendaraan->tahun ?? '-' }})</td>
        </tr>
        <tr>
            <td class="lbl">Teknisi</td>
            <td class="val">{{ $booking->penugasanTeknisi->first()?->teknisi?->nama ?? '-' }}</td>
            <td class="lbl">Layanan</td>
            <td class="val">{{ $booking->layananServis->nama_layanan ?? '-' }}</td>
        </tr>
    </table>
    @if ($booking->catatan)
        <table class="dl" style="margin-top:4px">
            <tr>
                <td class="lbl">Keluhan Pelanggan</td>
                <td class="val">{{ $booking->catatan }}</td>
            </tr>
        </table>
    @endif
</div>

{{-- DIAGNOSIS --}}
@if ($diagnosis)
<div class="section">
    <div class="section-title">Hasil Diagnosis &amp; Tindakan Perbaikan</div>
    @if ($diagnosis->keluhan_pelanggan)
        <div style="margin-bottom:6px;font-size:10px"><strong>Keluhan:</strong> {{ $diagnosis->keluhan_pelanggan }}</div>
    @endif

    @if ($diagnosisItems->isNotEmpty())
    <table class="data">
        <thead>
            <tr>
                <th style="width:4%">#</th>
                <th style="width:28%">Kerusakan</th>
                <th style="width:35%">Tindakan Perbaikan</th>
                <th style="width:18%">Tarif Jasa</th>
                <th style="width:15%">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($diagnosisItems as $i => $item)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $item->nama_kerusakan }}</td>
                <td>{{ $item->tindakan_perbaikan ?? '-' }}</td>
                <td style="text-align:right">Rp {{ number_format($item->tarif_jasa, 0, ',', '.') }}</td>
                <td style="text-align:center">{{ $item->disetujui ? 'Disetujui' : 'Tidak' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    @if ($diagnosis->catatan_tambahan)
        <div style="margin-top:6px;font-size:10px"><strong>Catatan Teknisi:</strong> {{ $diagnosis->catatan_tambahan }}</div>
    @endif
</div>
@endif

{{-- SPAREPART --}}
@if ($penggunaan->isNotEmpty())
<div class="section">
    <div class="section-title">Sparepart yang Digunakan</div>
    <table class="data">
        <thead>
            <tr>
                <th style="width:5%">#</th>
                <th style="width:45%">Sparepart</th>
                <th style="width:12%">Jml</th>
                <th style="width:19%">Harga/pcs</th>
                <th style="width:19%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @php $totalSp = 0 @endphp
            @foreach ($penggunaan as $i => $p)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $p->nama_sparepart ?? '-' }}</td>
                <td style="text-align:center">{{ $p->jumlah }}</td>
                <td style="text-align:right">Rp {{ number_format($p->harga_satuan, 0, ',', '.') }}</td>
                <td style="text-align:right">Rp {{ number_format($p->subtotal, 0, ',', '.') }}</td>
            </tr>
            @php $totalSp += (float) $p->subtotal @endphp
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" style="text-align:right">Total Sparepart:</td>
                <td style="text-align:right">Rp {{ number_format($totalSp, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</div>
@endif

{{-- TAGIHAN --}}
@if ($tagihan)
<div class="section">
    <div class="section-title">Rincian Tagihan &amp; Pembayaran</div>
    <div class="total-box">
        <div class="total-row"><span>Biaya Jasa</span><span>Rp {{ number_format($tagihan->total_jasa, 0, ',', '.') }}</span></div>
        <div class="total-row"><span>Biaya Sparepart</span><span>Rp {{ number_format($tagihan->total_sparepart, 0, ',', '.') }}</span></div>
        @if ($tagihan->total_diskon > 0)
        <div class="total-row" style="color:#16a34a">
            <span>Diskon</span><span>- Rp {{ number_format($tagihan->total_diskon, 0, ',', '.') }}</span>
        </div>
        @endif
        <div class="total-row final">
            <span>TOTAL</span>
            <span>Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</span>
        </div>
    </div>

    @if ($pembayaran)
    <table class="dl" style="margin-top:8px">
        <tr>
            <td class="lbl">Status Pembayaran</td>
            <td class="val"><span class="badge-lunas">LUNAS</span></td>
        </tr>
        <tr>
            <td class="lbl">Metode</td>
            <td class="val">{{ $pembayaran->nama_metode ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Diverifikasi Oleh</td>
            <td class="val">{{ $pembayaran->nama_verifikator ?? 'Sistem' }}</td>
        </tr>
        <tr>
            <td class="lbl">Tanggal Lunas</td>
            <td class="val">{{ $pembayaran->verified_at ? \Carbon\Carbon::parse($pembayaran->verified_at)->format('d M Y H:i') : '-' }}</td>
        </tr>
    </table>
    @else
    <div style="margin-top:8px"><span class="badge-pending">{{ strtoupper(str_replace('_', ' ', $tagihan->status)) }}</span></div>
    @endif
</div>
@endif

{{-- TTD --}}
<div class="ttd-area">
    <div class="ttd-cell">
        Pelanggan<br>
        <div class="ttd-box">{{ $booking->pelanggan->nama ?? '___________' }}</div>
    </div>
    <div class="ttd-cell">
        Teknisi<br>
        <div class="ttd-box">{{ $booking->penugasanTeknisi->first()?->teknisi?->nama ?? '___________' }}</div>
    </div>
    <div class="ttd-cell">
        Petugas Cabang<br>
        <div class="ttd-box">{{ $booking->cabang->nama_cabang ?? '___________' }}</div>
    </div>
</div>

<div class="footer">
    Dicetak oleh sistem BengkelServis pada {{ now()->format('d M Y H:i:s') }} —
    Dokumen ini sah tanpa tanda tangan basah.
</div>

</body>
</html>
