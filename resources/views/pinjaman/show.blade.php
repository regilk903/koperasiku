@extends('layouts.app')
@section('title', 'Detail Pinjaman')
@section('page-title', 'Detail Pinjaman')

@section('content')
@php
    $colors = [
        'diajukan' => 'warning', 'disetujui' => 'info', 'ditolak' => 'danger',
        'dicairkan' => 'primary', 'lunas' => 'success', 'dibatalkan' => 'secondary',
    ];
    $angsuranBadge = ['belum_bayar' => 'warning', 'sebagian' => 'info', 'lunas' => 'success'];
    $angsuranLabel = ['belum_bayar' => 'Belum Bayar', 'sebagian' => 'Sebagian', 'lunas' => 'Lunas'];
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $canManage = in_array(auth()->user()->role, ['admin', 'bendahara'], true);
    $pesanError = $errors->first('status') ?: ($errors->first('jumlah_disetujui') ?: $errors->first('angsuran'));
@endphp

@if($pesanError)
    <div class="alert alert-danger">{{ $pesanError }}</div>
@endif

<div class="card card-outline card-primary">
    <div class="card-header"><h3 class="card-title">Detail Pengajuan Pinjaman</h3></div>
    <div class="card-body">
        <table class="table table-bordered">
            <tr><th width="30%">Nama Anggota</th><td>{{ $pinjaman->anggota->nama_anggota }} ({{ $pinjaman->anggota->nomor_anggota }})</td></tr>
            <tr><th>Jumlah Pengajuan</th><td>{{ $rp($pinjaman->jumlah_pengajuan) }}</td></tr>
            <tr><th>Jumlah Disetujui</th><td>{{ $pinjaman->jumlah_disetujui !== null ? $rp($pinjaman->jumlah_disetujui) : '-' }}</td></tr>
            <tr><th>Bunga</th><td>{{ $pinjaman->bunga_persen + 0 }}% per tahun (flat)</td></tr>
            <tr><th>Tenor</th><td>{{ $pinjaman->tenor_bulan }} Bulan</td></tr>
            <tr><th>Tujuan</th><td>{{ $pinjaman->tujuan }}</td></tr>
            <tr>
                <th>Status</th>
                <td><span class="badge badge-{{ $colors[$pinjaman->status] ?? 'secondary' }}">{{ ucfirst($pinjaman->status) }}</span></td>
            </tr>
            <tr><th>Diproses Oleh</th><td>{{ $pinjaman->pengurus->name ?? '-' }}</td></tr>
            <tr><th>Waktu Persetujuan</th><td>{{ $pinjaman->approved_at?->format('d-m-Y H:i') ?? '-' }}</td></tr>
            <tr><th>Catatan Persetujuan</th><td>{{ $pinjaman->catatan_persetujuan ?? '-' }}</td></tr>
            <tr><th>Waktu Pencairan</th><td>{{ $pinjaman->disbursed_at?->format('d-m-Y H:i') ?? '-' }}</td></tr>
            <tr><th>Waktu Pelunasan</th><td>{{ $pinjaman->lunas_at?->format('d-m-Y H:i') ?? '-' }}</td></tr>
        </table>

        @if($canManage)
            <hr>

            {{-- Persetujuan & penolakan --}}
            @if($pinjaman->status === 'diajukan')
                <h5 class="text-success">Persetujuan Pengurus</h5>
                <form action="{{ route('pinjaman.approve', $pinjaman->id) }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>Jumlah Disetujui (Rp)</label>
                        <input type="number" name="jumlah_disetujui" class="form-control" min="1"
                               max="{{ $pinjaman->jumlah_pengajuan }}" step="0.01"
                               value="{{ old('jumlah_disetujui', $pinjaman->jumlah_pengajuan) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Catatan Persetujuan</label>
                        <textarea name="catatan_persetujuan" class="form-control" rows="2"></textarea>
                    </div>
                    <button class="btn btn-success" onclick="return confirm('Setujui pinjaman ini?')">
                        <i class="fas fa-check"></i> Setujui Pinjaman
                    </button>
                </form>

                <hr>
                <h5 class="text-danger">Tolak Pengajuan</h5>
                <form action="{{ route('pinjaman.reject', $pinjaman->id) }}" method="POST">
                    @csrf
                    <div class="form-group">
                        <label>Alasan Penolakan</label>
                        <textarea name="catatan_persetujuan" class="form-control @error('catatan_persetujuan') is-invalid @enderror" rows="2" required></textarea>
                        @error('catatan_persetujuan') <span class="invalid-feedback">{{ $message }}</span> @enderror
                    </div>
                    <button class="btn btn-danger" onclick="return confirm('Tolak pengajuan ini?')">
                        <i class="fas fa-times"></i> Tolak Pinjaman
                    </button>
                </form>
            @endif

            {{-- Pencairan: jadwal angsuran dibuat otomatis --}}
            @if($pinjaman->status === 'disetujui')
                <p class="text-muted">Saat dicairkan, sistem otomatis membuat jadwal angsuran {{ $pinjaman->tenor_bulan }} bulan.</p>
                <form action="{{ route('pinjaman.disburse', $pinjaman->id) }}" method="POST">
                    @csrf
                    <button class="btn btn-primary" onclick="return confirm('Cairkan pinjaman ini dan buat jadwal angsuran?')">
                        <i class="fas fa-money-bill-wave"></i> Cairkan Pinjaman
                    </button>
                </form>
            @endif

            {{-- Pembatalan --}}
            @if(in_array($pinjaman->status, ['diajukan', 'disetujui'], true))
                <form action="{{ route('pinjaman.cancel', $pinjaman->id) }}" method="POST" class="mt-3">
                    @csrf
                    <button class="btn btn-secondary" onclick="return confirm('Batalkan pengajuan ini?')">
                        Batalkan Pinjaman
                    </button>
                </form>
            @endif
        @endif

        {{-- Jadwal angsuran (status lunas otomatis saat semua angsuran lunas) --}}
        @if(in_array($pinjaman->status, ['dicairkan', 'lunas'], true))
            <div class="card card-outline card-info mt-4">
                <div class="card-header"><h3 class="card-title">Jadwal Angsuran</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>Ke</th><th>Jatuh Tempo</th><th>Total Tagihan</th><th>Dibayar</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            @forelse($pinjaman->angsurans as $a)
                                @php $terlambat = $a->status !== 'lunas' && $a->jatuh_tempo->isBefore(today()); @endphp
                                <tr>
                                    <td>{{ $a->angsuran_ke }}</td>
                                    <td>
                                        {{ $a->jatuh_tempo->format('d-m-Y') }}
                                        @if($terlambat) <span class="badge badge-danger">Terlambat</span> @endif
                                    </td>
                                    <td>{{ $rp($a->total_tagihan) }}</td>
                                    <td>{{ $rp($a->total_dibayar) }}</td>
                                    <td><span class="badge badge-{{ $angsuranBadge[$a->status] ?? 'secondary' }}">{{ $angsuranLabel[$a->status] ?? $a->status }}</span></td>
                                    <td><a href="{{ route('angsuran.show', $a->id) }}" class="btn btn-sm btn-info">Detail</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Pinjaman ini dicairkan sebelum modul angsuran dibuat, jadi belum punya jadwal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <hr>
                <hr>
        <a href="{{ route('pinjaman.index') }}" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Kembali</a>

        @if(in_array($pinjaman->status, ['dicairkan', 'lunas'], true))
            <a href="{{ route('laporan.kartu', $pinjaman->id) }}" class="btn btn-danger" target="_blank">
                <i class="fas fa-file-pdf"></i> Cetak Kartu Angsuran
            </a>
        @endif
    </div>
</div>
@endsection