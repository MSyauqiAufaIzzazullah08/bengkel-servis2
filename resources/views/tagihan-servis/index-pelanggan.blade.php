<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tagihan Servis Saya | BengkelServis</title>
    <style>
        :root { --navy:#102B55; --orange:#F5A623; --bg:#F4F7FC; --border:#DCE4EF; }
        * { box-sizing:border-box; margin:0; padding:0 }
        body { font-family:Arial,sans-serif; background:var(--bg); color:#172033; line-height:1.6 }
        header { background:#fff; border-bottom:1px solid var(--border); padding:16px 6%; display:flex; align-items:center; justify-content:space-between }
        .logo { color:var(--navy); font-size:20px; font-weight:800; text-decoration:none }
        .logo span { color:var(--orange) }
        .container { max-width:1000px; margin:30px auto; padding:0 20px }
        .page-title { font-size:1.5rem; font-weight:700; color:var(--navy); margin-bottom:20px }
        .card { background:#fff; border-radius:12px; border:1px solid var(--border); padding:24px; margin-bottom:16px; box-shadow:0 2px 8px rgba(0,0,0,.04) }
        .badge { display:inline-block; padding:3px 10px; border-radius:999px; font-size:.75rem; font-weight:600 }
        .badge-siap_bayar  { background:#fef9c3; color:#92400e }
        .badge-menunggu_verifikasi { background:#dbeafe; color:#1e40af }
        .badge-lunas        { background:#dcfce7; color:#166534 }
        .badge-dibatalkan   { background:#fee2e2; color:#991b1b }
        .btn { display:inline-flex; align-items:center; gap:6px; padding:9px 16px; border-radius:8px; font-size:.85rem; font-weight:600; text-decoration:none; cursor:pointer; border:none }
        .btn-primary { background:var(--navy); color:#fff }
        .btn-outline { background:#fff; color:var(--navy); border:1px solid var(--border) }
        .alert-success { background:#dcfce7; border:1px solid #86efac; color:#166534; padding:12px 16px; border-radius:8px; margin-bottom:16px }
        table { width:100%; border-collapse:collapse }
        th, td { padding:10px 12px; text-align:left; border-bottom:1px solid var(--border); font-size:.875rem }
        th { background:#f8fafc; font-weight:600; color:var(--navy) }
        .empty { text-align:center; padding:40px; color:#66758c }
    </style>
</head>
<body>
<header>
    <a href="/dashboard-pelanggan" class="logo">🔧 <span>Bengkel</span>Servis</a>
    <a href="/dashboard-pelanggan" style="color:var(--navy);font-size:.85rem">← Dashboard</a>
</header>
<main class="container">
    <h1 class="page-title">Tagihan Servis Saya</h1>

    @if (session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif

    @if ($tagihan->isEmpty())
        <div class="card">
            <div class="empty">
                <p style="font-size:1.1rem;font-weight:600;margin-bottom:8px">Belum ada tagihan servis.</p>
                <p>Tagihan akan muncul setelah servis selesai dan ditetapkan oleh bengkel.</p>
            </div>
        </div>
    @else
    <div class="card" style="padding:0;overflow:hidden">
        <table>
            <thead>
                <tr>
                    <th>No. Tagihan</th>
                    <th>Kendaraan</th>
                    <th>Layanan</th>
                    <th>Cabang</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tagihan as $t)
                    <tr>
                        <td style="font-weight:600">#{{ $t->id }}</td>
                        <td>
                            {{ $t->bookingServis->kendaraan->merk ?? '-' }}
                            {{ $t->bookingServis->kendaraan->model ?? '' }}
                            <div style="font-size:.75rem;color:#66758c">{{ $t->bookingServis->kendaraan->nopol ?? '' }}</div>
                        </td>
                        <td>{{ $t->bookingServis->layananServis->nama_layanan ?? '-' }}</td>
                        <td>{{ $t->bookingServis->cabang->nama_cabang ?? '-' }}</td>
                        <td style="font-weight:700">Rp {{ number_format($t->total_tagihan, 0, ',', '.') }}</td>
                        <td>
                            <span class="badge badge-{{ $t->status }}">
                                {{ str_replace('_', ' ', ucfirst($t->status)) }}
                            </span>
                        </td>
                        <td>
                            @if ($t->status === 'siap_bayar')
                                <a href="{{ route('pembayaran-servis.form', $t->id) }}" class="btn btn-primary" style="font-size:.78rem;padding:6px 12px">Bayar</a>
                            @elseif ($t->status === 'lunas')
                                @if ($t->pembayaranServis->first())
                                    <a href="{{ route('kuitansi.show', $t->pembayaranServis->first()->id) }}" class="btn btn-outline" style="font-size:.78rem;padding:6px 12px">Kuitansi</a>
                                @endif
                            @else
                                <a href="{{ route('tagihan-servis.show', $t->id) }}" class="btn btn-outline" style="font-size:.78rem;padding:6px 12px">Detail</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</main>
</body>
</html>
