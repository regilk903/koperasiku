@extends('layouts.app')
@section('title', 'Laporan Angsuran')
@section('page-title', 'Laporan Angsuran')

@push('styles')
    @include('laporan._gaya')
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $parameter = request()->only(['tanggal_mulai', 'tanggal_akhir', 'status']);
    $hariIni = now()->toDateString();
    $teksStatus = ['belum_bayar' => 'Belum bayar', 'sebagian' => 'Sebagian', 'lunas' => 'Lunas', 'menunggak' => 'Menunggak'];
@endphp

<div class="print-only text-center mb-3">
    <h4 class="mb-0"><strong>LAPORAN ANGSURAN KOPERASI</strong></h4>
    <div>Periode jatuh tempo: {{ request('tanggal_mulai') ?: 'Awal' }} s.d. {{ request('tanggal_akhir') ?: 'Sekarang' }}</div>
</div>

{{-- ===== Filter ===== --}}
<div class="card no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('laporan.angsuran') }}">
            <div class="form-row align-items-end">
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Jatuh tempo mulai</label>
                    <input type="date" name="tanggal_mulai" class="form-control" value="{{ request('tanggal_mulai') }}">
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Jatuh tempo akhir</label>
                    <input type="date" name="tanggal_akhir" class="form-control" value="{{ request('tanggal_akhir') }}">
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Status</label>
                    <select name="status" class="form-control">
                        <option value="">Semua status</option>
                        @foreach($teksStatus as $k => $v)
                            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mb-2">
                <button class="btn btn-primary mr-1"><i class="fas fa-search mr-1"></i> Tampilkan</button>
                <a href="{{ route('laporan.angsuran') }}" class="btn btn-light border mr-2">Reset</a>
                <div class="btn-group">
                    <button type="button" class="btn btn-info" onclick="window.print()"><i class="fas fa-print mr-1"></i> Cetak</button>
                    <a href="{{ route('laporan.angsuran.pdf', $parameter) }}" target="_blank" class="btn btn-danger"><i class="fas fa-file-pdf mr-1"></i> Cetak PDF</a>
                    <a href="{{ route('laporan.angsuran.excel', $parameter) }}" class="btn btn-success"><i class="fas fa-file-excel mr-1"></i> Excel</a>
                </div>
            </div>
        </form>

        <div class="d-flex align-items-center flex-wrap">
            <span class="small text-muted mr-2">Pintasan:</span>
            <a class="btn btn-quick mr-1" href="{{ route('laporan.angsuran', ['tanggal_mulai' => now()->startOfMonth()->toDateString(), 'tanggal_akhir' => now()->endOfMonth()->toDateString()]) }}">Bulan Ini</a>
            <a class="btn btn-quick mr-1" href="{{ route('laporan.angsuran', ['status' => 'menunggak']) }}">Hanya Menunggak</a>
            <a class="btn btn-quick" href="{{ route('laporan.angsuran') }}">Semua Waktu</a>
        </div>
        @foreach(['tanggal_akhir', 'status'] as $f)
            @error($f) <div class="text-danger mt-2">{{ $message }}</div> @enderror
        @endforeach
    </div>
</div>

{{-- ===== Ringkasan ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner"><h3>{{ $rp($rekap['tagihan']) }}</h3><p>Total Tagihan ({{ $rekap['jumlah'] }} angsuran)</p></div>
            <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $rp($rekap['dibayar']) }}</h3><p>Total Dibayar</p></div>
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $rp($rekap['sisa']) }}</h3><p>Sisa Tagihan</p></div>
            <div class="icon"><i class="fas fa-balance-scale"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $rp($rekap['tunggakan']) }}</h3><p>Tunggakan ({{ $rekap['jumlah_tunggak'] }} angsuran)</p></div>
            <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
        </div>
    </div>
</div>

{{-- ===== Daftar ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)"><i class="fas fa-list"></i></span> Daftar Angsuran</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr>
                    <th style="width:50px">No</th><th>Anggota</th><th>Ke</th><th>Jatuh Tempo</th>
                    <th class="text-right">Tagihan</th><th class="text-right">Dibayar</th><th class="text-right">Sisa</th>
                    <th>Status</th><th class="text-center no-print" style="width:70px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($angsurans as $i => $a)
                    @php
                        $telat = $a->status !== 'lunas' && $a->jatuh_tempo->isBefore(today());
                        $kunci = $telat ? 'menunggak' : $a->status;
                    @endphp
                    <tr>
                        <td class="text-muted">{{ $angsurans->firstItem() + $i }}</td>
                        <td>
                            <div class="agt-nama">{{ $a->pinjaman->anggota->nama_anggota ?? '-' }}</div>
                            <div class="agt-no">{{ $a->pinjaman->anggota->nomor_anggota ?? '-' }} &middot; Pinjaman #{{ $a->pinjaman_id }}</div>
                        </td>
                        <td>Ke-{{ $a->angsuran_ke }}</td>
                        <td class="text-nowrap">{{ $a->jatuh_tempo->format('d/m/Y') }}</td>
                        <td class="text-right uang">{{ $rp($a->total_tagihan) }}</td>
                        <td class="text-right uang">{{ $rp($a->total_dibayar) }}</td>
                        <td class="text-right {{ $a->sisa_tagihan > 0 ? 'sisa-ada' : 'sisa-nol' }}">{{ $rp($a->sisa_tagihan) }}</td>
                        <td><span class="pill st-{{ $kunci }}"><span class="dot"></span>{{ $teksStatus[$kunci] ?? ucfirst($kunci) }}</span></td>
                        <td class="text-center no-print"><a href="{{ route('angsuran.show', $a->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a></td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty-mini">Tidak ada angsuran pada filter ini.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap no-print">
        <small class="text-muted">
            @if($angsurans->total() > 0)
                Menampilkan {{ $angsurans->firstItem() }}–{{ $angsurans->lastItem() }} dari {{ $angsurans->total() }} angsuran
            @endif
        </small>
        <div>{{ $angsurans->links() }}</div>
    </div>
</div>

<p class="print-only text-muted">Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
@endsection