<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Koperasi</title>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #222; }
        h2 { margin: 0; text-align: center; }
        .periode { text-align: center; margin-bottom: 14px; color: #555; }
        h4 { margin: 14px 0 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #999; padding: 4px 6px; }
        th { background: #e9ecef; }
        .r { text-align: right; }
        .b { font-weight: bold; }
        .foot { margin-top: 14px; color: #777; font-size: 9px; }
    </style>
</head>
<body>
@php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp

<h2>LAPORAN KOPERASI</h2>
<div class="periode">Periode: {{ $dari->format('d/m/Y') }} s.d. {{ $sampai->format('d/m/Y') }}</div>

<h4>Ringkasan</h4>
<table>
    <tr><td>Simpanan Terverifikasi</td><td class="r">{{ $rp($totalSimpanan) }}</td></tr>
    <tr><td>Pinjaman Dicairkan</td><td class="r">{{ $rp($pinjamanDicairkan) }}</td></tr>
    <tr><td>Angsuran Diterima</td><td class="r">{{ $rp($angsuranDiterima) }}</td></tr>
    <tr><td>Sisa Piutang Saat Ini</td><td class="r">{{ $rp($sisaPiutang) }}</td></tr>
</table>

<h4>Rekap Simpanan (Terverifikasi)</h4>
<table>
    <tr><th>Jenis</th><th class="r">Transaksi</th><th class="r">Total</th></tr>
    @foreach($simpanan as $s)
        <tr><td>{{ $s['jenis'] }}</td><td class="r">{{ $s['transaksi'] }}</td><td class="r">{{ $rp($s['total']) }}</td></tr>
    @endforeach
    <tr class="b"><td>Total</td><td class="r">{{ array_sum(array_column($simpanan, 'transaksi')) }}</td><td class="r">{{ $rp($totalSimpanan) }}</td></tr>
</table>

<h4>Rekap Pinjaman (Berdasarkan Tanggal Pengajuan)</h4>
<table>
    <tr><th>Status</th><th class="r">Jumlah</th><th class="r">Diajukan</th><th class="r">Disetujui</th></tr>
    @foreach($pinjaman as $p)
        <tr>
            <td>{{ $p['status'] }}</td>
            <td class="r">{{ $p['jumlah'] }}</td>
            <td class="r">{{ $rp($p['diajukan']) }}</td>
            <td class="r">{{ $rp($p['disetujui']) }}</td>
        </tr>
    @endforeach
</table>

<h4>Rekap Angsuran</h4>
<table>
    <tr><th>Keterangan</th><th class="r" width="12%">Jumlah</th><th class="r" width="25%">Nominal</th></tr>
    @foreach($rekapAngsuran as $k)
        <tr class="{{ $k['bold'] ? 'b' : '' }}">
            <td>{!! str_replace('   ', '&nbsp;&nbsp;&nbsp;', e($k['label'])) !!}</td>
            <td class="r">{{ $k['jumlah'] ?? '' }}</td>
            <td class="r">{{ $rp($k['nominal']) }}</td>
        </tr>
    @endforeach
</table>

<h4>Rekap per Anggota</h4>
<table>
    <tr>
        <th>No</th><th>No. Anggota</th><th>Nama</th>
        <th class="r">Total Simpanan</th><th class="r">Pinjaman Cair</th>
        <th class="r">Angsuran Dibayar</th><th class="r">Sisa Piutang</th>
    </tr>
    @forelse($perAnggota as $i => $a)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $a['nomor'] }}</td>
            <td>{{ $a['nama'] }}</td>
            <td class="r">{{ $rp($a['simpanan']) }}</td>
            <td class="r">{{ $rp($a['cair']) }}</td>
            <td class="r">{{ $rp($a['bayar']) }}</td>
            <td class="r">{{ $rp($a['sisa']) }}</td>
        </tr>
    @empty
        <tr><td colspan="7" style="text-align:center">Belum ada data anggota.</td></tr>
    @endforelse
    @if(count($perAnggota))
        <tr class="b">
            <td colspan="3" class="r">Total</td>
            <td class="r">{{ $rp(array_sum(array_column($perAnggota, 'simpanan'))) }}</td>
            <td class="r">{{ $rp(array_sum(array_column($perAnggota, 'cair'))) }}</td>
            <td class="r">{{ $rp(array_sum(array_column($perAnggota, 'bayar'))) }}</td>
            <td class="r">{{ $rp(array_sum(array_column($perAnggota, 'sisa'))) }}</td>
        </tr>
    @endif
</table>

<h4>Angsuran Menunggak (per {{ today()->format('d/m/Y') }})</h4>
<table>
    <tr><th>No</th><th>Anggota</th><th>Pinjaman</th><th>Angsuran Ke</th><th>Jatuh Tempo</th><th class="r">Sisa Tagihan</th></tr>
    @forelse($tunggakan as $i => $a)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $a->pinjaman->anggota->nama_anggota ?? '-' }}</td>
            <td>#{{ $a->pinjaman_id }}</td>
            <td>Ke-{{ $a->angsuran_ke }}</td>
            <td>{{ $a->jatuh_tempo->format('d/m/Y') }}</td>
            <td class="r">{{ $rp(max(0, $a->total_tagihan - $a->total_dibayar)) }}</td>
        </tr>
    @empty
        <tr><td colspan="6" style="text-align:center">Tidak ada angsuran menunggak.</td></tr>
    @endforelse
</table>

<div class="foot">Dicetak: {{ now()->format('d/m/Y H:i') }} oleh {{ auth()->user()->name }}</div>
</body>
</html>