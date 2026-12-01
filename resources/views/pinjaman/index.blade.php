@extends('layouts.app')
@section('title', 'Manajemen Pinjaman')
@section('page-title', 'Manajemen Pinjaman')

@push('styles')
<style>
    /* Tombol di header kartu tetap di kanan */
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
    .card .table-pinjaman { border-collapse: separate; border-spacing: 0; }

    .card .table-pinjaman thead th {
        background: linear-gradient(135deg, #1d4ed8, #2563eb);
        color: #fff;
        border: 0;
        border-right: 1px solid rgba(255,255,255,.18);
        padding: .8rem .65rem;
        font-size: .74rem;
        letter-spacing: .06em;
        white-space: nowrap;
    }
    .card .table-pinjaman thead th:last-child { border-right: 0; }

    .card .table-pinjaman tbody td {
        padding: .75rem .65rem;
        border-top: 0;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #eef2f7;
        vertical-align: middle;
    }
    .card .table-pinjaman tbody td:last-child { border-right: 0; }

    .uang { font-weight: 700; color: #0f172a; white-space: nowrap; }
    .uang-muda { color: #64748b; white-space: nowrap; }

    .avatar-init {
        width: 36px; height: 36px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        color: #fff; font-weight: 700; font-size: .78rem; flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(15,23,42,.18);
    }
    .agt-nama { font-weight: 600; color: #0f172a; line-height: 1.2; }
    .agt-no { font-size: .78rem; color: #64748b; }

    .chip { display: inline-block; padding: .2rem .55rem; border-radius: 8px; background: #f1f5f9; color: #334155; font-size: .8rem; font-weight: 600; white-space: nowrap; }

    .pill { display: inline-flex; align-items: center; padding: .25rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 600; white-space: nowrap; }
    .pill .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: .4rem; }
    .st-diajukan { background: #fef3c7; color: #b45309; }
    .st-disetujui { background: #e0f2fe; color: #0369a1; }
    .st-ditolak { background: #fee2e2; color: #b91c1c; }
    .st-dicairkan { background: #dbeafe; color: #1d4ed8; }
    .st-lunas { background: #dcfce7; color: #15803d; }
    .st-dibatalkan { background: #f1f5f9; color: #64748b; }

    .btn-icon {
        width: 32px; height: 32px; padding: 0; border: 0;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; font-size: .85rem; transition: all .15s ease;
    }
    .btn-icon:hover { transform: translateY(-2px); }
    .btn-soft-info { background: #e0f2fe; color: #0369a1; }
    .btn-soft-warn { background: #fef3c7; color: #b45309; }
    .btn-soft-danger { background: #fee2e2; color: #b91c1c; }
    .btn-soft-info:hover { background: #0369a1; color: #fff; }
    .btn-soft-warn:hover { background: #b45309; color: #fff; }
    .btn-soft-danger:hover { background: #b91c1c; color: #fff; }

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

    // Jumlah per status (untuk kotak ringkasan & tab)
    $hitung = DB::table('pinjamans')->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
    $semua = $hitung->sum();
    $tabs = [
        ''           => ['Semua', $semua],
        'diajukan'   => ['Diajukan', $hitung['diajukan'] ?? 0],
        'disetujui'  => ['Disetujui', $hitung['disetujui'] ?? 0],
        'dicairkan'  => ['Dicairkan', $hitung['dicairkan'] ?? 0],
        'lunas'      => ['Lunas', $hitung['lunas'] ?? 0],
        'ditolak'    => ['Ditolak', $hitung['ditolak'] ?? 0],
        'dibatalkan' => ['Dibatalkan', $hitung['dibatalkan'] ?? 0],
    ];
    $statusAktif = (string) request('status', '');
    $punyaPaging = method_exists($pinjamans, 'firstItem');
@endphp

{{-- ===== Ringkasan ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ $semua }}</h3><p>Total Pengajuan</p></div>
            <div class="icon"><i class="fas fa-file-alt"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3>{{ $hitung['diajukan'] ?? 0 }}</h3><p>Menunggu Persetujuan</p></div>
            <div class="icon"><i class="fas fa-clock"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3>{{ $hitung['disetujui'] ?? 0 }}</h3><p>Disetujui</p></div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner"><h3>{{ $hitung['dicairkan'] ?? 0 }}</h3><p>Sudah Dicairkan</p></div>
            <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
        </div>
    </div>
</div>

<div class="card">
    {{-- ===== Header + tombol tambah ===== --}}
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <span class="text-muted"><i class="fas fa-hand-holding-usd mr-1"></i> Pengelolaan pengajuan pinjaman anggota koperasi.</span>
        <a href="{{ route('pinjaman.create') }}" class="btn btn-success">
            <i class="fas fa-plus mr-1"></i> Tambah Pinjaman
        </a>
    </div>

    {{-- ===== Tab status ===== --}}
    <div class="tab-status">
        @foreach($tabs as $nilai => [$label, $jumlah])
            <a href="{{ route('pinjaman.index', array_merge(request()->except('status', 'page'), $nilai !== '' ? ['status' => $nilai] : [])) }}"
               class="{{ $statusAktif === (string) $nilai ? 'active' : '' }}">
                {{ $label }}<span class="cnt">{{ $jumlah }}</span>
            </a>
        @endforeach
    </div>

    {{-- ===== Pencarian ===== --}}
    <div class="px-3 pt-3">
        <form method="GET" action="{{ route('pinjaman.index') }}">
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
                        <a href="{{ route('pinjaman.index') }}" class="btn btn-light border">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- ===== Tabel ===== --}}
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover table-pinjaman mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Anggota</th>
                    <th class="text-right">Jumlah Pengajuan</th>
                    <th class="text-right">Jumlah Disetujui</th>
                    <th class="text-center">Tenor</th>
                    <th class="text-center">Bunga</th>
                    <th>Status</th>
                    <th class="text-center" style="width:120px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pinjamans as $i => $p)
                    @php $namaAnggota = $p->anggota->nama_anggota ?? '-'; @endphp
                    <tr>
                        <td class="text-muted">{{ ($punyaPaging ? $pinjamans->firstItem() : 1) + $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-init mr-2" style="background: {{ $warna[crc32($namaAnggota) % count($warna)] }}">{{ $inisial($namaAnggota) }}</span>
                                <div>
                                    <div class="agt-nama">{{ $namaAnggota }}</div>
                                    <div class="agt-no">{{ $p->anggota->nomor_anggota ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-right uang">{{ $rp($p->jumlah_pengajuan) }}</td>
                        <td class="text-right">
                            @if($p->jumlah_disetujui !== null)
                                <span class="uang">{{ $rp($p->jumlah_disetujui) }}</span>
                            @else
                                <span class="uang-muda">-</span>
                            @endif
                        </td>
                        <td class="text-center"><span class="chip">{{ $p->tenor_bulan }} bln</span></td>
                        <td class="text-center"><span class="chip">{{ $p->bunga_persen + 0 }}%</span></td>
                        <td><span class="pill st-{{ $p->status }}"><span class="dot"></span>{{ ucfirst($p->status) }}</span></td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('pinjaman.show', $p->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a>
                            @if($p->status === 'diajukan')
                                <a href="{{ route('pinjaman.edit', $p->id) }}" class="btn-icon btn-soft-warn" title="Edit"><i class="fas fa-pen"></i></a>
                                <form action="{{ route('pinjaman.destroy', $p->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus pengajuan pinjaman ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon btn-soft-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fas fa-hand-holding-usd"></i>
                                Tidak ada pengajuan pinjaman yang sesuai.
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
                @if($pinjamans->total() > 0)
                    Menampilkan {{ $pinjamans->firstItem() }}–{{ $pinjamans->lastItem() }} dari {{ $pinjamans->total() }} pengajuan
                @else
                    Tidak ada data
                @endif
            @else
                Total {{ $pinjamans->count() }} pengajuan
            @endif
        </small>
        @if($punyaPaging)
            <div>{{ $pinjamans->links() }}</div>
        @endif
    </div>
</div>
@endsection