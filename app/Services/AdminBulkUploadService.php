<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Services\Admin\BulkUpload\BulkUploadPlacementCommitter;
use App\Services\Admin\BulkUpload\BulkUploadRowValidator;
use App\Services\Admin\BulkUpload\BulkUploadTemplateBuilder;
use App\Services\Admin\BulkUpload\DataPembimbingExcelParser;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrator facade untuk alur Admin Bulk Upload (`Data_Pembimbing`).
 * Memecah tanggung jawab parsing Excel, pembuatan template, validasi baris,
 * dan commit transaksional ke class terfokus di `App\Services\Admin\BulkUpload\*`.
 */
class AdminBulkUploadService
{
    public const DEFAULT_TEACHER_PASSWORD = BulkUploadPlacementCommitter::DEFAULT_TEACHER_PASSWORD;

    public const ORIGINAL_HEADERS = BulkUploadTemplateBuilder::ORIGINAL_HEADERS;

    public function __construct(
        private readonly BulkUploadTemplateBuilder $templateBuilder,
        private readonly DataPembimbingExcelParser $excelParser,
        private readonly BulkUploadRowValidator $rowValidator,
        private readonly BulkUploadPlacementCommitter $committer,
    ) {
    }

    /**
     * Mengambil periode PKL terbaru/aktif secara otomatis tanpa dropdown periode manual.
     */
    public function resolveLatestPeriode(): PeriodePkl
    {
        $periode = PeriodePkl::query()
            ->where('is_active', true)
            ->orderByDesc('id_periode')
            ->first()
            ?? PeriodePkl::query()->orderByDesc('id_periode')->first();

        if (! $periode) {
            throw ValidationException::withMessages([
                'file' => 'Belum ada data Periode PKL aktif di sistem.',
            ]);
        }

        return $periode;
    }

    /**
     * Mengambil daftar data master untuk dropdown autocomplete di modal Edit baris Bulk Upload.
     *
     * @return array<string, mixed>
     */
    public function getMasterOptions(): array
    {
        return [
            'companies' => Perusahaan::query()
                ->orderBy('nama_perusahaan')
                ->get(['id_perusahaan', 'nama_perusahaan', 'alamat_perusahaan', 'kota'])
                ->map(fn (Perusahaan $company) => [
                    'nama' => $company->nama_perusahaan,
                    'alamat' => $company->alamat_perusahaan ?? '',
                    'kota' => $company->kota ?? '',
                ])
                ->values()
                ->all(),
            'teachers' => Guru::query()
                ->orderBy('nama_guru')
                ->pluck('nama_guru')
                ->values()
                ->all(),
            'jurusan_codes' => Jurusan::query()
                ->orderBy('kode_jurusan')
                ->pluck('kode_jurusan')
                ->values()
                ->all(),
            'jurusans' => Jurusan::query()
                ->orderBy('kode_jurusan')
                ->get(['id_jurusan', 'kode_jurusan', 'nama_jurusan'])
                ->map(fn (Jurusan $j) => [
                    'id_jurusan' => (int) $j->id_jurusan,
                    'kode_jurusan' => $j->kode_jurusan,
                    'nama_jurusan' => $j->nama_jurusan,
                ])
                ->values()
                ->all(),
        ];
    }

    public function buildTemplateXlsxBinary(): string
    {
        $periode = PeriodePkl::query()->where('is_active', true)->orderByDesc('id_periode')->first()
            ?? PeriodePkl::query()->orderByDesc('id_periode')->first();

        return $this->templateBuilder->buildBinary($periode);
    }

    /**
     * @return array<string, mixed>
     */
    public function parsePreview(UploadedFile $file, string $mode): array
    {
        $periode = $this->resolveLatestPeriode();
        $parsed = $this->excelParser->parse($file);
        $validatedRows = $this->rowValidator->validate($parsed['rows'], $mode, $periode);

        return [
            'filename' => $file->getClientOriginalName(),
            'sheetName' => $parsed['sheetName'],
            'mode' => $mode,
            'periode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'tahun_ajaran' => $periode->tahun_ajaran,
            ],
            'rows' => $validatedRows,
            'summary' => $this->rowValidator->summarize($validatedRows),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    public function validateRows(array $rows, string $mode, ?PeriodePkl $periode = null): array
    {
        return $this->rowValidator->validate(
            $rows,
            $mode,
            $periode ?? $this->resolveLatestPeriode()
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array<string, mixed>
     */
    public function commitRows(array $rawRows, string $mode): array
    {
        return $this->committer->commit($rawRows, $mode, $this->resolveLatestPeriode());
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{total: int, ready: int, empty: int, skipped: int}
     */
    public function summarizeRows(array $rows): array
    {
        return $this->rowValidator->summarize($rows);
    }

    public function normalizeCompanyKey(string $name): string
    {
        return $this->rowValidator->normalizeMasterKey($name);
    }

    public function normalizeTeacherKey(string $name): string
    {
        return $this->rowValidator->normalizeMasterKey($name);
    }
}
