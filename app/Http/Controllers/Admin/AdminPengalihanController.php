<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReassignPembimbingRequest;
use App\Models\Guru;
use App\Models\Pkl;
use App\Services\Admin\AdminPengalihanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola pengalihan guru pembimbing bagi siswa dari guru nonaktif maupun penugasan ulang.
 */
class AdminPengalihanController extends Controller
{
    public function __construct(private readonly AdminPengalihanService $pengalihanService)
    {
    }

    public function index(Request $request): Response
    {
        $guruParam = $request->query('guru');
        $filterGuruId = is_numeric($guruParam) && (int) $guruParam > 0 ? (int) $guruParam : null;

        return Inertia::render(
            'Admin/Pengalihan/Index',
            $this->pengalihanService->buildIndexPayload($filterGuruId)
        );
    }

    public function store(ReassignPembimbingRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pkl = Pkl::findOrFail((int) $validated['id_pkl']);
        $guruBaru = Guru::findOrFail((int) $validated['id_guru_baru']);

        $this->pengalihanService->reassign(
            $pkl,
            $guruBaru,
            $validated['alasan'] ?? null,
            Auth::user()
        );

        return redirect()->route('admin.pengalihan.index')
            ->with('success', 'Siswa berhasil dialihkan ke Guru Pembimbing baru.');
    }
}
