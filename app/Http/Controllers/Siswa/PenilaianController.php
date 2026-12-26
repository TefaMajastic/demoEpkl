<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\StoreSinkronisasiCpRequest;
use App\Models\Pkl;
use App\Models\User;
use App\Services\Siswa\SiswaPenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola Sinkronisasi CP oleh Siswa (UC-NIL-01) serta pemantauan nilai hasil PKL
 * secara Read-Only (UC-NIL-02, UC-NIL-03, UC-NIL-04, dan Rekap Nilai Akhir).
 */
class PenilaianController extends Controller
{
    public const CP_DESCRIPTIONS = SiswaPenilaianService::CP_DESCRIPTIONS;

    public function __construct(private readonly SiswaPenilaianService $siswaPenilaianService)
    {
    }

    private function requireStudentAndPkl(): array
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasRole('siswa')) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
        }

        return [$user, $this->siswaPenilaianService->getStudentPklWithScores($user)];
    }

    public function sinkronisasiCp(): Response
    {
        [, $pkl] = $this->requireStudentAndPkl();

        return Inertia::render('Student/Penilaian/SinkronisasiCP', [
            'cpItems' => $this->siswaPenilaianService->buildSinkronisasiCpItems($pkl),
        ]);
    }

    public function storeSinkronisasiCp(StoreSinkronisasiCpRequest $request): RedirectResponse
    {
        [, $pkl] = $this->requireStudentAndPkl();

        if (! $pkl instanceof Pkl) {
            throw ValidationException::withMessages([
                'cp' => 'Data penempatan PKL aktif Anda tidak ditemukan.',
            ]);
        }

        $this->siswaPenilaianService->saveSinkronisasiCp($pkl, $request->validated('cp_items'));

        return redirect()->route('penilaian.sinkronisasi')
            ->with('success', 'Sinkronisasi capaian pembelajaran berhasil disimpan.');
    }

    public function softSkills(): Response
    {
        [$user, $pkl] = $this->requireStudentAndPkl();
        $payload = $this->siswaPenilaianService->buildSoftSkillsPayload($user, $pkl);

        return Inertia::render('Student/Penilaian/SoftSkills', [
            'indikatorItems' => $payload['items'],
            'kkm' => $payload['kkm'],
            'lastUpdated' => $payload['lastUpdated'],
        ]);
    }

    public function keterampilan(): Response
    {
        [$user, $pkl] = $this->requireStudentAndPkl();

        return Inertia::render(
            'Student/Penilaian/Keterampilan',
            $this->siswaPenilaianService->buildKeterampilanPayload($user, $pkl)
        );
    }

    public function keterampilanBaru(): Response
    {
        [$user, $pkl] = $this->requireStudentAndPkl();

        return Inertia::render(
            'Student/Penilaian/KeterampilanBaru',
            $this->siswaPenilaianService->buildKeterampilanBaruPayload($user, $pkl)
        );
    }

    public function laporan(): Response
    {
        [, $pkl] = $this->requireStudentAndPkl();

        return Inertia::render(
            'Student/Penilaian/Laporan',
            $this->siswaPenilaianService->buildLaporanPayload($pkl)
        );
    }

    public function nilaiAkhir(): Response
    {
        [$user, $pkl] = $this->requireStudentAndPkl();

        return Inertia::render(
            'Student/Penilaian/NilaiAkhir',
            $this->siswaPenilaianService->buildNilaiAkhirPayload($user, $pkl)
        );
    }
}
