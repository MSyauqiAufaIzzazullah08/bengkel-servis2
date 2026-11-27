@extends('layouts.app')

@section('title', 'Tambah Pembayaran')

@section('breadcrumb')
    <span>Keuangan</span>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <a href="/pembayaran">Daftar Pembayaran</a>
    <i class="fas fa-chevron-right" style="font-size:0.65rem"></i>
    <span class="breadcrumb-current">Tambah</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Tambah Pembayaran</h1>
        <p class="page-subtitle">Catat pembayaran untuk Booking Servis bengkel</p>
    </div>
    <a href="/pembayaran" class="btn btn-secondary">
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
                    <li style="font-size:0.875rem">{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

{{-- Informasi scope menu ini --}}
<div class="alert alert-info" style="margin-bottom:20px">
    <i class="fas fa-info-circle alert-icon"></i>
    <div>
        Menu ini untuk pembayaran <strong>Booking Servis</strong> bengkel.
        Pembayaran <strong>Home Service</strong> dikelola di menu
        <a href="{{ route('pembayaran-home-service.index') }}">Pembayaran Home Service</a>.
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-credit-card"
               style="color:var(--color-accent);margin-right:6px"></i>
            Form Pembayaran Booking Servis
        </h3>
    </div>

    <div class="card-body">
        <form action="/pembayaran" method="POST" id="formPembayaran">
            @csrf

            {{-- Booking Servis — satu-satunya sumber transaksi yang didukung --}}
            <div class="form-group">
                <label class="form-label">
                    Booking Servis <span style="color:red">*</span>
                </label>
                <select name="id_booking" id="id_booking" class="form-control" required>
                    <option value="">-- Pilih Booking --</option>
                    @foreach ($booking as $b)
                        <option
                            value="{{ $b->id_booking }}"
                            data-harga="{{ $b->layananServis->harga ?? 0 }}"
                            {{ old('id_booking') == $b->id_booking ? 'selected' : '' }}>
                            #{{ $b->id_booking }} — {{ $b->pelanggan->nama ?? '-' }}
                            ({{ $b->layananServis->nama_layanan ?? '-' }},
                            Rp {{ number_format($b->layananServis->harga ?? 0, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
                @if ($booking->isEmpty())
                    <small style="color:var(--color-text-muted)">
                        Belum ada booking dengan status Completed yang menunggu pembayaran.
                    </small>
                @endif
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">
                        Metode Pembayaran <span style="color:red">*</span>
                    </label>
                    <select name="metode_pembayaran_id" class="form-control" required>
                        <option value="">-- Pilih Metode --</option>
                        @foreach ($metode as $m)
                            <option value="{{ $m->id_metode }}"
                                {{ old('metode_pembayaran_id') == $m->id_metode ? 'selected' : '' }}>
                                {{ $m->nama_metode }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Promo</label>
                    <select name="id_promo" id="id_promo" class="form-control">
                        <option value="">-- Tanpa Promo --</option>
                        @foreach ($promo as $p)
                            <option
                                value="{{ $p->id_promo }}"
                                data-jenis="{{ strtolower($p->jenis_diskon) }}"
                                data-nilai="{{ $p->nilai_diskon }}"
                                data-minimal="{{ $p->minimal_transaksi }}"
                                data-mulai="{{ $p->periode_mulai }}"
                                data-selesai="{{ $p->periode_selesai }}"
                                data-kuota="{{ $p->kuota }}"
                                {{ old('id_promo') == $p->id_promo ? 'selected' : '' }}>
                                {{ $p->kode_promo }} — {{ ucfirst($p->jenis_diskon) }}
                                {{ strtolower($p->jenis_diskon) === 'persen'
                                    ? $p->nilai_diskon . '%'
                                    : 'Rp ' . number_format($p->nilai_diskon, 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">
                        Jumlah Bayar (Rp) <span style="color:red">*</span>
                    </label>
                    <input
                        type="number"
                        name="jumlah"
                        id="jumlah"
                        class="form-control"
                        value="{{ old('jumlah', '') }}"
                        min="0"
                        step="0.01"
                        placeholder="Pilih booking terlebih dahulu"
                        required
                        readonly>
                    <small style="color:var(--color-text-muted)">
                        Nominal dihitung otomatis dari booking dan promo.
                    </small>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Status <span style="color:red">*</span>
                    </label>
                    <select name="status" class="form-control" required>
                        <option value="">-- Pilih Status --</option>
                        @foreach (['menunggu', 'lunas', 'gagal'] as $s)
                            <option value="{{ $s }}"
                                {{ old('status') == $s ? 'selected' : '' }}>
                                {{ ucfirst($s) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div id="rincianPembayaran"
                 style="display:none;padding:16px;margin-bottom:20px;border:1px solid var(--color-border,#ddd);border-radius:8px">
                <h4 style="margin:0 0 12px">Rincian Pembayaran</h4>

                <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:8px">
                    <span>Harga layanan</span>
                    <strong id="hargaAwal">Rp0</strong>
                </div>

                <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:8px">
                    <span>Diskon promo</span>
                    <strong id="nilaiPotongan">Rp0</strong>
                </div>

                <div style="display:flex;justify-content:space-between;gap:12px;padding-top:10px;border-top:1px solid var(--color-border,#ddd)">
                    <span>Total pembayaran</span>
                    <strong id="totalAkhir" style="color:var(--color-accent)">Rp0</strong>
                </div>

                <p id="pesanPromo" style="margin:10px 0 0;font-size:0.875rem"></p>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal Bayar</label>
                    <input type="date" name="tanggal_bayar" class="form-control"
                           value="{{ old('tanggal_bayar') }}">
                </div>

                <div class="form-group">
                    <label class="form-label">
                        Bukti Pembayaran
                        <small style="color:var(--color-text-muted)">(URL/nomor referensi)</small>
                    </label>
                    <input type="text" name="bukti_pembayaran" class="form-control"
                           value="{{ old('bukti_pembayaran') }}" placeholder="Opsional">
                </div>
            </div>

            <div style="display:flex;gap:12px;margin-top:8px">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
                <a href="/pembayaran" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bookingSelect = document.getElementById('id_booking');
    const promoSelect   = document.getElementById('id_promo');
    const jumlahInput   = document.getElementById('jumlah');
    const rincian       = document.getElementById('rincianPembayaran');
    const hargaAwalEl   = document.getElementById('hargaAwal');
    const potonganEl    = document.getElementById('nilaiPotongan');
    const totalEl       = document.getElementById('totalAkhir');
    const pesanPromo    = document.getElementById('pesanPromo');

    const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    function hitungPembayaran() {
        const opsiBooking = bookingSelect.options[bookingSelect.selectedIndex];
        const harga = bookingSelect.value ? Number(opsiBooking.dataset.harga || 0) : 0;

        if (!bookingSelect.value) {
            jumlahInput.value = '';
            rincian.style.display = 'none';
            return;
        }

        if (harga <= 0) {
            jumlahInput.value = '';
            rincian.style.display = 'block';
            hargaAwalEl.textContent = '-';
            potonganEl.textContent  = '-';
            totalEl.textContent     = '-';
            pesanPromo.textContent  = 'Harga layanan tidak tersedia.';
            pesanPromo.style.color  = '#dc2626';
            return;
        }

        let potongan = 0;
        let pesan    = '';
        let valid    = true;

        if (promoSelect.value) {
            const p       = promoSelect.options[promoSelect.selectedIndex];
            const jenis   = (p.dataset.jenis || '').toLowerCase();
            const nilai   = Number(p.dataset.nilai   || 0);
            const minimal = Number(p.dataset.minimal || 0);
            const mulai   = p.dataset.mulai;
            const selesai = p.dataset.selesai;

            const now    = new Date();
            const hariIni = [
                now.getFullYear(),
                String(now.getMonth() + 1).padStart(2, '0'),
                String(now.getDate()).padStart(2, '0')
            ].join('-');

            if (harga < minimal) {
                valid = false;
                pesan = 'Minimal transaksi promo: ' + rupiah(minimal) + '.';
            } else if ((mulai && hariIni < mulai) || (selesai && hariIni > selesai)) {
                valid = false;
                pesan = 'Promo belum berlaku atau sudah kedaluwarsa.';
            } else if (jenis === 'persen') {
                potongan = harga * nilai / 100;
                pesan    = 'Diskon ' + nilai + '% diterapkan.';
            } else if (jenis === 'nominal') {
                potongan = nilai;
                pesan    = 'Potongan ' + rupiah(nilai) + ' diterapkan.';
            } else {
                valid = false;
                pesan = 'Jenis promo tidak dikenali.';
            }
        }

        if (!valid) {
            jumlahInput.value = '';
            rincian.style.display = 'block';
            hargaAwalEl.textContent = rupiah(harga);
            potonganEl.textContent  = '-';
            totalEl.textContent     = '-';
            pesanPromo.textContent  = pesan;
            pesanPromo.style.color  = '#dc2626';
            return;
        }

        potongan = Math.min(potongan, harga);
        const total = Math.max(0, harga - potongan);

        jumlahInput.value = total.toFixed(2);
        rincian.style.display   = 'block';
        hargaAwalEl.textContent = rupiah(harga);
        potonganEl.textContent  = rupiah(potongan);
        totalEl.textContent     = rupiah(total);
        pesanPromo.textContent  = pesan || 'Tidak menggunakan promo.';
        pesanPromo.style.color  = '#15803d';
    }

    bookingSelect.addEventListener('change', hitungPembayaran);
    promoSelect.addEventListener('change', hitungPembayaran);

    // Hitung saat halaman load (ketika ada old input)
    hitungPembayaran();
});
</script>
@endsection
