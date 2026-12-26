<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CommitBulkUploadRequest;
use App\Http\Requests\Admin\PreviewBulkUploadRequest;
use App\Http\Requests\Admin\ValidateBulkRowsRequest;
use App\Services\Admin\AdminActivityLogger;
use App\Services\AdminBulkUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengelola halaman Admin Bulk Upload (`Data_Pembimbing`), export template .xlsx,
 * preview + koreksi per baris, commit transaksional, serta unduh akun baru.
 */
class AdminBulkUploadController extends Controller
{
    private const SESSION_CREATED_ACCOUNTS_KEY = 'admin_bulk_created_accounts';

    public function __construct(
        private readonly AdminBulkUploadService $bulkUploadService,
        private readonly AdminActivityLogger $activityLogger,
    ) {
    }

    public function index(): Response
    {
        $periode = $this->bulkUploadService->resolveLatestPeriode();

        return Inertia::render('Admin/BulkUpload/Index', [
            'activePeriode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'tahun_ajaran' => $periode->tahun_ajaran,
            ],
            'masterOptions' => $this->bulkUploadService->getMasterOptions(),
            'hasCreatedAccountsCsv' => ! empty(session(self::SESSION_CREATED_ACCOUNTS_KEY, [])),
        ]);
    }

    public function template(): HttpResponse
    {
        return response($this->bulkUploadService->buildTemplateXlsxBinary(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template_data_pembimbing_pkl.xlsx"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function preview(PreviewBulkUploadRequest $request): JsonResponse
    {
        $result = $this->bulkUploadService->parsePreview(
            $request->file('file'),
            $request->validated('mode')
        );

        return response()->json($result);
    }

    public function validateRows(ValidateBulkRowsRequest $request): JsonResponse
    {
        $validatedRows = $this->bulkUploadService->validateRows(
            $request->validated('rows'),
            $request->validated('mode')
        );

        return response()->json([
            'rows' => $validatedRows,
            'summary' => $this->bulkUploadService->summarizeRows($validatedRows),
        ]);
    }

    public function commit(CommitBulkUploadRequest $request): JsonResponse
    {
        $result = $this->bulkUploadService->commitRows(
            $request->validated('rows'),
            $request->validated('mode')
        );

        if (! empty($result['created_accounts'])) {
            session([self::SESSION_CREATED_ACCOUNTS_KEY => $result['created_accounts']]);
        }

        $processed = (int) ($result['stats']['processed_rows'] ?? 0);
        $this->activityLogger->log(
            Auth::user(),
            "Bulk upload ({$request->validated('mode')}) selesai diproses.",
            "{$processed} baris data • {$result['periode']['tahun_ajaran']}"
        );

        return response()->json([
            'message' => 'Data bulk upload berhasil disimpan ke database.',
            'periode' => $result['periode'],
            'stats' => $result['stats'],
            'createdAccountsCount' => count($result['created_accounts']),
            'rows' => $result['updated_preview'],
            'summary' => $this->bulkUploadService->summarizeRows($result['updated_preview']),
        ]);
    }

    public function downloadCreatedAccounts(): StreamedResponse
    {
        $accounts = session(self::SESSION_CREATED_ACCOUNTS_KEY, []);

        return response()->streamDownload(function () use ($accounts) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Role', 'Nama', 'NIS / Kode', 'Username', 'Password Default']);

            foreach ($accounts as $item) {
                fputcsv($handle, [
                    $item['role'] ?? '',
                    $item['nama'] ?? '',
                    $item['nis_atau_kode'] ?? '',
                    $item['username'] ?? '',
                    $item['password_default'] ?? '',
                ]);
            }

            fclose($handle);
        }, 'akun_baru_bulk_upload_pkl.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
