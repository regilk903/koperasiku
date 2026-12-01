<?php

namespace App\Http\Controllers;

use App\Models\Angsuran;
use App\Support\LaporanOutput;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaporanAngsuranController extends Controller
{
    private const STATUS = ['belum_bayar', 'sebagian', 'lunas', 'menunggak'];

    public function index(Request $request)
    {
        $base = $this->baseQuery($request);
        $rekap = $this->hitungRekap(clone $base);

        $angsurans = (clone $base)->with('pinjaman.anggota')
            ->orderBy('jatuh_tempo')->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('laporan.angsuran', compact('angsurans', 'rekap'));
    }

    public function pdf(Request $request)
    {
        $base = $this->baseQuery($request);
        $rekap = $this->hitungRekap(clone $base);
        $angsurans = (clone $base)->with('pinjaman.anggota')->orderBy('jatuh_tempo')->orderBy('id')->get();
        $periode = $this->periode($request);

        return LaporanOutput::pdf(
            'laporan.cetak-angsuran',
            compact('angsurans', 'rekap', 'periode'),
            'a4', 'landscape',
            'laporan-angsuran.pdf'
        );
    }

    public function excel(Request $request)
    {
        $base = $this->baseQuery($request);
        $rekap = $this->hitungRekap(clone $base);
        $angsurans = (clone $base)->with('pinjaman.anggota')->orderBy('jatuh_tempo')->orderBy('id')->get();
        $periode = $this->periode($request);

        $baris = [];
        foreach ($angsurans as $i => $a) {
            $telat = $a->status !== 'lunas' && $a->jatuh_tempo->isBefore(today());
            $baris[] = [
                $i + 1,
                (string) ($a->pinjaman->anggota->nomor_anggota ?? '-'),
                (string) ($a->pinjaman->anggota->nama_anggota ?? '-'),
                '#' . $a->pinjaman_id,
                (int) $a->angsuran_ke,
                $a->jatuh_tempo->format('d/m/Y'),
                (float) $a->total_tagihan,
                (float) $a->total_dibayar,
                (float) $a->sisa_tagihan,
                $telat ? 'Menunggak' : ucfirst(str_replace('_', ' ', (string) $a->status)),
            ];
        }

        return LaporanOutput::excel(
            'LAPORAN ANGSURAN KOPERASI',
            'Periode jatuh tempo: ' . ($periode['mulai'] ?? 'Awal') . ' s.d. ' . ($periode['akhir'] ?? 'Sekarang'),
            [
                ['Jumlah Angsuran', $rekap['jumlah'], false],
                ['Total Tagihan', $rekap['tagihan'], true],
                ['Total Dibayar', $rekap['dibayar'], true],
                ['Sisa Tagihan', $rekap['sisa'], true],
                ['Angsuran Menunggak', $rekap['jumlah_tunggak'], false],
                ['Nominal Tunggakan', $rekap['tunggakan'], true],
            ],
            ['No', 'No. Anggota', 'Nama Anggota', 'Pinjaman', 'Angsuran Ke', 'Jatuh Tempo', 'Tagihan', 'Dibayar', 'Sisa', 'Status'],
            $baris,
            [6, 7, 8],
            'laporan-angsuran.xlsx'
        );
    }

    // ------------------------------------------------------------------

    private function baseQuery(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status'        => ['nullable', Rule::in(self::STATUS)],
        ]);

        $query = Angsuran::query()
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('jatuh_tempo', '>=', $request->tanggal_mulai))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('jatuh_tempo', '<=', $request->tanggal_akhir));

        if ($request->status === 'menunggak') {
            $query->where('status', '!=', 'lunas')->whereDate('jatuh_tempo', '<', today());
        } elseif ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query;
    }

    private function hitungRekap($query): array
    {
        $hariIni = today()->toDateString();

        $r = $query->toBase()->selectRaw("
            COUNT(*) AS n,
            COALESCE(SUM(total_tagihan), 0) AS tagihan,
            COALESCE(SUM(total_dibayar), 0) AS dibayar,
            COALESCE(SUM(pokok), 0) AS pokok,
            COALESCE(SUM(bunga), 0) AS bunga,
            COALESCE(SUM(CASE WHEN status <> 'lunas' AND jatuh_tempo < ? THEN total_tagihan - total_dibayar ELSE 0 END), 0) AS tunggakan,
            COALESCE(SUM(CASE WHEN status <> 'lunas' AND jatuh_tempo < ? THEN 1 ELSE 0 END), 0) AS n_tunggak
        ", [$hariIni, $hariIni])->first();

        return [
            'jumlah'         => (int) $r->n,
            'tagihan'        => (float) $r->tagihan,
            'dibayar'        => (float) $r->dibayar,
            'sisa'           => max(0, (float) $r->tagihan - (float) $r->dibayar),
            'pokok'          => (float) $r->pokok,
            'bunga'          => (float) $r->bunga,
            'tunggakan'      => (float) $r->tunggakan,
            'jumlah_tunggak' => (int) $r->n_tunggak,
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