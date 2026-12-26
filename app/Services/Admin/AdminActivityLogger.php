<?php

namespace App\Services\Admin;

use App\Models\AdminActivityLog;
use App\Models\PengajuanPerusahaan;
use App\Models\Pkl;
use App\Models\User;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pencatat riwayat aksi administrasi dan penyusun notifikasi lonceng Portal Admin.
 */
class AdminActivityLogger
{
    public function log(?User $admin, string $aktivitas, ?string $targetData = null, string $status = 'Berhasil'): AdminActivityLog
    {
        $displayName = $this->resolveAdminName($admin);

        return AdminActivityLog::create([
            'id_user' => $admin?->id_user,
            'nama_admin' => $displayName,
            'aktivitas' => mb_substr(trim($aktivitas), 0, 255),
            'target_data' => $targetData !== null ? mb_substr(trim($targetData), 0, 255) : null,
            'status' => $status,
            'created_at' => Carbon::now('UTC'),
        ]);
    }

    public function resolveAdminName(?User $admin): string
    {
        if (! $admin) {
            return 'Administrator';
        }

        if ($admin->username === 'admin_tefa') {
            return 'Administrator';
        }

        return $admin->guru?->nama_guru ?: $admin->username;
    }

    public function paginateActivities(string $range = 'all', int $perPage = 6): LengthAwarePaginator
    {
        $nowWib = Carbon::now(AbsensiService::TIMEZONE);
        $query = AdminActivityLog::query()->orderByDesc('created_at')->orderByDesc('id_log');

        if ($range === 'today') {
            $query->where('created_at', '>=', $nowWib->copy()->startOfDay()->utc());
        } elseif ($range === '7d') {
            $query->where('created_at', '>=', $nowWib->copy()->subDays(6)->startOfDay()->utc());
        } elseif ($range === '30d') {
            $query->where('created_at', '>=', $nowWib->copy()->subDays(29)->startOfDay()->utc());
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @return array{pendingCount: int, notifications: array<int, array<string, mixed>>}
     */
    public function buildNavAlerts(): array
    {
        $needReassign = Pkl::query()
            ->needsSupervision()
            ->whereHas('guru', fn (Builder $q) => $q->whereRaw("LOWER(COALESCE(status, 'aktif')) != 'aktif'"))
            ->count();

        $rejectedCount = PengajuanPerusahaan::query()
            ->where('status_approval', 'rejected')
            ->where(fn (Builder $q) => $q->whereNull('status_penempatan_admin')->orWhere('status_penempatan_admin', '!=', 'penempatan_diperbarui'))
            ->count();

        $notifications = [];

        if ($needReassign > 0) {
            $notifications[] = [
                'id' => 'admin-reassign-pending',
                'title' => "{$needReassign} siswa perlu pengalihan pembimbing",
                'detail' => 'Terdapat guru berstatus tidak aktif yang masih memegang siswa.',
                'time' => 'Prioritas',
                'href' => '/admin/pengalihan-pembimbing',
                'unread' => true,
            ];
        }

        if ($rejectedCount > 0) {
            $notifications[] = [
                'id' => 'admin-placement-pending',
                'title' => "{$rejectedCount} penempatan siswa perlu ditindaklanjuti",
                'detail' => 'Pengajuan perusahaan ditolak atau dibatalkan dan menunggu tindakan.',
                'time' => 'Penempatan',
                'href' => '/admin/penempatan-siswa',
                'unread' => true,
            ];
        }

        return [
            'pendingCount' => $needReassign + $rejectedCount,
            'notifications' => $notifications,
        ];
    }

    public function formatTimeWib(?Carbon $timestamp): string
    {
        if (! $timestamp) {
            return '-';
        }

        $wib = $timestamp->copy()->timezone(AbsensiService::TIMEZONE);
        if ($wib->isToday()) {
            return $wib->format('H.i') . ' WIB';
        }

        return $wib->locale('id')->translatedFormat('d M Y, H.i') . ' WIB';
    }
}
