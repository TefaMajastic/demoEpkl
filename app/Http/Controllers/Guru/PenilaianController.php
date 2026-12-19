<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\IndikatorPenilaian;
use App\Models\KategoriPenilaian;
use App\Models\NilaiAkhir;
use App\Models\PenilaianDetail;
use App\Models\Pkl;
use App\Services\AbsensiService;
use App\Services\GuruBimbinganService;
use App\Services\PenilaianService;
use Carbon\Carbon;
use Database\Seeders\PenilaianMasterSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class PenilaianController
 *
 * Mengelola rekapitulasi nilai akhir PKL, penginputan 9 indikator rubrik
 * Analisis Usaha / Laporan / Presentasi oleh Guru Pembimbing (UC-NIL-06),
 * serta pengesahan Yudisium & Kelulusan oleh Kaprodi (UC-NIL-07).
 */
class PenilaianController extends Controller
{
    public function __construct(
        private readonly GuruBimbinganService $bimbinganService,
        private readonly PenilaianService $penilaianService,
    ) {
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        $initialStatus = (string) $request->query('status', '');
        $periodeParam = $request->query('periode');
        $selectedPeriodeId = is_numeric($periodeParam) && (int) $periodeParam > 0
            ? (int) $periodeParam
            : null;
        $periodeOptions = $this->bimbinganService->getPeriodeOptions();

        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            return Inertia::render('Guru/Penilaian/Index', [
                'initialStatus' => $initialStatus,
                'selectedPeriodeId' => $selectedPeriodeId,
                'periodeOptions' => $periodeOptions,
                'penilaianItems' => [],
                'isKaprodi' => $user ? $user->hasRole('kaprodi') : false,
            ]);
        }

        $pkls = $this->bimbinganService->getVisiblePklsForUser($guru, $user, $selectedPeriodeId);

        $items = $pkls
            ->map(fn (Pkl $pkl) => $this->penilaianService->formatGuruPenilaianItem($pkl, $user))
            ->values()
            ->all();

