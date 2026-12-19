<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Pkl;
use App\Models\Visit;
use App\Services\AbsensiService;
use App\Services\GuruBimbinganService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class VisitController
 *
 * Mengelola pencatatan dan pemantauan kunjungan fisik Guru Pembimbing ke mitra industri
 * (UC-VST-01): tanggal server WIB terkunci, unik per guru+perusahaan+hari, dan imutabel (tanpa edit/hapus).
 */
class VisitController extends Controller
{
    public function __construct(private readonly GuruBimbinganService $bimbinganService)
    {
    }

    public function index(): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);

        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            return Inertia::render('Guru/Visit/Index', [
                'visits' => [],
            ]);
        }

        $visiblePkls = $this->bimbinganService->getVisiblePklsForUser($guru, $user);
        if ($visiblePkls->isEmpty()) {
            return Inertia::render('Guru/Visit/Index', [
                'visits' => [],
            ]);
        }

        $pklsByPair = $visiblePkls
            ->filter(fn (Pkl $p) => $p->pengajuanPerusahaan?->id_perusahaan !== null)
            ->sortBy('id_pkl')
            ->groupBy(fn (Pkl $p) => "{$p->id_guru}:{$p->pengajuanPerusahaan->id_perusahaan}");

        $visits = Visit::with(['guru', 'perusahaan'])
            ->whereIn('id_guru', $visiblePkls->pluck('id_guru')->filter()->unique())
            ->whereIn('id_perusahaan', $visiblePkls->map(fn (Pkl $p) => $p->pengajuanPerusahaan?->id_perusahaan)->filter()->unique())
            ->orderByDesc('tanggal_visit')
            ->orderByDesc('id_visit')
            ->get()
            ->filter(fn (Visit $v) => $pklsByPair->has("{$v->id_guru}:{$v->id_perusahaan}"))
            ->map(fn (Visit $visit) => $this->formatVisitItem(
                $visit,
                $pklsByPair->get("{$visit->id_guru}:{$visit->id_perusahaan}") ?? collect()
            ))
            ->values()
            ->all();

        return Inertia::render('Guru/Visit/Index', [
            'visits' => $visits,
        ]);
    }

    public function create(): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        $nowWib = Carbon::now(AbsensiService::TIMEZONE);
        $todayString = $nowWib->toDateString();

        $guruInfo = $this->bimbinganService->formatGuruInfo($guru, $user);

        if (!$guru) {
            return Inertia::render('Guru/Visit/Create', [
                'guruName' => $guruInfo['nama_guru'],
                'serverDate' => $this->bimbinganService->formatDateLong($todayString),
                'serverShortDate' => $this->bimbinganService->formatDateShort($todayString),
                'companyOptions' => [],
            ]);
        }

        $visitedTodayCompanyIds = Visit::where('id_guru', $guru->id_guru)
            ->whereDate('tanggal_visit', $todayString)
            ->pluck('id_perusahaan')
            ->map(fn ($id) => (int) $id)
            ->all();

        $pklsByPerusahaan = $this->getStudentGroupsByPerusahaan($guru);

        $companyOptions = $pklsByPerusahaan
            ->map(function (Collection $pkls, int $perusahaanId) use ($visitedTodayCompanyIds) {
                $firstPkl = $pkls->first();
                $perusahaan = $firstPkl?->pengajuanPerusahaan?->perusahaan;

                $students = $pkls->map(function (Pkl $pkl) {
                    $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;

                    return [
                        'id' => $pkl->id_pkl,
                        'nama' => $siswa?->nama_lengkap ?? 'Siswa',
                        'nis' => $siswa?->nis ?? '-',
                        'kelas' => $siswa?->kelas_siswa ?? '-',
                        'status' => $this->bimbinganService->formatPklStatusLabel($pkl->status),
                    ];
                })->values()->all();

                return [
                    'id_perusahaan' => $perusahaanId,
                    'name' => $perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra',
                    'alamat' => $perusahaan?->alamat_perusahaan ?? '-',
                    'visited_today' => in_array($perusahaanId, $visitedTodayCompanyIds, true),
                    'students' => $students,
                ];
            })
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return Inertia::render('Guru/Visit/Create', [
            'guruName' => $guruInfo['nama_guru'],
            'serverDate' => $this->bimbinganService->formatDateLong($todayString),
            'serverShortDate' => $this->bimbinganService->formatDateShort($todayString),
            'companyOptions' => $companyOptions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $guru = $this->bimbinganService->resolveCurrentGuru(Auth::user());
        if (!$guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $validated = $request->validate([
            'id_perusahaan' => ['required', 'integer', 'exists:perusahaan,id_perusahaan'],
            'catatan' => ['required', 'string', 'min:10', 'max:5000'],
            'paraf_confirmed' => ['required', 'accepted'],
        ], [
            'id_perusahaan.required' => 'Pilih perusahaan tujuan kunjungan terlebih dahulu.',
            'id_perusahaan.exists' => 'Perusahaan tujuan kunjungan tidak ditemukan.',
            'catatan.required' => 'Catatan monitoring wajib diisi.',
            'catatan.min' => 'Catatan monitoring minimal 10 karakter.',
            'catatan.max' => 'Catatan monitoring maksimal 5000 karakter.',
            'paraf_confirmed.required' => 'Centang konfirmasi paraf akun Guru Pembimbing sebelum menyimpan.',
            'paraf_confirmed.accepted' => 'Centang konfirmasi paraf akun Guru Pembimbing sebelum menyimpan.',
        ]);

        $idPerusahaan = (int) $validated['id_perusahaan'];

        $isAssignedToCompany = Pkl::where('id_guru', $guru->id_guru)
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $idPerusahaan))
            ->exists();

        if (!$isAssignedToCompany) {
            throw ValidationException::withMessages([
                'id_perusahaan' => 'Anda tidak terdaftar sebagai guru pembimbing siswa pada perusahaan ini.',
            ]);
        }

        // Tanggal kunjungan mutlak mengikuti waktu server WIB dan unik per guru + perusahaan + hari.
        $nowWib = Carbon::now(AbsensiService::TIMEZONE);
        $todayString = $nowWib->toDateString();

        $visit = DB::transaction(function () use ($guru, $idPerusahaan, $todayString, $nowWib, $validated) {
            $duplicateToday = Visit::where('id_guru', $guru->id_guru)
                ->where('id_perusahaan', $idPerusahaan)
                ->whereDate('tanggal_visit', $todayString)
                ->exists();

            if ($duplicateToday) {
                throw ValidationException::withMessages([
                    'id_perusahaan' => 'Kunjungan untuk mitra ini pada hari ini sudah pernah dicatatkan.',
                ]);
            }

            return Visit::create([
                'id_perusahaan' => $idPerusahaan,
                'id_guru' => $guru->id_guru,
                'tanggal_visit' => $todayString,
                'catatan' => trim($validated['catatan']),
                'created_at' => $nowWib->copy()->utc(),
            ]);
        });

        return redirect()
            ->route('guru.visit.show', ['id' => $visit->id_visit, 'saved' => 1])
            ->with('success', 'Data kunjungan berhasil disimpan. Tanggal dan catatan tidak dapat diubah.');
    }

    public function show(Request $request, string $id): Response
    {
        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        if (!ctype_digit($id)) {
            abort(404);
        }

        $visit = Visit::with(['guru', 'perusahaan'])->find((int) $id);
        if (!$visit) {
            abort(404);
        }

        $visiblePkls = $this->bimbinganService->getVisiblePklsForUser($guru, $user)
            ->filter(fn (Pkl $p) => (int) $p->id_guru === (int) $visit->id_guru
                && (int) $p->pengajuanPerusahaan?->id_perusahaan === (int) $visit->id_perusahaan)
            ->sortBy('id_pkl')
            ->values();

        if ($visiblePkls->isEmpty()) {
            abort(403, 'Anda tidak memiliki akses ke catatan kunjungan guru atau jurusan lain.');
        }

        return Inertia::render('Guru/Visit/Show', [
            'visitId' => (string) $visit->id_visit,
            'saved' => $request->boolean('saved') || $request->session()->has('success'),
            'visitData' => $this->formatVisitItem($visit, $visiblePkls),
        ]);
    }

    /**
     * @return Collection<int, Collection<int, Pkl>>
     */
    private function getStudentGroupsByPerusahaan(Guru $guru): Collection
    {
        return Pkl::with([
            'pengajuanPerusahaan.prapkl.siswa',
            'pengajuanPerusahaan.perusahaan',
        ])
            ->where('id_guru', $guru->id_guru)
            ->orderBy('id_pkl')
            ->get()
            ->filter(fn (Pkl $pkl) => $pkl->pengajuanPerusahaan?->id_perusahaan !== null)
            ->groupBy(fn (Pkl $pkl) => (int) $pkl->pengajuanPerusahaan->id_perusahaan);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatVisitItem(Visit $visit, Collection $pklsAtCompany): array
    {
        $visitDateString = $visit->tanggal_visit
            ? $visit->tanggal_visit->format('Y-m-d')
            : null;
        $monthMeta = $this->bimbinganService->formatMonthYear($visitDateString);

        $students = $pklsAtCompany->map(fn (Pkl $pkl) => $pkl->pengajuanPerusahaan?->prapkl?->siswa)
            ->filter();

        $studentNames = $students->pluck('nama_lengkap')->filter()->implode(', ');
        $firstStudent = $students->first();
        $primaryStudent = $firstStudent
            ? "{$firstStudent->nama_lengkap} • {$firstStudent->nis}"
            : 'Semua siswa bimbingan di lokasi';

        $namaGuru = $visit->guru?->nama_guru ?? 'Guru Pembimbing';
        $catatan = trim((string) ($visit->catatan ?? ''));

        $createdAtWib = $visit->created_at
            ? $visit->created_at->copy()->timezone(AbsensiService::TIMEZONE)
            : null;
        $createdLabel = $createdAtWib
            ? $this->bimbinganService->formatDateShort($createdAtWib->format('Y-m-d')) . ', ' . $createdAtWib->format('H.i')
            : $this->bimbinganService->formatDateShort($visitDateString);

        return [
            'id' => $visit->id_visit,
            'id_perusahaan' => $visit->id_perusahaan,
            'tanggal' => $this->bimbinganService->formatDateShort($visitDateString),
            'tanggalLengkap' => $this->bimbinganService->formatDateLong($visitDateString),
            'bulanKey' => $monthMeta['key'],
            'bulanLabel' => $monthMeta['label'],
            'perusahaan' => $visit->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra',
            'siswaDisplay' => $studentNames !== '' ? $studentNames : 'Belum ada siswa terdaftar di perusahaan ini',
            'siswaPrimary' => $primaryStudent,
            'catatanSingkat' => $catatan !== '' ? Str::limit($catatan, 68, '…') : '-',
            'catatanLengkap' => $catatan !== '' ? $catatan : '-',
            'parafGuru' => 'Tersimpan',
            'parafDetail' => "{$namaGuru} • tersimpan {$createdLabel}",
            'guru' => $namaGuru,
        ];
    }
}
