@extends('layouts.app')

@section('title', 'Stok Masuk')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Stok Masuk</h1>
        <p class="page-subtitle">Catat penambahan stok sparepart</p>
    </div>
    <a href="{{ route('gudang.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px">
        @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@if (session('success'))
    <div class="alert alert-success" style="margin-bottom:20px">{{ session('success') }}</div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-plus-circle" style="color:#16a34a;margin-right:6px"></i> Tambah Stok Masuk</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('gudang.stok-masuk') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Sparepart <span style="color:red">*</span></label>
                <select name="id_sparepart" class="form-control" required>
                    <option value="">— Pilih Sparepart —</option>
                    @foreach ($spareparts as $sp)
                        <option value="{{ $sp->id_sparepart }}">
                            {{ $sp->nama }}
                            @if ($sp->kode) ({{ $sp->kode }}) @endif
                            — Rp {{ number_format($sp->harga, 0, ',', '.') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Jumlah <span style="color:red">*</span></label>
                <input type="number" name="jumlah" class="form-control" required min="1" value="{{ old('jumlah') }}">
            </div>
            <div class="form-group">
                <label class="form-label">Alasan / Keterangan</label>
                <input type="text" name="alasan" class="form-control" value="{{ old('alasan') }}"
                       placeholder="Contoh: pembelian dari supplier, retur, dll">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
        </form>
    </div>
</div>

@if ($stokCabang->isNotEmpty())
<div class="card" style="margin-top:20px">
    <div class="card-header">
        <h3 class="card-title">Stok Saat Ini di Cabang</h3>
    </div>
    <div class="table-container">
        <table class="table">
            <thead><tr><th>Sparepart</th><th>Stok</th><th>Minimum</th></tr></thead>
            <tbody>
                @foreach ($stokCabang as $sc)
                    <tr>
                        <td style="font-size:.85rem">{{ $sc->sparepart->nama ?? '?' }}</td>
                        <td>{{ $sc->stok }}</td>
                        <td>{{ $sc->stok_minimum }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
