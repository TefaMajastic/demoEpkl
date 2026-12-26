<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\JurnalHarian;
use App\Models\PeriodePkl;
use App\Models\Pkl;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Shared helper service for Jurnal Kegiatan Harian (Siswa & Guru) so week buckets,
 * status alias normalization, edit detection, and MinIO paraf PNG resolution stay consistent.
 */
class JurnalService
{
    public const VERIFIED_STATUSES = [
        'approved',
        'disetujui',
        'verified',
        'terverifikasi',
        'diverifikasi',
        'sudah diparaf',
    ];

    public const REJECTED_STATUSES = [
        'rejected',
        'ditolak',
        'perlu revisi',
        'revisi',
    ];

    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly GuruBimbinganService $bimbinganService,
    ) {
    }

    public static function normalizeStatus(?string $status): string
    {
        $raw = strtolower(trim((string) $status));
        $ascii = Str::ascii($raw);

        return preg_replace('/[\s_-]+/', ' ', trim($ascii)) ?? '';
    }

    public static function isVerifiedStatus(?string $status): bool
    {
        return in_array(self::normalizeStatus($status), self::VERIFIED_STATUSES, true);
    }

    public static function isRejectedStatus(?string $status): bool
    {
        return in_array(self::normalizeStatus($status), self::REJECTED_STATUSES, true);
    }

    public static function mapGuruParafStatus(?string $status): string
    {
        if (self::isVerifiedStatus($status)) {
            return 'Sudah Diparaf';
        }

        if (self::isRejectedStatus($status)) {
            return 'Perlu Revisi';
        }

        return 'Menunggu Paraf';
    }

    public static function isEdited(JurnalHarian $jurnal): bool
    {
        if (!$jurnal->created_at || !$jurnal->updated_at) {
            return false;
        }

        return !$jurnal->created_at->equalTo($jurnal->updated_at);
    }

    /**
     * Menghitung daftar rentang minggu (Minggu 1..N) berdasarkan periode PKL aktif siswa.
     *
     * @return array<int, array{minggu: int, key: string, label: string, tanggal_mulai: string, tanggal_selesai: string}>
     */
    public function resolveWeeksForPkl(?Pkl $pkl, ?PeriodePkl $fallbackPeriode = null): array
    {
        $now = Carbon::now(AbsensiService::TIMEZONE)->startOfDay();

        $startSource = $pkl?->tanggal_mulai ?? ($fallbackPeriode?->tanggal_mulai ?: $now);
        $endSource = $pkl?->tanggal_selesai ?? ($fallbackPeriode?->tanggal_selesai ?: $now);

        $startDate = Carbon::parse($startSource)->startOfDay();
        $endDate = Carbon::parse($endSource)->startOfDay();

        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy();
        }

        $totalMinggu = max(1, (int) ceil(($startDate->diffInDays($endDate) + 1) / 7));
        $weeks = [];

        for ($w = 1; $w <= $totalMinggu; $w++) {
            $wStart = $startDate->copy()->addDays(($w - 1) * 7);
            $wEnd = $wStart->copy()->addDays(6);
            if ($wEnd->gt($endDate)) {
                $wEnd = $endDate->copy();
            }

            $weeks[] = [
                'minggu' => $w,
                'key' => "Minggu {$w}",
                'label' => "Minggu {$w} ({$wStart->format('d M')} - {$wEnd->format('d M Y')})",
                'tanggal_mulai' => $wStart->toDateString(),
                'tanggal_selesai' => $wEnd->toDateString(),
            ];
        }

        return $weeks;
    }

    /**
     * @param array<int, array{minggu: int, key: string, label: string, tanggal_mulai: string, tanggal_selesai: string}> $weeks
     */
    public function resolveWeekNumberForDate(array $weeks, string $dateIso): int
    {
        foreach ($weeks as $week) {
            if ($dateIso >= $week['tanggal_mulai'] && $dateIso <= $week['tanggal_selesai']) {
                return (int) $week['minggu'];
            }
        }

        if (empty($weeks)) {
            return 1;
        }

        return $dateIso < $weeks[0]['tanggal_mulai']
            ? (int) $weeks[0]['minggu']
            : (int) end($weeks)['minggu'];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildGuruIndexPayload(?Guru $guru, ?User $user = null): array
    {
        $nowWib = Carbon::now(AbsensiService::TIMEZONE);
        $todayIso = $nowWib->toDateString();

        if (!$guru) {
            return [
                'jurnalItems' => [],
                'studentSchedules' => [],
                'todayIso' => $todayIso,
            ];
        }

        $fallbackPeriode = PeriodePkl::where('is_active', true)->first();

        $pkls = $user
            ? $this->bimbinganService->getVisiblePklsForUser($guru, $user)
            : $this->bimbinganService->getScopedPkls($guru);

        if ($pkls->isEmpty()) {
            return [
                'jurnalItems' => [],
                'studentSchedules' => [],
                'todayIso' => $todayIso,
            ];
        }

        $weeksByPkl = [];
        $studentSchedules = [];

        foreach ($pkls as $pkl) {
            $periode = $pkl->pengajuanPerusahaan?->prapkl?->periode ?? $fallbackPeriode;
            $weeks = $this->resolveWeeksForPkl($pkl, $periode);
            $weeksByPkl[$pkl->id_pkl] = $weeks;

            $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
            $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

            $studentSchedules[] = [
                'id_pkl' => $pkl->id_pkl,
                'nama' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                'pembimbingDudi' => $pkl->pembimbingPerusahaan?->nama_pembimbing ?? 'Pembimbing Industri',
                'guruNama' => $pkl->guru?->nama_guru ?? '-',
                'workDays' => $pkl->getEffectiveWorkDays(),
                'workDaysLabel' => $pkl->formatWorkDaysLabel(),
                'currentWeekKey' => 'Minggu ' . $this->resolveWeekNumberForDate($weeks, $todayIso),
                'weeks' => $weeks,
            ];
        }

        $pklMap = $pkls->keyBy('id_pkl');

        $jurnalItems = JurnalHarian::with('files')
            ->whereIn('id_pkl', $pkls->pluck('id_pkl'))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_jurnal')
            ->get()
            ->map(function (JurnalHarian $jurnal) use ($pklMap, $weeksByPkl, $fallbackPeriode) {
                $pkl = $pklMap->get($jurnal->id_pkl);
                $weeks = $weeksByPkl[$jurnal->id_pkl] ?? $this->resolveWeeksForPkl($pkl, $fallbackPeriode);

                return $this->formatGuruJurnalItem($jurnal, $pkl, $weeks);
            })
            ->values()
            ->all();

        return [
            'jurnalItems' => $jurnalItems,
            'studentSchedules' => $studentSchedules,
            'todayIso' => $todayIso,
        ];
    }

    /**
     * @param array<int, array{minggu: int, key: string, label: string, tanggal_mulai: string, tanggal_selesai: string}>|null $weeks
     * @return array<string, mixed>
     */
    public function formatGuruJurnalItem(JurnalHarian $jurnal, Pkl $pkl, ?array $weeks = null): array
    {
        $weeks ??= $this->resolveWeeksForPkl(
            $pkl,
            $pkl->pengajuanPerusahaan?->prapkl?->periode ?? PeriodePkl::where('is_active', true)->first()
        );

        $tanggalIso = $jurnal->tanggal
            ? Carbon::parse($jurnal->tanggal)->toDateString()
            : null;
        $weekNumber = $tanggalIso
            ? $this->resolveWeekNumberForDate($weeks, $tanggalIso)
            : 1;
        $weekMeta = collect($weeks)->firstWhere('minggu', $weekNumber);

        $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;
        $parafFile = ($jurnal->files ?? collect())->sortByDesc('id_file')->first();
        $parafImageUrl = $this->absensiService->resolveFileUrl($parafFile);

        $kegiatan = trim((string) ($jurnal->kegiatan ?? ''));
        $catatan = trim((string) ($jurnal->catatan ?? ''));

        return [
            'id' => $jurnal->id_jurnal,
            'id_pkl' => $pkl->id_pkl,
            'nama' => $siswa?->nama_lengkap ?? 'Siswa',
            'nis' => $siswa?->nis ?? '-',
            'kelas' => $siswa?->kelas_siswa ?? '-',
            'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
            'pembimbingDudi' => $pkl->pembimbingPerusahaan?->nama_pembimbing ?? 'Pembimbing Industri',
            'guruNama' => $pkl->guru?->nama_guru ?? '-',
            'minggu' => "Minggu {$weekNumber}",
            'mingguNumber' => $weekNumber,
            'mingguLabel' => $weekMeta['label'] ?? "Minggu {$weekNumber}",
            'tanggalIso' => $tanggalIso,
            'tanggal' => $this->bimbinganService->formatDateShort($tanggalIso),
            'tanggalLengkap' => $this->bimbinganService->formatDateLong($tanggalIso),
            'uraian' => $kegiatan !== '' ? Str::limit($kegiatan, 75, '…') : '-',
            'uraianLengkap' => $kegiatan !== '' ? $kegiatan : '-',
            'keterangan' => $catatan !== '' ? $catatan : '-',
            'parafDudi' => self::mapGuruParafStatus($jurnal->status),
            'parafImageUrl' => $parafImageUrl,
            'statusEdit' => self::isEdited($jurnal) ? 'Telah Diedit' : 'Belum Diedit',
            'createdAt' => $this->formatTimestampWib($jurnal->created_at),
            'updatedAt' => $this->formatTimestampWib($jurnal->updated_at),
        ];
    }

    private function formatTimestampWib(mixed $timestamp): string
    {
        if (!$timestamp) {
            return '-';
        }

        $wib = Carbon::parse($timestamp)->copy()->timezone(AbsensiService::TIMEZONE);

        return $this->bimbinganService->formatDateShort($wib->toDateString()) . ', ' . $wib->format('H.i');
    }
}
