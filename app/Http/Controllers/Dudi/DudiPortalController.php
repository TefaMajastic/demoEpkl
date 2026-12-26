<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\JurnalHarian;
use App\Models\PembimbingPerusahaan;
use App\Models\Pkl;
use App\Services\Dudi\DudiGradingService;
use App\Services\Dudi\DudiPortalService;
use App\Services\Storage\S3UrlResolver;
use App\Support\InputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola seluruh halaman & aksi operasional Portal DUDI (`role:pembimbing_dudi`):
 * Beranda, Paraf Jurnal (1-klik & massal), Penilaian Terpadu (80%), Presensi & Anomali,
 * Konfirmasi Jadwal Kerja & GPS, serta Profil + Tanda Tangan Tersimpan.
 */
class DudiPortalController extends Controller
{
    public function __construct(
        private readonly DudiPortalService $portalService,
        private readonly DudiGradingService $gradingService,
        private readonly S3UrlResolver $s3UrlResolver,
    ) {
    }

    public function dashboard(): Response
    {
        $mentor = $this->requireMentor();

        return Inertia::render(
            'Dudi/Dashboard',
            $this->portalService->buildDashboardPayload($mentor)
        );
    }

    public function jurnal(): Response
    {
        $mentor = $this->requireMentor();

        return Inertia::render(
            'Dudi/Jurnal/Index',
            $this->portalService->buildJurnalPayload($mentor)
        );
    }

    public function parafJurnal(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $mentor = $this->requireMentor();
        $validated = $request->validate([
            'signature' => ['nullable', 'string'],
            'save_as_default' => ['nullable', 'boolean'],
        ]);

        $this->portalService->parafJurnals(
            $mentor,
            [(int) $id],
            $validated['signature'] ?? null,
            (bool) ($validated['save_as_default'] ?? true),
            Auth::user()
        );

        return redirect()->route('dudi.jurnal.index')
            ->with('success', 'Jurnal harian berhasil disahkan & diparaf.');
    }

    public function parafBatch(Request $request): RedirectResponse
    {
        $mentor = $this->requireMentor();
        $validated = $request->validate([
            'jurnal_ids' => ['required', 'array', 'min:1', 'max:100'],
            'jurnal_ids.*' => ['integer'],
            'signature' => ['nullable', 'string'],
            'save_as_default' => ['nullable', 'boolean'],
        ], [
            'jurnal_ids.required' => 'Pilih minimal satu jurnal yang akan diparaf.',
        ]);

        $count = $this->portalService->parafJurnals(
            $mentor,
            array_map('intval', $validated['jurnal_ids']),
            $validated['signature'] ?? null,
            (bool) ($validated['save_as_default'] ?? true),
            Auth::user()
        );

        return redirect()->route('dudi.jurnal.index')
            ->with('success', "{$count} jurnal harian berhasil disahkan & diparaf sekaligus.");
    }

