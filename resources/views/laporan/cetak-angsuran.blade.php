<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Angsuran</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 9px; color: #222; }
        h2, h3 { text-align: center; margin: 4px 0; }
        h2 { color: #1e3a8a; }
        .periode { text-align: center; margin-bottom: 8px; color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #94a3b8; padding: 5px; }
        th { background: #1d4ed8; color: #fff; }
        .r { text-align: right; }
        .ttd td { border: none; text-align: right; }
    </style>
</head>
<body>
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 2, ',', '.');
    $teks = ['belum_bayar' => 'BELUM BAYAR', 'sebagian' => 'SEBAGIAN', 'lunas' => 'LUNAS', 'menunggak' => 'MENUNGGAK'];
@endphp

<h2>KOPERASI SIMPAN PINJAM</h2>
<h3>LAPORAN ANGSURAN ANGGOTA</h3>
<div class="periode">Periode jatuh tempo: {{ $periode['mulai'] ?? 'Awal' }} s/d {{ $periode['akhir'] ?? 'Sekarang' }}</div>

<table>
    <thead>
        <tr><th>Jumlah Angsuran</th><th>Total Tagihan</th><th>Total Dibayar</th><th>Sisa Tagihan</th><th>Tunggakan</th></tr>
    </thead>
    <tbody>
        <tr>
            <td class="r">{{ $rekap['jumlah'] }}</td>
            <td class="r">{{ $rp($rekap['tagihan']) }}</td>
            <td class="r">{{ $rp($rekap['dibayar']) }}</td>
            <td class="r">{{ $rp($rekap['sisa']) }}</td>
            <td class="r">{{ $rp($rekap['tunggakan']) }} ({{ $rekap['jumlah_tunggak'] }} angsuran)</td>
        </tr>
    </tbody>
</table>

<h3 style="text-align:left; margin-top:16px;">Rincian Angsuran</h3>
<table>
    <thead>
        <tr><th>No</th><th>Anggota</th><th>Pinjaman</th><th>Ke</th><th>Jatuh Tempo</th><th>Tagihan</th><th>Dibayar</th><th>Sisa</th><th>Status</th></tr>
    </thead>
    <tbody>
        @forelse($angsurans as $i => $a)
            @php $kunci = ($a->status !== 'lunas' && $a->jatuh_tempo->isBefore(today())) ? 'menunggak' : $a->status; @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $a->pinjaman->anggota->nama_anggota ?? '-' }}</td>
                <td>#{{ $a->pinjaman_id }}</td>
                <td>{{ $a->angsuran_ke }}</td>
                <td>{{ $a->jatuh_tempo->format('d-m-Y') }}</td>
                <td class="r">{{ number_format($a->total_tagihan, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($a->total_dibayar, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($a->sisa_tagihan, 2, ',', '.') }}</td>
                <td>{{ $teks[$kunci] ?? strtoupper($kunci) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align:center">Tidak ada data angsuran.</td></tr>
        @endforelse
    </tbody>
</table>

<br><br>
<table class="ttd">
    <tr><td>Petugas Koperasi<br><br><br><br>(................................)</td></tr>
</table>
</body>
</html>