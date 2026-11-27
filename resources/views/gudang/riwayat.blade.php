@extends('layouts.app')

@section('title', 'Riwayat Stok')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Riwayat Pergerakan Stok</h1>
        <p class="page-subtitle">Audit trail setiap perubahan stok sparepart</p>
    </div>
    <a href="{{ route('gudang.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

<form method="GET" style="margin-bottom:16px;display:flex;gap:.5rem;flex-wrap:wrap">
    <select name="id_sparepart" class="form-control" style="width:auto">
        <option value="">Semua Sparepart</option>
        @foreach ($spareparts as $sp)
            <option value="{{ $sp->id_sparepart }}" {{ request('id_sparepart') == $sp->id_sparepart ? 'selected' : '' }}>
                {{ $sp->nama }}
            </option>
        @endforeach
    </select>
    <select name="tipe" class="form-control" style="width:auto">
        <option value="">Semua Tipe</option>
        @foreach (['masuk','keluar','penyesuaian','koreksi'] as $t)
            <option value="{{ $t }}" {{ request('tipe') == $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-filter"></i> Filter</button>
</form>

<div class="card">
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Waktu</th>
                    <th>Sparepart</th>
                    <th>Cabang</th>
                    <th>Tipe</th>
                    <th>Jumlah</th>
                    <th>Sebelum</th>
                    <th>Sesudah</th>
                    <th>Alasan</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $m)
                    <tr>
                        <td style="color:var(--color-text-muted);font-size:.78rem">{{ $m->id }}</td>
                        <td style="font-size:.78rem;white-space:nowrap">{{ $m->created_at ? $m->created_at->format('d M Y H:i') : '-' }}</td>
                        <td style="font-size:.84rem">{{ $m->sparepart->nama ?? '?' }}</td>
                        <td style="font-size:.82rem">{{ $m->cabang->nama_cabang ?? '-' }}</td>
                        <td>
                            @php
                                $warna = match($m->tipe) {
                                    'masuk' => 'badge-success',
                                    'keluar' => 'badge-danger',
                                    'penyesuaian' => 'badge-warning',
                                    'koreksi' => 'badge-info',
                                    default => 'badge-secondary'
                                };
                            @endphp
                            <span class="badge {{ $warna }}">{{ ucfirst($m->tipe) }}</span>
                        </td>
                        <td style="font-weight:600;{{ $m->jumlah >= 0 ? 'color:#16a34a' : 'color:#dc2626' }}">
                            {{ $m->jumlah >= 0 ? '+' : '' }}{{ $m->jumlah }}
                        </td>
                        <td>{{ $m->stok_sebelum }}</td>
                        <td style="font-weight:600">{{ $m->stok_sesudah }}</td>
                        <td style="font-size:.78rem;max-width:200px">{{ $m->alasan ?? '-' }}</td>
                        <td style="font-size:.78rem">{{ $m->user->nama ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10"><div class="table-empty"><p>Belum ada riwayat pergerakan stok.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $movements->links() }}</div>
</div>
@endsection
