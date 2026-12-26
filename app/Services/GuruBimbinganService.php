<?php

namespace App\Services;

use App\Models\Guru;
use App\Models\Pkl;
use App\Models\User;
use App\Services\Guru\GuruDashboardAggregator;
use App\Services\Guru\GuruDateFormatter;
use App\Services\Guru\GuruScopeResolver;
use Illuminate\Support\Collection;

/**
 * Shared facade service untuk Portal Guru, Kaprodi & Manajemen.
 * Mendelegasikan pemformatan (`GuruDateFormatter`), scoping query (`GuruScopeResolver`),
 * dan penyusunan dashboard/feed (`GuruDashboardAggregator`) agar tidak menjadi god class.
 */
class GuruBimbinganService
{
    private readonly GuruDateFormatter $dateFormatter;

    private readonly GuruScopeResolver $scopeResolver;

    private readonly GuruDashboardAggregator $dashboardAggregator;

    public function __construct(
        private readonly AbsensiService $absensiService,
        ?GuruDateFormatter $dateFormatter = null,
        ?GuruScopeResolver $scopeResolver = null,
        ?GuruDashboardAggregator $dashboardAggregator = null,
    ) {
        $this->dateFormatter = $dateFormatter ?? new GuruDateFormatter();
        $this->scopeResolver = $scopeResolver ?? new GuruScopeResolver();
        $this->dashboardAggregator = $dashboardAggregator ?? new GuruDashboardAggregator(
            $this->absensiService,
            $this->scopeResolver,
            $this->dateFormatter
        );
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
        return $this->dashboardAggregator->formatGuruInfo($guru, $user);
    }

    public function getScopedPkls(Guru $guru, ?int $periodeId = null): Collection
    {
        return $this->scopeResolver->getScopedPkls($guru, $periodeId);
    }

    public function getAllPklsForKaprodi(?Guru $guru = null, ?int $periodeId = null): Collection
    {
        return $this->scopeResolver->getAllPklsForKaprodi($guru, $periodeId);
    }

    public function getVisiblePklsForUser(?Guru $guru, User $user, ?int $periodeId = null): Collection
    {
        return $this->scopeResolver->getVisiblePklsForUser($guru, $user, $periodeId);
    }

    public function canAccessPkl(?Guru $guru, User $user, Pkl $pkl, bool $requireOwner = false): bool
    {
        return $this->scopeResolver->canAccessPkl($guru, $user, $pkl, $requireOwner);
    }

    /**
     * @return array<int, array{id_periode: int, label: string, is_active: bool}>
     */
    public function getPeriodeOptions(): array
    {
        return $this->scopeResolver->getPeriodeOptions();
    }

    public function getActiveTahunAjaran(): string
    {
        return $this->scopeResolver->getActiveTahunAjaran();
    }

    public function getScopedPklById(Guru $guru, int $idPkl): ?Pkl
    {
        return $this->scopeResolver->getScopedPklById($guru, $idPkl);
    }

    public function getPklByIdWithRelations(int $idPkl): ?Pkl
    {
        return $this->scopeResolver->getPklByIdWithRelations($idPkl);
    }

    /**
     * @return Collection<int, Collection<int, \App\Models\Visit>>
     */
    public function getVisitsGroupedByPerusahaan(Guru $guru, ?Collection $scopedPkls = null): Collection
    {
        return $this->scopeResolver->getVisitsGroupedByPerusahaan($guru, $scopedPkls);
    }

    public function resolveProgramShort(?string $jurusan): string
    {
        return $this->dateFormatter->resolveProgramShort($jurusan);
    }

    public function isPklDurationEnded(Pkl $pkl): bool
    {
        return $this->dateFormatter->isPklDurationEnded($pkl);
    }

    public function formatPklStatusLabel(mixed $statusOrPkl): string
    {
        return $this->dateFormatter->formatPklStatusLabel($statusOrPkl);
    }

    public function formatDateShort(mixed $date): string
    {
        return $this->dateFormatter->formatDateShort($date);
    }

    public function formatDateLong(mixed $date): string
    {
        return $this->dateFormatter->formatDateLong($date);
    }

    /**
     * @return array{key: string, label: string}
     */
    public function formatMonthYear(mixed $date): array
    {
        return $this->dateFormatter->formatMonthYear($date);
    }

    public function formatDateRangeLong(mixed $start, mixed $end): string
    {
        return $this->dateFormatter->formatDateRangeLong($start, $end);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatStudentListItem(Pkl $pkl, ?Guru $viewerGuru = null): array
    {
        return $this->dashboardAggregator->formatStudentListItem($pkl, $viewerGuru);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatStudentDetail(Pkl $pkl, Collection $visitsForPerusahaan, ?Guru $viewerGuru = null): array
    {
        return $this->dashboardAggregator->formatStudentDetail($pkl, $visitsForPerusahaan, $viewerGuru);
    }

    public static function formatBytes(int $bytes): string
    {
        return GuruDateFormatter::formatBytes($bytes);
    }

    /**
     * @return array<string, mixed>
     */
    public function formatLaporanItem(Pkl $pkl): array
    {
        return $this->dashboardAggregator->formatLaporanItem($pkl);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDashboardPayload(?Guru $guru, ?User $user): array
    {
        return $this->dashboardAggregator->buildDashboardPayload($guru, $user);
    }

    /**
     * @return array<int, array{id: string, title: string, detail: string, time: string, href: string, unread: bool}>
     */
    public function buildNotificationFeed(?User $user): array
    {
        return $this->dashboardAggregator->buildNotificationFeed($user);
    }
}
