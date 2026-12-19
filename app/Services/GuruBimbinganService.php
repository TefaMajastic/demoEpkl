<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\JurnalHarian;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Shared service for Guru Master Data, Dashboard KPIs, Bimbingan student queries,
 * and Guru Profile formatting so controllers do not duplicate scoping or mapping logic.
 */
class GuruBimbinganService
{
    private const MONTH_SHORT_ID = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    private const MONTH_LONG_ID = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(private readonly AbsensiService $absensiService)
    {
    }

    public function resolveCurrentGuru(?User $user): ?Guru
    {
        return $this->absensiService->resolveCurrentGuru($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatGuruInfo(?Guru $guru, ?User $user): array
    {
        $fallbackJabatan = $user && $user->hasRole('admin') && !$user->hasRole('guru') && !$user->hasRole('kaprodi')
            ? 'Administrator PKL'
            : ($user && $user->hasRole('kaprodi')
                ? 'Kepala Program Studi'
                : 'Guru Pembimbing');

        $rawStatus = strtolower(trim((string) ($guru?->status ?? 'aktif')));
        $jurusanNama = $guru?->jurusan?->nama_jurusan;

        return [
            'id_guru' => $guru?->id_guru,
            'nama_guru' => $guru?->nama_guru ?: ($user?->username ?? 'Guru Pembimbing'),
            'nomor_induk_kepegawaian' => $guru?->nomor_induk_kepegawaian ?: '-',
            'jabatan' => $guru?->jabatan ?: $fallbackJabatan,
            'jurusan' => $jurusanNama ?? '-',
            'kode_jurusan' => $guru?->jurusan?->kode_jurusan,
            'nomor_telepon' => $guru?->nomor_telepon ?? '',
            'status' => $rawStatus !== '' ? $rawStatus : 'aktif',
        ];
    }

    /**
     * @var array<int|string, mixed>
     */
    private const PKL_RELATIONS = [
        'pengajuanPerusahaan.prapkl.siswa.jurusan',
        'pengajuanPerusahaan.prapkl.periode',
        'pengajuanPerusahaan.perusahaan',
        'pembimbingPerusahaan',
        'guru.jurusan',
        'nilaiAkhir.kaprodi',
        'penilaianDetail.indikator.kategori',
    ];

    /**
     * @return array<int|string, mixed>
     */
    private function pklWithRelations(): array
    {
        return array_merge(self::PKL_RELATIONS, [
            'absensi' => fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('id_absensi'),
            'jurnalHarian' => fn ($q) => $q->orderByDesc('tanggal')->orderByDesc('id_jurnal'),
            'nilaiAkhir.files' => fn ($q) => $q->orderByDesc('id_file'),
        ]);
    }

    public function getScopedPkls(Guru $guru, ?int $periodeId = null): Collection
    {
        $query = Pkl::with($this->pklWithRelations())
            ->where('id_guru', $guru->id_guru);

        $this->applyPeriodeVisibilityFilter($query, $periodeId);

        return $query->orderByDesc('id_pkl')->get();
    }

    public function getAllPklsForKaprodi(?Guru $guru = null, ?int $periodeId = null): Collection
    {
        $query = Pkl::with($this->pklWithRelations());

        if ($guru && $guru->id_jurusan !== null) {
            $jurusanId = (int) $guru->id_jurusan;
            $guruId = (int) $guru->id_guru;

            $query->where(function (Builder $q) use ($guruId, $jurusanId) {
                $q->where('id_guru', $guruId)
                    ->orWhereHas('pengajuanPerusahaan.prapkl.siswa', fn (Builder $sq) => $sq->where('id_jurusan', $jurusanId));
            });
        }

        $this->applyPeriodeVisibilityFilter($query, $periodeId);

        return $query->orderByDesc('id_pkl')->get();
    }

    /**
     * Mengambil daftar PKL yang boleh dilihat user login:
     * - Admin: seluruh PKL
     * - Kaprodi: seluruh PKL pada jurusannya (+ bimbingan miliknya) dalam mode pantau
     * - Guru biasa: hanya siswa bimbingannya (pkl.id_guru)
     */
    public function getVisiblePklsForUser(?Guru $guru, User $user, ?int $periodeId = null): Collection
    {
        if ($user->hasRole('admin')) {
            return $this->getAllPklsForKaprodi(null, $periodeId);
        }

        if (!$guru) {
            return collect();
        }

        if ($user->hasRole('kaprodi')) {
            return $this->getAllPklsForKaprodi($guru, $periodeId);
        }

        return $this->getScopedPkls($guru, $periodeId);
    }

    public function canAccessPkl(?Guru $guru, User $user, Pkl $pkl, bool $requireOwner = false): bool
    {
        if ($requireOwner) {
            return $guru !== null && (int) $pkl->id_guru === (int) $guru->id_guru;
        }

        if ($user->hasRole('admin')) {
            return true;
        }

        if (!$guru) {
            return false;
        }

        if ((int) $pkl->id_guru === (int) $guru->id_guru) {
            return true;
        }

        if ($user->hasRole('kaprodi')) {
            if ($guru->id_jurusan === null) {
                return true;
            }

            $siswaJurusanId = $pkl->pengajuanPerusahaan?->prapkl?->siswa?->id_jurusan;

            return $siswaJurusanId !== null && (int) $siswaJurusanId === (int) $guru->id_jurusan;
        }

        return false;
    }

    private function applyPeriodeVisibilityFilter(Builder $query, ?int $periodeId = null): void
    {
        if ($periodeId !== null && $periodeId > 0) {
            $query->whereHas('pengajuanPerusahaan.prapkl', fn (Builder $q) => $q->where('id_periode', $periodeId));
            return;
        }

        // Mode aman default: tampilkan periode aktif + PKL periode lama yang belum Selesai
        // agar siswa yang nilainya belum rampung tidak pernah menghilang saat pergantian semester.
        $hasActivePeriod = PeriodePkl::where('is_active', true)->exists();
        if (!$hasActivePeriod) {
            return;
        }

        $query->where(function (Builder $q) {
            $q->whereHas('pengajuanPerusahaan.prapkl.periode', fn (Builder $pq) => $pq->where('is_active', true))
                ->orWhere(function (Builder $unfinished) {
                    $unfinished->where(function (Builder $st) {
                        $st->whereNull('status')->orWhereRaw('LOWER(status) != ?', ['selesai']);
                    })->whereDoesntHave('nilaiAkhir', function (Builder $na) {
                        $na->whereNotNull('approved_lulus_by_kaprodi')
                            ->whereRaw('LOWER(kelulusan) = ?', ['lulus']);
                    });
                });
        });
    }

    /**
     * @return array<int, array{id_periode: int, label: string, is_active: bool}>
     */
    public function getPeriodeOptions(): array
    {
        return PeriodePkl::orderByDesc('is_active')
            ->orderByDesc('tanggal_selesai')
            ->orderByDesc('id_periode')
            ->get()
            ->map(fn (PeriodePkl $p) => [
                'id_periode' => (int) $p->id_periode,
                'label' => trim("{$p->nama_periode} ({$p->tahun_ajaran} • {$p->semester})"),
                'tahun_ajaran' => $p->tahun_ajaran,
                'is_active' => (bool) $p->is_active,
            ])
            ->values()
            ->all();
    }

    public function getActiveTahunAjaran(): string
    {
        return PeriodePkl::where('is_active', true)->value('tahun_ajaran')
            ?? PeriodePkl::orderByDesc('id_periode')->value('tahun_ajaran')
            ?? '2026/2027';
    }

    public function getScopedPklById(Guru $guru, int $idPkl): ?Pkl
    {
        return Pkl::with($this->pklWithRelations())
            ->where('id_pkl', $idPkl)
            ->where('id_guru', $guru->id_guru)
            ->first();
    }

    public function getPklByIdWithRelations(int $idPkl): ?Pkl
    {
        return Pkl::with($this->pklWithRelations())->find($idPkl);
    }

    /**
     * @return Collection<int, Collection<int, Visit>>
     */
    public function getVisitsGroupedByPerusahaan(Guru $guru, ?Collection $scopedPkls = null): Collection
    {
        $query = Visit::with(['perusahaan', 'guru'])->orderByDesc('tanggal_visit')->orderByDesc('id_visit');

        if ($scopedPkls !== null) {
            $perusahaanIds = $scopedPkls->map(fn (Pkl $p) => $p->pengajuanPerusahaan?->id_perusahaan)->filter()->unique()->values();
            $guruIds = $scopedPkls->pluck('id_guru')->filter()->unique()->values();

            return $query->whereIn('id_perusahaan', $perusahaanIds)
                ->whereIn('id_guru', $guruIds)
                ->get()
                ->groupBy('id_perusahaan');
        }

        return $query->where('id_guru', $guru->id_guru)
            ->get()
            ->groupBy('id_perusahaan');
    }

    public function resolveProgramShort(?string $jurusan): string
    {
        $normalized = strtolower(trim((string) $jurusan));

        $map = [
            'rekayasa perangkat lunak' => 'RPL',
            'rpl' => 'RPL',
            'teknik komputer' => 'TKJ',
            'tkj' => 'TKJ',
            'desain komunikasi visual' => 'DKV',
            'dkv' => 'DKV',
            'ui/ux' => 'UI/UX',
            'uiux' => 'UI/UX',
        ];

        foreach ($map as $needle => $short) {
            if (str_contains($normalized, $needle)) {
                return $short;
            }
        }

        return $jurusan ? strtoupper(Str::limit(trim($jurusan), 10, '')) : '-';
    }

    public function isPklDurationEnded(Pkl $pkl): bool
    {
        if (!$pkl->tanggal_selesai) {
            return true;
        }

        return Carbon::parse($pkl->tanggal_selesai, AbsensiService::TIMEZONE)
            ->endOfDay()
            ->lt(Carbon::now(AbsensiService::TIMEZONE));
    }

    public function formatPklStatusLabel(mixed $statusOrPkl): string
    {
        if (!$statusOrPkl instanceof Pkl) {
            return strtolower(trim((string) $statusOrPkl)) === 'selesai'
                ? 'Selesai'
                : 'Sedang PKL';
        }

        $pkl = $statusOrPkl;
        $rawPklStatus = strtolower(trim((string) $pkl->status));
        $kelulusan = strtolower(trim((string) ($pkl->nilaiAkhir?->kelulusan ?? '')));
        $isApprovedLulus = $pkl->nilaiAkhir?->approved_lulus_by_kaprodi !== null && $kelulusan === 'lulus';

        if (in_array($kelulusan, ['tidak lulus', 'tidak_lulus'], true) || $rawPklStatus === 'gugur') {
            return 'Tidak Lulus';
        }

        $durationEnded = $this->isPklDurationEnded($pkl);

        if ($isApprovedLulus && $durationEnded) {
            return 'Selesai';
        }

        if ($durationEnded) {
            return 'Menunggu Penilaian';
        }

        return 'Sedang PKL';
    }

    public function formatDateShort(mixed $date): string
    {
        if (!$date) {
            return '-';
        }

        $carbon = Carbon::parse($date)->timezone(AbsensiService::TIMEZONE);
        $month = self::MONTH_SHORT_ID[$carbon->month] ?? $carbon->format('M');

        return sprintf('%02d %s %s', $carbon->day, $month, $carbon->year);
    }

    public function formatDateLong(mixed $date): string
    {
        if (!$date) {
            return '-';
        }

        $carbon = Carbon::parse($date)->timezone(AbsensiService::TIMEZONE);
        $month = self::MONTH_LONG_ID[$carbon->month] ?? $carbon->format('F');

        return sprintf('%02d %s %s', $carbon->day, $month, $carbon->year);
    }

    /**
     * @return array{key: string, label: string}
     */
    public function formatMonthYear(mixed $date): array
    {
        if (!$date) {
            return ['key' => '', 'label' => '-'];
        }

        $carbon = Carbon::parse($date)->timezone(AbsensiService::TIMEZONE);
        $shortMonth = self::MONTH_SHORT_ID[$carbon->month] ?? $carbon->format('M');
        $longMonth = self::MONTH_LONG_ID[$carbon->month] ?? $carbon->format('F');

        return [
            'key' => sprintf('%s %s', $shortMonth, $carbon->year),
            'label' => sprintf('%s %s', $longMonth, $carbon->year),
        ];
    }

    public function formatDateRangeLong(mixed $start, mixed $end): string
    {
        if (!$start && !$end) {
            return '-';
        }

        if ($start && $end) {
            return $this->formatDateLong($start) . ' – ' . $this->formatDateLong($end);
        }

        return $start ? $this->formatDateLong($start) : $this->formatDateLong($end);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatStudentListItem(Pkl $pkl, ?Guru $viewerGuru = null): array
    {
        $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;
        $jurusan = $siswa?->jurusan;
        $periode = $pkl->pengajuanPerusahaan?->prapkl?->periode;

        return [
            'id' => $pkl->id_pkl,
            'id_guru' => $pkl->id_guru,
            'id_periode' => $periode?->id_periode,
            'tahunAjaran' => $periode?->tahun_ajaran ?? '-',
            'namaGuruPembimbing' => $pkl->guru?->nama_guru ?? '-',
            'isOwnerGuru' => $viewerGuru ? (int) $pkl->id_guru === (int) $viewerGuru->id_guru : true,
            'nama' => $siswa?->nama_lengkap ?? 'Siswa',
            'nis' => $siswa?->nis ?? '-',
            'kelas' => $siswa?->kelas_siswa ?? '-',
            'program' => $jurusan?->kode_jurusan ?: $this->resolveProgramShort($jurusan?->nama_jurusan),
            'programLengkap' => $jurusan?->nama_jurusan ?? '-',
            'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
            'pembimbingDudi' => $pkl->pembimbingPerusahaan?->nama_pembimbing ?? 'Belum ditetapkan',
            'periodeMulai' => $this->formatDateShort($pkl->tanggal_mulai),
            'periodeSelesai' => $this->formatDateShort($pkl->tanggal_selesai),
            'status' => $this->formatPklStatusLabel($pkl),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatStudentDetail(Pkl $pkl, Collection $visitsForPerusahaan, ?Guru $viewerGuru = null): array
    {
        $base = $this->formatStudentListItem($pkl, $viewerGuru);
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

        $absensiList = $pkl->absensi ?? collect();
        $hadir = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'masuk')->count();
        $izin = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'izin' && $a->status_approval_izin_sakit !== 'rejected')->count();
        $sakit = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'sakit' && $a->status_approval_izin_sakit !== 'rejected')->count();
        $alpa = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'alpa')->count();
        $latestAbsensi = $absensiList->first();

        $presensiSummary = $absensiList->isNotEmpty()
            ? "{$hadir} hadir • {$izin} izin • {$sakit} sakit" . ($alpa > 0 ? " • {$alpa} alpa" : '')
            : 'Belum ada presensi PKL';

        $presensiLinkSummary = $latestAbsensi
            ? ($this->formatDateShort($latestAbsensi->tanggal)
                . ' • '
                . ucfirst((string) $latestAbsensi->status)
                . ($latestAbsensi->jam_datang ? ' • ' . substr((string) $latestAbsensi->jam_datang, 0, 5) : ''))
            : 'Belum ada presensi PKL';

        $jurnalList = $pkl->jurnalHarian ?? collect();
        $diverifikasiCount = $jurnalList
            ->filter(fn (JurnalHarian $item) => JurnalService::isVerifiedStatus($item->status))
            ->count();
        $latestJurnal = $jurnalList->first();

        $jurnalSummary = $jurnalList->isNotEmpty()
            ? "{$jurnalList->count()} jurnal • {$diverifikasiCount} terverifikasi"
            : 'Belum ada jurnal PKL';

        $jurnalLinkSummary = $latestJurnal
            ? ($this->formatDateShort($latestJurnal->tanggal) . ' • ' . Str::limit((string) $latestJurnal->kegiatan, 55))
            : 'Belum ada jurnal PKL';

        $latestVisit = $visitsForPerusahaan->first();
        $visitSummary = $visitsForPerusahaan->isNotEmpty()
            ? "{$visitsForPerusahaan->count()} kunjungan • terakhir " . $this->formatDateShort($latestVisit->tanggal_visit)
            : 'Belum ada kunjungan visit';
        $visitLinkSummary = $latestVisit
            ? ($this->formatDateShort($latestVisit->tanggal_visit) . ' • ' . ($perusahaan?->nama_perusahaan ?? '-'))
            : 'Belum ada kunjungan visit';

        $latestLaporanFile = $pkl->nilaiAkhir?->files?->first();
        $laporanUploadedAt = $latestLaporanFile?->created_at
            ? $this->formatDateShort($latestLaporanFile->created_at) . ', ' . Carbon::parse($latestLaporanFile->created_at)->timezone(AbsensiService::TIMEZONE)->format('H.i')
            : null;

        $scoredDetails = ($pkl->penilaianDetail ?? collect())
            ->filter(fn ($detail) => $detail->nilai !== null && (int) ($detail->indikator?->kategori?->bobot ?? 0) > 0);

        $nilaiAkhir = $pkl->nilaiAkhir;
        if ($nilaiAkhir && $nilaiAkhir->total_nilai !== null) {
            $kelulusanLabel = $nilaiAkhir->kelulusan
                ? ucwords(str_replace('_', ' ', $nilaiAkhir->kelulusan))
                : 'Tersimpan';
            $nilaiSummary = "Nilai akhir {$nilaiAkhir->total_nilai} • {$kelulusanLabel}";
        } elseif ($scoredDetails->isNotEmpty()) {
            $nilaiSummary = $scoredDetails->count() . ' indikator dinilai • rata-rata ' . round($scoredDetails->avg('nilai'), 1);
        } else {
            $nilaiSummary = 'Belum ada penilaian PKL';
        }

        return array_merge($base, [
            'periodeLengkap' => $this->formatDateRangeLong($pkl->tanggal_mulai, $pkl->tanggal_selesai),
            'alamatPerusahaan' => $perusahaan?->alamat_perusahaan ?? '-',
            'presensiSummary' => $presensiSummary,
            'presensiLinkSummary' => $presensiLinkSummary,
            'jurnalSummary' => $jurnalSummary,
            'jurnalLinkSummary' => $jurnalLinkSummary,
            'visitSummary' => $visitSummary,
            'visitLinkSummary' => $visitLinkSummary,
            'laporanFile' => $latestLaporanFile?->ori_name,
            'laporanUploadedAt' => $laporanUploadedAt,
            'nilaiSummary' => $nilaiSummary,
            'latestPresensiId' => $latestAbsensi?->id_absensi,
            'latestJurnalId' => $latestJurnal?->id_jurnal,
            'latestVisitId' => $latestVisit?->id_visit,
            'latestLaporanId' => $latestLaporanFile ? $pkl->id_pkl : null,
            'latestPenilaianId' => ($scoredDetails->isNotEmpty() || ($nilaiAkhir && $nilaiAkhir->total_nilai !== null))
                ? $pkl->id_pkl
                : null,
        ]);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }

        return $bytes . ' B';
    }

