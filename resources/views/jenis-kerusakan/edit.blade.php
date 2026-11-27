@extends('layouts.app')

@section('title', 'Edit Jenis Kerusakan')

@section('breadcrumb')
    <a href="{{ route('jenis-kerusakan.index') }}">Jenis Kerusakan</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Edit</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Edit Jenis Kerusakan</h1>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    </div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form action="{{ route('jenis-kerusakan.update', $jenisKerusakan->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Kerusakan <span class="text-danger">*</span></label>
                <input type="text" name="nama_kerusakan" class="form-control @error('nama_kerusakan') is-invalid @enderror"
                       value="{{ old('nama_kerusakan', $jenisKerusakan->nama_kerusakan) }}" maxlength="150" required>
                @error('nama_kerusakan')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Kategori</label>
                <input type="text" name="kategori" class="form-control @error('kategori') is-invalid @enderror"
                       value="{{ old('kategori', $jenisKerusakan->kategori) }}" maxlength="100"
                       placeholder="Contoh: Mesin, Kelistrikan, Transmisi">
                @error('kategori')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Tarif Jasa (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="tarif_jasa" class="form-control @error('tarif_jasa') is-invalid @enderror"
                       value="{{ old('tarif_jasa', $jenisKerusakan->tarif_jasa) }}" min="0" step="1000" required>
                @error('tarif_jasa')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Deskripsi Kerusakan</label>
                <textarea name="deskripsi" class="form-control @error('deskripsi') is-invalid @enderror"
                          rows="3">{{ old('deskripsi', $jenisKerusakan->deskripsi) }}</textarea>
                @error('deskripsi')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Rekomendasi Tindakan</label>
                <textarea name="rekomendasi" class="form-control @error('rekomendasi') is-invalid @enderror"
                          rows="3">{{ old('rekomendasi', $jenisKerusakan->rekomendasi) }}</textarea>
                @error('rekomendasi')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <div class="form-check">
                    <input type="checkbox" name="status_aktif" id="status_aktif" class="form-check-input"
                           value="1" {{ old('status_aktif', $jenisKerusakan->status_aktif) ? 'checked' : '' }}>
                    <label class="form-check-label" for="status_aktif">Aktif</label>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
                <a href="{{ route('jenis-kerusakan.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
