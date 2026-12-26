<?php

namespace App\Services\Guru;

use App\Models\Guru;
use App\Models\PeriodePkl;
use App\Models\Pkl;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Mengelola query scoping Portal Guru/Kaprodi/Admin: visibilitas periode aman,
 * hak akses PKL per peran/jurusan, serta pengambilan visit industri terkait.
 */
class GuruScopeResolver
{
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

    public function getVisiblePklsForUser(?Guru $guru, User $user, ?int $periodeId = null): Collection
    {
        if (! $guru) {
            return collect();
        }

        if ($user->hasRole('kaprodi')) {
            return $this->getAllPklsForKaprodi($guru, $periodeId);
        }

        return $this->getScopedPkls($guru, $periodeId);
    }

    public function canAccessPkl(?Guru $guru, User $user, Pkl $pkl, bool $requireOwner = false): bool
    {
        if (! $guru) {
            return false;
        }

        if ($requireOwner) {
            return (int) $pkl->id_guru === (int) $guru->id_guru;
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

    private function applyPeriodeVisibilityFilter(Builder $query, ?int $periodeId = null): void
    {
        if ($periodeId !== null && $periodeId > 0) {
            $query->whereHas('pengajuanPerusahaan.prapkl', fn (Builder $q) => $q->where('id_periode', $periodeId));

            return;
        }

        $hasActivePeriod = PeriodePkl::where('is_active', true)->exists();
        if (! $hasActivePeriod) {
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
}
