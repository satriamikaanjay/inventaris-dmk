<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanDataStokExcelExportService
{
    private const HEADER_GREEN_HEX = '1F573F';

    private const BULAN_INDO = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, int|float>  $ringkasan
     * @param  array<string, mixed>  $opsi
     */
    public function buatSpreadsheet(Collection $rows, array $ringkasan, array $opsi = []): Spreadsheet
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Sistem Inventaris DMK')
            ->setTitle('Laporan Pengajuan Permintaan Data Stok DMK')
            ->setSubject('Rekapitulasi Pengajuan Permintaan Data Stok per Cabang');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Permintaan Stok');
        $this->isiSheet($sheet, $rows, $ringkasan, $opsi);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function buatNamaFileExport(): string
    {
        return 'Laporan_Data_Stok_Permintaan_'.date('Ymd_His').'.xlsx';
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, int|float>  $ringkasan
     * @param  array<string, mixed>  $opsi
     */
    private function isiSheet(Worksheet $sheet, Collection $rows, array $ringkasan, array $opsi): void
    {
        $sheet->setShowGridlines(true);

        $lebarKolom = [
            'A' => 6,
            'B' => 20,
            'C' => 17,
            'D' => 22,
            'E' => 16,
            'F' => 18,
            'G' => 28,
            'H' => 11,
            'I' => 11,
            'J' => 16,
            'K' => 18,
            'L' => 14,
            'M' => 14,
            'N' => 28,
        ];
        foreach ($lebarKolom as $kol => $lebar) {
            $sheet->getColumnDimension($kol)->setWidth($lebar);
        }

        $sheet->getRowDimension(1)->setRowHeight(10);
        for ($r = 2; $r <= 5; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(18);
        }
        $sheet->getRowDimension(6)->setRowHeight(10);
        $sheet->getRowDimension(7)->setRowHeight(26);

        $this->isiKopHeader($sheet, $ringkasan, $opsi);
        $this->isiHeaderTabel($sheet);

        $baris = 8;
        if ($rows->isEmpty()) {
            $sheet->getRowDimension($baris)->setRowHeight(24);
            $sheet->mergeCells("A{$baris}:N{$baris}");
            $sheet->setCellValue("A{$baris}", 'NIHIL — Belum ada data pengajuan permintaan data stok sesuai filter terpilih.');
            $sheet->getStyle("A{$baris}:N{$baris}")->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 10, 'italic' => true, 'color' => ['rgb' => '475569']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);
            $barisDataAkhir = $baris;
            $baris++;
        } else {
            $nomor = 1;
            foreach ($rows as $row) {
                $sheet->getRowDimension($baris)->setRowHeight(20);
                $statusVal = (string) ($row['status'] ?? 'Menunggu');

                $sheet->setCellValue("A{$baris}", $nomor);
                $sheet->setCellValueExplicit("B{$baris}", (string) ($row['nomor_pengajuan'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$baris}", (string) ($row['tanggal_label'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D{$baris}", (string) ($row['pemohon'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$baris}", (string) ($row['divisi'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("F{$baris}", (string) ($row['cabang'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("G{$baris}", (string) ($row['nama_barang'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("H{$baris}", max(1, (int) ($row['jumlah'] ?? 1)));
                $sheet->setCellValueExplicit("I{$baris}", (string) ($row['satuan'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("J{$baris}", (float) ($row['harga_satuan'] ?? 0));
                $sheet->setCellValue("K{$baris}", (float) ($row['total_harga'] ?? 0));
                $sheet->setCellValueExplicit("L{$baris}", $statusVal, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("M{$baris}", (string) ($row['sumber'] ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("N{$baris}", (string) ($row['keterangan'] ?? '-'), DataType::TYPE_STRING);

                $stLower = strtolower($statusVal);
                if (in_array($stLower, ['disetujui', 'selesai'], true)) {
                    $sheet->getStyle("L{$baris}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCFCE7']],
                        'font' => ['color' => ['rgb' => '166534'], 'bold' => true],
                    ]);
                } elseif ($stLower === 'ditolak') {
                    $sheet->getStyle("L{$baris}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                        'font' => ['color' => ['rgb' => '991B1B'], 'bold' => true],
                    ]);
                } else {
                    $sheet->getStyle("L{$baris}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF3C7']],
                        'font' => ['color' => ['rgb' => '92400E'], 'bold' => true],
                    ]);
                }

                $baris++;
                $nomor++;
            }
            $barisDataAkhir = $baris - 1;

            $sheet->getStyle("A8:N{$barisDataAkhir}")->applyFromArray([
                'font' => ['name' => 'Calibri', 'size' => 10],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
            ]);
            foreach (['A', 'B', 'C', 'H', 'I', 'L', 'M'] as $colCenter) {
                $sheet->getStyle("{$colCenter}8:{$colCenter}{$barisDataAkhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            foreach (['D', 'E', 'F', 'G', 'N'] as $colLeft) {
                $sheet->getStyle("{$colLeft}8:{$colLeft}{$barisDataAkhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
            }
            $sheet->getStyle("H8:H{$barisDataAkhir}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("J8:K{$barisDataAkhir}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
        }

        $barisTotal = $baris;
        $sheet->getRowDimension($barisTotal)->setRowHeight(22);
        $sheet->mergeCells("A{$barisTotal}:G{$barisTotal}");
        $sheet->setCellValue("A{$barisTotal}", 'TOTAL KESELURUHAN ('.($ringkasan['total_permintaan'] ?? $rows->count()).' PENGAJUAN PERMINTAAN)');
        $sheet->setCellValue("H{$barisTotal}", $rows->isEmpty() ? 0 : "=SUM(H8:H{$barisDataAkhir})");
        $sheet->setCellValue("I{$barisTotal}", 'Total Unit');
        $sheet->setCellValue("J{$barisTotal}", 'Tanpa Ditolak');
        $sheet->setCellValue("K{$barisTotal}", $rows->isEmpty() ? 0 : "=SUMIF(L8:L{$barisDataAkhir},\"<>Ditolak\",K8:K{$barisDataAkhir})");
        $sheet->setCellValue("L{$barisTotal}", ($ringkasan['disetujui'] ?? 0).' ACC');
        $sheet->setCellValue("M{$barisTotal}", ($ringkasan['menunggu'] ?? 0).' Tunggu');
        $sheet->setCellValue("N{$barisTotal}", ($ringkasan['ditolak'] ?? 0).' Ditolak');

        $sheet->getStyle("A{$barisTotal}:N{$barisTotal}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);
        $sheet->getStyle("A{$barisTotal}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$barisTotal}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("K{$barisTotal}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

        $sheet->setAutoFilter("A7:N{$barisDataAkhir}");
        $sheet->freezePane('A8');

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
    }

    /**
     * @param  array<string, int|float>  $ringkasan
     * @param  array<string, mixed>  $opsi
     */
    private function isiKopHeader(Worksheet $sheet, array $ringkasan, array $opsi): void
    {
        $sheet->mergeCells('A2:B5');
        $sheet->mergeCells('C2:J5');
        $sheet->mergeCells('L2:N2');
        $sheet->mergeCells('L3:N3');
        $sheet->mergeCells('L4:N4');
        $sheet->mergeCells('L5:N5');

        $pencetak = trim((string) ($opsi['pencetak'] ?? '')) ?: 'Sistem Inventaris DMK';
        $labelFilter = trim((string) ($opsi['label_filter'] ?? '')) ?: 'Semua Periode & Semua Cabang';
        $tglIndo = $this->formatTanggalLengkapIndo(Carbon::now());

        $sheet->setCellValue('C2', "LAPORAN DATA STOK\nPENGAJUAN PERMINTAAN BARANG PER CABANG");
        $sheet->setCellValue('K2', 'FILTER');
        $sheet->setCellValue('L2', ': '.$labelFilter);
        $sheet->setCellValue('K3', 'DICETAK OLEH');
        $sheet->setCellValue('L3', ': '.$pencetak);
        $sheet->setCellValue('K4', 'TANGGAL');
        $sheet->setCellValue('L4', ': '.$tglIndo);
        $sheet->setCellValue('K5', 'RINGKASAN');
        $sheet->setCellValue('L5', ': '.($ringkasan['total_permintaan'] ?? 0).' Permintaan ('.number_format((int) ($ringkasan['total_unit_diminta'] ?? 0), 0, ',', '.').' Unit • '.($ringkasan['jumlah_cabang_peminta'] ?? 0).' Cabang)');

        $sheet->getStyle('A2:N5')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
            'font' => ['name' => 'Calibri', 'size' => 9, 'color' => ['rgb' => '000000']],
        ]);
        $sheet->getStyle('C2:J5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 13, 'bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle('K2:K5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 9, 'bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('L2:N5')->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        $thinBlack = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']];
        $sheet->getStyle('A2:B5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('C2:J5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('K2:N5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('K2:N5')->getBorders()->getHorizontal()->applyFromArray($thinBlack);
        $sheet->getStyle('K2:K5')->getBorders()->getRight()->applyFromArray($thinBlack);

        $logoPath = public_path('dmklogo.png');
        if (is_file($logoPath)) {
            $drawing = new Drawing;
            $drawing->setName('Logo DMK');
            $drawing->setDescription('Logo DMK');
            $drawing->setPath($logoPath);
            $drawing->setCoordinates('A2');
            $drawing->setResizeProportional(true);
            $drawing->setHeight(50);
            $drawing->setOffsetX(28);
            $drawing->setOffsetY(18);
            $drawing->setWorksheet($sheet);
        }
    }

    private function isiHeaderTabel(Worksheet $sheet): void
    {
        $headers = [
            'A7' => 'No',
            'B7' => 'No. Pengajuan',
            'C7' => 'Tgl Permintaan',
            'D7' => 'Nama Pemohon',
            'E7' => 'Divisi',
            'F7' => 'Dari Cabang',
            'G7' => 'Barang yang Diminta',
            'H7' => 'Jumlah',
            'I7' => 'Satuan',
            'J7' => 'Harga Satuan',
            'K7' => 'Total Harga',
            'L7' => 'Status',
            'M7' => 'Sumber',
            'N7' => 'Keterangan',
        ];
        foreach ($headers as $cell => $title) {
            $sheet->setCellValue($cell, $title);
        }

        $sheet->getStyle('A7:N7')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_GREEN_HEX]],
            'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9E2EC']],
                'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);
    }

    private function formatTanggalLengkapIndo(Carbon $dt): string
    {
        $bulan = self::BULAN_INDO[(int) $dt->format('n')] ?? $dt->format('F');

        return $dt->format('j').' '.$bulan.' '.$dt->format('Y');
    }
}
