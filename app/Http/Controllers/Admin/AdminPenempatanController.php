<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePenempatanStatusRequest;
use App\Models\PengajuanPerusahaan;
use App\Services\Admin\AdminPenempatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola daftar siswa terdampak pembatalan perusahaan serta pembaruan status penempatan PKL.
 */
class AdminPenempatanController extends Controller
{
    public function __construct(private readonly AdminPenempatanService $penempatanService)
    {
    }

    public function index(): Response
    {
        return Inertia::render(
            'Admin/Penempatan/Index',
            $this->penempatanService->buildIndexPayload()
        );
    }

    public function kembalikan(string $id): RedirectResponse
    {
        $pengajuan = $this->resolvePengajuanOrFail($id);
        $this->penempatanService->returnToSelection($pengajuan, Auth::user());

        return redirect()->route('admin.penempatan.index')
            ->with('success', 'Siswa berhasil dikembalikan ke tahap pemilihan perusahaan.');
    }

    public function updateStatus(UpdatePenempatanStatusRequest $request, string $id): RedirectResponse
    {
        $pengajuan = $this->resolvePengajuanOrFail($id);
        $this->penempatanService->updateStatus($pengajuan, $request->validated(), Auth::user());

        return redirect()->route('admin.penempatan.index')
            ->with('success', 'Status penempatan siswa berhasil diperbarui.');
    }

    public function recordCancellation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_pengajuan' => ['required', 'integer', 'exists:pengajuan_perusahaan,id_pengajuan'],
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'id_pengajuan.required' => 'Pilih penempatan siswa terlebih dahulu.',
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 3 karakter.',
        ]);

        $pengajuan = PengajuanPerusahaan::findOrFail((int) $validated['id_pengajuan']);
        $this->penempatanService->recordCancellation($pengajuan, $validated['alasan'], Auth::user());

        return redirect()->route('admin.penempatan.index')
            ->with('success', 'Pembatalan penerimaan perusahaan berhasil dicatat.');
    }

    private function resolvePengajuanOrFail(string $id): PengajuanPerusahaan
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        return PengajuanPerusahaan::findOrFail((int) $id);
    }
}
