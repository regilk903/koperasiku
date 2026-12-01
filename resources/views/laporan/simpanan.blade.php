@extends('layouts.app')
@section('title', 'Laporan Simpanan')
@section('page-title', 'Laporan Simpanan')

@push('styles')
    @include('laporan._gaya')
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $parameter = request()->only(['tanggal_mulai', 'tanggal_akhir', 'status', 'jenis']);
    $hariIni = now()->toDateString();
    $tidakValid = $rekap['status']['ditolak']['n'] + $rekap['status']['dibatalkan']['n'];
@endphp

<div class="print-only text-center mb-3">
    <h4 class="mb-0"><strong>LAPORAN SIMPANAN KOPERASI</strong></h4>
    <div>Periode transaksi: {{ request('tanggal_mulai') ?: 'Awal' }} s.d. {{ request('tanggal_akhir') ?: 'Sekarang' }}</div>
</div>

{{-- ===== Filter ===== --}}
<div class="card no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('laporan.simpanan') }}">
            <div class="form-row align-items-end">
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Tanggal mulai</label>
                    <input type="date" name="tanggal_mulai" class="form-control" value="{{ request('tanggal_mulai') }}">
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Tanggal akhir</label>
                    <input type="date" name="tanggal_akhir" class="form-control" value="{{ request('tanggal_akhir') }}">
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Status</label>
                    <select name="status" class="form-control">
                        <option value="">Semua status</option>
                        @foreach(['menunggu' => 'Menunggu', 'terverifikasi' => 'Terverifikasi', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'] as $k => $v)
                            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Jenis simpanan</label>
                    <select name="jenis" class="form-control">
                        <option value="">Semua jenis</option>
                        @foreach(['pokok' => 'Pokok', 'wajib' => 'Wajib', 'sukarela' => 'Sukarela'] as $k => $v)
                            <option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mb-2">
                <button class="btn btn-primary mr-1"><i class="fas fa-search mr-1"></i> Tampilkan</button>
                <a href="{{ route('laporan.simpanan') }}" class="btn btn-light border mr-2">Reset</a>
                <div class="btn-group">
                    <button type="button" class="btn btn-info" onclick="window.print()"><i class="fas fa-print mr-1"></i> Cetak</button>
                    <a href="{{ route('laporan.simpanan.pdf', $parameter) }}" target="_blank" class="btn btn-danger"><i class="fas fa-file-pdf mr-1"></i> Cetak PDF</a>
                    <a href="{{ route('laporan.simpanan.excel', $parameter) }}" class="btn btn-success"><i class="fas fa-file-excel mr-1"></i> Excel</a>
                </div>
            </div>
        </form>

        <div class="d-flex align-items-center flex-wrap">
            <span class="small text-muted mr-2">Pintasan:</span>
            <a class="btn btn-quick mr-1" href="{{ route('laporan.simpanan', ['tanggal_mulai' => now()->startOfMonth()->toDateString(), 'tanggal_akhir' => $hariIni]) }}">Bulan Ini</a>
            <a class="btn btn-quick mr-1" href="{{ route('laporan.simpanan', ['tanggal_mulai' => now()->startOfYear()->toDateString(), 'tanggal_akhir' => $hariIni]) }}">Tahun Ini</a>
            <a class="btn btn-quick" href="{{ route('laporan.simpanan') }}">Semua Waktu</a>
        </div>
        @foreach(['tanggal_akhir', 'status', 'jenis'] as $f)
            @error($f) <div class="text-danger mt-2">{{ $message }}</div> @enderror
        @endforeach
    </div>
</div>

{{-- ===== Ringkasan ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ number_format($rekap['jumlah']) }}</h3><p>Jumlah Transaksi</p></div>
            <div class="icon"><i class="fas fa-receipt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $rp($rekap['total_verifikasi']) }}</h3><p>Total Terverifikasi ({{ $rekap['status']['terverifikasi']['n'] }} transaksi)</p></div>
            <div class="icon"><i class="fas fa-wallet"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $rp($rekap['status']['menunggu']['t']) }}</h3><p>Menunggu Verifikasi ({{ $rekap['status']['menunggu']['n'] }})</p></div>
            <div class="icon"><i class="fas fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $tidakValid }}</h3><p>Ditolak / Dibatalkan</p></div>
            <div class="icon"><i class="fas fa-ban"></i></div>
        </div>
    </div>
</div>

{{-- ===== Rekap per jenis ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#22c55e,#15803d)"><i class="fas fa-layer-group"></i></span> Rekap per Jenis (Terverifikasi)</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead><tr><th>Jenis Simpanan</th><th class="text-right">Total</th></tr></thead>
            <tbody>
                @foreach($rekap['jenis'] as $nama => $total)
                    <tr><td>{{ $nama }}</td><td class="text-right uang">{{ $rp($total) }}</td></tr>
                @endforeach
                <tr class="row-total"><td>Total</td><td class="text-right">{{ $rp($rekap['total_verifikasi']) }}</td></tr>
            </tbody>
        </table>
    </div>
</div>

{{-- ===== Daftar ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)"><i class="fas fa-list"></i></span> Daftar Transaksi Simpanan</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr>
                    <th style="width:50px">No</th><th>Kode</th><th>Tanggal</th><th>Anggota</th>
                    <th>Jenis</th><th class="text-right">Jumlah</th><th>Status</th><th class="text-center no-print" style="width:70px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($simpanans as $i => $s)
                    <tr>
                        <td class="text-muted">{{ $simpanans->firstItem() + $i }}</td>
                        <td>{{ $s->kode_transaksi }}</td>
                        <td class="text-nowrap">{{ $s->tanggal?->format('d/m/Y') ?? '-' }}</td>
                        <td>
                            <div class="agt-nama">{{ $s->anggota->nama_anggota ?? '-' }}</div>
                            <div class="agt-no">{{ $s->anggota->nomor_anggota ?? '-' }}</div>
                        </td>
                        <td>{{ ucfirst($s->jenis_simpanan) }}</td>
                        <td class="text-right uang">{{ $rp($s->jumlah) }}</td>
                        <td><span class="pill st-{{ $s->status }}"><span class="dot"></span>{{ ucfirst($s->status) }}</span></td>
                        <td class="text-center no-print"><a href="{{ route('simpanan.show', $s->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-mini">Tidak ada transaksi simpanan pada filter ini.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap no-print">
        <small class="text-muted">
            @if($simpanans->total() > 0)
                Menampilkan {{ $simpanans->firstItem() }}–{{ $simpanans->lastItem() }} dari {{ $simpanans->total() }} transaksi
            @endif
        </small>
        <div>{{ $simpanans->links() }}</div>
    </div>
</div>

<p class="print-only text-muted">Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
@endsection