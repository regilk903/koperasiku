<?php

namespace App\Http\Controllers;

use App\Models\Angsuran;
use App\Models\PembayaranAngsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Support\RingkasanAnggota;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;

class TransaksiSayaController extends Controller
{
    public function index(Request $request)
    {
        $anggota = $request->user()->anggota;

        if (! $anggota) {
            return view('transaksi.saya', ['anggota' => null]);
        }

        $id = $anggota->id;

        $simpanans = Simpanan::where('anggota_id', $id)
            ->latest('tanggal')->latest('id')
            ->paginate(10, ['*'], 'simpanan_page')
            ->withQueryString()->appends(['tab' => 'simpanan']);

        $pinjamans = Pinjaman::where('anggota_id', $id)
            ->latest('id')
            ->paginate(10, ['*'], 'pinjaman_page')
            ->withQueryString()->appends(['tab' => 'pinjaman']);

        $angsurans = Angsuran::with('pinjaman')
            ->whereHas('pinjaman', fn ($q) => $q->where('anggota_id', $id))
            ->orderByRaw("status = 'lunas'")
            ->orderBy('jatuh_tempo')
            ->paginate(10, ['*'], 'angsuran_page')
            ->withQueryString()->appends(['tab' => 'angsuran']);

        $ringkasan = RingkasanAnggota::untuk($id);

        return view('transaksi.saya', compact('anggota', 'simpanans', 'pinjamans', 'angsurans', 'ringkasan'));
    }

    public function pinjaman(Request $request, Pinjaman $pinjaman)
    {
        $this->pastikanMilik($request, $pinjaman);

        $pinjaman->load([
            'anggota',
            'angsurans' => fn ($q) => $q->orderBy('angsuran_ke')->with('pembayarans'),
        ]);

        return view('transaksi.pinjaman', compact('pinjaman'));
    }

    public function kartu(Request $request, Pinjaman $pinjaman)
    {
        $this->pastikanMilik($request, $pinjaman);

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

    public function kwitansi(Request $request, PembayaranAngsuran $pembayaran)
    {
        $pembayaran->load(['angsuran.pinjaman.anggota', 'petugas']);

        $this->pastikanMilik($request, $pembayaran->angsuran->pinjaman);

        return $this->keluarkanPdf(
            'laporan.kwitansi',
            compact('pembayaran'),
            'a5', 'landscape',
            'kwitansi-' . $pembayaran->kode_pembayaran . '.pdf'
        );
    }

    // ------------------------------------------------------------------

    private function pastikanMilik(Request $request, Pinjaman $pinjaman): void
    {
        $anggotaId = $request->user()->anggota_id;

        abort_unless(
            $anggotaId && (int) $pinjaman->anggota_id === (int) $anggotaId,
            403,
            'Data ini bukan milik Anda.'
        );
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