<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboardService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Menampilkan ringkasan KPI administrasi PKL, peringatan penempatan, dan aktivitas terbaru Admin.
 */
class AdminDashboardController extends Controller
{
    public function __construct(private readonly AdminDashboardService $dashboardService)
    {
    }

    public function index(Request $request): Response
    {
        $periodeParam = $request->query('periode');
        $periodeId = is_numeric($periodeParam) && (int) $periodeParam > 0 ? (int) $periodeParam : null;
        $range = (string) $request->query('range', 'all');

        return Inertia::render(
            'Admin/Dashboard',
            $this->dashboardService->buildPayload($periodeId, $range)
        );
    }
}
