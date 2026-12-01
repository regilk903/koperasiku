@extends('layouts.app')
@section('title', 'Laporan Pinjaman')
@section('page-title', 'Laporan Pinjaman')

@push('styles')
<style>
    .print-only { display: none; }
    .card-header.d-flex::before, .card-header.d-flex::after { display: none !important; }

    /* Kotak ringkasan: sisakan ruang untuk ikon di sisi kanan */
    .small-box .inner { padding-right: 66px; }
    .small-box .inner h3 { font-size: 1.3rem; white-space: nowrap; }
    .small-box .inner p { font-size: .9rem; margin-bottom: 0; }

    .btn-quick {
        border: 1px solid #dbe3ee; background: #fff; color: #475569;
        font-size: .8rem; font-weight: 600; padding: .3rem .8rem; border-radius: 999px;
    }
    .btn-quick:hover { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }

    .sec-title { display: flex; align-items: center; font-weight: 600; font-size: 1.05rem; color: #0f172a; margin: 0; }
    .sec-title .ico {
        width: 30px; height: 30px; border-radius: 8px; margin-right: .6rem;
        display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: .85rem;
    }

    .card .tbl { border-collapse: separate; border-spacing: 0; margin-bottom: 0; }
    .card .tbl thead th {
        background: linear-gradient(135deg, #1d4ed8, #2563eb);
        color: #fff; border: 0; border-right: 1px solid rgba(255,255,255,.18);
        padding: .75rem .65rem; font-size: .73rem; letter-spacing: .06em; white-space: nowrap;
    }
    .card .tbl thead th:last-child { border-right: 0; }
    .card .tbl tbody td {
        padding: .7rem .65rem; border-top: 0; vertical-align: middle;
        border-bottom: 1px solid #e2e8f0; border-right: 1px solid #eef2f7;
    }
    .card .tbl tbody td:last-child { border-right: 0; }
    .card .tbl tbody tr.row-total td { background: #eff6ff; font-weight: 700; color: #1e3a8a; }

    .uang { font-weight: 600; color: #0f172a; white-space: nowrap; }
    .sub { font-size: .73rem; color: #64748b; white-space: nowrap; }
    .sisa-ada { font-weight: 700; color: #b91c1c; white-space: nowrap; }
    .sisa-nol { font-weight: 700; color: #15803d; white-space: nowrap; }

    .mini-bar { height: 5px; background: #e2e8f0; border-radius: 999px; margin-top: .3rem; overflow: hidden; min-width: 70px; }
    .mini-bar span { display: block; height: 100%; background: linear-gradient(90deg, #22c55e, #16a34a); border-radius: 999px; }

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
    .st-dicairkan { background: #dbeafe; color: #1d4ed8; }
    .st-lunas { background: #dcfce7; color: #15803d; }
    .tag-telat { display: inline-block; padding: .12rem .55rem; border-radius: 999px; background: #fee2e2; color: #b91c1c; font-size: .72rem; font-weight: 700; }

    .btn-icon {
        width: 32px; height: 32px; padding: 0; border: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; font-size: .85rem; transition: all .15s ease;
    }
    .btn-icon:hover { transform: translateY(-2px); }
    .btn-soft-info { background: #e0f2fe; color: #0369a1; }
    .btn-soft-danger { background: #fee2e2; color: #b91c1c; }
    .btn-soft-info:hover { background: #0369a1; color: #fff; }
    .btn-soft-danger:hover { background: #b91c1c; color: #fff; }

    .empty-mini { padding: 2rem 1rem; text-align: center; color: #94a3b8; }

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

    $parameter = request()->only(['tanggal_mulai', 'tanggal_akhir']);
    $hariIni = now()->toDateString();

    $sisaPokok = max(0, $rekap['total_pokok'] - $rekap['pokok_diterima']);
    $sisaBunga = max(0, $rekap['total_bunga'] - $rekap['bunga_diterima']);
    $punyaPaging = method_exists($pinjamans, 'firstItem');
@endphp

<div class="print-only text-center mb-3">
    <h4 class="mb-0"><strong>LAPORAN PINJAMAN KOPERASI</strong></h4>
    <div>Periode pencairan: {{ request('tanggal_mulai') ?: 'Awal' }} s.d. {{ request('tanggal_akhir') ?: 'Sekarang' }}</div>
</div>

{{-- ===== Filter ===== --}}
<div class="card no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('laporan.pinjaman') }}">
            <div class="form-row align-items-end">
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Tanggal mulai pencairan</label>
                    <input type="date" name="tanggal_mulai" class="form-control" value="{{ request('tanggal_mulai') }}">
                </div>
                <div class="form-group col-lg-3 col-md-6">
                    <label class="small text-muted mb-1">Tanggal akhir pencairan</label>
                    <input type="date" name="tanggal_akhir" class="form-control" value="{{ request('tanggal_akhir') }}">
                </div>
                <div class="form-group col-lg-6">
                    <button class="btn btn-primary mr-1"><i class="fas fa-search mr-1"></i> Tampilkan</button>
                    <a href="{{ route('laporan.pinjaman') }}" class="btn btn-light border mr-2">Reset</a>
                    <div class="btn-group">
                        <button type="button" class="btn btn-info" onclick="window.print()"><i class="fas fa-print mr-1"></i> Cetak</button>
                        <a href="{{ route('laporan.pinjaman.pdf', $parameter) }}" target="_blank" class="btn btn-danger"><i class="fas fa-file-pdf mr-1"></i> Cetak PDF</a>
                        <a href="{{ route('laporan.pinjaman.excel', $parameter) }}" class="btn btn-success"><i class="fas fa-file-excel mr-1"></i> Excel</a>
                    </div>
                </div>
            </div>
        </form>

        <div class="d-flex align-items-center flex-wrap">
            <span class="small text-muted mr-2">Pintasan:</span>
            <a class="btn btn-quick mr-1" href="{{ route('laporan.pinjaman', ['tanggal_mulai' => now()->startOfMonth()->toDateString(), 'tanggal_akhir' => $hariIni]) }}">Bulan Ini</a>
            <a class="btn btn-quick mr-1" href="{{ route('laporan.pinjaman', ['tanggal_mulai' => now()->startOfYear()->toDateString(), 'tanggal_akhir' => $hariIni]) }}">Tahun Ini</a>
            <a class="btn btn-quick" href="{{ route('laporan.pinjaman') }}">Semua Waktu</a>
        </div>
        @error('tanggal_akhir') <div class="text-danger mt-2">{{ $message }}</div> @enderror
    </div>
</div>

{{-- ===== Ringkasan ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner"><h3>{{ $rp($rekap['total_pinjaman']) }}</h3><p>Total Pencairan</p></div>
            <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $rp($rekap['total_dibayar']) }}</h3><p>Pembayaran Diterima</p></div>
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-teal">
            <div class="inner"><h3>{{ $rp($rekap['bunga_diterima']) }}</h3><p>Bunga Diterima</p></div>
            <div class="icon"><i class="fas fa-percent"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $rp($rekap['sisa_piutang']) }}</h3><p>Sisa Piutang</p></div>
            <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
        </div>
    </div>
</div>

{{-- ===== Komposisi ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#06b6d4,#0e7490)"><i class="fas fa-layer-group"></i></span> Komposisi Pinjaman (Pokok &amp; Bunga)</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr><th>Keterangan</th><th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Terjadwal (total tagihan)</td>
                    <td class="text-right uang">{{ $rp($rekap['total_pokok']) }}</td>
                    <td class="text-right uang">{{ $rp($rekap['total_bunga']) }}</td>
                    <td class="text-right uang">{{ $rp($rekap['total_pokok'] + $rekap['total_bunga']) }}</td>
                </tr>
                <tr>
                    <td>Sudah diterima</td>
                    <td class="text-right uang">{{ $rp($rekap['pokok_diterima']) }}</td>
                    <td class="text-right uang">{{ $rp($rekap['bunga_diterima']) }}</td>
                    <td class="text-right uang">{{ $rp($rekap['pokok_diterima'] + $rekap['bunga_diterima']) }}</td>
                </tr>
                <tr class="row-total">
                    <td>Belum diterima (sisa)</td>
                    <td class="text-right">{{ $rp($sisaPokok) }}</td>
                    <td class="text-right">{{ $rp($sisaBunga) }}</td>
                    <td class="text-right">{{ $rp($sisaPokok + $sisaBunga) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

{{-- ===== Daftar pinjaman ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)"><i class="fas fa-list"></i></span> Daftar Pinjaman Dicairkan</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Anggota</th>
                    <th>Tanggal Cair</th>
                    <th class="text-right">Jumlah Pinjaman</th>
                    <th class="text-right">Total Tagihan</th>
                    <th class="text-right">Sudah Dibayar</th>
                    <th class="text-right">Sisa</th>
                    <th>Status</th>
                    <th class="text-center no-print" style="width:100px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pinjamans as $i => $p)
                    @php
                        $nama = $p->anggota->nama_anggota ?? '-';
                        $tagihan = (float) $p->angsurans->sum('total_tagihan');
                        $dibayar = (float) $p->angsurans->sum('total_dibayar');
                        $sisa = max(0, $tagihan - $dibayar);
                        $persen = $tagihan > 0 ? min(100, round($dibayar / $tagihan * 100)) : 0;
                    @endphp
                    <tr>
                        <td class="text-muted">{{ ($punyaPaging ? $pinjamans->firstItem() : 1) + $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-init mr-2" style="background: {{ $warna[crc32($nama) % count($warna)] }}">{{ $inisial($nama) }}</span>
                                <div>
                                    <div class="agt-nama">{{ $nama }}</div>
                                    <div class="agt-no">{{ $p->anggota->nomor_anggota ?? '-' }} &middot; #{{ $p->id }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-nowrap">{{ $p->disbursed_at?->format('d/m/Y') ?? '-' }}</td>
                        <td class="text-right uang">{{ $rp($p->jumlah_disetujui) }}</td>
                        <td class="text-right uang">{{ $rp($tagihan) }}</td>
                        <td class="text-right">
                            <div class="uang">{{ $rp($dibayar) }}</div>
                            <div class="mini-bar"><span style="width: {{ $persen }}%"></span></div>
                        </td>
                        <td class="text-right {{ $sisa > 0 ? 'sisa-ada' : 'sisa-nol' }}">{{ $rp($sisa) }}</td>
                        <td><span class="pill st-{{ $p->status }}"><span class="dot"></span>{{ $p->status === 'lunas' ? 'Lunas' : 'Dicairkan' }}</span></td>
                        <td class="text-center text-nowrap no-print">
                            <a href="{{ route('pinjaman.show', $p->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('laporan.kartu', $p->id) }}" target="_blank" class="btn-icon btn-soft-danger" title="Cetak Kartu Angsuran"><i class="fas fa-file-pdf"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty-mini">Tidak ada data pinjaman pada periode ini.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($punyaPaging)
        <div class="card-footer d-flex justify-content-between align-items-center flex-wrap no-print">
            <small class="text-muted">
                @if($pinjamans->total() > 0)
                    Menampilkan {{ $pinjamans->firstItem() }}–{{ $pinjamans->lastItem() }} dari {{ $pinjamans->total() }} pinjaman
                @endif
            </small>
            <div>{{ $pinjamans->links() }}</div>
        </div>
    @endif
</div>

{{-- ===== Tunggakan ===== --}}
<div class="card">
    <div class="card-header">
        <h3 class="sec-title"><span class="ico" style="background:linear-gradient(135deg,#f43f5e,#be123c)"><i class="fas fa-exclamation-triangle"></i></span> Daftar Angsuran Menunggak</h3>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table tbl">
            <thead>
                <tr>
                    <th style="width:50px">No</th><th>Anggota</th><th>Angsuran Ke</th><th>Jatuh Tempo</th>
                    <th>Keterlambatan</th><th class="text-right">Total Tagihan</th><th class="text-right">Sudah Dibayar</th><th class="text-right">Sisa Tunggakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tunggakan as $i => $item)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <div class="agt-nama">{{ $item->pinjaman->anggota->nama_anggota ?? '-' }}</div>
                            <div class="agt-no">Pinjaman #{{ $item->pinjaman_id }}</div>
                        </td>
                        <td>Ke-{{ $item->angsuran_ke }}</td>
                        <td class="text-nowrap">{{ $item->jatuh_tempo->format('d/m/Y') }}</td>
                        <td><span class="tag-telat">{{ (int) abs($item->jatuh_tempo->diffInDays(today())) }} hari</span></td>
                        <td class="text-right uang">{{ $rp($item->total_tagihan) }}</td>
                        <td class="text-right uang">{{ $rp($item->total_dibayar) }}</td>
                        <td class="text-right sisa-ada">{{ $rp($item->sisa_tagihan) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty-mini"><i class="fas fa-check-circle text-success mr-1"></i> Tidak ada tunggakan.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<p class="print-only text-muted">Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</p>
@endsection