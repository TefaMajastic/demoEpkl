<?php

namespace App\Services\Admin\BulkUpload;

use App\Models\Jurusan;
use App\Models\PeriodePkl;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Menghasilkan file Excel (.xlsx) template resmi berformat sheet `Data_Pembimbing`.
 */
class BulkUploadTemplateBuilder
{
    /**
     * Header resmi 9 kolom original sheet `Data_Pembimbing`.
     *
     * @var array<int, string>
     */
    public const ORIGINAL_HEADERS = [
        'No Perusahaan',
        'Perusahaan',
        'Alamat',
        'Kota',
        'NIS',
        'Nama Siswa',
        'Kelas',
        'Jumlah Anak',
        'Pembimbing',
    ];

    public function buildBinary(?PeriodePkl $periode = null): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data_Pembimbing');

        $tahunAjaran = $periode?->tahun_ajaran ?? '2026/2027';

        $sheet->setCellValue('A1', "DATA PEMBIMBING & PENEMPATAN PKL {$tahunAjaran}");
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '1E293B']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $sheet->setCellValue(
            'A2',
            'Petunjuk: Isi sesuai format sheet Data_Pembimbing. Kolom yang di-merge atau baris lanjutan akan dibaca otomatis.'
        );
        $sheet->mergeCells('A2:I2');
        $sheet->getStyle('A2:I2')->applyFromArray([
            'font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
        ]);

        foreach (self::ORIGINAL_HEADERS as $idx => $header) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}4", $header);
        }

        $sheet->getStyle('A4:I4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '005A8D']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $sampleRows = [
            ['1', 'PT. Contoh Solusi Digital', 'Jl. Jend. Sudirman No. 45', 'Majalengka', '102421001', 'Andi Pratama', 'XII RPL 1', '2', 'Epik Sopian, M.Kom.'],
            ['1', 'PT. Contoh Solusi Digital', 'Jl. Jend. Sudirman No. 45', 'Majalengka', '102421002', 'Dewi Anggraini', 'XII RPL 1', '2', 'Epik Sopian, M.Kom.'],
            ['2', 'CV. Media Kreatif Nusantara', 'Jl. Siliwangi No. 89', 'Cirebon', '102421003', 'Rizky Maulana', 'XII TKJ 1', '1', 'Yayat Hidayat, S.Kom.'],
        ];

        $rowNum = 5;
        foreach ($sampleRows as $row) {
            foreach ($row as $idx => $val) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue("{$col}{$rowNum}", $val);
            }
            $rowNum++;
        }

        $sheet->getStyle('A5:I7')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);

        foreach ([
            'A' => 15,
            'B' => 30,
            'C' => 36,
            'D' => 16,
            'E' => 15,
            'F' => 26,
            'G' => 14,
            'H' => 14,
            'I' => 28,
        ] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Format kolom NIS (E) sebagai Teks agar angka panjang tidak berubah menjadi notasi ilmiah Excel (1.02E+8)
        $sheet->getStyle('E5:E250')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

        // Bangun sheet referensi kelas standar untuk Excel Data Validation dropdown pada kolom G (Kelas)
        $refSheet = $spreadsheet->createSheet();
        $refSheet->setTitle('Referensi_Kelas');
        $classChoices = $this->buildReferenceClassList();
        foreach ($classChoices as $idx => $classLabel) {
            $refSheet->setCellValue('A' . ($idx + 1), $classLabel);
        }
        $refSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $maxRefRow = max(1, count($classChoices));
        $validationTemplate = new DataValidation();
        $validationTemplate->setType(DataValidation::TYPE_LIST);
        $validationTemplate->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validationTemplate->setAllowBlank(true);
        $validationTemplate->setShowDropDown(true);
        $validationTemplate->setShowInputMessage(true);
        $validationTemplate->setPromptTitle('Format Kelas Baku');
        $validationTemplate->setPrompt('Pilih format kelas standar atau ketik manual dengan menyertakan kode jurusan.');
        $validationTemplate->setFormula1("=Referensi_Kelas!\$A\$1:\$A\${$maxRefRow}");

        for ($r = 5; $r <= 250; $r++) {
            $sheet->getCell("G{$r}")->setDataValidation(clone $validationTemplate);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $tempPath = tempnam(sys_get_temp_dir(), 'epkl_tpl_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        $binary = (string) file_get_contents($tempPath);
        @unlink($tempPath);

        return $binary;
    }

    /**
     * @return array<int, string>
     */
    private function buildReferenceClassList(): array
    {
        $codes = Jurusan::query()->orderBy('kode_jurusan')->pluck('kode_jurusan')->all();
        if ($codes === []) {
            $codes = ['RPL', 'TKJ', 'DKV', 'UIUX'];
        }

        $list = [];
        foreach (['XII', 'XI'] as $grade) {
            foreach ($codes as $code) {
                $cleanCode = strtoupper(trim((string) $code));
                if ($cleanCode === '') {
                    continue;
                }
                for ($n = 1; $n <= 4; $n++) {
                    $list[] = "{$grade} {$cleanCode} {$n}";
                }
                $list[] = "{$grade} {$cleanCode}";
            }
        }

        return $list;
    }
}
