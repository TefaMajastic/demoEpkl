<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeactivateGuruRequest;
use App\Models\Guru;
use App\Services\Admin\AdminGuruService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengelola daftar, ekspor CSV, nonaktifkan/aktifkan, dan penghapusan aman Guru Pembimbing oleh Admin.
 */
class AdminGuruController extends Controller
{
    public function __construct(private readonly AdminGuruService $guruService)
    {
    }

    public function index(Request $request): Response
    {
        $search = (string) $request->query('search', '');
        $status = (string) $request->query('status', '');

        return Inertia::render(
            'Admin/Guru/Index',
            $this->guruService->buildIndexPayload($search, $status)
        );
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->guruService->getFilteredForExport(
            (string) $request->query('search', ''),
            (string) $request->query('status', '')
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No', 'Nama Guru', 'NIP', 'Username', 'Telepon', 'Jurusan', 'Jabatan', 'Siswa Bimbingan', 'Status']);
            foreach ($rows as $idx => $guru) {
                fputcsv($out, [
                    $idx + 1,
                    $guru['nama_guru'],
                    $guru['nip'],
                    $guru['username'],
                    $guru['nomor_telepon'],
                    $guru['jurusan'],
                    $guru['jabatan'],
                    $guru['siswa_count'],
                    $guru['status_label'],
                ]);
            }
            fclose($out);
        }, 'daftar_guru_pembimbing_pkl.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function deactivate(DeactivateGuruRequest $request, string $id): RedirectResponse
    {
        $guru = $this->resolveGuruOrFail($id);
        $this->guruService->deactivate($guru, $request->validated('alasan'), Auth::user());

        return redirect()->route('admin.guru.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function activate(string $id): RedirectResponse
    {
        $guru = $this->resolveGuruOrFail($id);
        $this->guruService->activate($guru, Auth::user());

        return redirect()->route('admin.guru.index')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $guru = $this->resolveGuruOrFail($id);
        $this->guruService->delete($guru, Auth::user());

        return redirect()->route('admin.guru.index')
            ->with('success', 'Data guru berhasil dihapus secara permanen.');
    }

    private function resolveGuruOrFail(string $id): Guru
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        return Guru::with('user')->findOrFail((int) $id);
    }
}
