<?php

namespace App\Http\Controllers;

use App\Models\Simpanan;
use App\Support\LaporanOutput;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaporanSimpananController extends Controller
{
    private const STATUS = ['menunggu', 'terverifikasi', 'ditolak', 'dibatalkan'];
    private const JENIS = ['pokok', 'wajib', 'sukarela'];

    public function index(Request $request)
    {
        $base = $this->baseQuery($request);
        $rekap = $this->hitungRekap(clone $base);

        $simpanans = (clone $base)->with('anggota')
            ->latest('tanggal')->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('laporan.simpanan', compact('simpanans', 'rekap'));
    }

    public function pdf(Request $request)
    {
        $base = $this->baseQuery($request);
        $rekap = $this->hitungRekap(clone $base);
        $simpanans = (clone $base)->with('anggota')->orderBy('tanggal')->orderBy('id')->get();
        $periode = $this->periode($request);

        return LaporanOutput::pdf(
            'laporan.cetak-simpanan',
            compact('simpanans', 'rekap', 'periode'),
            'a4', 'landscape',
            'laporan-simpanan.pdf'
        );
    }

    public function excel(Request $request)
    {
        $base = $this->baseQuery($request);
        $rekap = $this->hitungRekap(clone $base);
        $simpanans = (clone $base)->with('anggota')->orderBy('tanggal')->orderBy('id')->get();
        $periode = $this->periode($request);

        $baris = [];
        foreach ($simpanans as $i => $s) {
            $baris[] = [
                $i + 1,
                (string) $s->kode_transaksi,
                $s->tanggal?->format('d/m/Y') ?? '-',
                (string) ($s->anggota->nomor_anggota ?? '-'),
                (string) ($s->anggota->nama_anggota ?? '-'),
                ucfirst((string) $s->jenis_simpanan),
                (float) $s->jumlah,
                ucfirst((string) $s->status),
            ];
        }

        return LaporanOutput::excel(
            'LAPORAN SIMPANAN KOPERASI',
            'Periode transaksi: ' . ($periode['mulai'] ?? 'Awal') . ' s.d. ' . ($periode['akhir'] ?? 'Sekarang'),
            [
                ['Jumlah Transaksi', $rekap['jumlah'], false],
                ['Total Terverifikasi', $rekap['total_verifikasi'], true],
                ['Menunggu Verifikasi', $rekap['status']['menunggu']['t'], true],
            ],
            ['No', 'Kode Transaksi', 'Tanggal', 'No. Anggota', 'Nama Anggota', 'Jenis', 'Jumlah', 'Status'],
            $baris,
            [6],
            'laporan-simpanan.xlsx'
        );
    }

    // ------------------------------------------------------------------

    private function baseQuery(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status'        => ['nullable', Rule::in(self::STATUS)],
            'jenis'         => ['nullable', Rule::in(self::JENIS)],
        ]);

        return Simpanan::query()
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal', '>=', $request->tanggal_mulai))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal', '<=', $request->tanggal_akhir))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('jenis'), fn ($q) => $q->whereRaw('LOWER(jenis_simpanan) LIKE ?', ['%' . $request->jenis . '%']));
    }

    private function hitungRekap($query): array
    {
        $rows = $query->toBase()
            ->selectRaw('status, jenis_simpanan, COUNT(*) AS n, COALESCE(SUM(jumlah), 0) AS t')
            ->groupBy('status', 'jenis_simpanan')
            ->get();

        $status = [];
        foreach (self::STATUS as $st) {
            $status[$st] = ['n' => 0, 't' => 0.0];
        }
        $jenis = ['Pokok' => 0.0, 'Wajib' => 0.0, 'Sukarela' => 0.0];

        foreach ($rows as $r) {
            $st = (string) $r->status;
            $status[$st] ??= ['n' => 0, 't' => 0.0];
            $status[$st]['n'] += (int) $r->n;
            $status[$st]['t'] += (float) $r->t;

            if ($st === 'terverifikasi') {
                $k = ucfirst(strtolower(trim(preg_replace('/^simpanan\s*/i', '', (string) $r->jenis_simpanan))));
                $jenis[$k] = ($jenis[$k] ?? 0) + (float) $r->t;
            }
        }

        return [
            'jumlah'           => array_sum(array_column($status, 'n')),
            'status'           => $status,
            'jenis'            => $jenis,
            'total_verifikasi' => $status['terverifikasi']['t'],
        ];
    }

    private function periode(Request $request): array
    {
        return [
            'mulai' => $request->filled('tanggal_mulai') ? Carbon::parse($request->tanggal_mulai)->format('d-m-Y') : null,
            'akhir' => $request->filled('tanggal_akhir') ? Carbon::parse($request->tanggal_akhir)->format('d-m-Y') : null,
        ];
    }
}