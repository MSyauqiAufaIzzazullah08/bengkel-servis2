@extends('layouts.app')

@section('title', 'Kategori Sparepart')

@section('breadcrumb')
    <span>Inventaris</span>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Kategori Sparepart</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Kategori Sparepart</h1>
        <p class="page-subtitle">Kelola kategori untuk pengelompokan inventaris sparepart</p>
    </div>
    <a href="{{ route('kategori-sparepart.create') }}" class="btn btn-primary">
        <i class="fas fa-plus"></i> Tambah Kategori
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success" style="margin-bottom:20px">
        <i class="fas fa-check-circle alert-icon"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

<div class="card">
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Sparepart</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kategori as $i => $k)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td style="font-weight:600">{{ $k->nama_kategori }}</td>
                        <td style="font-size:.875rem;color:var(--color-text-muted)">{{ $k->deskripsi ?? '—' }}</td>
                        <td>{{ $k->spare_part_count ?? $k->sparePart->count() }}</td>
                        <td>
                            <div class="actions-cell">
                                <a href="{{ route('kategori-sparepart.edit', $k->id_kategori) }}"
                                   class="btn btn-accent btn-sm btn-icon" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('kategori-sparepart.destroy', $k->id_kategori) }}"
                                      method="POST" style="display:inline"
                                      onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="table-empty">
                                <i class="fas fa-tags"></i>
                                <p>Belum ada kategori sparepart.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
