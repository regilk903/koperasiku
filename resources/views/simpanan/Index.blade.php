@extends('layouts.app')
@section('title', 'Data Simpanan')
@section('page-title', 'Data Simpanan')

@push('styles')
<style>
    /* Perbaikan: tombol di header kartu tetap di kanan */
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
    .card .table-simpanan { border-collapse: separate; border-spacing: 0; }

    .card .table-simpanan thead th {
        background: linear-gradient(135deg, #1d4ed8, #2563eb);
        color: #fff;
        border: 0;
        border-right: 1px solid rgba(255,255,255,.18);
        padding: .8rem .65rem;
        font-size: .74rem;
        letter-spacing: .06em;
    }
    .card .table-simpanan thead th:last-child { border-right: 0; }

    .card .table-simpanan tbody td {
        padding: .75rem .65rem;
        border-top: 0;
        border-bottom: 1px solid #e2e8f0;
        border-right: 1px solid #eef2f7;
    }
    .card .table-simpanan tbody td:last-child { border-right: 0; }
    .card .table-simpanan tbody tr:last-child td { border-bottom: 1px solid #e2e8f0; }

    .kode { font-family: ui-monospace, 'Courier New', monospace; font-size: .76rem; color: #334155; background: #f1f5f9; padding: .2rem .45rem; border-radius: 6px; white-space: nowrap; }
    .jumlah { font-weight: 700; color: #0f172a; white-space: nowrap; }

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
    .pill-pokok { background: #dbeafe; color: #1d4ed8; }
    .pill-wajib { background: #dcfce7; color: #15803d; }
    .pill-sukarela { background: #fef3c7; color: #b45309; }
    .pill-lain { background: #f1f5f9; color: #475569; }
    .st-menunggu { background: #fef3c7; color: #b45309; }
    .st-terverifikasi { background: #dcfce7; color: #15803d; }
    .st-ditolak { background: #fee2e2; color: #b91c1c; }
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
    $norm = fn ($j) => strtolower(trim(preg_replace('/^simpanan\s*/i', '', (string) $j)));
    $inisial = fn ($nama) => collect(explode(' ', trim((string) $nama)))
        ->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    $warna = [
        'linear-gradient(135deg,#3b82f6,#1d4ed8)', 'linear-gradient(135deg,#22c55e,#15803d)',
        'linear-gradient(135deg,#f59e0b,#d97706)', 'linear-gradient(135deg,#8b5cf6,#6d28d9)',
        'linear-gradient(135deg,#06b6d4,#0e7490)', 'linear-gradient(135deg,#f43f5e,#be123c)',
    ];

    // Ringkasan (simpanan terverifikasi per jenis)
    $per = ['pokok' => 0.0, 'wajib' => 0.0, 'sukarela' => 0.0];
    foreach (DB::table('simpanans')->where('status', 'terverifikasi')
                 ->selectRaw('jenis_simpanan, SUM(jumlah) AS t')->groupBy('jenis_simpanan')->get() as $r) {
        $k = $norm($r->jenis_simpanan);
        $per[$k] = ($per[$k] ?? 0) + (float) $r->t;
    }
    $totalTerverifikasi = array_sum($per);

    // Jumlah per status untuk tab
    $hitung = DB::table('simpanans')->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
    $semua = $hitung->sum();
    $tabs = [
        ''              => ['Semua', $semua],
        'menunggu'      => ['Menunggu', $hitung['menunggu'] ?? 0],
        'terverifikasi' => ['Terverifikasi', $hitung['terverifikasi'] ?? 0],
        'ditolak'       => ['Ditolak', $hitung['ditolak'] ?? 0],
        'dibatalkan'    => ['Dibatalkan', $hitung['dibatalkan'] ?? 0],
    ];
    $statusAktif = (string) request('status', '');
    $punyaPaging = method_exists($simpanans, 'firstItem');
@endphp

{{-- ===== Ringkasan ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($per['pokok']) }}</h3><p>Simpanan Pokok</p></div>
            <div class="icon"><i class="fas fa-piggy-bank"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($per['wajib']) }}</h3><p>Simpanan Wajib</p></div>
            <div class="icon"><i class="fas fa-calendar-check"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($per['sukarela']) }}</h3><p>Simpanan Sukarela</p></div>
            <div class="icon"><i class="fas fa-hand-holding-heart"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary">
            <div class="inner"><h3 style="font-size:1.5rem">{{ $rp($totalTerverifikasi) }}</h3><p>Total Terverifikasi</p></div>
            <div class="icon"><i class="fas fa-coins"></i></div>
        </div>
    </div>
</div>

<div class="card">
    {{-- ===== Header + tombol tambah ===== --}}
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <span class="text-muted"><i class="fas fa-wallet mr-1"></i> Transaksi simpanan anggota koperasi.</span>
        <a href="{{ route('simpanan.create') }}" class="btn btn-success">
            <i class="fas fa-plus mr-1"></i> Tambah Simpanan
        </a>
    </div>

    {{-- ===== Tab status ===== --}}
    <div class="tab-status">
        @foreach($tabs as $nilai => [$label, $jumlah])
            <a href="{{ route('simpanan.index', array_merge(request()->except('status', 'page'), $nilai !== '' ? ['status' => $nilai] : [])) }}"
               class="{{ $statusAktif === (string) $nilai ? 'active' : '' }}">
                {{ $label }}<span class="cnt">{{ $jumlah }}</span>
            </a>
        @endforeach
    </div>

    {{-- ===== Filter ===== --}}
    <div class="px-3 pt-3">
        <form method="GET" action="{{ route('simpanan.index') }}">
            @if($statusAktif !== '')
                <input type="hidden" name="status" value="{{ $statusAktif }}">
            @endif
            <div class="form-row align-items-end">
                <div class="form-group col-lg-3 col-md-6">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari kode / nama anggota...">
                    </div>
                </div>
                <div class="form-group col-lg-2 col-md-6">
                    <select name="jenis" class="form-control">
                        <option value="">Semua jenis</option>
                        <option value="pokok" @selected(request('jenis') === 'pokok')>Pokok</option>
                        <option value="wajib" @selected(request('jenis') === 'wajib')>Wajib</option>
                        <option value="sukarela" @selected(request('jenis') === 'sukarela')>Sukarela</option>
                    </select>
                </div>
                <div class="form-group col-lg-2 col-md-4">
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-control" title="Dari tanggal">
                </div>
                <div class="form-group col-lg-2 col-md-4">
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" title="Sampai tanggal">
                </div>
                <div class="form-group col-lg-3 col-md-4">
                    <button type="submit" class="btn btn-primary mr-1"><i class="fas fa-filter mr-1"></i> Filter</button>
                    @if(request()->hasAny(['search', 'jenis', 'dari', 'sampai', 'status']))
                        <a href="{{ route('simpanan.index') }}" class="btn btn-light border">Reset</a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- ===== Tabel ===== --}}
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover table-simpanan mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Kode</th>
                    <th>Anggota</th>
                    <th>Jenis</th>
                    <th class="text-right">Jumlah</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th class="text-center" style="width:120px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($simpanans as $i => $s)
                    @php
                        $namaAnggota = $s->anggota->nama_anggota ?? '-';
                        $kunci = $norm($s->jenis_simpanan);
                        $kelasJenis = in_array($kunci, ['pokok', 'wajib', 'sukarela'], true) ? 'pill-' . $kunci : 'pill-lain';
                    @endphp
                    <tr>
                        <td class="text-muted">{{ ($punyaPaging ? $simpanans->firstItem() : 1) + $i }}</td>
                        <td><span class="kode">{{ $s->kode_transaksi }}</span></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-init mr-2" style="background: {{ $warna[crc32($namaAnggota) % count($warna)] }}">{{ $inisial($namaAnggota) }}</span>
                                <div>
                                    <div class="agt-nama">{{ $namaAnggota }}</div>
                                    <div class="agt-no">{{ $s->anggota->nomor_anggota ?? '-' }}</div>
                                </div>
                            </div>
                        </td>
                        <td><span class="pill {{ $kelasJenis }}">{{ ucfirst($kunci) }}</span></td>
                        <td class="text-right jumlah">{{ $rp($s->jumlah) }}</td>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($s->tanggal)->locale('id')->isoFormat('D MMM YYYY') }}</td>
                        <td><span class="pill st-{{ $s->status }}"><span class="dot"></span>{{ ucfirst($s->status) }}</span></td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('simpanan.show', $s->id) }}" class="btn-icon btn-soft-info" title="Detail"><i class="fas fa-eye"></i></a>
                            @if($s->status === 'menunggu')
                                <a href="{{ route('simpanan.edit', $s->id) }}" class="btn-icon btn-soft-warn" title="Edit"><i class="fas fa-pen"></i></a>
                                <form action="{{ route('simpanan.destroy', $s->id) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Batalkan transaksi simpanan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon btn-soft-danger" title="Batalkan"><i class="fas fa-ban"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fas fa-wallet"></i>
                                Tidak ada transaksi simpanan yang sesuai.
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
                @if($simpanans->total() > 0)
                    Menampilkan {{ $simpanans->firstItem() }}–{{ $simpanans->lastItem() }} dari {{ $simpanans->total() }} transaksi
                @else
                    Tidak ada data
                @endif
            @else
                Total {{ $simpanans->count() }} transaksi
            @endif
        </small>
        @if($punyaPaging)
            <div>{{ $simpanans->links() }}</div>
        @endif
    </div>
</div>
@endsection