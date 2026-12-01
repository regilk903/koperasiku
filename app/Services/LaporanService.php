<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Angsuran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    public function data(Carbon $dari, Carbon $sampai): array
    {
        $d1 = $dari->toDateString();
        $d2 = $sampai->toDateString();

        // ===== Rekap simpanan (terverifikasi) =====
        $simpananDb = DB::table('simpanans')
            ->where('status', 'terverifikasi')
            ->whereDate('tanggal', '>=', $d1)
            ->whereDate('tanggal', '<=', $d2)
            ->selectRaw('jenis_simpanan, COUNT(*) AS transaksi, SUM(jumlah) AS total')
            ->groupBy('jenis_simpanan')
            ->get()
            ->keyBy(fn ($r) => $this->normal($r->jenis_simpanan));

        $simpanan = [];
        foreach (['pokok', 'wajib', 'sukarela'] as $j) {
            $r = $simpananDb->pull($j);
            $simpanan[] = [
                'jenis'     => 'Simpanan ' . ucfirst($j),
                'transaksi' => (int) ($r->transaksi ?? 0),
                'total'     => (float) ($r->total ?? 0),
            ];
        }
        foreach ($simpananDb as $k => $r) {
            $simpanan[] = [
                'jenis'     => 'Simpanan ' . ucfirst($k),
                'transaksi' => (int) $r->transaksi,
                'total'     => (float) $r->total,
            ];
        }
        $totalSimpanan = array_sum(array_column($simpanan, 'total'));

        // ===== Rekap pinjaman (berdasarkan tanggal pengajuan) =====
        $pinjamanDb = DB::table('pinjamans')
            ->whereDate('created_at', '>=', $d1)
            ->whereDate('created_at', '<=', $d2)
            ->selectRaw('status, COUNT(*) AS jumlah, SUM(jumlah_pengajuan) AS diajukan, SUM(COALESCE(jumlah_disetujui, 0)) AS disetujui')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $pinjaman = [];
        foreach (['diajukan', 'disetujui', 'ditolak', 'dicairkan', 'lunas', 'dibatalkan'] as $st) {
            $r = $pinjamanDb->get($st);
            $pinjaman[] = [
                'status'    => ucfirst($st),
                'jumlah'    => (int) ($r->jumlah ?? 0),
                'diajukan'  => (float) ($r->diajukan ?? 0),
                'disetujui' => (float) ($r->disetujui ?? 0),
            ];
        }

        // ===== Kartu ringkasan =====
        $pinjamanDicairkan = (float) DB::table('pinjamans')
            ->whereNotNull('disbursed_at')
            ->whereDate('disbursed_at', '>=', $d1)
            ->whereDate('disbursed_at', '<=', $d2)
            ->sum(DB::raw('COALESCE(jumlah_disetujui, jumlah_pengajuan)'));

        $bayar = DB::table('pembayaran_angsurans')
            ->join('angsurans', 'angsurans.id', '=', 'pembayaran_angsurans.angsuran_id')
            ->whereDate('pembayaran_angsurans.tanggal_bayar', '>=', $d1)
            ->whereDate('pembayaran_angsurans.tanggal_bayar', '<=', $d2)
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(pembayaran_angsurans.jumlah_bayar), 0) AS total, COALESCE(SUM(pembayaran_angsurans.jumlah_bayar * angsurans.pokok / NULLIF(angsurans.total_tagihan, 0)), 0) AS pokok')
            ->first();

        $angsuranDiterima = (float) $bayar->total;
        $bagianPokok = round((float) $bayar->pokok, 2);
        $bagianBunga = round($angsuranDiterima - $bagianPokok, 2);

        $piutang = DB::table('angsurans')
            ->join('pinjamans', 'pinjamans.id', '=', 'angsurans.pinjaman_id')
            ->where('pinjamans.status', 'dicairkan')
            ->whereIn('angsurans.status', ['belum_bayar', 'sebagian'])
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(angsurans.total_tagihan - angsurans.total_dibayar), 0) AS sisa')
            ->first();

        $sisaPiutang = (float) $piutang->sisa;

        // ===== Tunggakan (per hari ini) =====
        $tunggakan = Angsuran::with('pinjaman.anggota')
            ->whereIn('status', ['belum_bayar', 'sebagian'])
            ->whereDate('jatuh_tempo', '<', today())
            ->orderBy('jatuh_tempo')
            ->get();

        $tunggakanNominal = (float) $tunggakan->sum(
            fn ($a) => max(0, (float) $a->total_tagihan - (float) $a->total_dibayar)
        );

        // ===== Rekap angsuran (keterangan) =====
        $rekapAngsuran = [
            ['label' => 'Angsuran dibayar pada periode ini (total)', 'jumlah' => (int) $bayar->n, 'nominal' => $angsuranDiterima, 'bold' => true],
            ['label' => '   • Bagian pokok', 'jumlah' => null, 'nominal' => $bagianPokok, 'bold' => false],
            ['label' => '   • Bagian bunga', 'jumlah' => null, 'nominal' => $bagianBunga, 'bold' => false],
            ['label' => 'Angsuran terlambat saat ini (belum dibayar, lewat jatuh tempo)', 'jumlah' => $tunggakan->count(), 'nominal' => $tunggakanNominal, 'bold' => false],
            ['label' => 'Sisa piutang seluruh angsuran yang belum dibayar', 'jumlah' => (int) $piutang->n, 'nominal' => $sisaPiutang, 'bold' => true],
        ];

        // ===== Rekap per anggota =====
        $simpananPer = DB::table('simpanans')
            ->where('status', 'terverifikasi')
            ->whereDate('tanggal', '>=', $d1)
            ->whereDate('tanggal', '<=', $d2)
            ->selectRaw('anggota_id, SUM(jumlah) AS t')
            ->groupBy('anggota_id')
            ->pluck('t', 'anggota_id');

        $cairPer = DB::table('pinjamans')
            ->whereNotNull('disbursed_at')
            ->whereDate('disbursed_at', '>=', $d1)
            ->whereDate('disbursed_at', '<=', $d2)
            ->selectRaw('anggota_id, SUM(COALESCE(jumlah_disetujui, jumlah_pengajuan)) AS t')
            ->groupBy('anggota_id')
            ->pluck('t', 'anggota_id');

        $bayarPer = DB::table('pembayaran_angsurans')
            ->join('angsurans', 'angsurans.id', '=', 'pembayaran_angsurans.angsuran_id')
            ->join('pinjamans', 'pinjamans.id', '=', 'angsurans.pinjaman_id')
            ->whereDate('pembayaran_angsurans.tanggal_bayar', '>=', $d1)
            ->whereDate('pembayaran_angsurans.tanggal_bayar', '<=', $d2)
            ->selectRaw('pinjamans.anggota_id AS anggota_id, SUM(pembayaran_angsurans.jumlah_bayar) AS t')
            ->groupBy('pinjamans.anggota_id')
            ->pluck('t', 'anggota_id');

        $sisaPer = DB::table('angsurans')
            ->join('pinjamans', 'pinjamans.id', '=', 'angsurans.pinjaman_id')
            ->where('pinjamans.status', 'dicairkan')
            ->selectRaw('pinjamans.anggota_id AS anggota_id, SUM(angsurans.total_tagihan - angsurans.total_dibayar) AS t')
            ->groupBy('pinjamans.anggota_id')
            ->pluck('t', 'anggota_id');

        $perAnggota = Anggota::orderBy('nomor_anggota')
            ->get(['id', 'nomor_anggota', 'nama_anggota'])
            ->map(fn ($a) => [
                'nomor'    => $a->nomor_anggota,
                'nama'     => $a->nama_anggota,
                'simpanan' => (float) ($simpananPer[$a->id] ?? 0),
                'cair'     => (float) ($cairPer[$a->id] ?? 0),
                'bayar'    => (float) ($bayarPer[$a->id] ?? 0),
                'sisa'     => (float) ($sisaPer[$a->id] ?? 0),
            ])
            ->all();

        return compact(
            'dari', 'sampai', 'simpanan', 'totalSimpanan', 'pinjaman',
            'pinjamanDicairkan', 'angsuranDiterima', 'sisaPiutang', 'tunggakan',
            'rekapAngsuran', 'perAnggota'
        );
    }

    private function normal(?string $jenis): string
    {
        return strtolower(trim(preg_replace('/^simpanan\s*/i', '', (string) $jenis)));
    }
}