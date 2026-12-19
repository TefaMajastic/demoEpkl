<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Pkl;
use App\Services\GuruBimbinganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class SiswaController
 *
 * Mengelola daftar dan detail siswa bimbingan PKL milik guru pembimbing
 * dengan isolasi kepemilikan pkl.id_guru.
 */
class SiswaController extends Controller
{
    public function __construct(private readonly GuruBimbinganService $bimbinganService)
    {
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        $initialStatus = (string) $request->query('status', '');
        $periodeParam = $request->query('periode');
        $selectedPeriodeId = is_numeric($periodeParam) && (int) $periodeParam > 0
            ? (int) $periodeParam
            : null;

        $periodeOptions = $this->bimbinganService->getPeriodeOptions();

        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            return Inertia::render('Guru/Siswa/Index', [
                'initialStatus' => $initialStatus,
                'selectedPeriodeId' => $selectedPeriodeId,
                'periodeOptions' => $periodeOptions,
                'isKaprodi' => $user ? $user->hasRole('kaprodi') : false,
                'students' => [],
            ]);
        }

        $students = $this->bimbinganService
            ->getVisiblePklsForUser($guru, $user, $selectedPeriodeId)
            ->map(fn (Pkl $pkl) => $this->bimbinganService->formatStudentListItem($pkl, $guru))
            ->values()
            ->all();

        return Inertia::render('Guru/Siswa/Index', [
            'initialStatus' => $initialStatus,
            'selectedPeriodeId' => $selectedPeriodeId,
            'periodeOptions' => $periodeOptions,
            'isKaprodi' => $user->hasRole('kaprodi'),
            'students' => $students,
        ]);
    }

    public function show(string $id): Response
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
            abort(403, 'Anda tidak memiliki akses untuk melihat siswa di luar jurusan atau bimbingan Anda.');
        }

        $perusahaanId = $scopedPkl->pengajuanPerusahaan?->id_perusahaan;
        $visitsGrouped = $guru
            ? $this->bimbinganService->getVisitsGroupedByPerusahaan($guru, collect([$scopedPkl]))
            : $this->bimbinganService->getVisitsGroupedByPerusahaan(
                $scopedPkl->guru ?? new \App\Models\Guru(),
                collect([$scopedPkl])
            );
        $visitsForPerusahaan = $perusahaanId
            ? ($visitsGrouped->get($perusahaanId) ?? collect())
            : collect();

        return Inertia::render('Guru/Siswa/Show', [
            'studentId' => (string) $scopedPkl->id_pkl,
            'studentData' => $this->bimbinganService->formatStudentDetail($scopedPkl, $visitsForPerusahaan, $guru),
        ]);
    }
}
