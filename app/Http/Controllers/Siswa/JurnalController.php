<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\JurnalHarian;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\Siswa;
use App\Services\JurnalService;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class JurnalController extends Controller
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function __construct(private readonly JurnalService $jurnalService)
    {
    }

    /**
     * Menampilkan halaman jurnal harian mingguan siswa beserta status input hari ini.
     */
    public function index(Request $request): Response
    {
        $now = Carbon::now(self::TIMEZONE);
        $todayIso = $now->toDateString();
        $todayLabel = $now->copy()->locale('id')->translatedFormat('l, d F Y');

        $context = $this->resolveActiveContext();
        $pkl = $context['pkl'];
        $periode = $context['periode'];

        if (!$pkl) {
            return Inertia::render('Student/Jurnal/Index', [
                'today' => [
                    'iso' => $todayIso,
                    'label' => $todayLabel,
                ],
                'sudahIsiHariIni' => false,
                'mingguAktif' => 1,
                'daftarMinggu' => [],
                'jurnal' => [],
                'hasActivePkl' => false,
                'flash_success' => session('success'),
            ]);
        }

        $daftarMinggu = $this->jurnalService->resolveWeeksForPkl($pkl, $periode);
        $totalMinggu = count($daftarMinggu);
        $defaultMinggu = $this->jurnalService->resolveWeekNumberForDate($daftarMinggu, $todayIso);

        $requestedMinggu = (int) $request->query('minggu', $defaultMinggu);
        $mingguAktif = ($requestedMinggu >= 1 && $requestedMinggu <= $totalMinggu)
            ? $requestedMinggu
            : $defaultMinggu;

        $selectedWeekMeta = $daftarMinggu[$mingguAktif - 1];

        $jurnalEntries = JurnalHarian::query()
            ->where('id_pkl', $pkl->id_pkl)
            ->whereDate('tanggal', '>=', $selectedWeekMeta['tanggal_mulai'])
            ->whereDate('tanggal', '<=', $selectedWeekMeta['tanggal_selesai'])
            ->orderBy('tanggal', 'asc')
            ->get()
            ->map(function (JurnalHarian $item) {
                $tanggalCarbon = $item->tanggal ? Carbon::parse($item->tanggal) : null;

                return [
                    'id_jurnal' => $item->id_jurnal,
                    'tanggal' => $tanggalCarbon?->toDateString(),
                    'tanggal_label' => $tanggalCarbon?->copy()->locale('id')->translatedFormat('l, d M Y'),
                    'kegiatan' => $item->kegiatan,
                    'catatan' => $item->catatan,
                    'status' => $item->status,
                    'is_edited' => JurnalService::isEdited($item),
                ];
            })
            ->values();

        $sudahIsiHariIni = JurnalHarian::where('id_pkl', $pkl->id_pkl)
            ->whereDate('tanggal', $todayIso)
            ->exists();

        return Inertia::render('Student/Jurnal/Index', [
            'today' => [
                'iso' => $todayIso,
                'label' => $todayLabel,
            ],
            'sudahIsiHariIni' => $sudahIsiHariIni,
            'mingguAktif' => $mingguAktif,
            'daftarMinggu' => $daftarMinggu,
            'jurnal' => $jurnalEntries,
            'hasActivePkl' => true,
            'flash_success' => session('success'),
        ]);
    }

    /**
     * Menyimpan entri jurnal harian milik siswa yang login.
     */
    public function store(Request $request): RedirectResponse
    {
        $pkl = $this->requireActivePkl();

        $validated = $request->validate([
            'kegiatan' => ['required', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'kegiatan.required' => 'Uraian kegiatan wajib diisi.',
            'kegiatan.string' => 'Uraian kegiatan harus berupa teks.',
            'kegiatan.max' => 'Uraian kegiatan maksimal 5000 karakter.',
            'catatan.string' => 'Catatan tambahan harus berupa teks.',
            'catatan.max' => 'Catatan tambahan maksimal 2000 karakter.',
        ]);

        // Tanggal dikunci penuh di server berdasarkan kalender Asia/Jakarta (anti-backdate).
        $tanggalHariIni = Carbon::now(self::TIMEZONE)->toDateString();

        $sudahAda = JurnalHarian::where('id_pkl', $pkl->id_pkl)
            ->whereDate('tanggal', $tanggalHariIni)
            ->exists();

        if ($sudahAda) {
            throw ValidationException::withMessages([
                'tanggal' => 'Jurnal untuk hari ini sudah pernah dibuat',
            ]);
        }

        try {
            DB::transaction(function () use ($pkl, $tanggalHariIni, $validated) {
                JurnalHarian::create([
                    'id_pkl' => $pkl->id_pkl,
                    'tanggal' => $tanggalHariIni,
                    'kegiatan' => trim($validated['kegiatan']),
                    'catatan' => isset($validated['catatan'])
                        ? trim($validated['catatan'])
                        : null,
                    'status' => 'pending',
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'tanggal' => 'Jurnal untuk hari ini sudah pernah dibuat',
            ]);
        }

        return redirect()
            ->route('journal.index')
            ->with('success', 'Jurnal harian berhasil disimpan.');
    }

    /**
     * Mengoreksi kegiatan dan catatan jurnal milik siswa.
     * Tanggal dan paraf pembimbing tidak dapat diubah oleh siswa.
     * Jurnal terverifikasi dikunci.
     */
    public function update(Request $request, int $id_jurnal): RedirectResponse
    {
        $validated = $request->validate([
            'kegiatan' => ['required', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'kegiatan.required' => 'Uraian kegiatan wajib diisi.',
            'kegiatan.string' => 'Uraian kegiatan harus berupa teks.',
            'kegiatan.max' => 'Uraian kegiatan maksimal 5000 karakter.',
            'catatan.string' => 'Catatan tambahan harus berupa teks.',
            'catatan.max' => 'Catatan tambahan maksimal 2000 karakter.',
        ]);

        $pkl = $this->requireActivePkl();
        $jurnal = JurnalHarian::where('id_jurnal', $id_jurnal)
            ->where('id_pkl', $pkl->id_pkl)
            ->lockForUpdate()
            ->firstOrFail();

        if (JurnalService::isVerifiedStatus($jurnal->status)) {
            throw ValidationException::withMessages([
                'general' => 'Jurnal yang sudah terverifikasi tidak dapat dikoreksi.',
            ]);
        }

        $jurnal->update([
            'kegiatan' => trim($validated['kegiatan']),
            'catatan' => isset($validated['catatan'])
                ? trim($validated['catatan'])
                : null,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('journal.index')
            ->with('success', 'Jurnal harian berhasil dikoreksi.');
    }

    /**
     * Halaman cetak standalone rekapitulasi logbook jurnal PKL siswa (UC-JRN-05).
     * Otomatis menyusun baris kosong pada hari kerja siswa yang belum diisi.
     */
    public function print(Request $request): Response
    {
        $now = Carbon::now(self::TIMEZONE);
        $todayIso = $now->toDateString();
        $context = $this->resolveActiveContext();
        $pkl = $context['pkl'];
        $periode = $context['periode'];

        if (! $pkl) {
            abort(404, 'Data PKL aktif tidak ditemukan.');
        }

        $pkl->loadMissing([
            'guru',
            'pembimbingPerusahaan',
            'pengajuanPerusahaan.perusahaan',
            'pengajuanPerusahaan.prapkl.siswa.jurusan',
        ]);

        $daftarMinggu = $this->jurnalService->resolveWeeksForPkl($pkl, $periode);
        $totalMinggu = count($daftarMinggu);
        $defaultMinggu = $this->jurnalService->resolveWeekNumberForDate($daftarMinggu, $todayIso);
        $requestedMinggu = (int) $request->query('minggu', $defaultMinggu);
        $mingguAktif = ($requestedMinggu >= 1 && $requestedMinggu <= $totalMinggu)
            ? $requestedMinggu
            : $defaultMinggu;
        $selectedWeek = $daftarMinggu[$mingguAktif - 1];

        $entriesByDate = JurnalHarian::query()
            ->where('id_pkl', $pkl->id_pkl)
            ->whereDate('tanggal', '>=', $selectedWeek['tanggal_mulai'])
            ->whereDate('tanggal', '<=', $selectedWeek['tanggal_selesai'])
            ->orderBy('tanggal')
            ->get()
            ->keyBy(fn (JurnalHarian $item) => Carbon::parse($item->tanggal)->toDateString());

        $workDays = $pkl->getEffectiveWorkDays();
        $weekStart = Carbon::parse($selectedWeek['tanggal_mulai'], self::TIMEZONE)->startOfDay();
        $weekEnd = Carbon::parse($selectedWeek['tanggal_selesai'], self::TIMEZONE)->startOfDay();
        $todayEnd = $now->copy()->startOfDay();
        $effectiveEnd = $weekEnd->gt($todayEnd) ? $todayEnd : $weekEnd;

        $printRows = [];
        for ($cursor = $weekStart->copy(); $cursor->lte($weekEnd); $cursor->addDay()) {
            $iso = $cursor->toDateString();
            /** @var JurnalHarian|null $entry */
            $entry = $entriesByDate->get($iso);
            $dayLabel = $cursor->copy()->locale('id')->translatedFormat('l, d M Y');

            if ($entry) {
                $printRows[] = [
                    'tanggal_iso' => $iso,
                    'tanggal_label' => $dayLabel,
                    'kegiatan' => $entry->kegiatan,
                    'catatan' => $entry->catatan,
                    'status_label' => JurnalService::mapGuruParafStatus($entry->status),
                    'is_edited' => JurnalService::isEdited($entry),
                    'is_empty' => false,
                ];
                continue;
            }

            if (in_array($cursor->dayOfWeekIso, $workDays, true) && $cursor->lte($effectiveEnd)) {
                $printRows[] = [
                    'tanggal_iso' => $iso,
                    'tanggal_label' => $dayLabel,
                    'kegiatan' => '',
                    'catatan' => null,
                    'status_label' => '—',
                    'is_edited' => false,
                    'is_empty' => true,
                ];
            }
        }

        $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

        return Inertia::render('Student/Jurnal/Print', [
            'mingguAktif' => $mingguAktif,
            'weekMeta' => $selectedWeek,
            'daftarMinggu' => $daftarMinggu,
            'printedAt' => $now->copy()->locale('id')->translatedFormat('d F Y, H:i') . ' WIB',
            'meta' => [
                'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'jurusan' => $siswa?->jurusan?->nama_jurusan ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? '-',
                'pembimbing_dudi' => $pkl->pembimbingPerusahaan?->nama_pembimbing ?? 'Pembimbing Industri',
                'guru_pembimbing' => $pkl->guru?->nama_guru ?? '-',
                'hari_kerja_label' => $pkl->formatWorkDaysLabel(),
            ],
            'rows' => $printRows,
        ]);
    }

    private function requireActivePkl(): Pkl
    {
        $pkl = $this->resolveActiveContext()['pkl'];

        if (!$pkl) {
            throw ValidationException::withMessages([
                'general' => 'Data penempatan PKL aktif tidak ditemukan.',
            ]);
        }

        return $pkl;
    }

    /**
     * Mengambil context PKL aktif milik siswa yang sedang login.
     *
     * @return array{pkl: ?Pkl, periode: ?PeriodePkl}
     */
    private function resolveActiveContext(): array
    {
        $user = Auth::user();
        if (!$user) {
            return ['pkl' => null, 'periode' => null];
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return ['pkl' => null, 'periode' => null];
        }

        $periode = PeriodePkl::where('is_active', true)->first();

        $praPklQuery = PraPkl::where('id_siswa', $siswa->id_siswa)
            ->where('status_approval', 'approved');

        if ($periode) {
            $praPklQuery->where('id_periode', $periode->id_periode);
        }

        $praPkl = $praPklQuery->latest('id_prapkl')->first();
        if (!$praPkl) {
            return ['pkl' => null, 'periode' => $periode];
        }

        $pengajuan = PengajuanPerusahaan::with('pkl')
            ->where('id_prapkl', $praPkl->id_prapkl)
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        return [
            'pkl' => $pengajuan?->pkl,
            'periode' => $periode,
        ];
    }
}
