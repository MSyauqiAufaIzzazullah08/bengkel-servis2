@extends('layouts.app')

@section('title', 'Stok Keluar')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Stok Keluar</h1>
        <p class="page-subtitle">Catat pengurangan stok (rusak, hilang, dipakai internal)</p>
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
        <h3 class="card-title"><i class="fas fa-minus-circle" style="color:#dc2626;margin-right:6px"></i> Kurangi Stok</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('gudang.stok-keluar') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Sparepart <span style="color:red">*</span></label>
                <select name="id_sparepart" class="form-control" required>
                    <option value="">— Pilih Sparepart —</option>
                    @foreach ($stokCabang as $sc)
                        <option value="{{ $sc->id_sparepart }}" data-stok="{{ $sc->stok }}">
                            {{ $sc->sparepart->nama ?? '?' }} — Stok: {{ $sc->stok }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Jumlah <span style="color:red">*</span></label>
                <input type="number" name="jumlah" class="form-control" required min="1" value="{{ old('jumlah') }}">
            </div>
            <div class="form-group">
                <label class="form-label">Alasan <span style="color:red">*</span></label>
                <input type="text" name="alasan" class="form-control" required value="{{ old('alasan') }}"
                       placeholder="Contoh: rusak, hilang, dipakai untuk display">
            </div>
            <button type="submit" class="btn btn-danger"><i class="fas fa-save"></i> Simpan</button>
        </form>
    </div>
</div>
@endsection
