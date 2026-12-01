@extends('layouts.app')
@section('title', 'Manajemen Angsuran')
@section('page-title', 'Manajemen Angsuran')

@push('styles')
<style>
    .card-header.d-flex::before, .card-header.d-flex::after { display: none !important; }

    .search-box { position: relative; }
    .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .search-box input { padding-left: 36px; }

    .tab-status { display: flex; flex-wrap: wrap; gap: .4rem; padding: .85rem 1.25rem 0; border-bottom: 1px solid #eef2f7; }
    .tab-status a {
        padding: .5rem .9rem; border-radius: 10px 10px 0 0; font-size: .85rem; font-weight: 600;
        color: #64748b; border-bottom: 3px solid transparent; text-decoration: none;
    }
    .tab-status a:hover { color: #1d4ed8; background: #f8fafc; }
    .tab-status a.active { color: #1d4ed8; border-bottom-color: #2563eb; background: #eff6ff; }
    .tab-status .cnt {
        display: inline-block; min-width: 22px; text-align: center; margin-left: .35rem;
        padding: .05rem .4rem; border-radius: 999px; background: #e2e8f0; color: #475569; font-size: .72rem;
    }
    .tab-status a.active .cnt { background: #2563eb; color: #fff; }

    /* ===== Tabel: header biru + garis pemisah tipis ===== */
    .card .table-angsuran { border-collapse: separate; border-spacing: 0; }

    .card .table-angsuran thead th {
        background: linear-gradient(135deg, #1d4ed8, #2563eb);
        color: #fff;
        border: 0;
        border-right: 1px solid rgba(255,255,255,.18);
        padding: .8rem .65rem;
        font-size: .74rem;
        letter-spacing: .06em;
        white-space: nowrap;
    }
    .card .table-angsuran thead th:last-child { border-right: 0; }

    .card .table-angsuran tbody td {
        padding: .75rem .65rem;
        border-top: 0;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #eef2f7;
        vertical-align: middle;
    }
    .card .table-angsuran tbody td:last-child { border-right: 0; }
    .card .table-angsuran tbody tr.telat td:first-child { box-shadow: inset 3px 0 0 #ef4444; }

    .uang { font-weight: 700; color: #0f172a; white-space: nowrap; }
    .sub { font-size: .73rem; color: #64748b; white-space: nowrap; }
    .sisa-ada { font-weight: 700; color: #b91c1c; white-space: nowrap; }
    .sisa-nol { font-weight: 700; color: #15803d; white-space: nowrap; }

    .mini-bar { height: 5px; background: #e2e8f0; border-radius: 999px; margin-top: .3rem; overflow: hidden; min-width: 70px; }
    .mini-bar span { display: block; height: 100%; background: linear-gradient(90deg, #22c55e, #16a34a); border-radius: 999px; }

    .avatar-init {
        width: 36px; height: 36px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        color: #fff; font-weight: 700; font-size: .78rem; flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(15,23,42,.18);
    }
    .agt-nama { font-weight: 600; color: #0f172a; line-height: 1.2; }
    .agt-no { font-size: .78rem; color: #64748b; }

    .pill { display: inline-flex; align-items: center; padding: .25rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 600; white-space: nowrap; }
    .pill .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: .4rem; }
    .st-belum_bayar { background: #fef3c7; color: #b45309; }
    .st-sebagian { background: #e0f2fe; color: #0369a1; }
    .st-lunas { background: #dcfce7; color: #15803d; }
    .tag-telat { display: inline-block; margin-top: .2rem; padding: .1rem .5rem; border-radius: 999px; background: #fee2e2; color: #b91c1c; font-size: .7rem; font-weight: 700; }

    .btn-icon {
        width: 32px; height: 32px; padding: 0; border: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; font-size: .85rem; transition: all .15s ease;
    }
    .btn-icon:hover { transform: translateY(-2px); }
    .btn-soft-info { background: #e0f2fe; color: #0369a1; }
    .btn-soft-ok { background: #dcfce7; color: #15803d; }
    .btn-soft-info:hover { background: #0369a1; color: #fff; }
    .btn-soft-ok:hover { background: #15803d; color: #fff; }

    .empty-state { padding: 3rem 1rem; text-align: center; color: #94a3b8; }
    .empty-state i { font-size: 2.6rem; margin-bottom: .6rem; display: block; color: #cbd5e1; }
</style>
@endpush

@section('content')
@php
    use Illuminate\Support\Facades\DB;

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
    $labelStatus = ['belum_bayar' => 'Belum Bayar', 'sebagian' => 'Sebagian', 'lunas' => 'Lunas'];
    $kelola = in_array(auth()->user()->role, ['admin', 'bendahara'], true);

    // Jumlah per status untuk tab
    $hitung = DB::table('angsurans')->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
    $tabs = [
        ''            => ['Semua', $hitung->sum()],
        'belum_bayar' => ['Belum Bayar', $hitung['belum_bayar'] ?? 0],
        'sebagian'    => ['Sebagian', $hitung['sebagian'] ?? 0],
        'lunas'       => ['Lunas', $hitung['lunas'] ?? 0],
    ];
    $statusAktif = (string) request('status', '');
    $punyaPaging = method_exists($angsurans, 'firstItem');
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ===== Ringkasan ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($totalTagihan) }}</h3><p>Total Tagihan</p></div>
            <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($totalDibayar) }}</h3><p>Total Pembayaran</p></div>
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $belumBayar + $sebagian }}</h3><p>Belum Lunas</p></div>
            <div class="icon"><i class="fas fa-clock"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner"><h3>{{ $tunggakan }}</h3><p>Angsuran Menunggak</p></div>
            <div class="icon"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>
</div>

<div class="card">
    {{-- ===== Header ===== --}}
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <span class="text-muted"><i class="fas fa-money-check-alt mr-1"></i> Pengelolaan pembayaran angsuran pinjaman anggota. Jadwal dibuat otomatis saat pinjaman dicairkan.</span>
    </div>

    {{-- ===== Tab status ===== --}}
    <div class="tab-status">
        @foreach($tabs as $nilai => [$label, $jumlah])
            <a href="{{ route('angsuran.index', array_merge(request()->except('status', 'page'), $nilai !== '' ? ['status' => $nilai] : [])) }}"
               class="{{ $statusAktif === (string) $nilai ? 'active' : '' }}">
                {{ $label }}<span class="cnt">{{ $jumlah }}</span>
            </a>
        @endforeach
    </div>

    {{-- ===== Pencarian ===== --}}
    <div class="px-3 pt-3">
        <form method="GET" action="{{ route('angsuran.index') }}">
            @if($statusAktif !== '')
                <input type="hidden" name="status" value="{{ $statusAktif }}">
            @endif
            <div class="form-row align-items-end">
                <div class="form-group col-lg-4 col-md-7">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama / nomor anggota...">
                    </div>
                </div>
                <div class="form-group col-lg-4 col-md-5">
                    <button type="submit" class="btn btn-primary mr-1"><i class="fas fa-search mr-1"></i> Cari</button>
                    @if(request()->hasAny(['search', 'status']))
                        <a href="{{ route('angsuran.index') }}" class="btn btn-light border">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- ===== Tabel ===== --}}
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover table-angsuran mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Anggota</th>
                    <th>Pinjaman</th>
                    <th>Jatuh Tempo</th>
                    <th class="text-right">Tagihan</th>
                    <th class="text-right">Dibayar</th>
                    <th class="text-right">Sisa</th>
                    <th>Status</th>
                    <th class="text-center" style="width:100px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($angsurans as $i => $a)
                    @php
                        $namaAnggota = $a->pinjaman->anggota->nama_anggota ?? '-';
                        $sisa = max(0, (float) $a->total_tagihan - (float) $a->total_dibayar);
                        $persen = (float) $a->total_tagihan > 0 ? min(100, round(((float) $a->total_dibayar / (float) $a->total_tagihan) * 100)) : 0;
                        $telat = $a->status !== 'lunas' && $a->jatuh_tempo->isBefore(today());
                    @endphp
                    <tr class="{{ $telat ? 'telat' : '' }}">
                        <td class="text-muted">{{ ($punyaPaging ? $angsurans->firstItem() : 1) + $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-init mr-2" style="background: {{ $warna[crc32($namaAnggota) % count($warna)] }}">{{ $inisial($namaAnggota) }}</span>
                                <div>
                                    <div class="agt-nama">{{ $namaAnggota }}</div>
                                    <div class="agt-no">{{ $a->pinjaman->anggota->nomor_anggota ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('pinjaman.show', $a->pinjaman_id) }}" class="font-weight-bold">#{{ $a->pinjaman_id }}</a>
                            <div class="sub">Ke-{{ $a->angsuran_ke }} dari {{ $a->pinjaman->tenor_bulan }}</div>
                        </td>
                        <td class="text-nowrap">
                            {{ $a->jatuh_tempo->locale('id')->isoFormat('D MMM YYYY') }}
                            @if($telat)<br><span class="tag-telat">Terlambat</span>@endif
                        </td>
                        <td class="text-right">
                            <div class="uang">{{ $rp($a->total_tagihan) }}</div>
                            <div class="sub">Pokok {{ $rp($a->pokok) }}</div>
                            <div class="sub">Bunga {{ $rp($a->bunga) }}</div>
                        </td>
                        <td class="text-right">
                            <div class="uang">{{ $rp($a->total_dibayar) }}</div>
                            <div class="mini-bar"><span style="width: {{ $persen }}%"></span></div>
                        </td>
                        <td class="text-right {{ $sisa > 0 ? 'sisa-ada' : 'sisa-nol' }}">{{ $rp($sisa) }}</td>
                        <td><span class="pill st-{{ $a->status }}"><span class="dot"></span>{{ $labelStatus[$a->status] ?? $a->status }}</span></td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('angsuran.show', $a->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a>
                            @if($kelola && $a->status !== 'lunas' && $a->pinjaman->status === 'dicairkan')
                                <a href="{{ route('angsuran.show', $a->id) }}" class="btn-icon btn-soft-ok" title="Bayar"><i class="fas fa-money-bill-wave"></i></a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="empty-state">
                                <i class="fas fa-money-check-alt"></i>
                                Belum ada data angsuran. Jadwal dibuat otomatis saat pinjaman dicairkan.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap">
        <small class="text-muted">
            @if($punyaPaging)
                @if($angsurans->total() > 0)
                    Menampilkan {{ $angsurans->firstItem() }}–{{ $angsurans->lastItem() }} dari {{ $angsurans->total() }} angsuran
                @else
                    Tidak ada data
                @endif
            @else
                Total {{ $angsurans->count() }} angsuran
            @endif
        </small>
        @if($punyaPaging)
            <div>{{ $angsurans->links() }}</div>
        @endif
    </div>
</div>
@endsection