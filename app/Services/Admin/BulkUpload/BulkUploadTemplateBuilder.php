<?php

namespace App\Services\Admin\BulkUpload;

use App\Models\PeriodePkl;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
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

        $tempPath = tempnam(sys_get_temp_dir(), 'epkl_tpl_');
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);
        $binary = (string) file_get_contents($tempPath);
        @unlink($tempPath);

        return $binary;
    }
}
