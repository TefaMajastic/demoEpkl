<?php

namespace App\Services\Admin\BulkUpload;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Siswa;

/**
 * Memvalidasi baris data Bulk Upload terhadap master data sistem dan menghasilkan ringkasan status.
 */
class BulkUploadRowValidator
{
    public function __construct(private readonly DataPembimbingExcelParser $parser)
    {
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function validate(array $rows, string $mode, PeriodePkl $periode): array
    {
        $existingSiswaByNis = Siswa::query()->pluck('id_siswa', 'nis')->all();

        $companyKeys = [];
        foreach (Perusahaan::query()->get(['nama_perusahaan']) as $company) {
            $companyKeys[$this->normalizeMasterKey($company->nama_perusahaan)] = $company->nama_perusahaan;
        }

        $guruKeys = [];
        foreach (Guru::query()->get(['nama_guru']) as $guru) {
            $guruKeys[$this->normalizeMasterKey($guru->nama_guru)] = $guru->nama_guru;
        }

        $seenNis = [];
        $validated = [];

        foreach ($rows as $idx => $row) {
            $noPerusahaan = trim((string) ($row['no_perusahaan'] ?? ''));
            $perusahaan = $this->parser->sanitizeCompanyOrError($row['perusahaan'] ?? '');
            $alamat = $this->parser->sanitizeTextOrError($row['alamat'] ?? '');
            $kota = $this->parser->sanitizeTextOrError($row['kota'] ?? '');
            $nis = $this->parser->sanitizeTextOrError($row['nis'] ?? '');
            $namaSiswa = $this->parser->sanitizeTextOrError($row['nama_siswa'] ?? '');
            $kelas = $this->parser->sanitizeTextOrError($row['kelas'] ?? '');
            $jumlahAnak = trim((string) ($row['jumlah_anak'] ?? ''));
            $pembimbing = $this->parser->sanitizeTextOrError($row['pembimbing'] ?? '');

            $issues = [];
            $emptiedFields = [];

            if ($perusahaan === '') {
                $issues[] = 'Perusahaan kosong / tidak valid (#REF!).';
                $emptiedFields[] = 'perusahaan';
            }

            if ($pembimbing === '') {
                $issues[] = 'Pembimbing sekolah kosong / belum diisi.';
                $emptiedFields[] = 'pembimbing';
            }

            if ($nis === '') {
                $issues[] = 'NIS wajib diisi.';
                $emptiedFields[] = 'nis';
            } elseif (isset($seenNis[$nis])) {
                $issues[] = "Duplikat NIS ({$nis}) di dalam file.";
            } else {
                $seenNis[$nis] = true;
            }

            if ($namaSiswa === '') {
                $issues[] = 'Nama Siswa wajib diisi.';
                $emptiedFields[] = 'nama_siswa';
            }

            $jurusan = $kelas !== '' ? Jurusan::resolveByNameOrCode($kelas) : null;
            if ($kelas === '' || ! $jurusan) {
                $issues[] = $kelas === ''
                    ? 'Kelas wajib diisi agar jurusan terbaca.'
                    : "Jurusan dari kelas '{$kelas}' belum terdaftar di Data Master Jurusan.";
                if ($kelas !== '' && ! $jurusan) {
                    $emptiedFields[] = 'kelas';
                }
            }

            $nisExists = $nis !== '' && isset($existingSiswaByNis[$nis]);
            $companyMatched = $perusahaan !== '' && isset($companyKeys[$this->normalizeMasterKey($perusahaan)]);
            $guruMatched = $pembimbing !== '' && isset($guruKeys[$this->normalizeMasterKey($pembimbing)]);

            $isValid = empty($issues);
            $statusCode = 'valid';
            $statusLabel = 'Siap Disimpan';

            if (! $isValid) {
                $statusCode = 'empty';
                $statusLabel = 'Dikosongkan';
            } elseif ($mode === 'insert' && $nisExists) {
                $statusCode = 'skipped';
                $statusLabel = 'Sudah Ada (Skip)';
                $issues[] = "NIS {$nis} sudah terdaftar di sistem (pilih mode Update jika ingin memperbarui penempatan).";
            } elseif ($mode === 'update' && $nisExists) {
                $statusLabel = 'Terupdate';
            } else {
                $statusLabel = 'Baru (Insert)';
            }

            $validated[] = [
                'row_index' => (int) ($row['row_index'] ?? ($idx + 1)),
                'no_perusahaan' => $noPerusahaan !== '' ? $noPerusahaan : '-',
                'perusahaan' => $perusahaan,
                'alamat' => $alamat,
                'kota' => $kota,
                'nis' => $nis,
                'nama_siswa' => $namaSiswa,
                'kelas' => $kelas,
                'jumlah_anak' => $jumlahAnak !== '' ? $jumlahAnak : '1',
                'pembimbing' => $pembimbing,
                'jurusan_kode' => $jurusan?->kode_jurusan,
                'company_matched' => $companyMatched,
                'guru_matched' => $guruMatched,
                'nis_exists' => $nisExists,
                'is_valid' => $isValid && ! ($mode === 'insert' && $nisExists),
                'status_code' => $statusCode,
                'status_label' => $statusLabel,
                'emptied_fields' => $emptiedFields,
                'issues' => $issues,
                'periode_id' => $periode->id_periode,
            ];
        }

        return $validated;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{total: int, ready: int, empty: int, skipped: int}
     */
    public function summarize(array $rows): array
    {
        $ready = 0;
        $empty = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if (($row['status_code'] ?? '') === 'empty') {
                $empty++;
            } elseif (($row['status_code'] ?? '') === 'skipped') {
                $skipped++;
            } else {
                $ready++;
            }
        }

        return [
            'total' => count($rows),
            'ready' => $ready,
            'empty' => $empty,
            'skipped' => $skipped,
        ];
    }

    /**
     * Menyamakan kunci pencocokan nama Perusahaan / Guru Pembimbing (case-insensitive & bebas tanda baca).
     */
    public function normalizeMasterKey(string $name): string
    {
        $clean = preg_replace('/[\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+/u', ' ', $name) ?? $name;
        $clean = mb_strtolower(trim($clean));
        $clean = str_replace(['.', ','], ' ', $clean);

        return preg_replace('/\s+/u', ' ', trim($clean)) ?? '';
    }
}
