<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kwitansi Pembayaran</title>
    <style>
        @page { margin: 22px 28px; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10.5px; color: #222; margin: 0; }
        .container { border: 2px solid #1d4ed8; padding: 12px 16px; }
        h2 { text-align: center; margin: 0 0 2px; color: #1e3a8a; font-size: 17px; }
        .subtitle { text-align: center; margin: 0; color: #555; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 3px 4px; vertical-align: top; }
        .amount { border: 1px solid #1d4ed8; background: #eff6ff; padding: 5px 8px; font-size: 14px; font-weight: bold; color: #1e3a8a; }
        .signature { text-align: center; padding-top: 4px; }
        .footer { font-size: 8.5px; text-align: center; margin-top: 6px; color: #666; }
        hr { border: 0; border-top: 1px solid #1d4ed8; margin: 6px 0; }
    </style>
</head>
<body>
@php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 2, ',', '.'); @endphp

<div class="container">
    <h2>KOPERASI SIMPAN PINJAM</h2>
    <p class="subtitle">BUKTI PEMBAYARAN ANGSURAN</p>
    <hr>

    <table>
        <tr><td width="28%">Nomor Kwitansi</td><td>: {{ $pembayaran->kode_pembayaran }}</td></tr>
        <tr><td>Tanggal Pembayaran</td><td>: {{ $pembayaran->tanggal_bayar->format('d-m-Y') }}</td></tr>
        <tr><td>Nama Anggota</td><td>: {{ $pembayaran->angsuran->pinjaman->anggota->nama_anggota }}</td></tr>
        <tr><td>Nomor Pinjaman</td><td>: #{{ $pembayaran->angsuran->pinjaman_id }} &nbsp;&middot;&nbsp; Angsuran ke-{{ $pembayaran->angsuran->angsuran_ke }}</td></tr>
        <tr>
            <td>Jumlah Pembayaran</td>
            <td><div class="amount">{{ $rp($pembayaran->jumlah_bayar) }}</div></td>
        </tr>
        <tr><td>Alokasi Pokok</td><td>: {{ $rp($pembayaran->pokok_dibayar) }}</td></tr>
        <tr><td>Alokasi Bunga</td><td>: {{ $rp($pembayaran->bunga_dibayar) }}</td></tr>
        <tr><td>Keterangan</td><td>: {{ $pembayaran->keterangan ?? '-' }}</td></tr>
    </table>

    <table>
        <tr>
            <td width="60%"></td>
            <td class="signature">
                Petugas Koperasi
                <br><br><br>
                <strong>{{ $pembayaran->petugas->name ?? 'Petugas' }}</strong>
            </td>
        </tr>
    </table>

    <div class="footer">Simpan bukti pembayaran ini sebagai arsip transaksi.</div>
</div>
</body>
</html>