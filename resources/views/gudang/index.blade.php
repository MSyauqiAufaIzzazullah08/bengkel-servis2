@extends('layouts.app')

@section('title', 'Gudang Sparepart')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Gudang Sparepart</h1>
        <p class="page-subtitle">
            Stok sparepart per cabang
            @if ($filterCabang > 0)
                — Cabang: {{ $stokList->first()?->cabang->nama_cabang ?? '-' }}
            @else
                — Semua Cabang
            @endif
        </p>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap">
        @if ($roleId === 2)
            <a href="{{ route('gudang.stok-masuk') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Stok Masuk
            </a>
            <a href="{{ route('gudang.stok-keluar') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-minus"></i> Stok Keluar
            </a>
            <a href="{{ route('gudang.penyesuaian') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-balance-scale"></i> Penyesuaian
            </a>
        @endif
        <a href="{{ route('gudang.riwayat') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-history"></i> Riwayat
        </a>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success" style="margin-bottom:20px">
        <i class="fas fa-check-circle alert-icon"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

{{-- Filter cabang (Super Admin only) --}}
@if ($roleId === 1)
    <form method="GET" style="margin-bottom:16px">
        <label style="font-size:.85rem;font-weight:600;margin-right:8px">Filter Cabang:</label>
        <select name="cabang_id" onchange="this.form.submit()" class="form-control" style="display:inline-block;width:auto">
            <option value="0">— Semua Cabang —</option>
            @foreach ($cabangList as $c)
                <option value="{{ $c->id_cabang }}" {{ $filterCabang == $c->id_cabang ? 'selected' : '' }}>
                    {{ $c->nama_cabang }}
                </option>
            @endforeach
        </select>
    </form>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-warehouse" style="color:var(--color-accent);margin-right:6px"></i>
            Daftar Stok Sparepart
            <span class="badge badge-primary" style="margin-left:8px;font-size:.75rem">{{ $stokList->total() }} item</span>
        </h3>
    </div>

    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Sparepart</th>
                    <th>Kategori</th>
                    <th>Cabang</th>
                    <th>Stok</th>
                    <th>Min</th>
                    <th>Status</th>
                    @if ($roleId === 2)
                        <th>Atur Min</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($stokList as $index => $sc)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td style="font-size:.85rem">
                            {{ $sc->sparepart->nama ?? '-' }}
                            @if ($sc->sparepart->kode)
                                <div style="font-size:.72rem;color:var(--color-text-muted)">Kode: {{ $sc->sparepart->kode }}</div>
                            @endif
                        </td>
                        <td style="font-size:.82rem">{{ $sc->sparepart->kategori->nama_kategori ?? '-' }}</td>
                        <td style="font-size:.82rem">{{ $sc->cabang->nama_cabang ?? '-' }}</td>
                        <td style="font-weight:600">{{ $sc->stok }} {{ $sc->sparepart->satuan ?? 'pcs' }}</td>
                        <td>{{ $sc->stok_minimum }}</td>
                        <td>
                            @if ($sc->stok_rendah)
                                <span class="badge badge-danger">Stok Rendah!</span>
                            @elseif ($sc->stok == 0)
                                <span class="badge badge-secondary">Habis</span>
                            @else
                                <span class="badge badge-success">Aman</span>
                            @endif
                        </td>
                        @if ($roleId === 2)
                            <td>
                                <form method="POST" action="{{ route('gudang.set-stok-minimum') }}" style="display:flex;gap:4px">
                                    @csrf
                                    <input type="hidden" name="id_sparepart" value="{{ $sc->id_sparepart }}">
                                    <input type="number" name="stok_minimum" value="{{ $sc->stok_minimum }}"
                                           class="form-control" style="width:60px;font-size:.8rem;padding:2px 6px" min="0">
                                    <button type="submit" class="btn btn-sm" style="padding:2px 8px;font-size:.75rem">Set</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $roleId === 2 ? 8 : 7 }}">
                            <div class="table-empty">
                                <i class="fas fa-warehouse"></i>
                                <p>Belum ada data stok sparepart untuk cabang ini.
                                   Catat stok masuk untuk memulai.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $stokList->links() }}</div>
</div>
@endsection
