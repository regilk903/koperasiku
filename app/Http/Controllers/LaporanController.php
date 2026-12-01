<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanController extends Controller
{
    public function index(Request $request, LaporanService $service)
    {
        [$dari, $sampai] = $this->range($request);

        return view('laporan.index', $service->data($dari, $sampai));
    }

    public function pdf(Request $request, LaporanService $service)
    {
        [$dari, $sampai] = $this->range($request);
        $html = view('laporan.pdf', $service->data($dari, $sampai))->render();

        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $options->set('isFontSubsettingEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $nama = 'laporan-koperasi-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nama . '"',
        ]);
    }

    public function excel(Request $request, LaporanService $service)
    {
        [$dari, $sampai] = $this->range($request);
        $d = $service->data($dari, $sampai);

        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Laporan');
        $uang = '"Rp" #,##0';

        $sh->setCellValue('A1', 'LAPORAN KOPERASI');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sh->setCellValue('A2', 'Periode: ' . $dari->format('d/m/Y') . ' s.d. ' . $sampai->format('d/m/Y'));

        // Ringkasan
        $r = 4;
        $sh->setCellValue("A$r", 'RINGKASAN')->getStyle("A$r")->getFont()->setBold(true);
        $ringkas = [
            'Simpanan Terverifikasi' => $d['totalSimpanan'],
            'Pinjaman Dicairkan'     => $d['pinjamanDicairkan'],
            'Angsuran Diterima'      => $d['angsuranDiterima'],
            'Sisa Piutang Saat Ini'  => $d['sisaPiutang'],
        ];
        foreach ($ringkas as $label => $nilai) {
            $r++;
            $sh->setCellValue("A$r", $label);
            $sh->setCellValue("B$r", $nilai);
            $sh->getStyle("B$r")->getNumberFormat()->setFormatCode($uang);
        }

        // Rekap simpanan
        $r += 2;
        $sh->setCellValue("A$r", 'REKAP SIMPANAN (TERVERIFIKASI)')->getStyle("A$r")->getFont()->setBold(true);
        $r++;
        $sh->fromArray(['Jenis', 'Transaksi', 'Total'], null, "A$r");
        $sh->getStyle("A$r:C$r")->getFont()->setBold(true);
        foreach ($d['simpanan'] as $s) {
            $r++;
            $sh->setCellValue("A$r", $s['jenis']);
            $sh->setCellValue("B$r", $s['transaksi']);
            $sh->setCellValue("C$r", $s['total']);
            $sh->getStyle("C$r")->getNumberFormat()->setFormatCode($uang);
        }
        $r++;
        $sh->setCellValue("A$r", 'Total');
        $sh->setCellValue("C$r", $d['totalSimpanan']);
        $sh->getStyle("A$r:C$r")->getFont()->setBold(true);
        $sh->getStyle("C$r")->getNumberFormat()->setFormatCode($uang);

        // Rekap pinjaman
        $r += 2;
        $sh->setCellValue("A$r", 'REKAP PINJAMAN (BERDASARKAN TANGGAL PENGAJUAN)')->getStyle("A$r")->getFont()->setBold(true);
        $r++;
        $sh->fromArray(['Status', 'Jumlah', 'Diajukan', 'Disetujui'], null, "A$r");
        $sh->getStyle("A$r:D$r")->getFont()->setBold(true);
        foreach ($d['pinjaman'] as $p) {
            $r++;
            $sh->setCellValue("A$r", $p['status']);
            $sh->setCellValue("B$r", $p['jumlah']);
            $sh->setCellValue("C$r", $p['diajukan']);
            $sh->setCellValue("D$r", $p['disetujui']);
            $sh->getStyle("C$r:D$r")->getNumberFormat()->setFormatCode($uang);
        }

        // Rekap angsuran (keterangan)
        $r += 2;
        $sh->setCellValue("A$r", 'REKAP ANGSURAN')->getStyle("A$r")->getFont()->setBold(true);
        $r++;
        $sh->fromArray(['Keterangan', 'Jumlah', 'Nominal'], null, "A$r");
        $sh->getStyle("A$r:C$r")->getFont()->setBold(true);
        foreach ($d['rekapAngsuran'] as $k) {
            $r++;
            $sh->setCellValue("A$r", trim($k['label']));
            if ($k['jumlah'] !== null) {
                $sh->setCellValue("B$r", $k['jumlah']);
            }
            $sh->setCellValue("C$r", $k['nominal']);
            $sh->getStyle("C$r")->getNumberFormat()->setFormatCode($uang);
            if ($k['bold']) {
                $sh->getStyle("A$r:C$r")->getFont()->setBold(true);
            }
        }

        foreach (['A', 'B', 'C', 'D'] as $c) {
            $sh->getColumnDimension($c)->setAutoSize(true);
        }

        // Sheet rekap per anggota
        $m = $ss->createSheet();
        $m->setTitle('Rekap Anggota');
        $m->fromArray(['No', 'No. Anggota', 'Nama', 'Total Simpanan', 'Total Pinjaman Cair', 'Angsuran Dibayar', 'Sisa Piutang'], null, 'A1');
        $m->getStyle('A1:G1')->getFont()->setBold(true);
        $i = 1;
        foreach ($d['perAnggota'] as $a) {
            $i++;
            $m->setCellValue("A$i", $i - 1);
            $m->setCellValueExplicit("B$i", (string) $a['nomor'], DataType::TYPE_STRING);
            $m->setCellValue("C$i", $a['nama']);
            $m->setCellValue("D$i", $a['simpanan']);
            $m->setCellValue("E$i", $a['cair']);
            $m->setCellValue("F$i", $a['bayar']);
            $m->setCellValue("G$i", $a['sisa']);
            $m->getStyle("D$i:G$i")->getNumberFormat()->setFormatCode($uang);
        }
        $i++;
        $m->setCellValue("C$i", 'Total');
        foreach (['D' => 'simpanan', 'E' => 'cair', 'F' => 'bayar', 'G' => 'sisa'] as $col => $key) {
            $m->setCellValue("$col$i", array_sum(array_column($d['perAnggota'], $key)));
            $m->getStyle("$col$i")->getNumberFormat()->setFormatCode($uang);
        }
        $m->getStyle("A$i:G$i")->getFont()->setBold(true);
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $c) {
            $m->getColumnDimension($c)->setAutoSize(true);
        }

        // Sheet tunggakan
        $t = $ss->createSheet();
        $t->setTitle('Tunggakan');
        $t->fromArray(['No', 'Anggota', 'No. Anggota', 'Pinjaman', 'Angsuran Ke', 'Jatuh Tempo', 'Sisa Tagihan'], null, 'A1');
        $t->getStyle('A1:G1')->getFont()->setBold(true);
        $i = 1;
        foreach ($d['tunggakan'] as $a) {
            $i++;
            $t->setCellValue("A$i", $i - 1);
            $t->setCellValue("B$i", $a->pinjaman->anggota->nama_anggota ?? '-');
            $t->setCellValueExplicit("C$i", (string) ($a->pinjaman->anggota->nomor_anggota ?? '-'), DataType::TYPE_STRING);
            $t->setCellValue("D$i", '#' . $a->pinjaman_id);
            $t->setCellValue("E$i", $a->angsuran_ke);
            $t->setCellValue("F$i", $a->jatuh_tempo->format('d/m/Y'));
            $t->setCellValue("G$i", max(0, (float) $a->total_tagihan - (float) $a->total_dibayar));
            $t->getStyle("G$i")->getNumberFormat()->setFormatCode($uang);
        }
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $c) {
            $t->getColumnDimension($c)->setAutoSize(true);
        }

        $ss->setActiveSheetIndex(0);
        $nama = 'laporan-koperasi-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.xlsx';

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function range(Request $request): array
    {
        $v = $request->validate([
            'dari'   => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $dari = Carbon::parse($v['dari'] ?? now()->startOfYear())->startOfDay();
        $sampai = Carbon::parse($v['sampai'] ?? now())->endOfDay();

        return [$dari, $sampai];
    }
}