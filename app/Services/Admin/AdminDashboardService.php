<?php

namespace App\Services\Admin;

use App\Models\AdminActivityLog;
use App\Models\Guru;
use App\Models\NilaiAkhir;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Pkl;
use Illuminate\Database\Eloquent\Builder;

/**
 * Menyusun payload halaman Admin Dashboard (KPI tahun ajaran, peringatan penempatan, dan log aktivitas).
 */
class AdminDashboardService
{
    public function __construct(private readonly AdminActivityLogger $activityLogger)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPayload(?int $periodeId, string $range): array
    {
        $periodeOptions = PeriodePkl::query()
            ->orderByDesc('is_active')
            ->orderByDesc('id_periode')
            ->get()
            ->map(fn (PeriodePkl $p) => [
                'id_periode' => (int) $p->id_periode,
                'label' => trim("Tahun ajaran {$p->tahun_ajaran}" . ($p->is_active ? ' (Aktif)' : '')),
                'tahun_ajaran' => $p->tahun_ajaran,
                'is_active' => (bool) $p->is_active,
            ])
            ->values()
            ->all();

        $selectedPeriode = null;
        if ($periodeId !== null && $periodeId > 0) {
            $selectedPeriode = PeriodePkl::find($periodeId);
        }
        $selectedPeriode ??= PeriodePkl::where('is_active', true)->orderByDesc('id_periode')->first()
            ?? PeriodePkl::orderByDesc('id_periode')->first();

        $activePeriodeId = $selectedPeriode?->id_periode;

        $totalGuru = Guru::count();
        $guruAktif = Guru::query()
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) = 'aktif'")
            ->count();
        $guruTidakAktif = max(0, $totalGuru - $guruAktif);

        $pklScope = Pkl::query()
            ->when($activePeriodeId, fn (Builder $q) => $q->whereHas(
                'pengajuanPerusahaan.prapkl',
                fn (Builder $pq) => $pq->where('id_periode', $activePeriodeId)
            ));

        $siswaPerluDialihkan = (clone $pklScope)
            ->needsSupervision()
            ->whereHas('guru', fn (Builder $q) => $q->whereRaw("LOWER(COALESCE(status, 'aktif')) != 'aktif'"))
            ->count();

        $rejectedQuery = PengajuanPerusahaan::query()
            ->where('status_approval', 'rejected')
            ->when($activePeriodeId, fn (Builder $q) => $q->whereHas(
                'prapkl',
                fn (Builder $pq) => $pq->where('id_periode', $activePeriodeId)
            ))
            ->where(fn (Builder $q) => $q->whereNull('status_penempatan_admin')->orWhere('status_penempatan_admin', '!=', 'penempatan_diperbarui'));

        $perusahaanBatalCount = (clone $rejectedQuery)->distinct('id_perusahaan')->count('id_perusahaan');
        $siswaPerluPenempatanUlang = (clone $rejectedQuery)->distinct('id_prapkl')->count('id_prapkl');

        $laporanTerunggahCount = NilaiAkhir::query()
            ->when($activePeriodeId, fn (Builder $q) => $q->whereHas(
                'pkl.pengajuanPerusahaan.prapkl',
                fn (Builder $pq) => $pq->where('id_periode', $activePeriodeId)
            ))
            ->whereHas('files')
            ->count();

        $validRange = in_array($range, ['today', '7d', '30d', 'all'], true) ? $range : 'all';
        $paginator = $this->activityLogger->paginateActivities($validRange, 6);

        $activities = collect($paginator->items())->map(fn (AdminActivityLog $log) => [
            'id' => $log->id_log,
            'waktu' => $this->activityLogger->formatTimeWib($log->created_at),
            'nama_admin' => $log->nama_admin,
            'aktivitas' => $log->aktivitas,
            'data_diubah' => $log->target_data ?? '-',
            'status' => $log->status ?: 'Berhasil',
        ])->values()->all();

        return [
            'periodeOptions' => $periodeOptions,
            'selectedPeriodeId' => $activePeriodeId ? (int) $activePeriodeId : null,
            'selectedRange' => $validRange,
            'kpis' => [
                'totalGuru' => $totalGuru,
                'guruAktif' => $guruAktif,
                'guruTidakAktif' => $guruTidakAktif,
                'siswaPerluDialihkan' => $siswaPerluDialihkan,
                'perusahaanBatal' => $perusahaanBatalCount,
                'siswaPerluPenempatanUlang' => $siswaPerluPenempatanUlang,
                'laporanTerunggah' => $laporanTerunggahCount,
            ],
            'activities' => [
                'data' => $activities,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }
}
