<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\JurnalHarian;
use App\Services\GuruBimbinganService;
use App\Services\JurnalService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class JurnalController
 *
 * Menampilkan pemantauan logbook jurnal harian siswa bimbingan secara Read-Only
 * oleh Guru Pembimbing (UC-JRN-04), lengkap dengan indikator edit & paraf DUDI.
 */
class JurnalController extends Controller
{
    public function __construct(
        private readonly GuruBimbinganService $bimbinganService,
        private readonly JurnalService $jurnalService,
    ) {
    }

    public function index(): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);

        return Inertia::render(
            'Guru/Jurnal/Index',
            $this->jurnalService->buildGuruIndexPayload($guru, $user)
        );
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

        $jurnal = JurnalHarian::with([
            'files',
            'pkl.guru',
            'pkl.pengajuanPerusahaan.prapkl.siswa.jurusan',
            'pkl.pengajuanPerusahaan.prapkl.periode',
            'pkl.pengajuanPerusahaan.perusahaan',
            'pkl.pembimbingPerusahaan',
        ])->find((int) $id);

        if (!$jurnal) {
            abort(404);
        }

        $pkl = $jurnal->pkl;
        if (!$pkl || !$this->bimbinganService->canAccessPkl($guru, $user, $pkl, false)) {
            abort(403, 'Anda tidak memiliki akses ke jurnal siswa di luar jurusan atau bimbingan Anda.');
        }

        return Inertia::render('Guru/Jurnal/Show', [
            'jurnalId' => (string) $jurnal->id_jurnal,
            'jurnalData' => $this->jurnalService->formatGuruJurnalItem($jurnal, $pkl),
        ]);
    }
}
