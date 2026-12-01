<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kartu Angsuran Pinjaman</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #222; }
        h2, h3 { text-align: center; margin: 3px 0; }
        h2 { color: #1e3a8a; }
        .subtitle { text-align: center; margin: 0 0 14px; color: #555; }
        .garis { border-bottom: 2px solid #1d4ed8; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #94a3b8; padding: 6px; }
        th { background: #1d4ed8; color: #fff; }
        .no-border td { border: none; padding: 3px 4px; }
        .r { text-align: right; }
        .c { text-align: center; }
        .ringkas th { background: #e8eef5; color: #1e293b; }
        .ttd { margin-top: 36px; }
        h4 { margin: 16px 0 4px; color: #1e3a8a; }
    </style>
</head>
<body>
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 2, ',', '.');
    $totalTagihan = (float) $pinjaman->angsurans->sum('total_tagihan');
    $totalDibayar = (float) $pinjaman->angsurans->sum('total_dibayar');
@endphp

<h2>KOPERASI SIMPAN PINJAM</h2>
<h3>KARTU ANGSURAN PINJAMAN</h3>
<p class="subtitle">Dokumen administrasi pembayaran angsuran anggota</p>
<div class="garis"></div>

<table class="no-border">
    <tr>
        <td width="22%">Nama Anggota</td>
        <td width="38%">: {{ $pinjaman->anggota->nama_anggota }}</td>
        <td width="20%">Nomor Pinjaman</td>
        <td>: #{{ $pinjaman->id }}</td>
    </tr>
    <tr>
        <td>Nomor Anggota</td>
        <td>: {{ $pinjaman->anggota->nomor_anggota }}</td>
        <td>Tanggal Pencairan</td>
        <td>: {{ $pinjaman->disbursed_at?->format('d-m-Y') ?? '-' }}</td>
    </tr>
    <tr>
        <td>Jumlah Pinjaman</td>
        <td>: {{ $rp($pinjaman->jumlah_disetujui) }}</td>
        <td>Bunga</td>
        <td>: {{ $pinjaman->bunga_persen + 0 }}% per tahun</td>
    </tr>
    <tr>
        <td>Tenor</td>
        <td>: {{ $pinjaman->tenor_bulan }} Bulan</td>
        <td>Status</td>
        <td>: {{ strtoupper($pinjaman->status) }}</td>
    </tr>
</table>

<h4>Jadwal Pembayaran Angsuran</h4>

<table>
    <thead>
        <tr>
            <th>No</th><th>Jatuh Tempo</th><th>Pokok</th><th>Bunga</th>
            <th>Total Tagihan</th><th>Dibayar</th><th>Sisa</th><th>Status</th>
        </tr>
    </thead>
    <tbody>
        @foreach($pinjaman->angsurans as $angsuran)
            <tr>
                <td class="c">{{ $angsuran->angsuran_ke }}</td>
                <td class="c">{{ $angsuran->jatuh_tempo->format('d-m-Y') }}</td>
                <td class="r">{{ number_format($angsuran->pokok, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($angsuran->bunga, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($angsuran->total_tagihan, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($angsuran->total_dibayar, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($angsuran->sisa_tagihan, 2, ',', '.') }}</td>
                <td class="c">{{ strtoupper(str_replace('_', ' ', $angsuran->status)) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="ringkas">
    <tr><th>Total Tagihan</th><th>Total Dibayar</th><th>Sisa Pinjaman</th></tr>
    <tr>
        <td class="r">{{ $rp($totalTagihan) }}</td>
        <td class="r">{{ $rp($totalDibayar) }}</td>
        <td class="r">{{ $rp($totalTagihan - $totalDibayar) }}</td>
    </tr>
</table>

<table class="no-border ttd">
    <tr>
        <td width="65%"></td>
        <td class="c">
            Petugas Koperasi
            <br><br><br><br>
            (................................)
        </td>
    </tr>
</table>
</body>
</html>