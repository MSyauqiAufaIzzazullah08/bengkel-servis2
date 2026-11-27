@extends('layouts.app')

@section('title', 'Edit Kategori Sparepart')

@section('breadcrumb')
    <a href="{{ route('kategori-sparepart.index') }}">Kategori Sparepart</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Edit</span>
@endsection

@section('content')
<div class="page-header">
    <div><h1 class="page-title">Edit Kategori</h1></div>
    <a href="{{ route('kategori-sparepart.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Kembali
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger" style="margin-bottom:20px">
        @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

<div class="card">
    <div class="card-body">
        <form action="{{ route('kategori-sparepart.update', $kategori->id_kategori) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label class="form-label">Nama Kategori <span style="color:red">*</span></label>
                <input type="text" name="nama_kategori" class="form-control"
                       value="{{ old('nama_kategori', $kategori->nama_kategori) }}" required>
            </div>
            <div class="form-group">
                <label class="form-label">Deskripsi</label>
                <textarea name="deskripsi" class="form-control" rows="2">{{ old('deskripsi', $kategori->deskripsi ?? '') }}</textarea>
            </div>
            <div style="display:flex;gap:12px;margin-top:8px">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
                <a href="{{ route('kategori-sparepart.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
