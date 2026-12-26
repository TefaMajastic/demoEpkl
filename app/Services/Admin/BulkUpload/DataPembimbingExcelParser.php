<?php

namespace App\Services\Admin\BulkUpload;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Membaca file Excel/CSV format sheet `Data_Pembimbing`, menangani sel merge,
 * forward-fill per grup perusahaan, serta membersihkan error formula (#REF!, #N/A, dll.).
 */
class DataPembimbingExcelParser
{
    /**
     * @return array{sheetName: string, rows: array<int, array<string, mixed>>}
     */
    public function parse(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $this->resolveTargetWorksheet($spreadsheet);
        [$headerRowIndex, $colMap] = $this->detectHeaderColumns($sheet, $spreadsheet);
        $mergeLookup = $this->buildMergeTopLeftLookup($sheet);

        $maxRow = $sheet->getHighestDataRow();
        $parsedRows = [];

        $groupState = [
            'no_perusahaan' => '',
            'perusahaan' => '',
            'alamat' => '',
            'kota' => '',
            'jumlah_anak' => '',
            'pembimbing' => '',
        ];

        for ($r = $headerRowIndex + 1; $r <= $maxRow; $r++) {
            $isNoContinuation = $this->isMergedContinuationCell($colMap['no_perusahaan'], $r, $mergeLookup);
            $isCompanyContinuation = $this->isMergedContinuationCell($colMap['perusahaan'], $r, $mergeLookup);

            $rawNoDirect = $isNoContinuation ? null : $this->readCellResolved($sheet, $colMap['no_perusahaan'], $r, []);
            $rawCompanyDirect = $isCompanyContinuation ? null : $this->readCellResolved($sheet, $colMap['perusahaan'], $r, []);

            $rawNo = $this->readCellResolved($sheet, $colMap['no_perusahaan'], $r, $mergeLookup);
            $rawCompany = $this->readCellResolved($sheet, $colMap['perusahaan'], $r, $mergeLookup);
            $rawAlamat = $this->readCellResolved($sheet, $colMap['alamat'], $r, $mergeLookup);
            $rawKota = $this->readCellResolved($sheet, $colMap['kota'], $r, $mergeLookup);
            $rawNis = $this->readCellResolved($sheet, $colMap['nis'], $r, $mergeLookup);
            $rawNamaSiswa = $this->readCellResolved($sheet, $colMap['nama_siswa'], $r, $mergeLookup);
            $rawKelas = $this->readCellResolved($sheet, $colMap['kelas'], $r, $mergeLookup);
            $rawJumlah = $this->readCellResolved($sheet, $colMap['jumlah_anak'], $r, $mergeLookup);
            $rawPembimbing = $this->readCellResolved($sheet, $colMap['pembimbing'], $r, $mergeLookup);

            $hasStudentContent = ! $this->isBlankValue($rawNis) || ! $this->isBlankValue($rawNamaSiswa);
            $startsNewCompanyGroup = ! $this->isBlankValue($rawNoDirect) || ! $this->isBlankValue($rawCompanyDirect);

            // Lewati baris total bawah atau baris kosong murni.
            if (! $hasStudentContent && ! $startsNewCompanyGroup) {
                continue;
            }

            if ($startsNewCompanyGroup) {
                $groupState = [
                    'no_perusahaan' => $this->cleanText($rawNo),
                    'perusahaan' => $this->sanitizeCompanyOrError($rawCompany),
                    'alamat' => $this->sanitizeTextOrError($rawAlamat),
                    'kota' => $this->sanitizeTextOrError($rawKota),
                    'jumlah_anak' => $this->cleanNumberText($rawJumlah),
                    'pembimbing' => ! $this->isBlankValue($rawPembimbing)
                        ? $this->sanitizeTextOrError($rawPembimbing)
                        : '',
                ];
            } else {
                // Baris lanjutan grup mewarisi konteks perusahaan & pembimbing sebelumnya jika sel kosong.
                if ($groupState['perusahaan'] === '' && ! $this->isBlankValue($rawCompany)) {
                    $groupState['perusahaan'] = $this->sanitizeCompanyOrError($rawCompany);
                }
                if ($groupState['alamat'] === '' && ! $this->isBlankValue($rawAlamat)) {
                    $groupState['alamat'] = $this->sanitizeTextOrError($rawAlamat);
                }
                if ($groupState['kota'] === '' && ! $this->isBlankValue($rawKota)) {
                    $groupState['kota'] = $this->sanitizeTextOrError($rawKota);
                }
                if (! $this->isBlankValue($rawPembimbing)) {
                    $groupState['pembimbing'] = $this->sanitizeTextOrError($rawPembimbing);
                }
            }

            if (! $hasStudentContent) {
                continue;
            }

            $parsedRows[] = [
                'row_index' => count($parsedRows) + 1,
                'source_row' => $r,
                'no_perusahaan' => $groupState['no_perusahaan'],
                'perusahaan' => $groupState['perusahaan'],
                'alamat' => $groupState['alamat'],
                'kota' => $groupState['kota'],
                'nis' => $this->sanitizeTextOrError($rawNis),
                'nama_siswa' => $this->sanitizeTextOrError($rawNamaSiswa),
                'kelas' => $this->normalizeKelasTypo($this->sanitizeTextOrError($rawKelas)),
                'jumlah_anak' => $groupState['jumlah_anak'],
                'pembimbing' => $groupState['pembimbing'],
            ];
        }

        if (empty($parsedRows)) {
            throw ValidationException::withMessages([
                'file' => 'Tidak ada baris data siswa yang terbaca pada sheet Data_Pembimbing. Pastikan header kolom sesuai template.',
            ]);
        }

        return [
            'sheetName' => $sheet->getTitle(),
            'rows' => $parsedRows,
        ];
    }

    public function sanitizeCompanyOrError(mixed $val): string
    {
        $clean = $this->sanitizeTextOrError($val);

        return $clean === '0' ? '' : $clean;
    }

    public function sanitizeTextOrError(mixed $val): string
    {
        $str = $this->cleanText($val);
        $upper = strtoupper($str);

        if ($str === '' || in_array($upper, ['(KOSONG)', '-'], true)) {
            return '';
        }

        foreach (['#REF!', '#N/A', '#VALUE!', '#NAME?', '#DIV/0!'] as $excelErr) {
            if (str_contains($upper, $excelErr)) {
                return '';
            }
        }

        return $str;
    }

    private function resolveTargetWorksheet(Spreadsheet $spreadsheet): Worksheet
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            if (strcasecmp(trim($sheet->getTitle()), 'Data_Pembimbing') === 0) {
                return $sheet;
            }
        }

        return $spreadsheet->getActiveSheet();
    }

    /**
     * @return array{0: int, 1: array<string, int>}
     */
    private function detectHeaderColumns(Worksheet $sheet, Spreadsheet $spreadsheet): array
    {
        $detected = $this->scanWorksheetHeaders($sheet);
        if ($detected !== null) {
            return $detected;
        }

        $availableSheets = array_map(
            fn (Worksheet $ws) => trim($ws->getTitle()),
            $spreadsheet->getAllSheets()
        );
        $sheetList = implode(', ', $availableSheets);

        throw ValidationException::withMessages([
            'file' => "Format file tidak sesuai template Data_Pembimbing. Sheet '{$sheet->getTitle()}' tidak memiliki header wajib: Perusahaan, NIS, dan Nama Siswa. Sheet terdeteksi: {$sheetList}. Gunakan template resmi dari tombol Export File Template.",
        ]);
    }

    /**
     * Memindai baris 1-15 & kolom 1-20 untuk menemukan header wajib (`perusahaan`, `nis`, `nama_siswa`).
     *
     * @return array{0: int, 1: array<string, int>}|null
     */
    private function scanWorksheetHeaders(Worksheet $sheet): ?array
    {
        $maxScanRow = min(15, $sheet->getHighestDataRow());
        $maxColIdx = min(20, Coordinate::columnIndexFromString($sheet->getHighestDataColumn()));

        for ($r = 1; $r <= $maxScanRow; $r++) {
            $map = [];
            for ($c = 1; $c <= $maxColIdx; $c++) {
                $cell = $sheet->getCell([$c, $r]);
                try {
                    $raw = $cell->getCalculatedValue();
                } catch (\Throwable) {
                    $raw = $cell->getValue();
                }

                $val = strtolower($this->cleanText($raw));

                match ($val) {
                    'no perusahaan', 'no. perusahaan', 'no' => $map['no_perusahaan'] = $map['no_perusahaan'] ?? $c,
                    'perusahaan', 'nama perusahaan', 'nama instansi/perusahaan' => $map['perusahaan'] = $map['perusahaan'] ?? $c,
                    'alamat', 'alamat perusahaan' => $map['alamat'] = $map['alamat'] ?? $c,
                    'kota', 'kab/kota' => $map['kota'] = $map['kota'] ?? $c,
                    'nis' => $map['nis'] = $map['nis'] ?? $c,
                    'nama siswa' => $map['nama_siswa'] = $map['nama_siswa'] ?? $c,
                    'kelas' => $map['kelas'] = $map['kelas'] ?? $c,
                    'jumlah anak', 'jumlah' => $map['jumlah_anak'] = $map['jumlah_anak'] ?? $c,
                    'pembimbing', 'pembimbing sekolah', 'guru pembimbing' => $map['pembimbing'] = $map['pembimbing'] ?? $c,
                    default => null,
                };
            }

            if (isset($map['nis'], $map['nama_siswa'], $map['perusahaan'])) {
                return [$r, [
                    'no_perusahaan' => $map['no_perusahaan'] ?? 1,
                    'perusahaan' => $map['perusahaan'],
                    'alamat' => $map['alamat'] ?? 3,
                    'kota' => $map['kota'] ?? 4,
                    'nis' => $map['nis'],
                    'nama_siswa' => $map['nama_siswa'],
                    'kelas' => $map['kelas'] ?? 7,
                    'jumlah_anak' => $map['jumlah_anak'] ?? 8,
                    'pembimbing' => $map['pembimbing'] ?? 9,
                ]];
            }
        }

        return null;
    }

    /**
     * @return array<string, array{0: int, 1: int}>
     */
    private function buildMergeTopLeftLookup(Worksheet $sheet): array
    {
        $lookup = [];
        foreach ($sheet->getMergeCells() as $range) {
            [$start, $end] = Coordinate::splitRange($range)[0];
            [$startCol, $startRow] = Coordinate::coordinateFromString($start);
            [$endCol, $endRow] = Coordinate::coordinateFromString($end);

            $c1 = Coordinate::columnIndexFromString((string) $startCol);
            $c2 = Coordinate::columnIndexFromString((string) $endCol);
            $r1 = (int) $startRow;
            $r2 = (int) $endRow;

            for ($r = $r1; $r <= $r2; $r++) {
                for ($c = $c1; $c <= $c2; $c++) {
                    $lookup["{$c}:{$r}"] = [$c1, $r1];
                }
            }
        }

        return $lookup;
    }

    /**
     * @param  array<string, array{0: int, 1: int}>  $mergeLookup
     */
    private function isMergedContinuationCell(int $col, int $row, array $mergeLookup): bool
    {
        return isset($mergeLookup["{$col}:{$row}"])
            && $mergeLookup["{$col}:{$row}"] !== [$col, $row];
    }

    /**
     * @param  array<string, array{0: int, 1: int}>  $mergeLookup
     */
    private function readCellResolved(Worksheet $sheet, int $col, int $row, array $mergeLookup): mixed
    {
        if (isset($mergeLookup["{$col}:{$row}"])) {
            [$col, $row] = $mergeLookup["{$col}:{$row}"];
        }

        $cell = $sheet->getCell([$col, $row]);

        try {
            return $cell->getCalculatedValue();
        } catch (\Throwable) {
            return $cell->getValue();
        }
    }

    private function isBlankValue(mixed $val): bool
    {
        return $val === null || trim((string) $val) === '';
    }

    private function cleanText(mixed $val): string
    {
        $str = (string) ($val ?? '');
        $str = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}\s]+/u', ' ', $str) ?? $str;
        $str = trim($str);
        if (preg_match('/^\d+\.0+$/', $str)) {
            $str = (string) (int) (float) $str;
        }

        return $str;
    }

    /**
     * Merapikan typo umum kelas dari Excel sekolah (mis. 'Xll RPL 3' dengan huruf 'l' kecil -> 'XII RPL 3').
     */
    private function normalizeKelasTypo(string $kelas): string
    {
        if ($kelas === '') {
            return '';
        }

        return preg_replace('/^xll(?=\s|$)/i', 'XII', $kelas) ?? $kelas;
    }

    private function cleanNumberText(mixed $val): string
    {
        $str = $this->cleanText($val);

        return is_numeric($str) ? (string) (int) (float) $str : $str;
    }
}
