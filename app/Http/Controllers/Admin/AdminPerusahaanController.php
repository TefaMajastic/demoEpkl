<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PembimbingPerusahaan;
use App\Models\Perusahaan;
use App\Services\Admin\AdminActivityLogger;
use App\Services\Admin\AdminPerusahaanService;
use App\Services\Dudi\DudiAccessService;
use App\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Menampilkan dan mengelola daftar perusahaan mitra, sebaran siswa Top 5, CRUD perusahaan,
 * tautan akses cepat DUDI (Magic Link), serta pengelompokan mentor & guru pembimbing.
 */
class AdminPerusahaanController extends Controller
{
    public function __construct(
        private readonly AdminPerusahaanService $perusahaanService,
        private readonly DudiAccessService $dudiAccessService,
        private readonly AdminActivityLogger $activityLogger,
    ) {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/Perusahaan/Index', [
            ...$this->perusahaanService->buildIndexPayload(),
            'initialSearch' => (string) $request->query('search', ''),
        ]);
    }

    public function show(string $id): Response
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $perusahaan = Perusahaan::findOrFail((int) $id);

        return Inertia::render(
            'Admin/Perusahaan/Show',
            $this->perusahaanService->buildDetailPayload($perusahaan)
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCompanyPayload($request);
        $this->perusahaanService->store($validated, Auth::user());

        return redirect()->route('admin.perusahaan.index')
            ->with('success', 'Perusahaan mitra baru berhasil ditambahkan.');
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $perusahaan = Perusahaan::findOrFail((int) $id);
        $validated = $this->validateCompanyPayload($request);
        $this->perusahaanService->update($perusahaan, $validated, Auth::user());

        return redirect()->route('admin.perusahaan.index')
            ->with('success', 'Data perusahaan mitra berhasil diperbarui.');
    }

    public function toggleActive(string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $perusahaan = Perusahaan::findOrFail((int) $id);
        $updated = $this->perusahaanService->toggleActive($perusahaan, Auth::user());

        return redirect()->route('admin.perusahaan.index')
            ->with('success', "Perusahaan '{$updated->nama_perusahaan}' sekarang berstatus " . ($updated->is_active ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function issueDudiLink(string $id): JsonResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $perusahaan = Perusahaan::findOrFail((int) $id);
        $issued = $this->dudiAccessService->issueMagicLink($perusahaan);

        $this->activityLogger->log(
            Auth::user(),
            "Link akses cepat DUDI diterbitkan untuk {$perusahaan->nama_perusahaan}.",
            'Akses Portal DUDI'
        );

        return response()->json([
            'url' => $issued['url'],
            'expires_at' => $issued['expires_at'],
            'dudiAccess' => $this->dudiAccessService->buildAccessSummary($perusahaan),
        ]);
    }

    public function revokeDudiLink(string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $perusahaan = Perusahaan::findOrFail((int) $id);
        $mentor = PembimbingPerusahaan::where('id_perusahaan', $perusahaan->id_perusahaan)->orderBy('id_pembimbing')->first();
        if ($mentor) {
            $this->dudiAccessService->revokeMagicLink($mentor);
            $this->activityLogger->log(
                Auth::user(),
                "Link akses DUDI dicabut untuk {$perusahaan->nama_perusahaan}.",
                'Akses Portal DUDI'
            );
        }

        return redirect()->route('admin.perusahaan.show', ['id' => $perusahaan->id_perusahaan])
            ->with('success', 'Tautan akses DUDI berhasil dicabut. Link lama sudah tidak berlaku.');
    }

    public function resetDudiPin(string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $perusahaan = Perusahaan::findOrFail((int) $id);
        $mentor = PembimbingPerusahaan::where('id_perusahaan', $perusahaan->id_perusahaan)->orderBy('id_pembimbing')->first();
        if ($mentor) {
            $this->dudiAccessService->resetPin($mentor);
            $this->activityLogger->log(
                Auth::user(),
                "PIN akses DUDI direset untuk {$perusahaan->nama_perusahaan}.",
                'Akses Portal DUDI'
            );
        }

        return redirect()->route('admin.perusahaan.show', ['id' => $perusahaan->id_perusahaan])
            ->with('success', 'PIN Pembimbing DUDI berhasil direset. Pembimbing dapat membuat PIN 6 digit baru saat membuka link.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCompanyPayload(Request $request): array
    {
        $request->merge([
            'nomor_telepon' => InputSanitizer::cleanPhone($request->input('nomor_telepon', '')),
        ]);

        $validated = $request->validate([
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'alamat_perusahaan' => ['nullable', 'string', 'max:500'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:20'],
            'nomor_telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'website' => ['nullable', 'string', 'max:150'],
            'bidang_usaha' => ['nullable', 'string', 'max:100'],
            'nama_pimpinan_perusahaan' => ['nullable', 'string', 'max:100'],
            'jabatan_pimpinan' => ['nullable', 'string', 'max:100'],
            'kuota_maksimal' => ['nullable', 'integer', 'min:1', 'max:500'],
            'radius_absensi' => ['nullable', 'integer', 'min:20', 'max:5000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi.',
            'nomor_telepon.regex' => 'Format nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'email.email' => 'Format email perusahaan tidak valid.',
            'radius_absensi.min' => 'Radius geofencing minimal 20 meter.',
        ]);

        InputSanitizer::assertNonZeroCoordinates($validated['latitude'] ?? null, $validated['longitude'] ?? null);

        return $validated;
    }
}
