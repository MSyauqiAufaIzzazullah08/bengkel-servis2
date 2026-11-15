@extends('layouts.app')

@section('title', 'Form Pembayaran Servis')

@section('breadcrumb')
    <a href="{{ route('tagihan-servis.index') }}">Tagihan Servis</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <a href="{{ route('tagihan-servis.show', $tagihan->id) }}">Detail Tagihan</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Pembayaran</span>
@endsection

@section('content')
<div class="page-header">
    <h1 class="page-title">Form Pembayaran Servis</h1>
    <a href="{{ route('tagihan-servis.show', $tagihan->id) }}" class="btn btn-outline-secondary">Kembali</a>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $booking   = optional($tagihan->bookingServis);
    $pelanggan = optional($booking->pelanggan);
    $kendaraan = optional($booking->kendaraan);
    $cabang    = optional($booking->cabang);
@endphp

<div class="row">
    <div class="col-md-5">
        <div class="card mb-4">
            <div class="card-header">Ringkasan Tagihan</div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr><th>No. Booking</th><td>{{ $booking->id_booking ?? '-' }}</td></tr>
                    <tr><th>Pelanggan</th><td>{{ $pelanggan->nama ?? '-' }}</td></tr>
                    <tr><th>Kendaraan</th><td>{{ $kendaraan->merk ?? '' }} {{ $kendaraan->model ?? '' }} — {{ $kendaraan->nopol ?? '-' }}</td></tr>
                    <tr><th>Cabang</th><td>{{ $cabang->nama_cabang ?? '-' }}</td></tr>
                    <tr class="table-active">
                        <th><strong>Total Tagihan</strong></th>
                        <td><strong>Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</strong></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card">
            <div class="card-header">Detail Pembayaran</div>
            <div class="card-body">
                <form action="{{ route('pembayaran-servis.store') }}" method="POST">
                    @csrf

                    <input type="hidden" name="tagihan_id" value="{{ $tagihan->id }}">
                    <input type="hidden" name="idempotency_key" id="idempotencyKey" value="{{ $idempotencyKey }}">

                    <div class="form-group mb-3">
                        <label for="id_metode">Metode Pembayaran <span class="text-danger">*</span></label>
                        <select name="id_metode" id="id_metode" class="form-control" required>
                            <option value="">— Pilih Metode —</option>
                            @foreach ($metodePembayaran as $metode)
                                <option value="{{ $metode->id_metode }}"
                                    data-nama="{{ strtolower($metode->nama_metode) }}"
                                    {{ old('id_metode') == $metode->id_metode ? 'selected' : '' }}>
                                    {{ $metode->nama_metode }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-3" id="fieldBukti" style="display:none">
                        <label for="bukti">Nomor Referensi / URL Bukti Transfer</label>
                        <input type="text" name="bukti" id="bukti" class="form-control"
                               value="{{ old('bukti') }}" maxlength="255"
                               placeholder="Masukkan nomor referensi atau URL bukti pembayaran">
                        <small class="form-text text-muted">Wajib diisi untuk pembayaran QRIS atau Transfer Bank.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label for="catatan">Catatan (opsional)</label>
                        <textarea name="catatan" id="catatan" class="form-control" rows="3"
                                  placeholder="Catatan pembayaran...">{{ old('catatan') }}</textarea>
                    </div>

                    <div class="alert alert-info" style="font-size:0.85rem">
                        <i class="fas fa-info-circle"></i>
                        Nominal pembayaran diambil otomatis dari tagihan:
                        <strong>Rp {{ number_format($tagihan->total_tagihan, 0, ',', '.') }}</strong>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-check-circle"></i> Proses Pembayaran
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.getElementById('id_metode').addEventListener('change', function () {
        var selectedOption = this.options[this.selectedIndex];
        var nama = selectedOption ? (selectedOption.dataset.nama || '') : '';
        var fieldBukti = document.getElementById('fieldBukti');
        var inputBukti = document.getElementById('bukti');

        var isTunai = (this.value === '1') || nama.includes('tunai');

        if (isTunai) {
            fieldBukti.style.display = 'none';
            inputBukti.removeAttribute('required');
        } else {
            fieldBukti.style.display = 'block';
        }
    });
</script>
@endsection
