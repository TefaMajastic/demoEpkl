<?php

namespace App\Services\Admin;

use App\Models\Guru;
use App\Models\PengajuanPerusahaan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola daftar, status aktif/nonaktif, penghapusan aman, serta ekspor CSV Guru Pembimbing.
 */
class AdminGuruService
{
    public function __construct(private readonly AdminActivityLogger $activityLogger)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildIndexPayload(string $search = '', string $statusFilter = ''): array
    {
        $allGurus = $this->loadGurusWithCounts();

        $totalGuru = $allGurus->count();
        $guruAktif = $allGurus->filter(fn (array $g) => $g['is_active'])->count();
        $guruTidakAktif = $totalGuru - $guruAktif;

        $filtered = $this->filterGurus($allGurus, $search, $statusFilter);

        return [
            'filters' => [
                'search' => $search,
                'status' => $statusFilter,
            ],
            'stats' => [
                'totalGuru' => $totalGuru,
                'guruAktif' => $guruAktif,
                'guruTidakAktif' => $guruTidakAktif,
            ],
            'gurus' => $filtered->values()->all(),
        ];
    }

    public function getFilteredForExport(string $search = '', string $statusFilter = ''): Collection
    {
        return $this->filterGurus($this->loadGurusWithCounts(), $search, $statusFilter)->values();
    }

    public function deactivate(Guru $guru, string $alasan, ?User $admin): void
    {
        if (! $this->isGuruActive($guru)) {
            throw ValidationException::withMessages([
                'status' => 'Guru ini sudah berstatus Tidak Aktif.',
            ]);
        }

        DB::transaction(function () use ($guru, $alasan, $admin) {
            $guru->update([
                'status' => 'tidak_aktif',
                'alasan_nonaktif' => trim($alasan),
            ]);

            if ($guru->user) {
                $guru->user->update(['is_active' => false]);
            }

            $this->activityLogger->log(
                $admin,
                'Guru dinonaktifkan: ' . trim($alasan) . '.',
                "{$guru->nama_guru} • Status guru"
            );
        });
    }

    public function activate(Guru $guru, ?User $admin): void
    {
        DB::transaction(function () use ($guru, $admin) {
            $guru->update([
                'status' => 'aktif',
                'alasan_nonaktif' => null,
            ]);

            if ($guru->user) {
                $guru->user->update(['is_active' => true]);
            }

            $this->activityLogger->log(
                $admin,
                'Guru diaktifkan kembali.',
                "{$guru->nama_guru} • Status guru"
            );
        });
    }

    public function delete(Guru $guru, ?User $admin): void
    {
        $guru->loadCount(['pkl', 'visit', 'pengesahanNilaiAkhir']);
        $pengajuanApprovedCount = PengajuanPerusahaan::where('approved_by_kaprodi', $guru->id_guru)->count();

        if ($this->isGuruActive($guru)) {
            throw ValidationException::withMessages([
                'guru' => 'Nonaktifkan guru terlebih dahulu sebelum menghapus data.',
            ]);
        }

        if ($guru->pkl_count > 0 || $guru->visit_count > 0 || $guru->pengesahan_nilai_akhir_count > 0 || $pengajuanApprovedCount > 0) {
            throw ValidationException::withMessages([
                'guru' => 'Data guru tidak dapat dihapus karena masih terhubung dengan riwayat siswa, visit, pengajuan, atau pengesahan nilai.',
            ]);
        }

        $nama = $guru->nama_guru;
        $user = $guru->user;

        DB::transaction(function () use ($guru, $user, $nama, $admin) {
            $guru->delete();
            if ($user) {
                $user->roles()->detach();
                $user->delete();
            }

            $this->activityLogger->log(
                $admin,
                'Data guru dihapus permanen.',
                "{$nama} • Master guru"
            );
        });
    }

    private function isGuruActive(Guru $guru): bool
    {
        return strtolower(trim((string) ($guru->status ?? 'aktif'))) === 'aktif';
    }

    private function loadGurusWithCounts(): Collection
    {
        $approvedPengajuanCounts = PengajuanPerusahaan::query()
            ->whereNotNull('approved_by_kaprodi')
            ->selectRaw('approved_by_kaprodi, COUNT(*) as total')
            ->groupBy('approved_by_kaprodi')
            ->pluck('total', 'approved_by_kaprodi');

        return Guru::with(['user', 'jurusan'])
            ->withCount([
                'pkl as siswa_total_count',
                'pkl as siswa_aktif_count' => fn ($q) => $q->needsSupervision(),
                'visit',
                'pengesahanNilaiAkhir',
            ])
            ->orderBy('nama_guru')
            ->get()
            ->map(function (Guru $guru) use ($approvedPengajuanCounts) {
                $isActive = $this->isGuruActive($guru);
                $pengajuanCount = (int) ($approvedPengajuanCounts->get($guru->id_guru) ?? 0);
                $hasHistory = $guru->siswa_total_count > 0
                    || $guru->visit_count > 0
                    || $guru->pengesahan_nilai_akhir_count > 0
                    || $pengajuanCount > 0;

                return [
                    'id_guru' => (int) $guru->id_guru,
                    'id_user' => $guru->id_user ? (int) $guru->id_user : null,
                    'nama_guru' => $guru->nama_guru,
                    'nip' => $guru->nomor_induk_kepegawaian ?: '-',
                    'username' => $guru->user?->username ?? '-',
                    'nomor_telepon' => $guru->nomor_telepon ?: '-',
                    'jabatan' => $guru->jabatan ?: 'Guru Pembimbing',
                    'jurusan' => $guru->jurusan?->nama_jurusan ?? '-',
                    'kode_jurusan' => $guru->jurusan?->kode_jurusan ?? '-',
                    'siswa_count' => (int) $guru->siswa_aktif_count,
                    'siswa_total_count' => (int) $guru->siswa_total_count,
                    'is_active' => $isActive,
                    'status_label' => $isActive ? 'Aktif' : 'Tidak Aktif',
                    'alasan_nonaktif' => $guru->alasan_nonaktif,
                    'needs_reassignment' => ! $isActive && (int) $guru->siswa_aktif_count > 0,
                    'can_delete' => ! $isActive && ! $hasHistory,
                ];
            });
    }

    private function filterGurus(Collection $gurus, string $search, string $statusFilter): Collection
    {
        $q = mb_strtolower(trim($search));
        $statusNorm = strtolower(trim($statusFilter));

        return $gurus->filter(function (array $g) use ($q, $statusNorm) {
            $matchSearch = $q === ''
                || str_contains(mb_strtolower($g['nama_guru']), $q)
                || str_contains(mb_strtolower($g['nip']), $q)
                || str_contains(mb_strtolower($g['username']), $q);

            $matchStatus = $statusNorm === ''
                || ($statusNorm === 'aktif' && $g['is_active'])
                || (in_array($statusNorm, ['tidak_aktif', 'tidak aktif', 'nonaktif'], true) && ! $g['is_active']);

            return $matchSearch && $matchStatus;
        });
    }
}
