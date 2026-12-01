<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Simpanan</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9px; color: #222; }
        h2, h3 { text-align: center; margin: 4px 0; }
        h2 { color: #1e3a8a; }
        .periode { text-align: center; margin-bottom: 8px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #94a3b8; padding: 5px; }
        th { background: #1d4ed8; color: #fff; }
        .r { text-align: right; }
        .total td { background: #eff6ff; font-weight: bold; }
        .ttd td { border: none; text-align: right; }
    </style>
</head>
<body>
@php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 2, ',', '.'); @endphp

<h2>KOPERASI SIMPAN PINJAM</h2>
<h3>LAPORAN SIMPANAN ANGGOTA</h3>
<div class="periode">Periode transaksi: {{ $periode['mulai'] ?? 'Awal' }} s/d {{ $periode['akhir'] ?? 'Sekarang' }}</div>

<table>
    <thead>
        <tr><th>Jumlah Transaksi</th><th>Terverifikasi</th><th>Menunggu</th><th>Ditolak</th><th>Dibatalkan</th></tr>
    </thead>
    <tbody>
        <tr>
            <td class="r">{{ $rekap['jumlah'] }}</td>
            <td class="r">{{ $rp($rekap['status']['terverifikasi']['t']) }}</td>
            <td class="r">{{ $rp($rekap['status']['menunggu']['t']) }}</td>
            <td class="r">{{ $rekap['status']['ditolak']['n'] }} transaksi</td>
            <td class="r">{{ $rekap['status']['dibatalkan']['n'] }} transaksi</td>
        </tr>
    </tbody>
</table>

<h3 style="text-align:left; margin-top:16px;">Rekap per Jenis (Terverifikasi)</h3>
<table style="width:50%">
    <thead><tr><th>Jenis</th><th>Total</th></tr></thead>
    <tbody>
        @foreach($rekap['jenis'] as $nama => $total)
            <tr><td>{{ $nama }}</td><td class="r">{{ $rp($total) }}</td></tr>
        @endforeach
        <tr class="total"><td>Total</td><td class="r">{{ $rp($rekap['total_verifikasi']) }}</td></tr>
    </tbody>
</table>

<h3 style="text-align:left; margin-top:16px;">Rincian Transaksi</h3>
<table>
    <thead>
        <tr><th>No</th><th>Kode</th><th>Tanggal</th><th>Anggota</th><th>Jenis</th><th>Jumlah</th><th>Status</th></tr>
    </thead>
    <tbody>
        @forelse($simpanans as $i => $s)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $s->kode_transaksi }}</td>
                <td>{{ $s->tanggal?->format('d-m-Y') ?? '-' }}</td>
                <td>{{ $s->anggota->nama_anggota ?? '-' }}</td>
                <td>{{ ucfirst($s->jenis_simpanan) }}</td>
                <td class="r">{{ number_format($s->jumlah, 2, ',', '.') }}</td>
                <td>{{ strtoupper($s->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align:center">Tidak ada data simpanan.</td></tr>
        @endforelse
    </tbody>
</table>

<br><br>
<table class="ttd">
    <tr><td>Petugas Koperasi<br><br><br><br>(................................)</td></tr>
</table>
</body>
</html>