    public function revisiJurnal(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $mentor = $this->requireMentor();
        $jurnal = JurnalHarian::findOrFail((int) $id);

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'catatan.required' => 'Tuliskan catatan singkat alasan revisi untuk siswa.',
        ]);

        $this->portalService->requestJurnalRevision($mentor, $jurnal, $validated['catatan']);

        return redirect()->route('dudi.jurnal.index')
            ->with('success', 'Jurnal dikembalikan ke siswa untuk direvisi.');
    }

    public function penilaian(): Response
    {
        $mentor = $this->requireMentor();
        $pkls = $this->portalService->getCompanyPkls($mentor);

        return Inertia::render('Dudi/Penilaian/Index', [
            'students' => $this->gradingService->buildGradingList($pkls),
        ]);
    }

    public function editPenilaian(string $id): Response
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $mentor = $this->requireMentor();
        $pkl = Pkl::findOrFail((int) $id);

        if (! $this->portalService->canAccessPkl($mentor, $pkl)) {
            abort(403, 'Siswa ini bukan peserta magang di perusahaan Anda.');
        }

        return Inertia::render(
            'Dudi/Penilaian/Edit',
            $this->gradingService->buildStudentGradingForm($pkl)
        );
    }

    public function storePenilaian(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $mentor = $this->requireMentor();
        $pkl = Pkl::findOrFail((int) $id);

        if (! $this->portalService->canAccessPkl($mentor, $pkl)) {
            abort(403, 'Siswa ini bukan peserta magang di perusahaan Anda.');
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_indikator' => ['required', 'integer'],
            'items.*.nilai' => ['required', 'integer', 'min:0', 'max:100'],
            'items.*.catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'items.*.nilai.required' => 'Semua nilai yang dikirim harus berupa angka 0–100.',
            'items.*.nilai.min' => 'Nilai minimal adalah 0.',
            'items.*.nilai.max' => 'Nilai maksimal adalah 100.',
        ]);

        $this->gradingService->storeScores($mentor, $pkl, $validated['items']);

        return redirect()->route('dudi.penilaian.index')
            ->with('success', 'Penilaian industri berhasil disimpan dan langsung tersinkron ke sekolah.');
    }

    public function presensi(): Response
    {
        $mentor = $this->requireMentor();

        return Inertia::render(
            'Dudi/Presensi/Index',
            $this->portalService->buildPresensiPayload($mentor)
        );
    }

    public function recordAnomaly(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $mentor = $this->requireMentor();
        $absensi = Absensi::findOrFail((int) $id);

        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:400'],
            'mark_as_alpa' => ['nullable', 'boolean'],
        ], [
            'catatan.required' => 'Tuliskan keterangan anomali kehadiran.',
        ]);

        $this->portalService->recordPresensiAnomaly(
            $mentor,
            $absensi,
            $validated['catatan'],
            (bool) ($validated['mark_as_alpa'] ?? false)
        );

        return redirect()->route('dudi.presensi.index')
            ->with('success', 'Laporan anomali presensi berhasil dicatat.');
    }

    public function confirmSchedule(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $mentor = $this->requireMentor();
        $pkl = Pkl::findOrFail((int) $id);

        $validated = $request->validate([
            'hari_kerja' => ['nullable', 'array', 'min:1', 'max:7'],
            'hari_kerja.*' => ['integer', 'between:1,7'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i'],
        ]);

        InputSanitizer::assertValidWorkHours($validated['jam_masuk'] ?? null, $validated['jam_pulang'] ?? null);

        $this->portalService->confirmStudentSchedule(
            $mentor,
            $pkl,
            $validated['hari_kerja'] ?? null,
            $validated['jam_masuk'] ?? null,
            $validated['jam_pulang'] ?? null
        );

        return redirect()->route('dudi.dashboard')
            ->with('success', 'Jadwal hari kerja siswa telah dikonfirmasi.');
    }

    public function confirmGps(Request $request): RedirectResponse
    {
        $mentor = $this->requireMentor();
        $validated = $request->validate([
            'keputusan' => ['required', 'in:approved,rejected'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ]);

        $this->portalService->confirmCompanyGps($mentor, $validated['keputusan'], $validated['catatan'] ?? null);

        return redirect()->route('dudi.dashboard')
            ->with(
                'success',
                $validated['keputusan'] === 'approved'
                    ? 'Titik koordinat GPS perusahaan dikonfirmasi aktif.'
                    : 'Usulan titik GPS ditolak agar siswa mengajukan ulang lokasi yang benar.'
            );
    }

    public function profil(): Response
    {
        $mentor = $this->requireMentor();

        return Inertia::render('Dudi/Profil/Index', [
            'mentor' => [
                'id_pembimbing' => (int) $mentor->id_pembimbing,
                'nama_pembimbing' => $mentor->nama_pembimbing,
                'jabatan' => $mentor->jabatan ?? '',
                'nomor_telepon' => $mentor->nomor_telepon ?? '',
                'username' => Auth::user()?->username ?? '-',
                'perusahaan' => $mentor->perusahaan?->nama_perusahaan ?? '-',
                'alamat_perusahaan' => $mentor->perusahaan?->alamat_perusahaan ?? '-',
                'has_pin' => $mentor->hasPin(),
                'saved_signature_url' => $mentor->signatureFile
                    ? $this->s3UrlResolver->resolveFileUrl($mentor->signatureFile)
                    : null,
            ],
        ]);
    }

    public function updateProfil(Request $request): RedirectResponse
    {
        $mentor = $this->requireMentor();

        $request->merge([
            'nomor_telepon' => InputSanitizer::cleanPhone($request->input('nomor_telepon', '')),
        ]);

        $validated = $request->validate([
            'nama_pembimbing' => ['required', 'string', 'min:2', 'max:100'],
            'jabatan' => ['required', 'string', 'min:2', 'max:100'],
            'nomor_telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'pin' => ['nullable', 'digits:6', 'confirmed'],
            'signature' => ['nullable', 'string'],
        ], [
            'nomor_telepon.regex' => 'Format nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
            'pin.digits' => 'PIN baru harus berupa tepat 6 angka.',
            'pin.confirmed' => 'Konfirmasi PIN baru tidak cocok.',
        ]);

        $update = [
            'nama_pembimbing' => InputSanitizer::cleanWhitespace($validated['nama_pembimbing']),
            'jabatan' => InputSanitizer::cleanWhitespace($validated['jabatan']),
            'nomor_telepon' => InputSanitizer::cleanPhone($validated['nomor_telepon'] ?? null),
        ];

        if (! empty($validated['pin'])) {
            $update['pin_hash'] = Hash::make($validated['pin']);
        }

        $mentor->update($update);

        if (! empty($validated['signature'])) {
            $this->portalService->saveDefaultSignature($mentor, $validated['signature'], Auth::user());
        }

        return redirect()->route('dudi.profil.index')
            ->with('success', 'Profil & pengaturan pembimbing berhasil diperbarui.');
    }

    private function requireMentor(): PembimbingPerusahaan
    {
        $mentor = $this->portalService->resolveMentor(Auth::user());
        if (! $mentor) {
            abort(403, 'Profil Pembimbing DUDI belum terhubung dengan perusahaan mitra.');
        }

        return $mentor;
    }
}
