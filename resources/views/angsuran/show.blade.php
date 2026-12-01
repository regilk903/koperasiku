@extends('layouts.app')
@section('title', 'Detail Angsuran')
@section('page-title', 'Detail Angsuran')

@section('content')
@php
    $rp2 = fn ($n) => 'Rp ' . number_format((float) $n, 2, ',', '.');
    $canManage = in_array(auth()->user()->role, ['admin', 'bendahara'], true);
    $sisa = $angsuran->sisa_tagihan;
    $sisaInput = number_format($sisa, 2, '.', '');
    $terlambat = $angsuran->status !== 'lunas' && $angsuran->jatuh_tempo->isBefore(today());
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Detail Angsuran Pinjaman</h3>
    </div>

    <div class="card-body">
        <h5>Informasi Anggota</h5>
        <table class="table table-bordered">
            <tr>
                <th width="30%">Nama Anggota</th>
                <td>{{ $angsuran->pinjaman->anggota->nama_anggota }} ({{ $angsuran->pinjaman->anggota->nomor_anggota }})</td>
            </tr>
            <tr>
                <th>Nomor Pinjaman</th>
                <td><a href="{{ route('pinjaman.show', $angsuran->pinjaman_id) }}">#{{ $angsuran->pinjaman_id }}</a></td>
            </tr>
            <tr>
                <th>Angsuran Ke</th>
                <td>{{ $angsuran->angsuran_ke }} dari {{ $angsuran->pinjaman->tenor_bulan }}</td>
            </tr>
            <tr>
                <th>Jatuh Tempo</th>
                <td>
                    {{ $angsuran->jatuh_tempo->format('d-m-Y') }}
                    @if($terlambat)
                        <span class="badge badge-danger ml-1">Terlambat</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Status</th>
                <td>
                    @if($angsuran->status === 'lunas')
                        <span class="badge badge-success">Lunas</span>
                    @elseif($angsuran->status === 'sebagian')
                        <span class="badge badge-info">Dibayar Sebagian</span>
                    @else
                        <span class="badge badge-warning">Belum Bayar</span>
                    @endif
                </td>
            </tr>
        </table>

        <h5 class="mt-4">Informasi Tagihan</h5>
        <table class="table table-bordered">
            <tr><th width="30%">Pokok</th><td>{{ $rp2($angsuran->pokok) }}</td></tr>
            <tr><th>Bunga</th><td>{{ $rp2($angsuran->bunga) }}</td></tr>
            <tr><th>Total Tagihan</th><td><strong>{{ $rp2($angsuran->total_tagihan) }}</strong></td></tr>
            <tr><th>Total Dibayar</th><td>{{ $rp2($angsuran->total_dibayar) }}</td></tr>
            <tr><th>Sisa Tagihan</th><td class="text-danger"><strong>{{ $rp2($sisa) }}</strong></td></tr>
        </table>

        {{-- Form pembayaran (hanya admin/bendahara) --}}
        @if($canManage && $angsuran->status !== 'lunas' && $angsuran->pinjaman->status === 'dicairkan')
            <div class="card card-success card-outline mt-4">
                <div class="card-header">
                    <h3 class="card-title">Form Pembayaran Angsuran</h3>
                </div>

                <form action="{{ route('angsuran.pay', $angsuran->id) }}" method="POST">
                    @csrf

                    <div class="card-body">
                        <div class="form-group">
                            <label>Jumlah Pembayaran (Rp)</label>
                            <input type="number" name="jumlah_bayar"
                                   class="form-control @error('jumlah_bayar') is-invalid @enderror"
                                   min="0.01" max="{{ $sisaInput }}" step="0.01"
                                   value="{{ old('jumlah_bayar', $sisaInput) }}" required>
                            @error('jumlah_bayar') <span class="invalid-feedback">{{ $message }}</span> @enderror
                            <small class="text-muted">Boleh dibayar sebagian. Maksimal sebesar sisa tagihan. Pembayaran dialokasikan ke bunga terlebih dahulu, lalu pokok.</small>
                        </div>

                        <div class="form-group">
                            <label>Tanggal Pembayaran</label>
                            <input type="date" name="tanggal_bayar"
                                   class="form-control @error('tanggal_bayar') is-invalid @enderror"
                                   value="{{ old('tanggal_bayar', today()->format('Y-m-d')) }}"
                                   max="{{ today()->format('Y-m-d') }}" required>
                            @error('tanggal_bayar') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group">
                            <label>Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan') }}</textarea>
                        </div>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-success" onclick="return confirm('Simpan pembayaran ini?')">
                            <i class="fas fa-money-bill-wave"></i> Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Riwayat Pembayaran --}}
        <div class="card card-outline card-info mt-4">
            <div class="card-header">
                <h3 class="card-title">Riwayat Pembayaran</h3>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Kode Pembayaran</th>
                                <th>Tanggal</th>
                                <th>Jumlah</th>
                                <th>Alokasi Pokok</th>
                                <th>Alokasi Bunga</th>
                                <th>Petugas</th>
                                <th>Keterangan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($angsuran->pembayarans as $index => $pembayaran)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $pembayaran->kode_pembayaran }}</td>
                                    <td>{{ $pembayaran->tanggal_bayar->format('d-m-Y') }}</td>
                                    <td>{{ $rp2($pembayaran->jumlah_bayar) }}</td>
                                    <td>{{ $rp2($pembayaran->pokok_dibayar) }}</td>
                                    <td>{{ $rp2($pembayaran->bunga_dibayar) }}</td>
                                    <td>{{ $pembayaran->petugas->name ?? '-' }}</td>
                                    <td>{{ $pembayaran->keterangan ?? '-' }}</td>
                                    <td>
                                        <a href="{{ route('laporan.kwitansi', $pembayaran->id) }}"
                                           class="btn btn-danger btn-sm" target="_blank">
                                            <i class="fas fa-file-pdf"></i> Kwitansi
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">Belum ada pembayaran.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <a href="{{ route('angsuran.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        <a href="{{ route('pinjaman.show', $angsuran->pinjaman_id) }}" class="btn btn-outline-primary">
            Lihat Pinjaman
        </a>
    </div>
</div>
@endsection