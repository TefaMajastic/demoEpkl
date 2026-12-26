<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PeriodePkl;
use App\Services\Admin\AdminActivityLogger;
use App\Services\JadwalStorageService;
use App\Services\TemplateLaporanStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola Jadwal Kegiatan, Jadwal Pembekalan (JSON MinIO), dan 3 Slot Template Laporan PDF
 * khusus untuk Admin Sekolah.
 */
class AdminJadwalTemplateController extends Controller
{
    public function __construct(
        private readonly JadwalStorageService $jadwalService,
        private readonly TemplateLaporanStorageService $templateService,
        private readonly AdminActivityLogger $activityLogger,
    ) {
    }

    public function index(): Response
    {
        $activePeriode = PeriodePkl::query()->where('is_active', true)->orderByDesc('id_periode')->first();

        return Inertia::render('Admin/JadwalTemplate/Index', [
            'kegiatan' => $this->jadwalService->getKegiatan(),
            'pembekalan' => $this->jadwalService->getPembekalan(),
            'templates' => $this->templateService->getAllTemplates(),
            'slotLabels' => TemplateLaporanStorageService::SLOT_LABELS,
            'activeTahunAjaran' => $activePeriode?->tahun_ajaran ?? '2026/2027',
        ]);
    }

    public function updateKegiatan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.no' => ['required', 'string', 'max:10'],
            'items.*.kegiatan' => ['required', 'string', 'max:255'],
            'items.*.waktu' => ['required', 'string', 'max:120'],
            'items.*.tempat' => ['required', 'string', 'max:120'],
            'catatan' => ['nullable', 'array', 'max:20'],
            'catatan.*' => ['nullable', 'string', 'max:500'],
        ], [
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'items.required' => 'Minimal harus ada 1 agenda kegiatan.',
            'items.*.kegiatan.required' => 'Nama kegiatan wajib diisi di setiap baris.',
        ]);

        $catatanClean = array_values(array_filter(
            array_map(static fn ($c) => trim((string) $c), $validated['catatan'] ?? []),
            static fn (string $c): bool => $c !== ''
        ));

        $this->jadwalService->saveKegiatan([
            'tahun_ajaran' => trim($validated['tahun_ajaran']),
            'items' => $validated['items'],
            'catatan' => $catatanClean,
        ]);

        $this->activityLogger->log(
            Auth::user(),
            'Jadwal Kegiatan PKL diperbarui.',
            "{$validated['tahun_ajaran']} • " . count($validated['items']) . ' agenda'
        );

        return redirect()->route('admin.jadwal-template.index')
            ->with('success', 'Jadwal Kegiatan PKL berhasil disimpan dan langsung tampil di portal siswa.');
    }

    public function updatePembekalan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.no' => ['required', 'string', 'max:10'],
            'items.*.kegiatan' => ['required', 'string', 'max:255'],
            'items.*.pemateri' => ['required', 'string', 'max:255'],
            'items.*.waktu' => ['required', 'string', 'max:120'],
            'items.*.tempat' => ['required', 'string', 'max:120'],
        ], [
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'items.required' => 'Minimal harus ada 1 jadwal pembekalan.',
            'items.*.kegiatan.required' => 'Nama kegiatan pembekalan wajib diisi di setiap baris.',
            'items.*.waktu.required' => 'Waktu pelaksanaan wajib diisi di setiap baris.',
            'items.*.tempat.required' => 'Tempat pelaksanaan wajib diisi di setiap baris.',
        ]);

        $items = array_map(static fn (array $item) => [
            'no' => trim((string) $item['no']),
            'kegiatan' => trim((string) $item['kegiatan']),
            'pemateri' => trim((string) $item['pemateri']) ?: '-',
            'waktu' => trim((string) $item['waktu']),
            'tempat' => trim((string) $item['tempat']) ?: '-',
        ], $validated['items']);

        $this->jadwalService->savePembekalan([
            'tahun_ajaran' => trim($validated['tahun_ajaran']),
            'items' => $items,
        ]);

        $this->activityLogger->log(
            Auth::user(),
            'Jadwal Pembekalan PKL diperbarui.',
            "{$validated['tahun_ajaran']} • " . count($items) . ' sesi'
        );

        return redirect()->route('admin.jadwal-template.index')
            ->with('success', 'Jadwal Pembekalan PKL berhasil disimpan dan langsung tampil di portal siswa.');
    }

    public function uploadTemplate(Request $request, string $slot): RedirectResponse
    {
        if (! isset(TemplateLaporanStorageService::SLOT_PREFIXES[$slot])) {
            abort(404);
        }

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'file.required' => 'Pilih file PDF terlebih dahulu.',
            'file.mimes' => 'File template laporan wajib berformat PDF.',
            'file.max' => 'Ukuran file PDF maksimal 10 MB.',
        ]);

        $this->templateService->uploadSlot($slot, $validated['file']);
        $label = TemplateLaporanStorageService::SLOT_LABELS[$slot] ?? $slot;

        $this->activityLogger->log(
            Auth::user(),
            "Template laporan '{$label}' diperbarui.",
            'Template Laporan PKL'
        );

        return redirect()->route('admin.jadwal-template.index')
            ->with('success', "File PDF '{$label}' berhasil diunggah dan langsung tersedia untuk siswa.");
    }

    public function deleteTemplate(string $slot): RedirectResponse
    {
        if (! isset(TemplateLaporanStorageService::SLOT_PREFIXES[$slot])) {
            abort(404);
        }

        $this->templateService->deleteSlot($slot);
        $label = TemplateLaporanStorageService::SLOT_LABELS[$slot] ?? $slot;

        $this->activityLogger->log(
            Auth::user(),
            "Template laporan '{$label}' dihapus dari penyimpanan.",
            'Template Laporan PKL'
        );

        return redirect()->route('admin.jadwal-template.index')
            ->with('success', "File PDF '{$label}' berhasil dihapus.");
    }
}
