@extends('layouts.app')
@section('title', 'Transaksi Saya')
@section('page-title', 'Transaksi Saya')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $tab = request('tab', 'simpanan');
    $badgeSimpanan = ['menunggu' => 'warning', 'terverifikasi' => 'success', 'ditolak' => 'danger', 'dibatalkan' => 'secondary'];
    $badgePinjaman = ['diajukan' => 'warning', 'disetujui' => 'info', 'dicairkan' => 'primary', 'lunas' => 'success', 'ditolak' => 'danger', 'dibatalkan' => 'secondary'];
    $badgeAngsuran = ['belum_bayar' => 'secondary', 'sebagian' => 'warning', 'lunas' => 'success'];
    $label = fn ($s) => ucfirst(str_replace('_', ' ', (string) $s));
@endphp

@if(! $anggota)
    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle mr-1"></i>
        Akun Anda belum terhubung dengan data anggota. Hubungi admin koperasi.
    </div>
@else
    <div class="card card-outline card-primary">
        <div class="card-body">
            <strong>{{ $anggota->nama_anggota }}</strong>
            <span class="text-muted"> &middot; No. Anggota {{ $anggota->nomor_anggota }}</span>
            <div class="mt-2 text-muted">
                Simpanan terverifikasi: <strong class="text-dark">{{ $rp($ringkasan['total_simpanan']) }}</strong>
                &middot; Sisa tagihan: <strong class="text-dark">{{ $rp($ringkasan['sisa_tagihan']) }}</strong>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header p-2">
            <ul class="nav nav-pills">
                <li class="nav-item"><a class="nav-link {{ $tab === 'simpanan' ? 'active' : '' }}" href="#tab-simpanan" data-toggle="tab">Simpanan</a></li>
                <li class="nav-item"><a class="nav-link {{ $tab === 'pinjaman' ? 'active' : '' }}" href="#tab-pinjaman" data-toggle="tab">Pinjaman</a></li>
                <li class="nav-item"><a class="nav-link {{ $tab === 'angsuran' ? 'active' : '' }}" href="#tab-angsuran" data-toggle="tab">Angsuran</a></li>
            </ul>
        </div>
        <div class="card-body p-0">
            <div class="tab-content">

                {{-- SIMPANAN --}}
                <div class="tab-pane {{ $tab === 'simpanan' ? 'active' : '' }}" id="tab-simpanan">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Tanggal</th><th>Jenis</th><th class="text-right">Jumlah</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse($simpanans as $s)
                                    <tr>
                                        <td>{{ \Illuminate\Support\Carbon::parse($s->tanggal)->format('d-m-Y') }}</td>
                                        <td>{{ ucfirst($s->jenis_simpanan) }}</td>
                                        <td class="text-right">{{ $rp($s->jumlah) }}</td>
                                        <td><span class="badge badge-{{ $badgeSimpanan[$s->status] ?? 'secondary' }}">{{ $label($s->status) }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada transaksi simpanan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3">{{ $simpanans->links() }}</div>
                </div>

                {{-- PINJAMAN --}}
                <div class="tab-pane {{ $tab === 'pinjaman' ? 'active' : '' }}" id="tab-pinjaman">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>No</th><th>Pengajuan</th><th class="text-right">Diajukan</th><th class="text-right">Disetujui</th><th>Tenor</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse($pinjamans as $p)
                                    <tr>
                                        <td>#{{ $p->id }}</td>
                                        <td>{{ $p->created_at?->format('d-m-Y') }}</td>
                                        <td class="text-right">{{ $rp($p->jumlah_pengajuan) }}</td>
                                        <td class="text-right">{{ $p->jumlah_disetujui ? $rp($p->jumlah_disetujui) : '-' }}</td>
                                        <td>{{ $p->tenor_bulan }} bulan</td>
                                        <td><span class="badge badge-{{ $badgePinjaman[$p->status] ?? 'secondary' }}">{{ $label($p->status) }}</span></td>
                                        <td class="text-right text-nowrap">
                                            <a href="{{ route('transaksi.pinjaman', $p->id) }}" class="btn btn-sm btn-info">Detail</a>
                                            @if(in_array($p->status, ['dicairkan', 'lunas'], true))
                                                <a href="{{ route('transaksi.kartu', $p->id) }}" target="_blank" class="btn btn-sm btn-danger"><i class="fas fa-file-pdf"></i> Kartu</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pinjaman.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3">{{ $pinjamans->links() }}</div>
                </div>

                {{-- ANGSURAN --}}
                <div class="tab-pane {{ $tab === 'angsuran' ? 'active' : '' }}" id="tab-angsuran">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Pinjaman</th><th>Ke</th><th>Jatuh Tempo</th><th class="text-right">Tagihan</th><th class="text-right">Dibayar</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse($angsurans as $a)
                                    @php $telat = $a->status !== 'lunas' && $a->jatuh_tempo->isBefore(today()); @endphp
                                    <tr>
                                        <td>#{{ $a->pinjaman_id }}</td>
                                        <td>{{ $a->angsuran_ke }}</td>
                                        <td>
                                            {{ $a->jatuh_tempo->format('d-m-Y') }}
                                            @if($telat) <span class="badge badge-danger">Terlambat</span> @endif
                                        </td>
                                        <td class="text-right">{{ $rp($a->total_tagihan) }}</td>
                                        <td class="text-right">{{ $rp($a->total_dibayar) }}</td>
                                        <td><span class="badge badge-{{ $badgeAngsuran[$a->status] ?? 'secondary' }}">{{ $label($a->status) }}</span></td>
                                        <td class="text-right"><a href="{{ route('transaksi.pinjaman', $a->pinjaman_id) }}" class="btn btn-sm btn-info">Detail</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada angsuran.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3">{{ $angsurans->links() }}</div>
                </div>

            </div>
        </div>
    </div>
@endif
@endsection