        return Inertia::render('Guru/Penilaian/Index', [
            'initialStatus' => $initialStatus,
            'selectedPeriodeId' => $selectedPeriodeId,
            'periodeOptions' => $periodeOptions,
            'penilaianItems' => $items,
            'isKaprodi' => $user->hasRole('kaprodi'),
        ]);
    }

    public function edit(string $id): Response
    {
        $user = Auth::user();
        [$guru, $pkl] = $this->resolveOwnedPklForGuru($id);

        return Inertia::render('Guru/Penilaian/Edit', [
            'penilaianId' => (string) $pkl->id_pkl,
            'penilaianData' => $this->penilaianService->formatGuruPenilaianItem($pkl, $user),
        ]);
    }

    public function store(Request $request, string $id): RedirectResponse
    {
        [, $pkl] = $this->resolveOwnedPklForGuru($id);
        $currentScores = $this->penilaianService->computeScoresForPkl($pkl);

        if ($currentScores['isLockedAfterLulus']) {
            throw ValidationException::withMessages([
                'penilaian' => 'Nilai siswa yang telah disahkan Lulus oleh Kaprodi bersifat final dan tidak dapat diubah.',
            ]);
        }

        if (!$currentScores['laporanUploaded']) {
            throw ValidationException::withMessages([
                'penilaian' => 'Form nilai Analisis Usaha, Laporan & Presentasi terkunci hingga siswa mengunggah file PDF laporan PKL.',
            ]);
        }

        $rules = [
            'usulanGuru' => ['nullable', 'string', 'max:2000'],
        ];
        $messages = [];

        foreach (PenilaianService::RUBRIC_FIELDS as $key => $spec) {
            $rules[$key] = ['required', 'integer', 'min:0', 'max:100'];
            $messages["{$key}.required"] = "Indikator \"{$spec['label']}\" wajib diisi.";
            $messages["{$key}.integer"] = "Nilai \"{$spec['label']}\" harus berupa bilangan bulat.";
            $messages["{$key}.min"] = "Nilai \"{$spec['label']}\" minimal 0.";
            $messages["{$key}.max"] = "Nilai \"{$spec['label']}\" maksimal 100.";
        }

        $validated = $request->validate($rules, $messages);

        DB::transaction(function () use ($pkl, $validated) {
            $this->ensureLaporanIndicatorsExist();

            $nowWib = Carbon::now(AbsensiService::TIMEZONE);
            $todayDate = $nowWib->toDateString();

            foreach (PenilaianService::RUBRIC_FIELDS as $key => $spec) {
                $detail = PenilaianDetail::firstOrNew([
                    'id_pkl' => $pkl->id_pkl,
                    'id_indikator' => $spec['id'],
                ]);

                $detail->nilai = (int) $validated[$key];
                $detail->tanggal_penilaian = $todayDate;

                if (!$detail->exists) {
                    $detail->created_at = $nowWib->copy()->utc();
                }

                $detail->save();
            }

            $freshPkl = $this->bimbinganService->getPklByIdWithRelations($pkl->id_pkl);
            $recalculated = $this->penilaianService->computeScoresForPkl($freshPkl);

            $nilaiAkhir = NilaiAkhir::firstOrCreate(
                ['id_pkl' => $pkl->id_pkl],
                ['updated_at' => $nowWib->copy()->utc()]
            );

            $updatePayload = [
                'total_nilai' => $recalculated['totalNilai'],
                'updated_at' => $nowWib->copy()->utc(),
            ];

            if (array_key_exists('usulanGuru', $validated)) {
                $trimmedNote = trim((string) ($validated['usulanGuru'] ?? ''));
                $updatePayload['catatan'] = $trimmedNote !== '' ? $trimmedNote : null;
            }

            // Jika sebelumnya berstatus Remedial, reset kelulusan agar dievaluasi ulang oleh Kaprodi.
            if (strtolower((string) $nilaiAkhir->kelulusan) === 'remedial') {
                $updatePayload['kelulusan'] = null;
                $updatePayload['approved_lulus_by_kaprodi'] = null;
            }

            $nilaiAkhir->update($updatePayload);
        });

        return redirect()
            ->route('guru.penilaian.edit', ['id' => $pkl->id_pkl])
            ->with('success', 'Nilai rubrik Analisis Usaha, Laporan & Presentasi serta catatan rapat berhasil disimpan.');
    }

    public function show(string $id): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        if (!ctype_digit($id)) {
            abort(404);
        }

        $pkl = $this->bimbinganService->getPklByIdWithRelations((int) $id);
        if (!$pkl) {
            abort(404);
        }

        if (!$this->bimbinganService->canAccessPkl($guru, $user, $pkl, false)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat penilaian siswa di luar jurusan atau bimbingan Anda.');
        }

        return Inertia::render('Guru/Penilaian/Show', [
            'penilaianId' => (string) $pkl->id_pkl,
            'penilaianData' => $this->penilaianService->formatGuruPenilaianItem($pkl, $user),
        ]);
    }

    public function pengesahan(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('kaprodi')) {
            abort(403, 'Hanya Kepala Program Studi (Kaprodi) yang berwenang mengesahkan kelulusan PKL.');
        }

        $kaprodi = $this->bimbinganService->resolveCurrentGuru($user);
        if (!$kaprodi) {
            abort(403, 'Profil Kaprodi tidak ditemukan.');
        }

        if (!ctype_digit($id)) {
            abort(404);
        }

        $pkl = $this->bimbinganService->getPklByIdWithRelations((int) $id);
        if (!$pkl) {
            abort(404);
        }

        if (!$this->bimbinganService->canAccessPkl($kaprodi, $user, $pkl, false)) {
            abort(403, 'Anda hanya berwenang mengesahkan siswa pada jurusan Anda.');
        }

        $validated = $request->validate([
            'kelulusan' => ['required', 'string', 'in:Lulus,Remedial'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'kelulusan.required' => 'Pilih keputusan hasil evaluasi kelulusan.',
            'kelulusan.in' => 'Keputusan Kaprodi hanya dapat mengesahkan Lulus (bila syarat terpenuhi) atau menandai Remedial.',
        ]);

        $scores = $this->penilaianService->computeScoresForPkl($pkl);

        if ($validated['kelulusan'] === 'Lulus') {
            if (!$scores['isComplete4Components']) {
                throw ValidationException::withMessages([
                    'kelulusan' => 'Pengesahan Lulus hanya dapat dilakukan setelah 4 komponen nilai dan file PDF laporan lengkap.',
                ]);
            }

            if ($scores['hasBelowKkm'] || ($scores['totalNilai'] ?? 0) < PenilaianService::KKM) {
                throw ValidationException::withMessages([
                    'kelulusan' => 'Terdapat komponen nilai di bawah KKM 75. Tetapkan Remedial sebelum mengesahkan Lulus.',
                ]);
            }
        }

        $nowWib = Carbon::now(AbsensiService::TIMEZONE);
        $nilaiAkhir = NilaiAkhir::firstOrCreate(
            ['id_pkl' => $pkl->id_pkl],
            ['updated_at' => $nowWib->copy()->utc()]
        );

        $catatan = trim((string) ($validated['catatan'] ?? ''));

        DB::transaction(function () use ($pkl, $nilaiAkhir, $kaprodi, $scores, $validated, $catatan, $nowWib) {
            $nilaiAkhir->update([
                'approved_lulus_by_kaprodi' => $kaprodi->id_guru,
                'total_nilai' => $scores['totalNilai'],
                'kelulusan' => $validated['kelulusan'],
                'catatan' => $catatan !== '' ? $catatan : $nilaiAkhir->catatan,
                'updated_at' => $nowWib->copy()->utc(),
            ]);

            if ($validated['kelulusan'] === 'Lulus' && $this->bimbinganService->isPklDurationEnded($pkl)) {
                $pkl->update(['status' => 'selesai']);
            }
        });

        $message = $validated['kelulusan'] === 'Lulus'
            ? ($this->bimbinganService->isPklDurationEnded($pkl)
                ? 'Kelulusan siswa berhasil disahkan Lulus oleh Kaprodi dan status PKL menjadi Selesai.'
                : 'Kelulusan siswa berhasil disahkan Lulus. Status PKL otomatis menjadi Selesai setelah tanggal selesai PKL tercapai.')
            : 'Status siswa ditetapkan Remedial. Guru dapat memperbarui nilai setelah perbaikan.';

        return redirect()
            ->route('guru.penilaian.show', ['id' => $pkl->id_pkl])
            ->with('success', $message);
    }

    /**
     * @return array{0: Guru, 1: Pkl}
     */
    private function resolveOwnedPklForGuru(string $id): array
    {
        $guru = $this->bimbinganService->resolveCurrentGuru(Auth::user());
        if (!$guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        if (!ctype_digit($id)) {
            abort(404);
        }

        $pkl = Pkl::find((int) $id);
        if (!$pkl) {
            abort(404);
        }

        if ((int) $pkl->id_guru !== (int) $guru->id_guru) {
            abort(403, 'Anda tidak memiliki akses untuk mengisi nilai siswa bimbingan guru lain.');
        }

        $scopedPkl = $this->bimbinganService->getScopedPklById($guru, $pkl->id_pkl);
        if (!$scopedPkl) {
            abort(404);
        }

        return [$guru, $scopedPkl];
    }

    private function ensureLaporanIndicatorsExist(): void
    {
        $katExists = KategoriPenilaian::where('id_kategori', PenilaianMasterSeeder::KATEGORI_LAPORAN_ID)->exists();
        if (!$katExists) {
            DB::table('kategori_penilaian')->updateOrInsert(
                ['id_kategori' => PenilaianMasterSeeder::KATEGORI_LAPORAN_ID],
                [
                    'nama_kategori' => 'Analisis Usaha, Laporan & Presentasi PKL',
                    'bobot' => PenilaianService::WEIGHT_LAPORAN,
                    'nilai_minimal' => PenilaianService::KKM,
                ]
            );
        }

        foreach (PenilaianService::RUBRIC_FIELDS as $spec) {
            if (!IndikatorPenilaian::where('id_indikator', $spec['id'])->exists()) {
                DB::table('indikator_penilaian')->updateOrInsert(
                    ['id_indikator' => $spec['id']],
                    [
                        'id_kategori' => PenilaianMasterSeeder::KATEGORI_LAPORAN_ID,
                        'nama_indikator' => $spec['label'],
                    ]
                );
            }
        }
    }
}