    /**
     * @return array<string, mixed>
     */
    public function formatLaporanItem(Pkl $pkl): array
    {
        $base = $this->formatStudentListItem($pkl);
        $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
        $latestFile = ($pkl->nilaiAkhir?->files ?? collect())
            ->sortByDesc('id_file')
            ->first();

        $uploadedWib = $latestFile?->created_at
            ? Carbon::parse($latestFile->created_at)->copy()->timezone(AbsensiService::TIMEZONE)
            : null;

        return array_merge($base, [
            'teleponSiswa' => $siswa?->nomor_telepon_siswa ?: '-',
            'fileName' => $latestFile?->ori_name,
            'fileSize' => $latestFile ? self::formatBytes((int) $latestFile->size) : null,
            'tanggalUpload' => $uploadedWib ? $this->formatDateShort($uploadedWib->toDateString()) : '-',
            'waktuUpload' => $uploadedWib
                ? $this->formatDateShort($uploadedWib->toDateString()) . ', ' . $uploadedWib->format('H.i')
                : 'Belum diunggah',
            'statusUpload' => $latestFile ? 'Terunggah' : 'Belum diunggah',
            'previewUrl' => $latestFile ? route('guru.laporan.preview', ['id' => $pkl->id_pkl]) : null,
            'downloadUrl' => $latestFile ? route('guru.laporan.download', ['id' => $pkl->id_pkl]) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDashboardPayload(?Guru $guru, ?User $user): array
    {
        $guruInfo = $this->formatGuruInfo($guru, $user);
        $tahunAjaran = $this->getActiveTahunAjaran();

        if (!$user || (!$guru && !$user->hasRole('admin'))) {
            return [
                'guruInfo' => $guruInfo,
                'tahunAjaran' => $tahunAjaran,
                'isKaprodi' => $user ? $user->hasRole('kaprodi') : false,
                'isAdmin' => $user ? $user->hasRole('admin') : false,
                'stats' => [
                    'totalSiswa' => 0,
                    'totalPerusahaan' => 0,
                    'sedangPkl' => 0,
                    'praPklPending' => 0,
                    'izinPending' => 0,
                    'laporanUploaded' => 0,
                    'remedialCount' => 0,
                ],
                'activities' => [],
            ];
        }

        $pkls = $this->getVisiblePklsForUser($guru, $user);
        $visits = Visit::with(['perusahaan', 'guru'])
            ->when(
                $user->hasRole('admin'),
                fn ($q) => $q,
                fn ($q) => $user->hasRole('kaprodi') && $guru?->id_jurusan !== null
                    ? $q->whereIn('id_perusahaan', $pkls->map(fn (Pkl $p) => $p->pengajuanPerusahaan?->id_perusahaan)->filter()->unique())
                    : $q->where('id_guru', $guru?->id_guru)
            )
            ->orderByDesc('tanggal_visit')
            ->orderByDesc('id_visit')
            ->get();

        $totalPerusahaan = $pkls
            ->map(fn (Pkl $pkl) => $pkl->pengajuanPerusahaan?->id_perusahaan)
            ->filter()
            ->unique()
            ->count();

        $sedangPkl = $pkls
            ->filter(fn (Pkl $pkl) => $this->formatPklStatusLabel($pkl) === 'Sedang PKL')
            ->count();

        $praQuery1 = PraPkl::where('status_approval', 'pending');
        $praQuery2 = PengajuanPerusahaan::where('status_approval', 'pending');
        if ($guru && $guru->id_jurusan !== null && !$user->hasRole('admin')) {
            $jurusanId = (int) $guru->id_jurusan;
            $praQuery1->whereHas('siswa', fn ($q) => $q->where('id_jurusan', $jurusanId));
            $praQuery2->whereHas('prapkl.siswa', fn ($q) => $q->where('id_jurusan', $jurusanId));
        }
        $praPklPending = $praQuery1->count() + $praQuery2->count();

        $laporanUploaded = $pkls
            ->filter(fn (Pkl $pkl) => ($pkl->nilaiAkhir?->files?->count() ?? 0) > 0)
            ->count();

        $remedialCount = $pkls
            ->filter(fn (Pkl $pkl) => $this->isRemedialPkl($pkl))
            ->count();

        return [
            'guruInfo' => $guruInfo,
            'tahunAjaran' => $tahunAjaran,
            'isKaprodi' => $user->hasRole('kaprodi'),
            'isAdmin' => $user->hasRole('admin'),
            'stats' => [
                'totalSiswa' => $pkls->count(),
                'totalPerusahaan' => $totalPerusahaan,
                'sedangPkl' => $sedangPkl,
                'praPklPending' => $praPklPending,
                'izinPending' => $guru ? $this->absensiService->resolveGuruPendingIzinCount($user) : 0,
                'laporanUploaded' => $laporanUploaded,
                'remedialCount' => $remedialCount,
            ],
            'activities' => $this->buildRecentActivities($pkls, $visits),
        ];
    }

    /**
     * Menghasilkan daftar notifikasi live untuk lonceng header Portal Guru/Kaprodi/Admin.
     *
     * @return array<int, array{id: string, title: string, detail: string, time: string, href: string, unread: bool}>
     */
    public function buildNotificationFeed(?User $user): array
    {
        if (!$user || (!$user->hasRole('guru') && !$user->hasRole('kaprodi') && !$user->hasRole('admin'))) {
            return [];
        }

        $guru = $this->resolveCurrentGuru($user);
        $items = [];

        if ($guru) {
            $pendingIzin = $this->absensiService->resolveGuruPendingIzinCount($user);
            if ($pendingIzin > 0) {
                $items[] = [
                    'id' => 'notif-izin-pending',
                    'title' => "{$pendingIzin} pengajuan izin/sakit menunggu keputusan",
                    'detail' => 'Periksa surat bukti & tetapkan approval pada tab Pengajuan Izin.',
                    'time' => 'Butuh tindakan',
                    'href' => '/guru/presensi?tab=izin',
                    'unread' => true,
                ];
            }
        }

        $pkls = $this->getVisiblePklsForUser($guru, $user);

        if ($user->hasRole('kaprodi')) {
            $readyYudisium = $pkls->filter(function (Pkl $pkl) {
                $na = $pkl->nilaiAkhir;
                return ($na?->files?->count() ?? 0) > 0
                    && $na?->approved_lulus_by_kaprodi === null
                    && ($pkl->penilaianDetail ?? collect())->whereNotNull('nilai')->count() >= 10;
            })->count();

            if ($readyYudisium > 0) {
                $items[] = [
                    'id' => 'notif-yudisium-ready',
                    'title' => "{$readyYudisium} siswa siap ditinjau pada Penilaian Akhir",
                    'detail' => 'Periksa kelengkapan 4 komponen nilai & pengesahan Lulus Kaprodi.',
                    'time' => 'Yudisium',
                    'href' => '/guru/penilaian',
                    'unread' => true,
                ];
            }
        }

        if ($guru) {
            $ownWaitingLaporan = $pkls->filter(function (Pkl $pkl) use ($guru) {
                return (int) $pkl->id_guru === (int) $guru->id_guru
                    && ($pkl->nilaiAkhir?->files?->count() ?? 0) > 0
                    && ($pkl->nilaiAkhir?->total_nilai === null);
            })->count();

            if ($ownWaitingLaporan > 0) {
                $items[] = [
                    'id' => 'notif-laporan-nilai',
                    'title' => "{$ownWaitingLaporan} laporan PKL telah diunggah siswa",
                    'detail' => 'Pratinjau PDF laporan dan lengkapi nilai rubrik 9 indikator.',
                    'time' => 'Laporan',
                    'href' => '/guru/laporan',
                    'unread' => true,
                ];
            }
        }

        return $items;
    }

    private function isRemedialPkl(Pkl $pkl): bool
    {
        $kelulusan = strtolower(trim((string) ($pkl->nilaiAkhir?->kelulusan ?? '')));
        if (in_array($kelulusan, ['remedial', 'tidak_lulus', 'tidak lulus'], true)) {
            return true;
        }

        return ($pkl->penilaianDetail ?? collect())->contains(function ($detail) {
            if ($detail->nilai === null) {
                return false;
            }

            $kategori = $detail->indikator?->kategori;
            if ($kategori && (int) $kategori->bobot === 0) {
                return false;
            }

            $kkm = (int) ($kategori?->nilai_minimal ?? 75);

            return (int) $detail->nilai < $kkm;
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildRecentActivities(Collection $pkls, Collection $visits): array
    {
        $events = collect();

        foreach ($pkls as $pkl) {
            $nama = $pkl->pengajuanPerusahaan?->prapkl?->siswa?->nama_lengkap ?? 'Siswa';

            foreach (($pkl->absensi ?? collect())->take(5) as $absensi) {
                $events->push($this->mapAbsensiActivity($absensi, $nama));
            }

            foreach (($pkl->jurnalHarian ?? collect())->take(5) as $jurnal) {
                $events->push($this->mapJurnalActivity($jurnal, $nama));
            }

            $latestFile = $pkl->nilaiAkhir?->files?->first();
            if ($latestFile) {
                $ts = $latestFile->created_at
                    ? Carbon::parse($latestFile->created_at)->timestamp
                    : 0;
                $events->push([
                    'sortKey' => $ts,
                    'id' => 'laporan-' . $latestFile->id_file,
                    'tanggal' => $this->formatDateShort($latestFile->created_at ?? now()),
                    'nama' => $nama,
                    'jenis' => 'Laporan PKL',
                    'keterangan' => 'Mengunggah ' . Str::limit((string) $latestFile->ori_name, 45),
                    'status' => 'Terunggah',
                    'href' => "/guru/laporan/{$pkl->id_pkl}",
                ]);
            }
        }

        foreach ($visits->take(5) as $visit) {
            $companyName = $visit->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra';
            $ts = $visit->created_at
                ? Carbon::parse($visit->created_at)->timestamp
                : ($visit->tanggal_visit ? Carbon::parse($visit->tanggal_visit)->timestamp : 0);

            $events->push([
                'sortKey' => $ts,
                'id' => 'visit-' . $visit->id_visit,
                'tanggal' => $this->formatDateShort($visit->tanggal_visit ?? $visit->created_at),
                'nama' => $companyName,
                'jenis' => 'Monitoring Visit',
                'keterangan' => Str::limit((string) ($visit->catatan ?: 'Kunjungan pembimbing ke industri'), 55),
                'status' => 'Tersimpan',
                'href' => "/guru/visit/{$visit->id_visit}",
            ]);
        }

        return $events
            ->sortByDesc('sortKey')
            ->take(20)
            ->values()
            ->map(function (array $event) {
                unset($event['sortKey']);
                return $event;
            })
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function mapAbsensiActivity(Absensi $absensi, string $nama): array
    {
        $ts = $absensi->tanggal ? Carbon::parse($absensi->tanggal)->startOfDay()->timestamp : 0;
        if ($absensi->tanggal && $absensi->jam_datang) {
            $ts = Carbon::parse(Carbon::parse($absensi->tanggal)->format('Y-m-d') . ' ' . $absensi->jam_datang)->timestamp;
        }

        $statusNormalized = strtolower(trim((string) $absensi->status));
        $isLeave = in_array($statusNormalized, ['izin', 'sakit'], true)
            || ($statusNormalized === 'alpa' && $absensi->status_approval_izin_sakit === 'rejected');

        if ($isLeave) {
            $approval = $absensi->status_approval_izin_sakit ?? 'pending';
            $statusBadge = match ($approval) {
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                default => 'Pending',
            };

            return [
                'sortKey' => $ts,
                'id' => 'absensi-' . $absensi->id_absensi,
                'tanggal' => $this->formatDateShort($absensi->tanggal),
                'nama' => $nama,
                'jenis' => 'Perizinan',
                'keterangan' => $statusNormalized === 'alpa'
                    ? 'Pengajuan izin/sakit ditolak (Alpa)'
                    : 'Mengajukan ' . ucfirst($statusNormalized),
                'status' => $statusBadge,
                'href' => $approval === 'pending'
                    ? '/guru/presensi?tab=izin'
                    : "/guru/presensi/{$absensi->id_absensi}",
            ];
        }

        $statusLabel = match ($statusNormalized) {
            'alpa' => 'Alpa',
            default => 'Masuk',
        };

        return [
            'sortKey' => $ts,
            'id' => 'absensi-' . $absensi->id_absensi,
            'tanggal' => $this->formatDateShort($absensi->tanggal),
            'nama' => $nama,
            'jenis' => 'Presensi',
            'keterangan' => $statusNormalized === 'alpa'
                ? 'Ditandai tidak hadir (Alpa)'
                : ('Presensi masuk' . ($absensi->jam_datang ? ' • ' . substr((string) $absensi->jam_datang, 0, 5) : '')),
            'status' => $statusLabel,
            'href' => "/guru/presensi/{$absensi->id_absensi}",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapJurnalActivity(JurnalHarian $jurnal, string $nama): array
    {
        $ts = $jurnal->updated_at
            ? Carbon::parse($jurnal->updated_at)->timestamp
            : ($jurnal->tanggal ? Carbon::parse($jurnal->tanggal)->timestamp : 0);

        $statusBadge = JurnalService::mapGuruParafStatus($jurnal->status);

        return [
            'sortKey' => $ts,
            'id' => 'jurnal-' . $jurnal->id_jurnal,
            'tanggal' => $this->formatDateShort($jurnal->tanggal),
            'nama' => $nama,
            'jenis' => 'Jurnal harian',
            'keterangan' => Str::limit((string) ($jurnal->kegiatan ?: 'Jurnal kegiatan diperbarui'), 55),
            'status' => $statusBadge,
            'href' => "/guru/jurnal/{$jurnal->id_jurnal}",
        ];
    }
}
