<?php

namespace App\Services\Admin;

use App\Models\Guru;
use App\Models\Pkl;
use App\Models\RiwayatPengalihanPembimbing;
use App\Models\User;
use App\Services\AbsensiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola daftar siswa yang perlu dialihkan dari guru nonaktif, riwayat pengalihan,
 * serta mutasi pemindahan guru pembimbing secara transaksional.
 */
class AdminPengalihanService
{
    public function __construct(private readonly AdminActivityLogger $activityLogger)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildIndexPayload(?int $filterGuruId = null): array
    {
        $activeGurus = Guru::query()
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) = 'aktif'")
            ->withCount([
                'pkl as siswa_aktif_count' => fn ($q) => $q->needsSupervision(),
            ])
            ->with('jurusan')
            ->orderBy('nama_guru')
            ->get()
            ->map(fn (Guru $g) => [
                'id_guru' => (int) $g->id_guru,
                'nama_guru' => $g->nama_guru,
                'jurusan' => $g->jurusan?->nama_jurusan ?? '-',
                'siswa_count' => (int) $g->siswa_aktif_count,
            ])
            ->values()
            ->all();

        $pendingPkls = Pkl::with([
            'guru',
            'pengajuanPerusahaan.prapkl.siswa.jurusan',
            'pengajuanPerusahaan.perusahaan',
        ])
            ->needsSupervision()
            ->whereHas('guru', fn ($q) => $q->whereRaw("LOWER(COALESCE(status, 'aktif')) != 'aktif'"))
            ->when($filterGuruId, fn ($q) => $q->where('id_guru', $filterGuruId))
            ->orderBy('id_guru')
            ->orderBy('id_pkl')
            ->get();

        $pendingItems = $pendingPkls->map(function (Pkl $pkl) {
            $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
            $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

            return [
                'row_key' => "pending-{$pkl->id_pkl}",
                'id_pkl' => (int) $pkl->id_pkl,
                'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                'id_guru_lama' => $pkl->id_guru ? (int) $pkl->id_guru : null,
                'pembimbing_lama' => $pkl->guru?->nama_guru ?? 'Belum ditetapkan',
                'pembimbing_lama_status' => 'Tidak Aktif',
                'alasan_nonaktif' => $pkl->guru?->alasan_nonaktif,
                'pembimbing_baru' => null,
                'status' => 'Perlu Dialihkan',
                'is_pending' => true,
                'tanggal' => null,
            ];
        });

        $historyItems = RiwayatPengalihanPembimbing::with([
            'guruLama',
            'guruBaru',
            'pkl.pengajuanPerusahaan.prapkl.siswa',
            'pkl.pengajuanPerusahaan.perusahaan',
        ])
            ->when($filterGuruId, fn ($q) => $q->where('id_guru_lama', $filterGuruId))
            ->orderByDesc('created_at')
            ->orderByDesc('id_pengalihan')
            ->get()
            ->map(function (RiwayatPengalihanPembimbing $h) {
                $siswa = $h->pkl?->pengajuanPerusahaan?->prapkl?->siswa;
                $perusahaan = $h->pkl?->pengajuanPerusahaan?->perusahaan;
                $guruLamaActive = $h->guruLama
                    ? strtolower(trim((string) ($h->guruLama->status ?? 'aktif'))) === 'aktif'
                    : false;

                return [
                    'row_key' => "done-{$h->id_pengalihan}",
                    'id_pkl' => (int) $h->id_pkl,
                    'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                    'nis' => $siswa?->nis ?? '-',
                    'kelas' => $siswa?->kelas_siswa ?? '-',
                    'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                    'id_guru_lama' => $h->id_guru_lama ? (int) $h->id_guru_lama : null,
                    'pembimbing_lama' => $h->guruLama?->nama_guru ?? '-',
                    'pembimbing_lama_status' => $guruLamaActive ? 'Aktif' : 'Tidak Aktif',
                    'alasan_nonaktif' => $h->guruLama?->alasan_nonaktif,
                    'pembimbing_baru' => $h->guruBaru?->nama_guru ?? '-',
                    'status' => 'Selesai',
                    'is_pending' => false,
                    'tanggal' => $h->created_at?->copy()->timezone(AbsensiService::TIMEZONE)->locale('id')->translatedFormat('d M Y'),
                ];
            });

