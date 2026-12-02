<?php

namespace App\Services;

use App\Models\Cabang;
use App\Models\DetailAset;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AsetExcelExportService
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
     * Ambil daftar cabang beserta jumlah aset aktif (global dan opsional terfilter).
     *
     * @return array{cabangs: array<int, array<string, mixed>>, total_semua_aset: int, total_terfilter: int}
     */
    public function ambilDaftarCabangUntukExport(?string $search = null, ?string $filterTipe = null, array $filterTambahan = []): array
    {
        $cabangs = Cabang::orderBy('nama_cabang')->get();

        $totalPerCabang = DetailAset::query()
            ->selectRaw('cabang_id, COUNT(*) as jml')
            ->groupBy('cabang_id')
            ->pluck('jml', 'cabang_id');

        $adaFilter = trim((string) $search) !== ''
            || (trim((string) $filterTipe) !== '' && trim((string) $filterTipe) !== 'Semua')
            || array_filter(DetailAset::normalisasiFilterTambahan($filterTambahan)) !== [];

        $filteredPerCabang = $adaFilter
            ? DetailAset::queryTerfilter($search, $filterTipe, null, $filterTambahan)
                ->selectRaw('cabang_id, COUNT(*) as jml')
                ->groupBy('cabang_id')
                ->pluck('jml', 'cabang_id')
            : $totalPerCabang;

        $daftar = [];
        $totalGlobal = 0;
        $totalFiltered = 0;

        foreach ($cabangs as $cab) {
            $id = (int) $cab->getKey();
            $jmlTotal = (int) ($totalPerCabang[$id] ?? 0);
            $jmlFilter = (int) ($filteredPerCabang[$id] ?? 0);
            $totalGlobal += $jmlTotal;
            $totalFiltered += $jmlFilter;

            $daftar[] = [
                'id' => $id,
                'nama_cabang' => (string) $cab->nama_cabang,
                'total_aset' => $jmlTotal,
                'filtered_aset' => $jmlFilter,
            ];
        }

        return [
            'cabangs' => $daftar,
            'total_semua_aset' => $totalGlobal,
            'total_terfilter' => $totalFiltered,
        ];
    }

    /**
     * Susun file Excel DMK sesuai format resmi FORM INVENTARIS DMK per cabang.
     *
     * @param  array<string, mixed>  $opsi
     */
    public function buatSpreadsheet(string $cabangSelection, array $opsi = []): Spreadsheet
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $search = trim((string) ($opsi['search'] ?? ''));
        $filterTipe = trim((string) ($opsi['filter_tipe'] ?? ''));
        $terapkanFilter = ! empty($opsi['terapkan_filter']);
        $filterTambahan = $terapkanFilter ? (array) ($opsi['filter_tambahan'] ?? []) : [];

        $cabangsTarget = $this->resolveCabangTarget($cabangSelection);
        if ($cabangsTarget->isEmpty()) {
            throw new \RuntimeException('Cabang yang dipilih tidak ditemukan.');
        }

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()
            ->setCreator('Sistem Inventaris DMK')
            ->setTitle('Daftar Inventaris Kantor DMK')
            ->setSubject('Rekapitulasi Data Aset Per Cabang');

        $usedSheetTitles = [];
        $sheetDibuat = 0;
        $isAllBranches = strtolower(trim($cabangSelection)) === 'all';

        foreach ($cabangsTarget as $cabang) {
            $asets = $this->ambilAsetCabang(
                (int) $cabang->getKey(),
                $terapkanFilter ? $search : null,
                $terapkanFilter ? $filterTipe : null,
                $filterTambahan
            );

            if ($isAllBranches && $asets->isEmpty()) {
                continue;
            }

            if (! $isAllBranches && $asets->isEmpty()) {
                throw new \RuntimeException(
                    "Cabang \"{$cabang->nama_cabang}\" belum memiliki data aset".($terapkanFilter ? ' yang sesuai filter.' : '.')
                );
            }

            $sheet = $sheetDibuat === 0
                ? $spreadsheet->getActiveSheet()
                : $spreadsheet->createSheet();

            $judulSheet = $this->formatJudulSheetCabang((string) $cabang->nama_cabang, $usedSheetTitles);
            $usedSheetTitles[] = strtolower($judulSheet);
            $sheet->setTitle($judulSheet);

            $this->isiSheetCabang($sheet, $cabang, $asets, $opsi);
            $sheetDibuat++;
        }

        if ($sheetDibuat === 0) {
            throw new \RuntimeException('Tidak ada data aset yang dapat diekspor sesuai pilihan cabang/filter saat ini.');
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Tentukan nama file unduhan yang rapi berdasarkan cabang terpilih.
     */
    public function buatNamaFileExport(string $cabangSelection): string
    {
        $tgl = date('Ymd_His');
        if (strtolower(trim($cabangSelection)) === 'all') {
            return "Daftar_Inventaris_DMK_Semua_Cabang_{$tgl}.xlsx";
        }

        $cabang = Cabang::find($cabangSelection);
        $slugCabang = $cabang
            ? preg_replace('/[^A-Za-z0-9]+/', '_', trim((string) $cabang->nama_cabang))
            : 'Cabang';
        $slugCabang = trim((string) $slugCabang, '_');

        return "Daftar_Inventaris_DMK_{$slugCabang}_{$tgl}.xlsx";
    }

    /**
     * @return Collection<int, Cabang>
     */
    private function resolveCabangTarget(string $cabangSelection): Collection
    {
        $norm = strtolower(trim($cabangSelection));
        if ($norm === 'all' || $norm === '') {
            return Cabang::orderBy('nama_cabang')->get();
        }

        $ids = array_values(array_filter(array_map('intval', explode(',', $cabangSelection)), fn (int $v) => $v > 0));
        if (empty($ids)) {
            return collect();
        }

        return Cabang::whereIn('id', $ids)->orderBy('nama_cabang')->get();
    }

    /**
     * @return Collection<int, DetailAset>
     */
    private function ambilAsetCabang(int $cabangId, ?string $search = null, ?string $filterTipe = null, array $filterTambahan = []): Collection
    {
        $query = DetailAset::queryTerfilter($search, $filterTipe, null, $filterTambahan)
            ->with(['item', 'kategori', 'cabang'])
            ->where('cabang_id', $cabangId);

        $rows = $query->get();

        return $rows->sort(function (DetailAset $a, DetailAset $b): int {
            $kodeA = trim((string) ($a->kode_aset ?? ''));
            $kodeB = trim((string) ($b->kode_aset ?? ''));

            $urutA = preg_match('#/(\d+)$#', $kodeA, $mA) ? (int) $mA[1] : PHP_INT_MAX;
            $urutB = preg_match('#/(\d+)$#', $kodeB, $mB) ? (int) $mB[1] : PHP_INT_MAX;
            if ($urutA !== $urutB) {
                return $urutA <=> $urutB;
            }

            $cmpKode = strnatcasecmp($kodeA, $kodeB);
            if ($cmpKode !== 0) {
                return $cmpKode;
            }

            return ((int) $a->aset_id) <=> ((int) $b->aset_id);
        })->values();
    }

    /**
     * Isi satu sheet inventaris cabang sesuai template resmi DMK.
     *
     * @param  Collection<int, DetailAset>  $asets
     * @param  array<string, mixed>  $opsi
     */
    private function isiSheetCabang(Worksheet $sheet, Cabang $cabang, Collection $asets, array $opsi): void
    {
        $sheet->setShowGridlines(true);

        $lebarKolom = [
            'A' => 20,
            'B' => 25,
            'C' => 22,
            'D' => 17,
            'E' => 17,
            'F' => 15,
            'G' => 8,
            'H' => 15,
            'I' => 10,
            'J' => 10,
            'K' => 13,
            'L' => 10,
            'M' => 18,
            'N' => 22,
        ];
        foreach ($lebarKolom as $kol => $lebar) {
            $sheet->getColumnDimension($kol)->setWidth($lebar);
        }

        $sheet->getRowDimension(1)->setRowHeight(10);
        for ($r = 2; $r <= 5; $r++) {
            $sheet->getRowDimension($r)->setRowHeight(18);
        }
        $sheet->getRowDimension(6)->setRowHeight(10);
        $sheet->getRowDimension(7)->setRowHeight(18);
        $sheet->getRowDimension(8)->setRowHeight(17);
        $sheet->getRowDimension(9)->setRowHeight(17);

        $this->isiKopHeaderCabang($sheet, $cabang, $opsi);
        $this->isiHeaderTabel($sheet);

        $baris = 10;
        $nomorUrutBaris = 1;
        $defaultSumberHarga = trim((string) ($opsi['sumber_harga'] ?? ''));
        if ($defaultSumberHarga === '') {
            $defaultSumberHarga = 'Google';
        }

        foreach ($asets as $aset) {
            $this->isiBarisAset($sheet, $baris, $nomorUrutBaris, $aset, $defaultSumberHarga);
            $baris++;
            $nomorUrutBaris++;
        }

        $barisAkhir = max(10, $baris - 1);

        $sheet->getStyle("A10:N{$barisAkhir}")->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '000000']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);

        $sheet->getStyle("E10:E{$barisAkhir}")->getNumberFormat()->setFormatCode('"Rp"#,##0');
        $sheet->getStyle("G10:G{$barisAkhir}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("H10:H{$barisAkhir}")->getNumberFormat()->setFormatCode('dd mm yyyy');

        $sheet->setAutoFilter("A9:N{$barisAkhir}");
        $sheet->freezePane('A10');

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
    }

    /**
     * @param  array<string, mixed>  $opsi
     */
    private function isiKopHeaderCabang(Worksheet $sheet, Cabang $cabang, array $opsi): void
    {
        $sheet->mergeCells('A2:B5');
        $sheet->mergeCells('C2:J5');

        foreach ([2, 3, 4, 5] as $r) {
            $sheet->mergeCells("K{$r}:L{$r}");
            $sheet->mergeCells("M{$r}:N{$r}");
        }

        $sheet->setCellValue('C2', 'DAFTAR INVENTARIS KANTOR');

        $labelKantor = stripos((string) $cabang->nama_cabang, 'juanda') !== false
            ? 'KANTOR PUSAT'
            : 'KANTOR CABANG';
        $pic = trim((string) ($opsi['pic'] ?? ''));
        $tanggalIndo = $this->formatTanggalIndo(Carbon::now());

        $sheet->setCellValue('K2', $labelKantor);
        $sheet->setCellValue('M2', 'DMK '.$cabang->nama_cabang);

        $sheet->setCellValue('K3', 'PIC');
        $sheet->setCellValue('M3', $pic !== '' ? ': '.$pic : ':');

        $sheet->setCellValue('K4', 'TANGGAL');
        $sheet->setCellValue('M4', ': '.$tanggalIndo);

        $sheet->setCellValue('K5', 'HALAMAN');
        $sheet->setCellValue('M5', ':');

        $sheet->getStyle('A2:N5')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
            'font' => ['name' => 'Calibri', 'size' => 9, 'color' => ['rgb' => '000000']],
        ]);

        $sheet->getStyle('C2:J5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 13, 'bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'indent' => 1,
            ],
        ]);

        $sheet->getStyle('K2:L5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 9, 'bold' => true, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('M2:N5')->applyFromArray([
            'font' => ['name' => 'Calibri', 'size' => 9, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        $thinBlack = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']];
        $sheet->getStyle('A2:B5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('C2:J5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('K2:N5')->getBorders()->getOutline()->applyFromArray($thinBlack);
        $sheet->getStyle('K2:N5')->getBorders()->getHorizontal()->applyFromArray($thinBlack);
        $sheet->getStyle('K2:L5')->getBorders()->getRight()->applyFromArray($thinBlack);

        $logoPath = public_path('dmklogo.png');
        if (is_file($logoPath)) {
            $drawing = new Drawing;
            $drawing->setName('Logo DMK');
            $drawing->setDescription('Logo DMK');
            $drawing->setPath($logoPath);
            $drawing->setCoordinates('A2');
            $drawing->setResizeProportional(true);
            $drawing->setHeight(54);
            $drawing->setOffsetX(80);
            $drawing->setOffsetY(18);
            $drawing->setWorksheet($sheet);
        }
    }

    private function isiHeaderTabel(Worksheet $sheet): void
    {
        $kolomVertikal = [
            'A' => 'Kode Aset',
            'B' => 'Nama Aset',
            'C' => 'Kategori',
            'D' => 'Merk / Tipe',
            'E' => 'Harga Beli (IDR)',
            'F' => 'Sumber Harga',
            'G' => 'Unit',
            'H' => 'Tgl Pengadaan',
            'M' => 'Ruangan',
            'N' => 'No. Berita Acara (B.A)',
        ];

        foreach ($kolomVertikal as $kol => $judul) {
            $sheet->mergeCells("{$kol}7:{$kol}9");
            $sheet->setCellValue("{$kol}7", $judul);
        }

        $sheet->mergeCells('I7:L7');
        $sheet->setCellValue('I7', 'Status Aset');

        $sheet->mergeCells('I8:I9');
        $sheet->setCellValue('I8', 'Baik');

        $sheet->mergeCells('J8:J9');
        $sheet->setCellValue('J8', 'Ringan');

        $sheet->mergeCells('K8:K9');
        $sheet->setCellValue('K8', "Rusak\nSedang");

        $sheet->mergeCells('L8:L9');
        $sheet->setCellValue('L8', 'Berat');

        $sheet->getStyle('A7:N9')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::HEADER_GREEN_HEX]],
            'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9E2EC']],
                'outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']],
            ],
        ]);
    }

    private function isiBarisAset(Worksheet $sheet, int $baris, int $nomorUrutBaris, DetailAset $aset, string $defaultSumberHarga): void
    {
        $sheet->getRowDimension($baris)->setRowHeight(17);

        $namaAset = trim((string) ($aset->item->nama_aset ?? ''));
        $namaKategori = trim((string) ($aset->kategori->nama_kategori ?? ''));
        $merk = trim((string) ($aset->merk ?? ''));
        $vendor = trim((string) ($aset->vendor_pengadaan ?? ''));
        $ruangan = trim((string) ($aset->Ruangan ?? ''));
        $beritaAcara = trim((string) ($aset->no_berita_acara ?? ''));

        $sheet->setCellValueExplicit("A{$baris}", (string) ($aset->kode_aset ?? '-'), DataType::TYPE_STRING);
        $sheet->setCellValueExplicit("B{$baris}", $namaAset !== '' ? $namaAset : '-', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit("C{$baris}", $namaKategori !== '' ? mb_strtoupper($namaKategori, 'UTF-8') : '-', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit("D{$baris}", ($merk !== '' && $merk !== '-') ? $merk : '', DataType::TYPE_STRING);
        $sheet->setCellValue("E{$baris}", (float) ($aset->harga_beli ?? 0));
        $sheet->setCellValueExplicit("F{$baris}", ($vendor !== '' && $vendor !== '-') ? $vendor : $defaultSumberHarga, DataType::TYPE_STRING);
        $sheet->setCellValue("G{$baris}", max(1, (int) ($aset->unit ?? 1)));

        $tglRaw = trim((string) ($aset->tanggal_pengadaan ?? ''));
        $tsTgl = $tglRaw !== '' ? strtotime($tglRaw) : false;
        if ($tsTgl !== false) {
            $dt = (new \DateTimeImmutable)->setTimestamp($tsTgl);
            $sheet->setCellValue("H{$baris}", ExcelDate::PHPToExcel($dt));
        } else {
            $sheet->setCellValue("H{$baris}", '-');
        }

        $kolomStatus = $this->petakanKolomStatus((string) ($aset->status_aset ?? ''));
        if ($kolomStatus !== null) {
            $sheet->setCellValue("{$kolomStatus}{$baris}", 'V');
        }

        $sheet->setCellValueExplicit("M{$baris}", ($ruangan !== '' && $ruangan !== '-') ? $ruangan : '', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit(
            "N{$baris}",
            ($beritaAcara !== '' && $beritaAcara !== '-') ? $beritaAcara : ('BA.'.str_pad((string) $nomorUrutBaris, 3, '0', STR_PAD_LEFT)),
            DataType::TYPE_STRING
        );
    }

    private function petakanKolomStatus(string $status): ?string
    {
        $s = strtolower(trim($status));
        if ($s === '' || str_contains($s, 'baik') || $s === 'tersedia') {
            return 'I';
        }
        if (str_contains($s, 'ringan')) {
            return 'J';
        }
        if (str_contains($s, 'sedang')) {
            return 'K';
        }
        if (str_contains($s, 'berat')) {
            return 'L';
        }

        return 'I';
    }

    private function formatTanggalIndo(Carbon $dt): string
    {
        $bulan = self::BULAN_INDO[(int) $dt->format('n')] ?? $dt->format('F');

        return $dt->format('j').' '.$bulan.' '.$dt->format('Y');
    }

    /**
     * Pastikan nama sheet sesuai Excel (<= 31 karakter, tanpa karakter terlarang)
     * dan mempertahankan pola "Inventaris ... (<Cabang>)" agar kompatibel saat di-import ulang.
     *
     * @param  array<int, string>  $usedLower
     */
    private function formatJudulSheetCabang(string $namaCabang, array $usedLower): string
    {
        $bersih = trim((string) preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', $namaCabang));
        $bersih = trim((string) preg_replace('/\s+/', ' ', $bersih));
        if ($bersih === '') {
            $bersih = 'Cabang';
        }

        $kandidat = "Inventaris DMK ({$bersih})";
        if (mb_strlen($kandidat, 'UTF-8') > 31) {
            $kandidat = "Inventaris ({$bersih})";
        }
        if (mb_strlen($kandidat, 'UTF-8') > 31) {
            $maksCabang = 31 - mb_strlen('Inventaris ()', 'UTF-8');
            $kandidat = 'Inventaris ('.mb_substr($bersih, 0, max(1, $maksCabang), 'UTF-8').')';
        }

        $hasil = $kandidat;
        $counter = 2;
        while (in_array(strtolower($hasil), $usedLower, true)) {
            $suf = " {$counter}";
            $maksBase = 31 - mb_strlen($suf, 'UTF-8');
            $hasil = mb_substr($kandidat, 0, $maksBase, 'UTF-8').$suf;
            $counter++;
        }

        return $hasil;
    }
}
