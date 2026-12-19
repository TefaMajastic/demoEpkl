<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Services\GuruBimbinganService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class DashboardController
 *
 * Menampilkan ringkasan KPI bimbingan, status aktivitas terbaru siswa,
 * dan identitas guru pembimbing yang sedang login.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly GuruBimbinganService $bimbinganService)
    {
    }

    public function index(): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);

        return Inertia::render(
            'Guru/Dashboard',
            $this->bimbinganService->buildDashboardPayload($guru, $user)
        );
    }
}
