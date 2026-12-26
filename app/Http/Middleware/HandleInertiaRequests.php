<?php

namespace App\Http\Middleware;

use App\Services\AbsensiService;
use App\Services\Admin\AdminActivityLogger;
use App\Services\GuruBimbinganService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private readonly AbsensiService $absensiService)
    {
    }

    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        if ($user) {
            $user->loadMissing(['roles', 'guru.jurusan', 'siswa.jurusan', 'pembimbingPerusahaan.perusahaan']);
        }

        $isPortalGuru = $user && ($user->hasRole('guru') || $user->hasRole('kaprodi'));
        $isPortalAdmin = $user && $user->hasRole('admin');
        $isPortalDudi = $user && $user->hasRole('pembimbing_dudi');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user,
            ],
            'presensiToday' => fn () => $user && $user->hasRole('siswa')
                ? $this->absensiService->resolvePresensiTodayState($user)
                : null,
            'guruNavBadges' => fn () => $isPortalGuru
                ? [
                    'pendingIzinCount' => $this->absensiService->resolveGuruPendingIzinCount($user),
                    'notifications' => app(GuruBimbinganService::class)->buildNotificationFeed($user),
                ]
                : null,
            'adminNavAlerts' => fn () => $isPortalAdmin
                ? app(AdminActivityLogger::class)->buildNavAlerts()
                : null,
            'dudiNavBadges' => fn () => $isPortalDudi
                ? app(\App\Services\Dudi\DudiPortalService::class)->buildNavBadges($user)
                : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
