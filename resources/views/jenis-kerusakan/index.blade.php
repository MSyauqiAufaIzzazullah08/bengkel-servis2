@extends('layouts.app')

@section('title', 'Jenis Kerusakan')

@section('breadcrumb')
    <span class="breadcrumb-current">Jenis Kerusakan</span>
@endsection

@section('content')
<div class="page-header">
    <div class="page-header-content">
        <h1 class="page-title">Jenis Kerusakan</h1>
        <p class="page-subtitle">Kelola master data jenis kerusakan kendaraan</p>
    </div>
    <div class="page-header-actions">
        <a href="{{ route('jenis-kerusakan.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Jenis Kerusakan
        </a>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kerusakan</th>
                        <th>Kategori</th>
                        <th>Tarif Jasa</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td>{{ $data->firstItem() + $loop->index }}</td>
                            <td>
                                <strong>{{ $item->nama_kerusakan }}</strong>
                                @if ($item->deskripsi)
                                    <br><small class="text-muted">{{ Str::limit($item->deskripsi, 60) }}</small>
                                @endif
                            </td>
                            <td>{{ $item->kategori ?: '-' }}</td>
                            <td>Rp {{ number_format($item->tarif_jasa, 0, ',', '.') }}</td>
                            <td>
                                @if ($item->status_aktif)
                                    <span class="badge bg-success">Aktif</span>
                                @else
                                    <span class="badge bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('jenis-kerusakan.edit', $item->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('jenis-kerusakan.destroy', $item->id) }}"
                                      method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus jenis kerusakan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada data jenis kerusakan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end mt-3">
            {{ $data->links() }}
        </div>
    </div>
</div>
@endsection
