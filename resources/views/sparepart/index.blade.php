@extends('layouts.app')

@section('title', 'Master Data Sparepart')

@section('breadcrumb')
    <span>Inventaris</span>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Master Sparepart</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Master Data Sparepart</h1>
        <p class="page-subtitle">Daftar sparepart yang tersedia sebagai inventaris bengkel</p>
    </div>
    @if ((int) session('role_id') === 1)
        <a href="{{ route('sparepart.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Sparepart
        </a>
    @endif
</div>

@if (session('success'))
    <div class="alert alert-success" style="margin-bottom:20px">
        <i class="fas fa-check-circle alert-icon"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

{{-- Info Admin Cabang --}}
@if ((int) session('role_id') === 2)
    <div class="alert alert-info" style="margin-bottom:20px">
        <i class="fas fa-info-circle alert-icon"></i>
        <div>
            Ini adalah daftar master sparepart seluruh sistem.
            Untuk mengelola stok di cabang Anda, gunakan menu
            <a href="{{ route('gudang.index') }}">Gudang Sparepart</a>.
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-cogs" style="color:var(--color-accent);margin-right:6px"></i>
            Daftar Sparepart
            <span class="badge badge-primary" style="margin-left:8px;font-size:.75rem">
                {{ $spareParts->total() }} item
            </span>
        </h3>
        <div class="search-input-wrapper" style="max-width:280px">
            <i class="fas fa-search"></i>
            <input type="text" id="cariSparepart" class="search-input"
                   placeholder="Cari nama, kategori...">
        </div>
    </div>

    <div class="table-container">
        <table class="table" id="tabelSparepart">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama</th>
                    <th>Kode</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok (Global)</th>
                    <th>Satuan</th>
                    @if ((int) session('role_id') === 1)
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($spareParts as $i => $sp)
                    <tr>
                        <td>{{ $spareParts->firstItem() + $i }}</td>
                        <td style="font-weight:600">{{ $sp->nama }}</td>
                        <td style="font-size:.82rem;color:var(--color-text-muted)">
                            {{ $sp->kode ?? '—' }}
                        </td>
                        <td>{{ $sp->kategori->nama_kategori ?? '—' }}</td>
                        <td>Rp {{ number_format($sp->harga, 0, ',', '.') }}</td>
                        <td>{{ $sp->stok }}</td>
                        <td>{{ $sp->satuan ?? 'pcs' }}</td>
                        @if ((int) session('role_id') === 1)
                            <td>
                                <div class="actions-cell">
                                    <a href="{{ route('sparepart.edit', $sp->id_sparepart) }}"
                                       class="btn btn-accent btn-sm btn-icon" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('sparepart.destroy', $sp->id_sparepart) }}"
                                          method="POST" style="display:inline"
                                          onsubmit="return confirm('Hapus sparepart ini? Pastikan tidak ada stok cabang atau penggunaan aktif.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ (int) session('role_id') === 1 ? 8 : 7 }}">
                            <div class="table-empty">
                                <i class="fas fa-cogs"></i>
                                <p>Belum ada data sparepart.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex justify-between align-center">
        <span class="text-xs text-muted">
            Halaman {{ $spareParts->currentPage() }} dari {{ $spareParts->lastPage() }}
        </span>
        {{ $spareParts->links() }}
    </div>
</div>
@endsection

@section('scripts')
<script>
const inputCari = document.getElementById('cariSparepart');
if (inputCari) {
    inputCari.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#tabelSparepart tbody tr').forEach(function (tr) {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
</script>
@endsection
