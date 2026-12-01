@extends('layouts.app')
@section('title', 'Data Anggota')
@section('page-title', 'Data Anggota Koperasi')

@push('styles')
<style>
    .stat-mini {
        display: flex; align-items: center;
        background: #fff; border-radius: 14px; padding: 1rem 1.1rem;
        box-shadow: 0 1px 3px rgba(15,23,42,.06), 0 8px 24px rgba(15,23,42,.05);
        margin-bottom: 1rem;
    }
    .stat-mini .ico {
        width: 46px; height: 46px; border-radius: 12px; margin-right: .9rem;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem; color: #fff; flex-shrink: 0;
    }
    .stat-mini .num { font-size: 1.5rem; font-weight: 700; line-height: 1.1; color: #0f172a; }
    .stat-mini .lbl { font-size: .8rem; color: #64748b; }

    .search-box { position: relative; min-width: 320px; }
    .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .search-box input { padding-left: 36px; }

    .avatar-init {
        width: 40px; height: 40px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        color: #fff; font-weight: 700; font-size: .85rem; flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(15,23,42,.18);
    }
    .anggota-nama { font-weight: 600; color: #0f172a; line-height: 1.2; }
    .anggota-no { font-size: .78rem; color: #64748b; }

    .pill { display: inline-flex; align-items: center; padding: .25rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 600; }
    .pill-l { background: #e0f2fe; color: #0369a1; }
    .pill-p { background: #fce7f3; color: #be185d; }
    .pill-aktif { background: #dcfce7; color: #15803d; }
    .pill-nonaktif { background: #f1f5f9; color: #64748b; }
    .pill .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: .4rem; }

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
    $lihatLengkap = in_array(auth()->user()->role, ['admin', 'bendahara'], true);

    $tgl = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->locale('id')->isoFormat('D MMM YYYY') : '-';
    $inisial = fn ($nama) => collect(explode(' ', trim((string) $nama)))
        ->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    $warna = [
        'linear-gradient(135deg,#3b82f6,#1d4ed8)', 'linear-gradient(135deg,#22c55e,#15803d)',
        'linear-gradient(135deg,#f59e0b,#d97706)', 'linear-gradient(135deg,#8b5cf6,#6d28d9)',
        'linear-gradient(135deg,#06b6d4,#0e7490)', 'linear-gradient(135deg,#f43f5e,#be123c)',
    ];

    if ($lihatLengkap) {
        $totalSemua = \App\Models\Anggota::count();
        $totalAktif = \App\Models\Anggota::where('status', 'aktif')->count();
        $totalL = \App\Models\Anggota::where('jenis_kelamin', 'Laki-laki')->count();
        $totalP = \App\Models\Anggota::where('jenis_kelamin', 'Perempuan')->count();
    }
@endphp

@if($lihatLengkap)
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)"><i class="fas fa-users"></i></div>
            <div><div class="num">{{ $totalSemua }}</div><div class="lbl">Total Anggota</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#22c55e,#15803d)"><i class="fas fa-user-check"></i></div>
            <div><div class="num">{{ $totalAktif }}</div><div class="lbl">Anggota Aktif</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#06b6d4,#0e7490)"><i class="fas fa-mars"></i></div>
            <div><div class="num">{{ $totalL }}</div><div class="lbl">Laki-laki</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#ec4899,#be185d)"><i class="fas fa-venus"></i></div>
            <div><div class="num">{{ $totalP }}</div><div class="lbl">Perempuan</div></div>
        </div>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <form method="GET" action="{{ route('anggota.index') }}" class="form-inline mb-2 mb-md-0">
                <div class="search-box mr-2">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                           placeholder="{{ $lihatLengkap ? 'Cari nomor, NIK, nama, atau HP...' : 'Cari nama / nomor anggota...' }}">
                </div>
                <button class="btn btn-primary mr-1" type="submit">Cari</button>
                @if(request('search'))
                    <a href="{{ route('anggota.index') }}" class="btn btn-light border">Reset</a>
                @endif
            </form>

            <a href="{{ route('anggota.create') }}" class="btn btn-success">
                <i class="fas fa-user-plus mr-1"></i> Tambah Anggota
            </a>
        </div>
    </div>

    <div class="card-body p-0 table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Anggota</th>
                    @if($lihatLengkap)<th>NIK</th>@endif
                    @if($lihatLengkap)<th>Jenis Kelamin</th>@endif
                    <th>Kontak</th>
                    <th>Bergabung</th>
                    @if($lihatLengkap)<th>Status</th>@endif
                    <th class="text-center" style="width:130px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($anggotas as $i => $anggota)
                    <tr>
                        <td class="text-muted">{{ $anggotas->firstItem() + $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-init mr-3" style="background: {{ $warna[crc32($anggota->nama_anggota) % count($warna)] }}">
                                    {{ $inisial($anggota->nama_anggota) }}
                                </span>
                                <div>
                                    <div class="anggota-nama">{{ $anggota->nama_anggota }}</div>
                                    <div class="anggota-no">{{ $anggota->nomor_anggota }}</div>
                                </div>
                            </div>
                        </td>
                        @if($lihatLengkap)
                            <td>{{ $anggota->nik ?: '-' }}</td>
                            <td>
                                @if($anggota->jenis_kelamin === 'Laki-laki')
                                    <span class="pill pill-l"><i class="fas fa-mars mr-1"></i> Laki-laki</span>
                                @elseif($anggota->jenis_kelamin === 'Perempuan')
                                    <span class="pill pill-p"><i class="fas fa-venus mr-1"></i> Perempuan</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        @endif
                        <td>
                            @if($anggota->telepon)
                                <i class="fas fa-phone-alt text-muted mr-1" style="font-size:.75rem"></i>{{ $anggota->telepon }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>{{ $tgl($anggota->tanggal_bergabung) }}</td>
                        @if($lihatLengkap)
                            <td>
                                @if(($anggota->status ?? 'aktif') === 'aktif')
                                    <span class="pill pill-aktif"><span class="dot"></span>Aktif</span>
                                @else
                                    <span class="pill pill-nonaktif"><span class="dot"></span>Nonaktif</span>
                                @endif
                            </td>
                        @endif
                        <td class="text-center text-nowrap">
                            <a href="{{ route('anggota.show', $anggota->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('anggota.edit', $anggota->id) }}" class="btn-icon btn-soft-warn" title="Edit"><i class="fas fa-pen"></i></a>
                            <form action="{{ route('anggota.destroy', $anggota->id) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus data anggota ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-icon btn-soft-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $lihatLengkap ? 8 : 5 }}">
                            <div class="empty-state">
                                <i class="fas fa-users-slash"></i>
                                @if(request('search'))
                                    Tidak ada anggota yang cocok dengan pencarian "<strong>{{ request('search') }}</strong>".
                                @else
                                    Belum ada data anggota yang terdaftar.
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap">
        <small class="text-muted">
            @if($anggotas->total() > 0)
                Menampilkan {{ $anggotas->firstItem() }}–{{ $anggotas->lastItem() }} dari {{ $anggotas->total() }} anggota
            @else
                Tidak ada data
            @endif
        </small>
        <div>{{ $anggotas->links() }}</div>
    </div>
</div>
@endsection