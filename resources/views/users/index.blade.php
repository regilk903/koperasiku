@extends('layouts.app')
@section('title', 'Manajemen User')
@section('page-title', 'Manajemen User')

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

    .search-box { position: relative; min-width: 280px; }
    .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .search-box input { padding-left: 36px; }

    .avatar-init {
        width: 40px; height: 40px; border-radius: 50%;
        display: inline-flex; align-items: center; justify-content: center;
        color: #fff; font-weight: 700; font-size: .85rem; flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(15,23,42,.18);
    }
    .user-nama { font-weight: 600; color: #0f172a; line-height: 1.2; }
    .user-email { font-size: .8rem; color: #64748b; }

    .pill { display: inline-flex; align-items: center; padding: .25rem .65rem; border-radius: 999px; font-size: .78rem; font-weight: 600; }
    .pill-admin { background: #fee2e2; color: #b91c1c; }
    .pill-user { background: #e2e8f0; color: #475569; }
    .pill-pengurus { background: #ede9fe; color: #6d28d9; }
    .pill-anggota { background: #f1f5f9; color: #475569; }
    .pill-aktif { background: #dcfce7; color: #15803d; }
    .pill-nonaktif { background: #f1f5f9; color: #64748b; }
    .pill .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; margin-right: .4rem; }
    .badge-anda { background: #dbeafe; color: #1d4ed8; font-size: .68rem; padding: .15rem .5rem; border-radius: 999px; font-weight: 700; margin-left: .4rem; }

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
    $inisial = fn ($nama) => collect(explode(' ', trim((string) $nama)))
        ->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    $warna = [
        'linear-gradient(135deg,#3b82f6,#1d4ed8)', 'linear-gradient(135deg,#22c55e,#15803d)',
        'linear-gradient(135deg,#f59e0b,#d97706)', 'linear-gradient(135deg,#8b5cf6,#6d28d9)',
        'linear-gradient(135deg,#06b6d4,#0e7490)', 'linear-gradient(135deg,#f43f5e,#be123c)',
    ];
    $labelRole = ['admin' => 'Admin', 'pengurus' => 'Pengurus', 'user' => 'User'];

    $totalUser = \App\Models\User::count();
    $totalAktif = \App\Models\User::where('is_active', true)->count();
    $totalAdmin = \App\Models\User::where('role', 'admin')->count();
    $totalNonaktif = $totalUser - $totalAktif;
    $punyaPaging = method_exists($users, 'firstItem');
@endphp

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#3b82f6,#1d4ed8)"><i class="fas fa-users-cog"></i></div>
            <div><div class="num">{{ $totalUser }}</div><div class="lbl">Total User</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#22c55e,#15803d)"><i class="fas fa-user-check"></i></div>
            <div><div class="num">{{ $totalAktif }}</div><div class="lbl">User Aktif</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#f43f5e,#be123c)"><i class="fas fa-user-shield"></i></div>
            <div><div class="num">{{ $totalAdmin }}</div><div class="lbl">Admin</div></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="stat-mini">
            <div class="ico" style="background:linear-gradient(135deg,#94a3b8,#475569)"><i class="fas fa-user-slash"></i></div>
            <div><div class="num">{{ $totalNonaktif }}</div><div class="lbl">User Nonaktif</div></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <form method="GET" action="{{ route('users.index') }}" class="form-inline mb-2 mb-md-0">
                <div class="search-box mr-2">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama / email...">
                </div>
                <select name="role" class="form-control mr-2">
                    <option value="">Semua role</option>
                    @foreach($labelRole as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(request('role') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary mr-1" type="submit">Cari</button>
                @if(request('search') || request('role'))
                    <a href="{{ route('users.index') }}" class="btn btn-light border">Reset</a>
                @endif
            </form>

            <a href="{{ route('users.create') }}" class="btn btn-success">
                <i class="fas fa-user-plus mr-1"></i> Tambah User
            </a>
        </div>
    </div>

    <div class="card-body p-0 table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Pengguna</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Dibuat</th>
                    <th class="text-center" style="width:130px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $i => $u)
                    @php $diriSendiri = $u->id === auth()->id(); @endphp
                    <tr>
                        <td class="text-muted">{{ ($punyaPaging ? $users->firstItem() : 1) + $i }}</td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-init mr-3" style="background: {{ $warna[crc32($u->name) % count($warna)] }}">
                                    {{ $inisial($u->name) }}
                                </span>
                                <div>
                                    <div class="user-nama">
                                        {{ $u->name }}
                                        @if($diriSendiri)<span class="badge-anda">Anda</span>@endif
                                    </div>
                                    <div class="user-email">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="pill pill-{{ $u->role }}">{{ $labelRole[$u->role] ?? ucfirst($u->role) }}</span>
                        </td>
                        <td>
                            @if($u->is_active)
                                <span class="pill pill-aktif"><span class="dot"></span>Aktif</span>
                            @else
                                <span class="pill pill-nonaktif"><span class="dot"></span>Nonaktif</span>
                            @endif
                        </td>
                        <td>{{ $u->created_at ? $u->created_at->locale('id')->isoFormat('D MMM YYYY') : '-' }}</td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('users.show', $u->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a>
                            <a href="{{ route('users.edit', $u->id) }}" class="btn-icon btn-soft-warn" title="Edit"><i class="fas fa-pen"></i></a>
                            @unless($diriSendiri)
                                <form action="{{ route('users.destroy', $u->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon btn-soft-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <i class="fas fa-user-slash"></i>
                                Tidak ada user yang cocok dengan pencarian.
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
                @if($users->total() > 0)
                    Menampilkan {{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }} user
                @else
                    Tidak ada data
                @endif
            @else
                Total {{ $users->count() }} user
            @endif
        </small>
        @if($punyaPaging)
            <div>{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection