@extends('layouts.app')

@section('title', 'Penyesuaian Stok')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Penyesuaian Stok</h1>
        <p class="page-subtitle">Stock opname — sesuaikan stok sistem dengan stok fisik</p>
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
        <h3 class="card-title"><i class="fas fa-balance-scale" style="color:var(--color-accent);margin-right:6px"></i> Penyesuaian Stok Opname</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('gudang.penyesuaian') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Sparepart <span style="color:red">*</span></label>
                <select name="id_sparepart" class="form-control" required>
                    <option value="">— Pilih Sparepart —</option>
                    @foreach ($stokCabang as $sc)
                        <option value="{{ $sc->id_sparepart }}" data-stok="{{ $sc->stok }}">
                            {{ $sc->sparepart->nama ?? '?' }}
                            — Stok sistem: {{ $sc->stok }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Stok Aktual (hasil opname) <span style="color:red">*</span></label>
                <input type="number" name="stok_aktual" class="form-control" required min="0" value="{{ old('stok_aktual') }}">
                <small style="color:var(--color-text-muted)">Isi dengan jumlah fisik yang terhitung</small>
            </div>
            <div class="form-group">
                <label class="form-label">Alasan <span style="color:red">*</span></label>
                <input type="text" name="alasan" class="form-control" required value="{{ old('alasan') }}"
                       placeholder="Contoh: stock opname bulanan, koreksi selisih">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Penyesuaian</button>
        </form>
    </div>
</div>
@endsection
