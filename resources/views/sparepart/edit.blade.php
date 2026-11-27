@extends('layouts.app')

@section('title', 'Edit Sparepart')

@section('breadcrumb')
    <span>Inventaris</span>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <a href="{{ route('sparepart.index') }}">Master Sparepart</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Edit</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Edit Sparepart</h1>
        <p class="page-subtitle">Ubah data: {{ $sparePart->nama }}</p>
    </div>
    <a href="{{ route('sparepart.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px">
        <i class="fas fa-times-circle alert-icon"></i>
        <div>
            <div class="alert-title">Terjadi kesalahan:</div>
            <ul style="margin:4px 0 0 16px;padding:0">
                @foreach ($errors->all() as $error)
                    <li style="font-size:.875rem">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-cogs" style="color:var(--color-accent);margin-right:6px"></i>
            Form Edit Sparepart
        </h3>
    </div>
    <div class="card-body">
        <form action="{{ route('sparepart.update', $sparePart->id_sparepart) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                <div class="form-group">
                    <label class="form-label">Nama Sparepart <span style="color:red">*</span></label>
                    <input type="text" name="nama" class="form-control"
                           value="{{ old('nama', $sparePart->nama) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Kode SKU</label>
                    <input type="text" name="kode" class="form-control"
                           value="{{ old('kode', $sparePart->kode ?? '') }}"
                           placeholder="Opsional, harus unik">
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori <span style="color:red">*</span></label>
                    <select name="kategori_id" class="form-control" required>
                        <option value="">— Pilih Kategori —</option>
                        @foreach ($kategori as $k)
                            <option value="{{ $k->id_kategori }}"
                                {{ old('kategori_id', $sparePart->kategori_id) == $k->id_kategori ? 'selected' : '' }}>
                                {{ $k->nama_kategori }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Satuan</label>
                    <input type="text" name="satuan" class="form-control"
                           value="{{ old('satuan', $sparePart->satuan ?? 'pcs') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Harga Satuan (Rp) <span style="color:red">*</span></label>
                    <input type="number" name="harga" class="form-control"
                           value="{{ old('harga', $sparePart->harga) }}" required min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <input type="text" name="deskripsi" class="form-control"
                           value="{{ old('deskripsi', $sparePart->deskripsi ?? '') }}">
                </div>
            </div>

            <div style="display:flex;gap:12px;margin-top:8px">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update
                </button>
                <a href="{{ route('sparepart.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
