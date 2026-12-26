<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Pkl;
use App\Services\GuruBimbinganService;
use App\Support\InputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class ProfilController
 *
 * Menampilkan profil akun guru pembimbing dan menyimpan pembaruan kontak telepon.
 */
class ProfilController extends Controller
{
    public function __construct(private readonly GuruBimbinganService $bimbinganService)
    {
    }

    public function index(): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);

        return Inertia::render('Guru/Profil/Index', [
            'guruProfile' => $this->bimbinganService->formatGuruInfo($guru, $user),
            'canEditProfil' => $guru !== null,
            'studentCount' => $guru
                ? $this->bimbinganService->getVisiblePklsForUser($guru, $user)->count()
                : 0,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $guru = $this->bimbinganService->resolveCurrentGuru(Auth::user());
        if (!$guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $validated = $request->validate([
            'nomor_telepon' => [
                'required',
                'string',
                'min:8',
                'max:30',
                'regex:/^[0-9+\s()-]+$/',
            ],
        ], [
            'nomor_telepon.required' => 'Nomor telepon wajib diisi.',
            'nomor_telepon.min' => 'Nomor telepon minimal 8 karakter.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 30 karakter.',
            'nomor_telepon.regex' => 'Format nomor telepon tidak valid.',
        ]);

        $guru->update([
            'nomor_telepon' => InputSanitizer::cleanPhone($validated['nomor_telepon']) ?? '',
        ]);

        return redirect()
            ->route('guru.profil.index')
            ->with('success', 'Perubahan kontak berhasil disimpan.');
    }
}
