@extends('layouts.app')
@section('title', 'Dashboard')
@section('page-title', 'Dashboard Koperasi')

@push('styles')
<style>
    .hero {
        background: linear-gradient(120deg, #1e3a8a 0%, #2563eb 55%, #38bdf8 100%);
        color: #fff;
        border-radius: 16px;
        padding: 1.6rem 1.8rem;
        box-shadow: 0 10px 30px rgba(37, 99, 235, .28);
    }
    .hero h3 { font-weight: 700; margin-bottom: .2rem; }
    .hero .tgl { opacity: .85; }
    .hero .btn-light { color: #1e3a8a; font-weight: 600; }
    .hero .btn-outline-light:hover { color: #1e3a8a; }
    .aksi-item {
        display: flex; justify-content: space-between; align-items: center;
        padding: .75rem 1.25rem; border-bottom: 1px solid #eef2f7; color: #334155;
    }
    .aksi-item:last-child { border-bottom: 0; }
    .aksi-item:hover { background: #f8fafc; color: #1d4ed8; text-decoration: none; }
    .kosong { color: #94a3b8; text-align: center; padding: 3rem 0; }
</style>
@endpush

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $user = auth()->user();
    $tanggal = now()->locale('id')->isoFormat('dddd, D MMMM YYYY');
    $kelola = in_array($user->role, ['admin', 'bendahara'], true);
    $badgeSimpanan = ['menunggu' => 'warning', 'terverifikasi' => 'success', 'ditolak' => 'danger', 'dibatalkan' => 'secondary'];
@endphp

{{-- ===== Banner sambutan ===== --}}
<div class="hero mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div class="mb-2">
            <h3>Halo, {{ $user->name }}!</h3>
            <div class="tgl"><i class="far fa-calendar-alt mr-1"></i> {{ $tanggal }} &middot; Login sebagai {{ ucfirst($user->role) }}</div>
        </div>
        <div>
            <a href="{{ route('anggota.create') }}" class="btn btn-light btn-sm mr-1 mb-1"><i class="fas fa-user-plus"></i> Anggota</a>
            <a href="{{ route('simpanan.create') }}" class="btn btn-light btn-sm mr-1 mb-1"><i class="fas fa-wallet"></i> Simpanan</a>
            <a href="{{ route('pinjaman.create') }}" class="btn btn-light btn-sm mr-1 mb-1"><i class="fas fa-hand-holding-usd"></i> Pinjaman</a>
            @if($kelola && Route::has('laporan.index'))
                <a href="{{ route('laporan.index') }}" class="btn btn-outline-light btn-sm mb-1"><i class="fas fa-file-alt"></i> Laporan</a>
            @endif
        </div>
    </div>
</div>

{{-- ===== Kotak statistik ===== --}}
<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner"><h3>{{ $totalAnggota }}</h3><p>Anggota Koperasi</p></div>
            <div class="icon"><i class="fas fa-users"></i></div>
            <a href="{{ route('anggota.index') }}" class="small-box-footer">Lihat Data <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>

    @if($lihatKeuangan)
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner"><h3 style="font-size:1.6rem">{{ $rp($totalSimpanan) }}</h3><p>Simpanan Terverifikasi</p></div>
                <div class="icon"><i class="fas fa-wallet"></i></div>
                <a href="{{ route('simpanan.index') }}" class="small-box-footer">Lihat Simpanan <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner"><h3>{{ $berjalan->n }}</h3><p>Pinjaman Berjalan ({{ $rp($berjalan->t) }})</p></div>
                <div class="icon"><i class="fas fa-hand-holding-usd"></i></div>
                <a href="{{ route('pinjaman.index') }}" class="small-box-footer">Lihat Pinjaman <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3 style="font-size:1.6rem">{{ $rp($sisaPiutang) }}</h3><p>Sisa Piutang</p></div>
                <div class="icon"><i class="fas fa-balance-scale"></i></div>
                <a href="{{ route('angsuran.index') }}" class="small-box-footer">Lihat Angsuran <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
    @elseif($totalUser !== null)
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3>{{ $totalUser }}</h3><p>Pengguna</p></div>
                <div class="icon"><i class="fas fa-user-cog"></i></div>
            </div>
        </div>
    @endif
</div>

@if($lihatKeuangan)

{{-- ===== Grafik utama ===== --}}
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-bar text-primary mr-1"></i> Simpanan &amp; Angsuran Diterima (6 Bulan Terakhir)</h3></div>
            <div class="card-body">
                <div style="position:relative;height:300px"><canvas id="chartTren"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie text-success mr-1"></i> Komposisi Simpanan</h3></div>
            <div class="card-body">
                @if($totalSimpanan > 0)
                    <div style="position:relative;height:300px"><canvas id="chartJenis"></canvas></div>
                @else
                    <div class="kosong">Belum ada simpanan terverifikasi.</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- ===== Perlu tindakan + status pinjaman ===== --}}
<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-bell text-warning mr-1"></i> Perlu Tindakan</h3></div>
            <div class="card-body p-0">
                <a class="aksi-item" href="{{ route('simpanan.index', ['status' => 'menunggu']) }}">
                    <span>Simpanan menunggu verifikasi</span>
                    <span class="badge badge-{{ $menungguSimpanan ? 'warning' : 'secondary' }}">{{ $menungguSimpanan }}</span>
                </a>
                <a class="aksi-item" href="{{ route('pinjaman.index', ['status' => 'diajukan']) }}">
                    <span>Pinjaman menunggu persetujuan</span>
                    <span class="badge badge-{{ $menungguPinjaman ? 'warning' : 'secondary' }}">{{ $menungguPinjaman }}</span>
                </a>
                <a class="aksi-item" href="{{ route('pinjaman.index', ['status' => 'disetujui']) }}">
                    <span>Pinjaman siap dicairkan</span>
                    <span class="badge badge-{{ $menungguCair ? 'info' : 'secondary' }}">{{ $menungguCair }}</span>
                </a>
                <a class="aksi-item" href="{{ route('angsuran.index') }}">
                    <span>Angsuran menunggak</span>
                    <span class="badge badge-{{ $tunggakanCount ? 'danger' : 'secondary' }}">{{ $tunggakanCount }}</span>
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-chart-pie text-info mr-1"></i> Status Pinjaman</h3></div>
            <div class="card-body">
                @if(array_sum($statusPinjaman) > 0)
                    <div style="position:relative;height:240px"><canvas id="chartStatus"></canvas></div>
                @else
                    <div class="kosong">Belum ada data pinjaman.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-clock text-danger mr-1"></i> Angsuran Jatuh Tempo (7 hari ke depan) &amp; Menunggak</h3></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Anggota</th><th>Pinjaman</th><th>Ke</th><th>Jatuh Tempo</th><th class="text-right">Sisa Tagihan</th><th></th></tr></thead>
                    <tbody>
                        @forelse($jatuhTempo as $a)
                            @php $telat = $a->jatuh_tempo->isBefore(today()); @endphp
                            <tr>
                                <td>{{ $a->pinjaman->anggota->nama_anggota ?? '-' }}</td>
                                <td>#{{ $a->pinjaman_id }}</td>
                                <td>{{ $a->angsuran_ke }}</td>
                                <td>
                                    {{ $a->jatuh_tempo->format('d-m-Y') }}
                                    @if($telat) <span class="badge badge-danger">Terlambat</span>
                                    @else <span class="badge badge-warning">Segera</span> @endif
                                </td>
                                <td class="text-right">{{ $rp(max(0, $a->total_tagihan - $a->total_dibayar)) }}</td>
                                <td class="text-right"><a href="{{ route('angsuran.show', $a->id) }}" class="btn btn-sm btn-info">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada angsuran yang jatuh tempo atau menunggak.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row">
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-receipt text-primary mr-1"></i> Simpanan Terbaru</h3></div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-hover mb-0">
                            <tbody>
                                @forelse($simpananTerbaru as $s)
                                    <tr>
                                        <td>
                                            <a href="{{ route('simpanan.show', $s->id) }}">{{ $s->anggota->nama_anggota ?? '-' }}</a><br>
                                            <small class="text-muted">{{ ucfirst($s->jenis_simpanan) }} &middot; {{ \Illuminate\Support\Carbon::parse($s->tanggal)->format('d-m-Y') }}</small>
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
            <div class="col-md-5">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-user-plus text-success mr-1"></i> Anggota Terbaru</h3></div>
                    <div class="card-body p-0">
                        @forelse($anggotaBaru as $g)
                            <a class="aksi-item" href="{{ route('anggota.show', $g->id) }}">
                                <span>{{ $g->nama_anggota }}<br><small class="text-muted">{{ $g->nomor_anggota }}</small></span>
                                <i class="fas fa-chevron-right text-muted"></i>
                            </a>
                        @empty
                            <div class="kosong py-4">Belum ada anggota.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@else
    <div class="card">
        <div class="card-body">
            Selamat datang di aplikasi KoperasiKu. Gunakan menu di sebelah kiri untuk melihat data simpanan, pinjaman, dan angsuran.
        </div>
    </div>
@endif
@endsection

@if($lihatKeuangan)
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const rp = v => 'Rp ' + Number(v).toLocaleString('id-ID');
    const tren = @json($tren);
    const jenis = @json($jenis);
    const status = @json($statusPinjaman);

    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#64748b';

    const elTren = document.getElementById('chartTren');
    if (elTren) {
        new Chart(elTren, {
            type: 'bar',
            data: {
                labels: tren.labels,
                datasets: [
                    { label: 'Simpanan', data: tren.simpanan, backgroundColor: '#3b82f6', borderRadius: 6 },
                    { label: 'Angsuran Diterima', data: tren.angsuran, backgroundColor: '#22c55e', borderRadius: 6 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: c => c.dataset.label + ': ' + rp(c.parsed.y) } }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#eef2f7' }, ticks: { callback: v => rp(v) } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    function donat(id, labels, data, colors, money) {
        const el = document.getElementById(id);
        if (!el) return;
        new Chart(el, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '62%',
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: c => c.label + ': ' + (money ? rp(c.parsed) : c.parsed) } }
                }
            }
        });
    }

    donat('chartJenis', Object.keys(jenis), Object.values(jenis), ['#06b6d4', '#22c55e', '#f59e0b', '#8b5cf6'], true);
    donat('chartStatus', Object.keys(status), Object.values(status),
          ['#f59e0b', '#06b6d4', '#3b82f6', '#22c55e', '#ef4444', '#94a3b8'], false);
})();
</script>
@endpush
@endif