        $inactiveGuruAlert = $pendingItems->groupBy('id_guru_lama')->map(function ($group) {
            $first = $group->first();

            return [
                'id_guru' => $first['id_guru_lama'],
                'nama_guru' => $first['pembimbing_lama'],
                'alasan' => $first['alasan_nonaktif'],
                'count' => $group->count(),
            ];
        })->values()->all();

        $allItems = $pendingItems->concat($historyItems)->values()->all();

        // Also provide active PKLs list so admin can proactively reassign any student when needed.
        $assignablePkls = Pkl::with([
            'guru',
            'pengajuanPerusahaan.prapkl.siswa',
            'pengajuanPerusahaan.perusahaan',
        ])
            ->needsSupervision()
            ->orderBy('id_pkl')
            ->get()
            ->map(function (Pkl $pkl) {
                $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
                $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;
                $isActiveGuru = $pkl->guru
                    ? strtolower(trim((string) ($pkl->guru->status ?? 'aktif'))) === 'aktif'
                    : false;

                return [
                    'id_pkl' => (int) $pkl->id_pkl,
                    'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                    'nis' => $siswa?->nis ?? '-',
                    'kelas' => $siswa?->kelas_siswa ?? '-',
                    'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                    'id_guru_lama' => $pkl->id_guru ? (int) $pkl->id_guru : null,
                    'pembimbing_lama' => $pkl->guru?->nama_guru ?? 'Belum ditetapkan',
                    'pembimbing_lama_status' => $isActiveGuru ? 'Aktif' : 'Tidak Aktif',
                ];
            })
            ->values()
            ->all();

        return [
            'pendingCount' => $pendingItems->count(),
            'completedCount' => $historyItems->count(),
            'inactiveGuruAlerts' => $inactiveGuruAlert,
            'items' => $allItems,
            'assignablePkls' => $assignablePkls,
            'activeGurus' => $activeGurus,
            'filterGuruId' => $filterGuruId,
        ];
    }

    public function reassign(Pkl $pkl, Guru $guruBaru, ?string $alasan, ?User $admin): void
    {
        $isActive = strtolower(trim((string) ($guruBaru->status ?? 'aktif'))) === 'aktif';
        if (! $isActive) {
            throw ValidationException::withMessages([
                'id_guru_baru' => 'Pilih Guru Pembimbing yang aktif untuk melanjutkan.',
            ]);
        }

        if ((int) $pkl->id_guru === (int) $guruBaru->id_guru) {
            throw ValidationException::withMessages([
                'id_guru_baru' => 'Guru Pembimbing baru harus berbeda dari pembimbing saat ini.',
            ]);
        }

        $pkl->loadMissing(['guru', 'pengajuanPerusahaan.prapkl.siswa']);
        $oldGuruId = $pkl->id_guru;
        $siswaName = $pkl->pengajuanPerusahaan?->prapkl?->siswa?->nama_lengkap ?? 'Siswa';

        DB::transaction(function () use ($pkl, $oldGuruId, $guruBaru, $alasan, $admin, $siswaName) {
            RiwayatPengalihanPembimbing::create([
                'id_pkl' => $pkl->id_pkl,
                'id_guru_lama' => $oldGuruId,
                'id_guru_baru' => $guruBaru->id_guru,
                'id_admin' => $admin?->id_user,
                'alasan' => $alasan !== null && trim($alasan) !== '' ? trim($alasan) : 'Pengalihan pembimbing oleh admin.',
                'created_at' => now(),
            ]);

            $pkl->update(['id_guru' => $guruBaru->id_guru]);

            $this->activityLogger->log(
                $admin,
                'Siswa dialihkan ke pembimbing baru.',
                "{$siswaName} • Guru pembimbing"
            );
        });
    }
}
