<?php

namespace App\Http\Controllers;

use App\Models\Angsuran;
use App\Models\PembayaranAngsuran;
use App\Models\Pinjaman;
use App\Support\LaporanOutput;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanPinjamanController extends Controller
{
    /**
     * Halaman laporan pinjaman dan tunggakan.
     */
    public function index(Request $request)
    {
        $base = $this->baseQuery($request);

        // Rekap dihitung dari SEMUA pinjaman pada periode (sebelum paginate)
        $ids = (clone $base)->pluck('id');
        $rekap = $this->hitungRekap($ids);

        $tunggakan = Angsuran::with('pinjaman.anggota')
            ->whereIn('pinjaman_id', $ids)
            ->whereDate('jatuh_tempo', '<', today())
            ->where('status', '!=', 'lunas')
            ->orderBy('jatuh_tempo')
            ->get();

        $pinjamans = $base->with(['anggota', 'angsurans'])
            ->latest('disbursed_at')
            ->paginate(15)
            ->withQueryString();

        return view('laporan.pinjaman', compact('pinjamans', 'rekap', 'tunggakan'));
    }

    /**
     * Cetak laporan pinjaman (PDF).
     */
    public function pdf(Request $request)
    {
        $pinjamans = $this->baseQuery($request)
            ->with(['anggota', 'angsurans'])
            ->orderBy('disbursed_at')
            ->get();

        $rekap = $this->hitungRekap($pinjamans->pluck('id'));

        $periode = [
            'mulai' => $request->filled('tanggal_mulai') ? \Carbon\Carbon::parse($request->tanggal_mulai)->format('d-m-Y') : null,
            'akhir' => $request->filled('tanggal_akhir') ? \Carbon\Carbon::parse($request->tanggal_akhir)->format('d-m-Y') : null,
        ];

        return $this->keluarkanPdf(
            'laporan.cetak-pinjaman',
            compact('pinjamans', 'rekap', 'periode'),
            'a4', 'landscape',
            'laporan-pinjaman.pdf'
        );
    }

    /**
     * Cetak kartu angsuran (PDF).
     */
    public function kartu(Pinjaman $pinjaman)
    {
        abort_unless(
            in_array($pinjaman->status, ['dicairkan', 'lunas'], true),
            404,
            'Kartu angsuran belum tersedia.'
        );

        $pinjaman->load([
            'anggota',
            'pengurus',
            'angsurans' => fn ($q) => $q->orderBy('angsuran_ke')->with('pembayarans'),
        ]);

        return $this->keluarkanPdf(
            'laporan.kartu-angsuran',
            compact('pinjaman'),
            'a4', 'portrait',
            'kartu-angsuran-' . $pinjaman->id . '.pdf'
        );
    }

    /**
     * Cetak kwitansi pembayaran (PDF).
     */
    public function kwitansi(PembayaranAngsuran $pembayaran)
    {
        $pembayaran->load(['angsuran.pinjaman.anggota', 'petugas']);

        return $this->keluarkanPdf(
            'laporan.kwitansi',
            compact('pembayaran'),
            'a5', 'landscape',
            'kwitansi-' . $pembayaran->kode_pembayaran . '.pdf'
        );
    }

        /**
     * Ekspor laporan pinjaman (Excel).
     */
    public function excel(Request $request)
    {
        $pinjamans = $this->baseQuery($request)
            ->with(['anggota', 'angsurans'])
            ->orderBy('disbursed_at')
            ->get();

        $rekap = $this->hitungRekap($pinjamans->pluck('id'));

        $baris = [];
        foreach ($pinjamans as $i => $p) {
            $tagihan = (float) $p->angsurans->sum('total_tagihan');
            $dibayar = (float) $p->angsurans->sum('total_dibayar');
            $baris[] = [
                $i + 1,
                (string) ($p->anggota->nomor_anggota ?? '-'),
                (string) ($p->anggota->nama_anggota ?? '-'),
                $p->disbursed_at?->format('d/m/Y') ?? '-',
                (float) $p->jumlah_disetujui,
                $tagihan,
                $dibayar,
                max(0, $tagihan - $dibayar),
                $p->status === 'lunas' ? 'Lunas' : 'Dicairkan',
            ];
        }

        return LaporanOutput::excel(
            'LAPORAN PINJAMAN KOPERASI',
            'Periode pencairan: ' . ($request->tanggal_mulai ?: 'Awal') . ' s.d. ' . ($request->tanggal_akhir ?: 'Sekarang'),
            [
                ['Total Pencairan', $rekap['total_pinjaman'], true],
                ['Pembayaran Diterima', $rekap['total_dibayar'], true],
                ['Bunga Diterima', $rekap['bunga_diterima'], true],
                ['Sisa Piutang', $rekap['sisa_piutang'], true],
            ],
            ['No', 'No. Anggota', 'Nama Anggota', 'Tanggal Cair', 'Jumlah Pinjaman', 'Total Tagihan', 'Sudah Dibayar', 'Sisa', 'Status'],
            $baris,
            [4, 5, 6, 7],
            'laporan-pinjaman.xlsx'
        );
    }

    // ------------------------------------------------------------------

    private function baseQuery(Request $request)
    {
        $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $query = Pinjaman::query()->whereIn('status', ['dicairkan', 'lunas']);

        if ($request->filled('tanggal_mulai')) {
            $query->whereDate('disbursed_at', '>=', $request->tanggal_mulai);
        }
        if ($request->filled('tanggal_akhir')) {
            $query->whereDate('disbursed_at', '<=', $request->tanggal_akhir);
        }

        return $query;
    }

    private function hitungRekap($ids): array
    {
        $jadwal = DB::table('angsurans')
            ->whereIn('pinjaman_id', $ids)
            ->selectRaw('COALESCE(SUM(pokok), 0) AS pokok, COALESCE(SUM(bunga), 0) AS bunga, COALESCE(SUM(total_tagihan - total_dibayar), 0) AS sisa')
            ->first();

        $bayar = DB::table('pembayaran_angsurans')
            ->join('angsurans', 'angsurans.id', '=', 'pembayaran_angsurans.angsuran_id')
            ->whereIn('angsurans.pinjaman_id', $ids)
            ->selectRaw('COALESCE(SUM(pembayaran_angsurans.jumlah_bayar), 0) AS total, COALESCE(SUM(pembayaran_angsurans.pokok_dibayar), 0) AS pokok, COALESCE(SUM(pembayaran_angsurans.bunga_dibayar), 0) AS bunga')
            ->first();

        return [
            'total_pinjaman' => (float) Pinjaman::whereIn('id', $ids)->sum('jumlah_disetujui'),
            'total_pokok'    => (float) $jadwal->pokok,
            'total_bunga'    => (float) $jadwal->bunga,
            'total_dibayar'  => (float) $bayar->total,
            'pokok_diterima' => (float) $bayar->pokok,
            'bunga_diterima' => (float) $bayar->bunga,
            'sisa_piutang'   => (float) $jadwal->sisa,
        ];
    }

    private function keluarkanPdf(string $view, array $data, string $kertas, string $arah, string $nama)
    {
        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $options->set('isFontSubsettingEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data)->render());
        $dompdf->setPaper($kertas, $arah);
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nama . '"',
        ]);
    }
}