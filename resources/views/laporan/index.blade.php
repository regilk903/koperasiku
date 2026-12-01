@extends('layouts.app')
@section('title', 'Laporan Koperasi')
@section('page-title', 'Laporan Koperasi')

@push('styles')
<style>
    .print-only { display: none; }

    /* ===== Bilah periode ===== */
    .periode-bar .btn-quick {
        border: 1px solid #dbe3ee; background: #fff; color: #475569;
        font-size: .8rem; font-weight: 600; padding: .3rem .8rem; border-radius: 999px;
    }
    .periode-bar .btn-quick:hover { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .periode-info {
        display: inline-flex; align-items: center; background: #eff6ff; color: #1d4ed8;
        padding: .35rem .9rem; border-radius: 999px; font-size: .85rem; font-weight: 600;
    }

    /* ===== Judul bagian ===== */
    .sec-title { display: flex; align-items: center; font-weight: 600; color: #0f172a; margin: 0; }
    .sec-title .ico {
        width: 30px; height: 30px; border-radius: 8px; margin-right: .6rem;
        display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: .85rem;
    }

    /* ===== Tabel: header biru + garis tipis ===== */
    .card .tbl { border-collapse: separate; border-spacing: 0; margin-bottom: 0; }
    .card .tbl thead th {
        background: linear-gradient(135deg, #1d4ed8, #2563eb);
        color: #fff; border: 0; border-right: 1px solid rgba(255,255,255,.18);
        padding: .75rem .65rem; font-size: .73rem; letter-spacing: .06em; white-space: nowrap;
    }
    .card .tbl thead th:last-child { border-right: 0; }
    .card .tbl tbody td {
        padding: .7rem .65rem; border-top: 0;
        border-bottom: 1px solid #e2e8f0; border-right: 1px solid #eef2f7; vertical-align: middle;
    }
    .card .tbl tbody td:last-child { border-right: 0; }
    .card .tbl tfoot td {
        padding: .75rem .65rem; background: #eff6ff; font-weight: 700; color: #1e3a8a;
        border-top: 2px solid #bfdbfe; border-right: 1px solid #dbeafe;
    }
    .card .tbl tfoot td:last-child { border-right: 0; }
    .uang { font-weight: 600; color: #0f172a; white-space: nowrap; }
    .muted0 { color: #94a3b8; }

    .bar { height: 6px; background: #e2e8f0; border-radius: 999px; overflow: hidden; min-width: 80px; }
    .bar span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #3b82f6, #1d4ed8); }

    .avatar-init {
        width: 34px; height: 34px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        color: #fff; font-weight: 700; font-size: .75rem; flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(15,23,42,.18);
    }
    .agt-nama { font-weight: 600; color: #0f172a; line-height: 1.2; }
    .agt-no { font-size: .76rem; color: #64748b; }

    .pill { display: inline-flex; align-items: center; padding: .22rem .6rem; border-radius: 999px; font-size: .76rem; font-weight: 600; white-space: nowrap; }
    .pill .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: .4rem; }
    .st-diajukan { background: #fef3c7; color: #b45309; }
    .st-disetujui { background: #e0f2fe; color: #0369a1; }
    .st-ditolak { background: #fee2e2; color: #b91c1c; }
    .st-dicairkan { background: #dbeafe; color: #1d4ed8; }
    .st-lunas { background: #dcfce7; color: #15803d; }
    .st-dibatalkan { background: #f1f5f9; color: #64748b; }
    .tag-telat { display: inline-block; padding: .12rem .55rem; border-radius: 999px; background: #fee2e2; color: #b91c1c; font-size: .72rem; font-weight: 700; }

    .row-total td { background: #f8fafc; font-weight: 700; }
    .sisa-ada { font-weight: 700; color: #b91c1c; white-space: nowrap; }
    .sisa-nol { font-weight: 700; color: #15803d; white-space: nowrap; }

    .empty-mini { padding: 2rem 1rem; text-align: center; color: #94a3b8; }

    /* ===== Cetak ===== */
    @media print {
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .main-sidebar, .main-header, .main-footer, .content-header, .no-print { display: none !important; }
        .content-wrapper { margin-left: 0 !important; background: #fff !important; }
        .print-only { display: block; }
        .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; page-break-inside: avoid; }
        .small-box { box-shadow: none !important; transform: none !important; }
        .small-box .icon { display: none; }
        a[href]:after { content: none !important; }
    }
</style>
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $inisial = fn ($nama) => collect(explode(' ', trim((string) $nama)))
        ->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    $warna = [
        'linear-gradient(135deg,#3b82f6,#1d4ed8)', 'linear-gradient(135deg,#22c55e,#15803d)',
        'linear-gradient(135deg,#f59e0b,#d97706)', 'linear-gradient(135deg,#8b5cf6,#6d28d9)',
        'linear-gradient(135deg,#06b6d4,#0e7490)', 'linear-gradient(135deg,#f43f5e,#be123c)',
    ];

    $dariStr = $dari->format('Y-m-d');
    $sampaiStr = $sampai->format('Y-m-d');
    $parameter = ['dari' => $dariStr, 'sampai' => $sampaiStr];
    $hariIni = now()->toDateString();

    $totalTransaksiSimpanan = array_sum(array_column($simpanan, 'transaksi'));
    $totSimp = array_sum(array_column($perAnggota, 'simpanan'));
    $totCair = array_sum(array_column($perAnggota, 'cair'));
    $totBayar = array_sum(array_column($perAnggota, 'bayar'));
    $totSisa = array_sum(array_column($perAnggota, 'sisa'));
@endphp

{{-- ===== Judul khusus cetak ===== --}}
<div class="print-only text-center mb-3">
    <h4 class="mb-0"><strong>LAPORAN KOPERASI</strong></h4>
    <div>Periode: {{ $dari->format('d/m/Y') }} s.d. {{ $sampai->format('d/m/Y') }}</div>
</div>

{{-- ===== Filter periode + ekspor ===== --}}
<div class="card no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('laporan.index') }}">
            <div class="form-row align-items-end">
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Dari tanggal</label>
                    <input type="date" name="dari" class="form-control" value="{{ $dariStr }}">
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Sampai tanggal</label>
                    <input type="date" name="sampai" class="form-control" value="{{ $sampaiStr }}">
                </div>
                <div class="form-group col-lg-6">
                    <button class="btn btn-primary mr-1"><i class="fas fa-search mr-1"></i> Tampilkan</button>
                    <a href="{{ route('laporan.index') }}" class="btn btn-light border mr-2">Reset</a>

                    <div class="btn-group">
                        <button type="button" class="btn btn-info" onclick="window.print()"><i class="fas fa-print mr-1"></i> Cetak</button>
                        <a href="{{ route('laporan.pdf', $parameter) }}" class="btn btn-danger"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
                        <a href="{{ route('laporan.excel', $parameter) }}" class="btn btn-success"><i class="fas fa-file-excel mr-1"></i> Excel</a>
                    </div>
                </div>
            </div>
        </form>

        <div class="periode-bar d-flex align-items-center flex-wrap">
            <span class="small text-muted mr-2">Pintasan:</span>
            <a class="btn btn-quick mr-1 mb-1" href="{{ route('laporan.index', ['dari' => now()->startOfMonth()->toDateString(), 'sampai' => $hariIni]) }}">Bulan Ini</a>
            <a class="btn btn-quick mr-1 mb-1" href="{{ route('laporan.index', ['dari' => now()->subDays(29)->toDateString(), 'sampai' => $hariIni]) }}">30 Hari Terakhir</a>
            <a class="btn btn-quick mr-1 mb-1" href="{{ route('laporan.index', ['dari' => now()->startOfYear()->toDateString(), 'sampai' => $hariIni]) }}">Tahun Ini</a>
            <a class="btn btn-quick mr-3 mb-1" href="{{ route('laporan.index', ['dari' => '2000-01-01', 'sampai' => $hariIni]) }}">Semua Waktu</a>
            <span class="periode-info mb-1"><i class="far fa-calendar-alt mr-2"></i>{{ $dari->format('d/m/Y') }} s.d. {{ $sampai->format('d/m/Y') }}</span>
        </div>
        @error('sampai') <div class="text-danger mt-2">{{ $message }}</div> @enderror
    </div>
</div>

{{-- ===== Ringkasan ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-teal">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($totalSimpanan) }}</h3><p>Simpanan Terverifikasi</p></div>
            <div class="icon"><i class="fas fa-piggy-bank"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($pinjamanDicairkan) }}</h3><p>Pinjaman Dicairkan</p></div>
            <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($angsuranDiterima) }}</h3><p>Angsuran Diterima</p></div>
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($sisaPiutang) }}</h3><p>Sisa Piutang Saat Ini</p></div>
            <div class="icon"><i class="fas fa-balance-scale"></i></div>
        </div>
    </div>
</div>

{{-- ===== Rekap simpanan & pinjaman ===== --}}
<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#2dd4bf,#0f766e)"><i class="fas fa-piggy-bank"></i></span> Rekap Simpanan (Terverifikasi)</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table tbl">
                    <thead>
                        <tr><th>Jenis</th><th class="text-right">Transaksi</th><th class="text-right">Total</th><th style="width:120px">Porsi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($simpanan as $s)
                            @php $porsi = $totalSimpanan > 0 ? round($s['total'] / $totalSimpanan * 100) : 0; @endphp
                            <tr>
                                <td>{{ $s['jenis'] }}</td>
                                <td class="text-right {{ $s['transaksi'] ? '' : 'muted0' }}">{{ $s['transaksi'] }}</td>
                                <td class="text-right uang {{ $s['total'] ? '' : 'muted0' }}">{{ $rp($s['total']) }}</td>
                                <td>
                                    <div class="bar"><span style="width: {{ $porsi }}%"></span></div>
                                    <small class="text-muted">{{ $porsi }}%</small>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="text-right">{{ $totalTransaksiSimpanan }}</td>
                            <td class="text-right">{{ $rp($totalSimpanan) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)"><i class="fas fa-hand-holding-usd"></i></span> Rekap Pinjaman (Tanggal Pengajuan)</h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table tbl">
                    <thead>
                        <tr><th>Status</th><th class="text-right">Jumlah</th><th class="text-right">Diajukan</th><th class="text-right">Disetujui</th></tr>
                    </thead>
                    <tbody>
                        @foreach($pinjaman as $p)
                            <tr>
                                <td><span class="pill st-{{ strtolower($p['status']) }}"><span class="dot"></span>{{ $p['status'] }}</span></td>
                                <td class="text-right {{ $p['jumlah'] ? '' : 'muted0' }}">{{ $p['jumlah'] }}</td>
                                <td class="text-right uang {{ $p['diajukan'] ? '' : 'muted0' }}">{{ $rp($p['diajukan']) }}</td>
                                <td class="text-right uang {{ $p['disetujui'] ? '' : 'muted0' }}">{{ $rp($p['disetujui']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total</td>
                            <td class="text-right">{{ array_sum(array_column($pinjaman, 'jumlah')) }}</td>
                            <td class="text-right">{{ $rp(array_sum(array_column($pinjaman, 'diajukan'))) }}</td>
                            <td class="text-right">{{ $rp(array_sum(array_column($pinjaman, 'disetujui'))) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ===== Rekap angsuran ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#22c55e,#15803d)"><i class="fas fa-money-check-alt"></i></span> Rekap Angsuran</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr><th>Keterangan</th><th class="text-right" style="width:12%">Jumlah</th><th class="text-right" style="width:24%">Nominal</th></tr>
            </thead>
            <tbody>
                @foreach($rekapAngsuran as $k)
                    <tr class="{{ $k['bold'] ? 'row-total' : '' }}">
                        <td>{!! str_replace('   ', '&nbsp;&nbsp;&nbsp;', e($k['label'])) !!}</td>
                        <td class="text-right">{{ $k['jumlah'] ?? '' }}</td>
                        <td class="text-right uang">{{ $rp($k['nominal']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- ===== Rekap per anggota ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9)"><i class="fas fa-users"></i></span> Rekap per Anggota</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Anggota</th>
                    <th class="text-right">Total Simpanan</th>
                    <th class="text-right">Total Pinjaman Cair</th>
                    <th class="text-right">Angsuran Dibayar</th>
                    <th class="text-right">Sisa Piutang</th>
                </tr>
            </thead>
            <tbody>
                @forelse($perAnggota as $i => $a)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-init mr-2" style="background: {{ $warna[crc32($a['nama']) % count($warna)] }}">{{ $inisial($a['nama']) }}</span>
                                <div>
                                    <div class="agt-nama">{{ $a['nama'] }}</div>
                                    <div class="agt-no">{{ $a['nomor'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right uang {{ $a['simpanan'] ? '' : 'muted0' }}">{{ $rp($a['simpanan']) }}</td>
                        <td class="text-right uang {{ $a['cair'] ? '' : 'muted0' }}">{{ $rp($a['cair']) }}</td>
                        <td class="text-right uang {{ $a['bayar'] ? '' : 'muted0' }}">{{ $rp($a['bayar']) }}</td>
                        <td class="text-right {{ $a['sisa'] > 0 ? 'sisa-ada' : 'muted0' }}">{{ $rp($a['sisa']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty-mini">Belum ada data anggota.</div></td></tr>
                @endforelse
            </tbody>
            @if(count($perAnggota))
                <tfoot>
                    <tr>
                        <td colspan="2" class="text-right">Total</td>
                        <td class="text-right">{{ $rp($totSimp) }}</td>
                        <td class="text-right">{{ $rp($totCair) }}</td>
                        <td class="text-right">{{ $rp($totBayar) }}</td>
                        <td class="text-right">{{ $rp($totSisa) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

{{-- ===== Angsuran menunggak ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#f43f5e,#be123c)"><i class="fas fa-exclamation-triangle"></i></span> Angsuran Menunggak (per {{ today()->format('d/m/Y') }})</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr>
                    <th style="width:50px">No</th><th>Anggota</th><th>Pinjaman</th><th>Angsuran Ke</th>
                    <th>Jatuh Tempo</th><th>Keterlambatan</th><th class="text-right">Sisa Tagihan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tunggakan as $i => $a)
                    @php $hariTelat = (int) abs($a->jatuh_tempo->diffInDays(today())); @endphp
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <div class="agt-nama">{{ $a->pinjaman->anggota->nama_anggota ?? '-' }}</div>
                            <div class="agt-no">{{ $a->pinjaman->anggota->nomor_anggota ?? '-' }}</div>
                        </td>
                        <td>#{{ $a->pinjaman_id }}</td>
                        <td>Ke-{{ $a->angsuran_ke }}</td>
                        <td class="text-nowrap">{{ $a->jatuh_tempo->format('d/m/Y') }}</td>
                        <td><span class="tag-telat">{{ $hariTelat }} hari</span></td>
                        <td class="text-right sisa-ada">{{ $rp(max(0, $a->total_tagihan - $a->total_dibayar)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7"><div class="empty-mini"><i class="fas fa-check-circle text-success mr-1"></i> Tidak ada angsuran menunggak.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="print-only text-muted">Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
@endsection