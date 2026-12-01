@extends('layouts.app')
@section('title', 'Detail Anggota')
@section('page-title', 'Detail Anggota')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $lihatLengkap = in_array(auth()->user()->role, ['admin', 'bendahara'], true);

    $badgeSimpanan = [
        'menunggu' => 'warning', 'terverifikasi' => 'success',
        'ditolak' => 'danger', 'dibatalkan' => 'secondary',
    ];
    $badgePinjaman = [
        'diajukan' => 'warning', 'disetujui' => 'info', 'ditolak' => 'danger',
        'dicairkan' => 'primary', 'lunas' => 'success', 'dibatalkan' => 'secondary',
    ];
@endphp

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Informasi Anggota</h3>
        <div class="card-tools">
            <a href="{{ route('anggota.edit', $anggota) }}" class="btn btn-sm btn-warning">Edit</a>
            <a href="{{ route('anggota.index') }}" class="btn btn-sm btn-secondary">Kembali</a>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <tr><th style="width:220px">Nomor Anggota</th><td>{{ $anggota->nomor_anggota }}</td></tr>
            <tr><th>Nama Lengkap</th><td>{{ $anggota->nama_anggota }}</td></tr>
            @if($lihatLengkap)
                <tr><th>NIK</th><td>{{ $anggota->nik ?: '-' }}</td></tr>
                <tr><th>Jenis Kelamin</th><td>{{ $anggota->jenis_kelamin ?: '-' }}</td></tr>
            @endif
            <tr><th>Alamat</th><td>{{ $anggota->alamat ?: '-' }}</td></tr>
            <tr><th>No. Telepon</th><td>{{ $anggota->telepon ?: '-' }}</td></tr>
            <tr><th>Tanggal Bergabung</th><td>{{ $anggota->tanggal_bergabung }}</td></tr>
            @if($lihatLengkap)
                <tr>
                    <th>Status</th>
                    <td>
                        @if(($anggota->status ?? 'aktif') === 'aktif')
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-secondary">Nonaktif</span>
                        @endif
                    </td>
                </tr>
            @endif
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Riwayat Simpanan</h3>
        <div class="card-tools">Total terverifikasi: <strong>{{ $rp($totalSimpanan) }}</strong></div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover">
            <thead>
                <tr><th>Kode</th><th>Jenis</th><th>Jumlah</th><th>Tanggal</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($simpanans as $s)
                    <tr>
                        <td><a href="{{ route('simpanan.show', $s) }}">{{ $s->kode_transaksi }}</a></td>
                        <td>{{ ucfirst($s->jenis_simpanan) }}</td>
                        <td>{{ $rp($s->jumlah) }}</td>
                        <td>{{ $s->tanggal->format('d-m-Y') }}</td>
                        <td><span class="badge badge-{{ $badgeSimpanan[$s->status] ?? 'secondary' }}">{{ ucfirst($s->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada simpanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Riwayat Pinjaman</h3></div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover">
            <thead>
                <tr><th>Tanggal Pengajuan</th><th>Pengajuan</th><th>Disetujui</th><th>Tenor</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse($pinjamans as $p)
                    <tr>
                        <td><a href="{{ route('pinjaman.show', $p->id) }}">{{ $p->created_at->format('d-m-Y') }}</a></td>
                        <td>{{ $rp($p->jumlah_pengajuan) }}</td>
                        <td>{{ $p->jumlah_disetujui !== null ? $rp($p->jumlah_disetujui) : '-' }}</td>
                        <td>{{ $p->tenor_bulan }} bln</td>
                        <td><span class="badge badge-{{ $badgePinjaman[$p->status] ?? 'secondary' }}">{{ ucfirst($p->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">Belum ada pinjaman.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection