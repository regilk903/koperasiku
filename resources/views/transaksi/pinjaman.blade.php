@extends('layouts.app')
@section('title', 'Detail Pinjaman')
@section('page-title', 'Detail Pinjaman #' . $pinjaman->id)

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $badgePinjaman = ['diajukan' => 'warning', 'disetujui' => 'info', 'dicairkan' => 'primary', 'lunas' => 'success', 'ditolak' => 'danger', 'dibatalkan' => 'secondary'];
    $badgeAngsuran = ['belum_bayar' => 'secondary', 'sebagian' => 'warning', 'lunas' => 'success'];
    $label = fn ($s) => ucfirst(str_replace('_', ' ', (string) $s));
@endphp

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Informasi Pinjaman</h3>
        <div class="card-tools">
            @if(in_array($pinjaman->status, ['dicairkan', 'lunas'], true))
                <a href="{{ route('transaksi.kartu', $pinjaman->id) }}" target="_blank" class="btn btn-sm btn-danger"><i class="fas fa-file-pdf"></i> Kartu Angsuran</a>
            @endif
            <a href="{{ route('transaksi.saya', ['tab' => 'pinjaman']) }}" class="btn btn-sm btn-secondary">Kembali</a>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <tr><th style="width:220px">Tanggal Pengajuan</th><td>{{ $pinjaman->created_at?->format('d-m-Y') }}</td></tr>
            <tr><th>Jumlah Diajukan</th><td>{{ $rp($pinjaman->jumlah_pengajuan) }}</td></tr>
            <tr><th>Jumlah Disetujui</th><td>{{ $pinjaman->jumlah_disetujui ? $rp($pinjaman->jumlah_disetujui) : '-' }}</td></tr>
            <tr><th>Bunga</th><td>{{ $pinjaman->bunga_persen !== null ? $pinjaman->bunga_persen . ' %' : '-' }}</td></tr>
            <tr><th>Tenor</th><td>{{ $pinjaman->tenor_bulan }} bulan</td></tr>
            <tr><th>Tujuan</th><td>{{ $pinjaman->tujuan ?: '-' }}</td></tr>
            <tr><th>Status</th><td><span class="badge badge-{{ $badgePinjaman[$pinjaman->status] ?? 'secondary' }}">{{ $label($pinjaman->status) }}</span></td></tr>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Jadwal dan Pembayaran Angsuran</h3></div>
    <div class="card-body p-0 table-responsive">
        <table class="table mb-0">
            <thead>
                <tr><th>Ke</th><th>Jatuh Tempo</th><th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Tagihan</th><th class="text-right">Dibayar</th><th>Status</th><th>Kwitansi</th></tr>
            </thead>
            <tbody>
                @forelse($pinjaman->angsurans as $a)
                    <tr>
                        <td>{{ $a->angsuran_ke }}</td>
                        <td>{{ $a->jatuh_tempo->format('d-m-Y') }}</td>
                        <td class="text-right">{{ $rp($a->pokok) }}</td>
                        <td class="text-right">{{ $rp($a->bunga) }}</td>
                        <td class="text-right">{{ $rp($a->total_tagihan) }}</td>
                        <td class="text-right">{{ $rp($a->total_dibayar) }}</td>
                        <td><span class="badge badge-{{ $badgeAngsuran[$a->status] ?? 'secondary' }}">{{ $label($a->status) }}</span></td>
                        <td>
                            @forelse($a->pembayarans as $b)
                                <a href="{{ route('transaksi.kwitansi', $b->id) }}" target="_blank" class="btn btn-xs btn-outline-danger mb-1">
                                    <i class="fas fa-receipt"></i> {{ $b->tanggal_bayar->format('d-m-Y') }}
                                </a>
                            @empty
                                <span class="text-muted">-</span>
                            @endforelse
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Jadwal angsuran belum dibuat (pinjaman belum dicairkan).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection