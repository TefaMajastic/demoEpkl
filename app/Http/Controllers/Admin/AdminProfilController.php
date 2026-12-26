<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAdminPasswordRequest;
use App\Services\Admin\AdminActivityLogger;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Menampilkan informasi akun Administrator dan memungkinkan pembaruan password secara aman.
 */
class AdminProfilController extends Controller
{
    public function __construct(private readonly AdminActivityLogger $activityLogger)
    {
    }

    public function index(): Response
    {
        $user = Auth::user();

        return Inertia::render('Admin/Profil/Index', [
            'adminProfile' => [
                'username' => $user?->username ?? 'admin_tefa',
                'nama' => $this->activityLogger->resolveAdminName($user),
                'role_label' => 'Admin sekolah',
                'status' => $user?->is_active ? 'Aktif' : 'Nonaktif',
                'created_at' => $user?->created_at
                    ? Carbon::parse($user->created_at)->timezone(AbsensiService::TIMEZONE)->locale('id')->translatedFormat('d F Y')
                    : '-',
            ],
        ]);
    }

    public function updatePassword(UpdateAdminPasswordRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        $this->activityLogger->log(
            $user,
            'Password akun administrator diperbarui.',
            "{$user->username} • Keamanan akun"
        );

        return redirect()->route('admin.profil.index')
            ->with('success', 'Password akun Admin berhasil diperbarui.');
    }
}
