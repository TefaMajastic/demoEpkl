<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pkl;
use App\Services\Admin\AdminLaporanRevisiService;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menampilkan pemantauan berkas PDF Laporan PKL secara read-only pada Portal Admin.
 * Revisi naskah berlangsung via WhatsApp antara Guru Pembimbing & Siswa (tanpa mengubah nilai_akhir.catatan).
 */
class AdminLaporanRevisiController extends Controller
{
    public function __construct(private readonly AdminLaporanRevisiService $revisiService)
    {
    }

    public function index(): Response
    {
        return Inertia::render(
            'Admin/LaporanRevisi/Index',
            $this->revisiService->buildIndexPayload()
        );
    }

    public function preview(string $id): StreamedResponse
    {
        $file = $this->revisiService->resolveActivePdf($this->resolvePklOrFail($id));
        $disk = $file->storage_disk ?: 'public';

        return Storage::disk($disk)->response($file->path, $file->ori_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function download(string $id): StreamedResponse
    {
        $file = $this->revisiService->resolveActivePdf($this->resolvePklOrFail($id));
        $disk = $file->storage_disk ?: 'public';

        return Storage::disk($disk)->download($file->path, $file->ori_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    private function resolvePklOrFail(string $id): Pkl
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        return Pkl::findOrFail((int) $id);
    }
}
