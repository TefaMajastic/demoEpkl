<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Services\AbsensiService;
use App\Services\DemoResetService;
use App\Services\GuruBimbinganService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class DashboardController
 *
 * Menampilkan ringkasan KPI bimbingan, status aktivitas terbaru siswa,
 * identitas guru pembimbing yang sedang login, serta panel reset demo (jika aktif).
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly GuruBimbinganService $bimbinganService,
        private readonly DemoResetService $demoResetService,
    ) {
    }

    public function index(): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);

        $payload = $this->bimbinganService->buildDashboardPayload($guru, $user);
        $demoEnabled = (bool) config('app.demo_reset_enabled');

        $payload['demoReset'] = [
            'enabled' => $demoEnabled,
            'todayLabel' => $demoEnabled
                ? Carbon::now(AbsensiService::TIMEZONE)->locale('id')->translatedFormat('d M Y')
                : null,
            'students' => $demoEnabled && $user
                ? $this->demoResetService->getResetOptionsForUser($guru, $user)
                : [],
        ];

        return Inertia::render('Guru/Dashboard', $payload);
    }
}
