<?php

namespace App\Services;

use App\Models\DataStok;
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

class DataStokExcelExportService
{
    private const HEADER_GREEN_HEX = '1F573F';

    private const BULAN_INDO = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Ambil data stok sesuai filter opsional.
     *
     * @return Collection<int, DataStok>
     */
    public function ambilDataStok(?string $search = null, ?string $satuan = null, ?string $statusStok = null): Collection
    {
        $query = DataStok::query();

        $s = trim((string) $search);
        if ($s !== '') {
            $query->where(function ($q) use ($s) {
                $q->where('nama_barang', 'like', "%{$s}%")
                    ->orWhere('satuan', 'like', "%{$s}%")
                    ->orWhere('keterangan', 'like', "%{$s}%");
            });
        }

        $sat = trim((string) $satuan);
        if ($sat !== '' && strtolower($sat) !== 'semua') {
            $query->where('satuan', $sat);
        }

        $st = strtolower(trim((string) $statusStok));
        if ($st === 'tersedia') {
            $query->where('jumlah', '>', 0);
        } elseif ($st === 'kosong') {
            $query->where('jumlah', '<=', 0);
        }

        return $query->orderBy('urutan')->orderBy('id')->get();
    }

    /**
     * Susun file Excel resmi Daftar Data Stok DMK.
     *
     * @param  array<string, mixed>  $opsi
     */
    public function buatSpreadsheet(array $opsi = []): Spreadsheet
    {
        $stoks = $this->ambilDataStok(
            $opsi['search'] ?? null,
            $opsi['satuan'] ?? null,
            $opsi['status_stok'] ?? null
        );

        if ($stoks->isEmpty()) {
            throw new \RuntimeException('Tidak ada data stok yang dapat diekspor ke Excel.');
        }

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Sistem Inventaris DMK')
            ->setTitle('Daftar Data Stok Barang DMK')
            ->setSubject('Rekapitulasi Persediaan Data Stok');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Stok DMK');
        $this->isiSheetStok($sheet, $stoks, $opsi);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    public function buatNamaFileExport(): string
    {
        return 'Daftar_Data_Stok_DMK_'.date('Ymd_His').'.xlsx';
    }

    /**
     * @param  Collection<int, DataStok>  $stoks
     * @param  array<string, mixed>  $opsi
     */
    private function isiSheetStok(Worksheet $sheet, Collection $stoks, array $opsi): void
    {
        $sheet->setShowGridlines(true);

        $lebarKolom = [
            'A' => 8,
            'B' => 32,
            'C' => 18,
            'D' => 16,
            'E' => 14,
            'F' => 15,
            'G' => 30,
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

        $this->isiKopHeader($sheet, $stoks, $opsi);
        $this->isiHeaderTabel($sheet);

        $baris = 8;
        $nomor = 1;
        foreach ($stoks as $stok) {
            $sheet->getRowDimension($baris)->setRowHeight(19);
            $jumlah = max(0, (int) $stok->jumlah);
            $isKosong = $jumlah <= 0;
            $satuan = trim((string) ($stok->satuan ?? '-'));
            if ($satuan === '') {
                $satuan = '-';
            }
            $ket = trim((string) ($stok->keterangan ?? ''));
            if ($ket === '') {
                $ket = $isKosong ? 'Stok kosong / perlu restock' : '-';
            }

            $sheet->setCellValue("A{$baris}", $nomor);
            $sheet->setCellValueExplicit("B{$baris}", (string) $stok->nama_barang, DataType::TYPE_STRING);
            $sheet->setCellValue("C{$baris}", (float) $stok->harga);
            $sheet->setCellValue("D{$baris}", $jumlah);
            $sheet->setCellValueExplicit("E{$baris}", $satuan, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$baris}", $isKosong ? 'Kosong' : 'Tersedia', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$baris}", $ket, DataType::TYPE_STRING);

            if ($isKosong) {
                $sheet->getStyle("A{$baris}:G{$baris}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEF2F2']],
                    'font' => ['color' => ['rgb' => '991B1B'], 'bold' => true],
                ]);
            }

            $baris++;
            $nomor++;
        }

        $barisDataAkhir = $baris - 1;
        $barisTotal = $baris;
        $sheet->getRowDimension($barisTotal)->setRowHeight(22);

        $sheet->getStyle("A8:G{$barisDataAkhir}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 10],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);
        $sheet->getStyle("A8:A{$barisDataAkhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("B8:B{$barisDataAkhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $sheet->getStyle("C8:C{$barisDataAkhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("D8:F{$barisDataAkhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("G8:G{$barisDataAkhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $sheet->getStyle("C8:C{$barisDataAkhir}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
        $sheet->getStyle("D8:D{$barisDataAkhir}")->getNumberFormat()->setFormatCode('#,##0');

        // Baris Total Akumulasi di bawah tabel
        $sheet->mergeCells("A{$barisTotal}:C{$barisTotal}");
        $sheet->setCellValue("A{$barisTotal}", 'TOTAL AKUMULASI STOK');
        $sheet->setCellValue("D{$barisTotal}", "=SUM(D8:D{$barisDataAkhir})");
        $sheet->setCellValue("E{$barisTotal}", $stoks->count().' Jenis');
        $sheet->setCellValue("F{$barisTotal}", $stoks->where('jumlah', '>', 0)->count().' Tersedia');
        $sheet->setCellValue("G{$barisTotal}", $stoks->where('jumlah', '<=', 0)->count().' Kosong');

        $sheet->getStyle("A{$barisTotal}:G{$barisTotal}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
        ]);
        $sheet->getStyle("D{$barisTotal}")->getNumberFormat()->setFormatCode('#,##0');

        $sheet->setAutoFilter("A7:G{$barisDataAkhir}");
        $sheet->freezePane('A8');

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_PORTRAIT);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
    }

    /**
     * @param  Collection<int, DataStok>  $stoks
     * @param  array<string, mixed>  $opsi
     */
    private function isiKopHeader(Worksheet $sheet, Collection $stoks, array $opsi): void
    {
        $sheet->mergeCells('A2:B5');
        $sheet->mergeCells('C2:E5');

        $pencetak = trim((string) ($opsi['pencetak'] ?? '')) ?: 'Sistem Inventaris DMK';
        $tglIndo = $this->formatTanggalIndo(Carbon::now());

        $sheet->setCellValue('C2', "DAFTAR DATA STOK\nPERLENGKAPAN KANTOR");
        $sheet->setCellValue('F2', 'MODUL');
        $sheet->setCellValue('G2', ': Data Stok Operasional DMK');
        $sheet->setCellValue('F3', 'DICETAK OLEH');
        $sheet->setCellValue('G3', ': '.$pencetak);
        $sheet->setCellValue('F4', 'TANGGAL');
        $sheet->setCellValue('G4', ': '.$tglIndo);
        $sheet->setCellValue('F5', 'RINGKASAN');
        $sheet->setCellValue('G5', ': '.$stoks->count().' Jenis Barang ('.number_format((int) $stoks->sum('jumlah'), 0, ',', '.').' Unit)');

        $sheet->getStyle('A2:G5')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
            'font' => ['name' => 'Calibri', 'size' => 9, 'color' => ['rgb' => '000000']],
        ]);

        $sheet->getStyle('C2:E5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 12, 'bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getStyle('F2:F5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 9, 'bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('G2:G5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 9, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $thinBlack = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']];
        $sheet->getStyle('A2:B5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('C2:E5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('F2:G5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('F2:G5')->getBorders()->getHorizontal()->applyFromArray($thinBlack);
        $sheet->getStyle('F2:F5')->getBorders()->getRight()->applyFromArray($thinBlack);

        $logoPath = public_path('dmklogo.png');
        if (is_file($logoPath)) {
            $drawing = new Drawing;
            $drawing->setName('Logo DMK');
            $drawing->setDescription('Logo DMK');
            $drawing->setPath($logoPath);
            $drawing->setCoordinates('A2');
            $drawing->setResizeProportional(true);
            $drawing->setHeight(52);
            $drawing->setOffsetX(65);
            $drawing->setOffsetY(18);
            $drawing->setWorksheet($sheet);
        }
    }

    private function isiHeaderTabel(Worksheet $sheet): void
    {
        $headers = [
            'A7' => 'No',
            'B7' => 'Nama Barang',
            'C7' => 'Harga Satuan',
            'D7' => 'Jumlah Stok',
            'E7' => 'Satuan',
            'F7' => 'Status',
            'G7' => 'Keterangan',
        ];
        foreach ($headers as $cell => $title) {
            $sheet->setCellValue($cell, $title);
        }

        $sheet->getStyle('A7:G7')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_GREEN_HEX]],
            'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9E2EC']],
                'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);
    }

    private function formatTanggalIndo(Carbon $dt): string
    {
        $bulan = self::BULAN_INDO[(int) $dt->format('n')] ?? $dt->format('F');

        return $dt->format('j').' '.$bulan.' '.$dt->format('Y');
    }
}
