<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Guru;
use App\Models\Pkl;
use App\Services\GuruBimbinganService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class LaporanController
 *
 * Menampilkan status berkas PDF Laporan PKL aktif milik siswa bimbingan guru
 * serta menyediakan endpoint pratinjau (inline) dan unduh PDF asli (UC-BMB-01).
 */
class LaporanController extends Controller
{
    public function __construct(private readonly GuruBimbinganService $bimbinganService)
    {
    }

    public function index(): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);

        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            return Inertia::render('Guru/Laporan/Index', [
                'laporanItems' => [],
            ]);
        }

        $laporanItems = $this->bimbinganService
            ->getVisiblePklsForUser($guru, $user)
            ->map(fn (Pkl $pkl) => $this->bimbinganService->formatLaporanItem($pkl))
            ->values()
            ->all();

        return Inertia::render('Guru/Laporan/Index', [
            'laporanItems' => $laporanItems,
        ]);
    }

    public function show(string $id): Response
    {
        [$guru, $pkl] = $this->resolveScopedPkl($id);

        return Inertia::render('Guru/Laporan/Show', [
            'laporanId' => (string) $pkl->id_pkl,
            'laporanData' => $this->bimbinganService->formatLaporanItem($pkl),
        ]);
    }

    public function preview(string $id): StreamedResponse
    {
        $file = $this->resolveScopedActiveFile($id);
        $disk = $file->storage_disk ?: 'public';

        return Storage::disk($disk)->response($file->path, $file->ori_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function download(string $id): StreamedResponse
    {
        $file = $this->resolveScopedActiveFile($id);
        $disk = $file->storage_disk ?: 'public';

        return Storage::disk($disk)->download($file->path, $file->ori_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * @return array{0: Guru, 1: Pkl}
     */
    private function resolveScopedPkl(string $id): array
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        if (!ctype_digit($id)) {
            abort(404);
        }

        $scopedPkl = $this->bimbinganService->getPklByIdWithRelations((int) $id);
        if (!$scopedPkl) {
            abort(404);
        }

        if (!$this->bimbinganService->canAccessPkl($guru, $user, $scopedPkl, false)) {
            abort(403, 'Anda tidak memiliki akses ke laporan siswa di luar jurusan atau bimbingan Anda.');
        }

        return [$guru ?? ($scopedPkl->guru ?? new Guru()), $scopedPkl];
    }

    private function resolveScopedActiveFile(string $id): File
    {
        [, $pkl] = $this->resolveScopedPkl($id);

        $file = ($pkl->nilaiAkhir?->files ?? collect())
            ->sortByDesc('id_file')
            ->first();

        if (!$file || empty($file->path)) {
            abort(404, 'Berkas PDF laporan belum diunggah oleh siswa.');
        }

        $disk = $file->storage_disk ?: 'public';
        if (!Storage::disk($disk)->exists($file->path)) {
            abort(404, 'Berkas PDF tidak ditemukan di penyimpanan.');
        }

        return $file;
    }
}
