<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanOutput
{
    public static function pdf(string $view, array $data, string $kertas, string $arah, string $nama)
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

    /**
     * @param array $ringkasan  [[label, nilai, apakahUang], ...]
     * @param array $kepala     judul kolom tabel
     * @param array $baris      data baris (urutan sama dengan $kepala)
     * @param array $kolomUang  indeks kolom (mulai 0) yang berformat rupiah
     */
    public static function excel(
        string $judul,
        string $periode,
        array $ringkasan,
        array $kepala,
        array $baris,
        array $kolomUang,
        string $nama
    ) {
        $uang = '"Rp" #,##0';

        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Laporan');

        $sh->setCellValue('A1', $judul);
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sh->setCellValue('A2', $periode);

        $r = 3;
        foreach ($ringkasan as [$label, $nilai, $isUang]) {
            $r++;
            $sh->setCellValue("A$r", $label);
            $sh->getStyle("A$r")->getFont()->setBold(true);
            $sh->setCellValue("B$r", $nilai);
            if ($isUang) {
                $sh->getStyle("B$r")->getNumberFormat()->setFormatCode($uang);
            }
        }

        $r += 2;
        $akhir = Coordinate::stringFromColumnIndex(count($kepala));
        $sh->fromArray($kepala, null, "A$r");
        $kepalaStyle = $sh->getStyle("A$r:$akhir$r");
        $kepalaStyle->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $kepalaStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1D4ED8');

        foreach ($baris as $row) {
            $r++;
            foreach (array_values($row) as $i => $v) {
                $sel = Coordinate::stringFromColumnIndex($i + 1) . $r;
                if (is_string($v)) {
                    $sh->setCellValueExplicit($sel, $v, DataType::TYPE_STRING);
                } else {
                    $sh->setCellValue($sel, $v);
                }
                if (in_array($i, $kolomUang, true)) {
                    $sh->getStyle($sel)->getNumberFormat()->setFormatCode($uang);
                }
            }
        }

        for ($i = 1; $i <= count($kepala); $i++) {
            $sh->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($ss) {
            (new Xlsx($ss))->save('php://output');
        }, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}