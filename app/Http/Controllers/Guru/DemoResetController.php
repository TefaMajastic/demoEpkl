<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Pkl;
use App\Services\DemoResetService;
use App\Services\GuruBimbinganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller khusus Mode Demo/Presentasi untuk mereset data uji coba spesifik per siswa.
 * Nonaktif otomatis jika config('app.demo_reset_enabled') bernilai false.
 */
class DemoResetController extends Controller
{
    public function __construct(
        private readonly DemoResetService $demoResetService,
        private readonly GuruBimbinganService $bimbinganService,
    ) {
    }

    public function store(Request $request): RedirectResponse
    {
        if (!config('app.demo_reset_enabled')) {
            abort(403, 'Fitur Reset Data Demo sedang dinonaktifkan.');
        }

        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);

        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'id_pkl' => ['required', 'integer', 'exists:pkl,id_pkl'],
            'module' => [
                'required',
                'string',
                'in:presensi_hari_ini,presensi_semua,jurnal_hari_ini,visit_hari_ini,pengesahan_kelulusan,laporan_dan_nilai,sinkronisasi_cp',
            ],
        ], [
            'id_pkl.required' => 'Pilih siswa yang ingin direset terlebih dahulu.',
            'module.in' => 'Jenis data reset tidak valid.',
        ]);

        $pkl = Pkl::with([
            'pengajuanPerusahaan.prapkl.siswa',
            'pengajuanPerusahaan.perusahaan',
        ])->findOrFail((int) $validated['id_pkl']);

        if (!$this->bimbinganService->canAccessPkl($guru, $user, $pkl, false)) {
            abort(403, 'Anda tidak berwenang mereset data siswa di luar cakupan Anda.');
        }

        $result = $this->demoResetService->resetModule(
            $pkl,
            $validated['module'],
            $guru,
            $user
        );

        return redirect()
            ->route('guru.dashboard')
            ->with('success', $result['message']);
    }
}
