<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pinjaman</title>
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
<h3>LAPORAN PINJAMAN ANGGOTA</h3>
<div class="periode">
    Periode pencairan: {{ $periode['mulai'] ?? 'Awal' }} s/d {{ $periode['akhir'] ?? 'Sekarang' }}
</div>

<table>
    <thead>
        <tr>
            <th>Total Pencairan</th><th>Pokok Terjadwal</th><th>Bunga Terjadwal</th>
            <th>Pembayaran Diterima</th><th>Bunga Diterima</th><th>Sisa Piutang</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="r">{{ $rp($rekap['total_pinjaman']) }}</td>
            <td class="r">{{ $rp($rekap['total_pokok']) }}</td>
            <td class="r">{{ $rp($rekap['total_bunga']) }}</td>
            <td class="r">{{ $rp($rekap['total_dibayar']) }}</td>
            <td class="r">{{ $rp($rekap['bunga_diterima']) }}</td>
            <td class="r">{{ $rp($rekap['sisa_piutang']) }}</td>
        </tr>
    </tbody>
</table>

<h3 style="text-align:left; margin-top:16px;">Rincian Pinjaman</h3>

<table>
    <thead>
        <tr>
            <th>No</th><th>Anggota</th><th>Tanggal Pencairan</th><th>Pinjaman</th>
            <th>Tagihan</th><th>Dibayar</th><th>Sisa</th><th>Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($pinjamans as $index => $pinjaman)
            @php
                $tagihan = (float) $pinjaman->angsurans->sum('total_tagihan');
                $dibayar = (float) $pinjaman->angsurans->sum('total_dibayar');
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $pinjaman->anggota->nama_anggota }}</td>
                <td>{{ $pinjaman->disbursed_at?->format('d-m-Y') ?? '-' }}</td>
                <td class="r">{{ number_format($pinjaman->jumlah_disetujui, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($tagihan, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($dibayar, 2, ',', '.') }}</td>
                <td class="r">{{ number_format($tagihan - $dibayar, 2, ',', '.') }}</td>
                <td>{{ strtoupper($pinjaman->status) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center">Tidak ada data pinjaman.</td></tr>
        @endforelse
    </tbody>
</table>

<br><br>
<table class="ttd">
    <tr>
        <td>
            Petugas Koperasi
            <br><br><br><br>
            (................................)
        </td>
    </tr>
</table>
</body>
</html>