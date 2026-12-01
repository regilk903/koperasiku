@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard Anggota')

@push('styles')
<style>
    .hero {
        background: linear-gradient(120deg, #1e3a8a 0%, #2563eb 55%, #38bdf8 100%);
        color: #fff; border-radius: 16px; padding: 1.6rem 1.8rem;
        box-shadow: 0 10px 30px rgba(37, 99, 235, .28);
    }
    .hero h3 { font-weight: 700; margin-bottom: .2rem; }
    .hero .tgl { opacity: .85; }
    .hero .btn-light { color: #1e3a8a; font-weight: 600; }
</style>
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $tanggal = now()->locale('id')->isoFormat('dddd, D MMMM YYYY');
    $badgeSimpanan = ['menunggu' => 'warning', 'terverifikasi' => 'success', 'ditolak' => 'danger', 'dibatalkan' => 'secondary'];
@endphp

<div class="hero mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div class="mb-2">
            <h3>Halo, {{ auth()->user()->name }}!</h3>
            <div class="tgl">
                <i class="far fa-calendar-alt mr-1"></i> {{ $tanggal }}
                @if($anggota) &middot; No. Anggota {{ $anggota->nomor_anggota }} @endif
            </div>
        </div>
        @if($anggota)
            <a href="{{ route('transaksi.saya') }}" class="btn btn-light btn-sm"><i class="fas fa-file-alt"></i> Lihat Transaksi Saya</a>
        @endif
    </div>
</div>

@if(! $anggota)
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        Akun Anda belum terhubung dengan data anggota. Hubungi admin koperasi agar data simpanan dan pinjaman Anda bisa ditampilkan.
    </div>
@else
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner"><h3 style="font-size:1.6rem">{{ $rp($ringkasan['total_simpanan']) }}</h3><p>Simpanan Terverifikasi</p></div>
                <div class="icon"><i class="fas fa-wallet"></i></div>
                <a href="{{ route('transaksi.saya', ['tab' => 'simpanan']) }}" class="small-box-footer">Lihat Simpanan <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner"><h3>{{ $ringkasan['pinjaman_aktif'] }}</h3><p>Pinjaman Berjalan</p></div>
                <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                <a href="{{ route('transaksi.saya', ['tab' => 'pinjaman']) }}" class="small-box-footer">Lihat Pinjaman <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3 style="font-size:1.6rem">{{ $rp($ringkasan['sisa_tagihan']) }}</h3><p>Sisa Tagihan</p></div>
                <div class="icon"><i class="fas fa-balance-scale"></i></div>
                <a href="{{ route('transaksi.saya', ['tab' => 'angsuran']) }}" class="small-box-footer">Lihat Angsuran <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-{{ $ringkasan['tunggakan'] ? 'danger' : 'info' }}">
                <div class="inner"><h3>{{ $ringkasan['tunggakan'] }}</h3><p>Angsuran Menunggak</p></div>
                <div class="icon"><i class="fas fa-clock"></i></div>
                <a href="{{ route('transaksi.saya', ['tab' => 'angsuran']) }}" class="small-box-footer">Lihat Angsuran <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-calendar-check text-primary mr-1"></i> Angsuran Berikutnya</h3></div>
                <div class="card-body">
                    @php $b = $ringkasan['berikutnya']; @endphp
                    @if($b)
                        <h4 class="mb-1">{{ $rp(max(0, $b->total_tagihan - $b->total_dibayar)) }}</h4>
                        <div class="text-muted mb-2">
                            Pinjaman #{{ $b->pinjaman_id }} &middot; angsuran ke-{{ $b->angsuran_ke }}
                        </div>
                        <div>
                            Jatuh tempo {{ $b->jatuh_tempo->format('d-m-Y') }}
                            @if($b->jatuh_tempo->isBefore(today()))
                                <span class="badge badge-danger">Terlambat</span>
                            @endif
                        </div>
                        <a href="{{ route('transaksi.pinjaman', $b->pinjaman_id) }}" class="btn btn-sm btn-info mt-3">Lihat Jadwal</a>
                    @else
                        <div class="text-muted">Tidak ada angsuran yang harus dibayar.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-receipt text-primary mr-1"></i> Simpanan Terbaru</h3></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <tbody>
                            @forelse($simpananTerbaru as $s)
                                <tr>
                                    <td>
                                        {{ ucfirst($s->jenis_simpanan) }}<br>
                                        <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($s->tanggal)->format('d-m-Y') }}</small>
                                    </td>
                                    <td class="text-right">
                                        {{ $rp($s->jumlah) }}<br>
                                        <span class="badge badge-{{ $badgeSimpanan[$s->status] ?? 'secondary' }}">{{ ucfirst($s->status) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-4">Belum ada transaksi simpanan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection