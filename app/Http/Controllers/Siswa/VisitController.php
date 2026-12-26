<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPerusahaan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\RiwayatPengalihanPembimbing;
use App\Models\Siswa;
use App\Models\Visit;
use App\Services\AbsensiService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class VisitController
 *
 * Menampilkan catatan kunjungan guru pembimbing ke mitra industri
 * secara Read-Only untuk siswa PKL (UC-VST-02).
 */
class VisitController extends Controller
{
    /**
     * Mengambil data siswa, perusahaan, dan PKL aktif secara null-safe.
     *
     * @return array{siswa: ?Siswa, perusahaan: ?Perusahaan, pkl: ?Pkl}
     */
    private function getStudentCompanyContext(): array
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('siswa')) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return ['siswa' => null, 'perusahaan' => null, 'pkl' => null];
        }

        $pengajuan = PengajuanPerusahaan::with(['perusahaan', 'pkl'])
            ->whereHas('prapkl', function ($query) use ($siswa) {
                $query->where('id_siswa', $siswa->id_siswa);
            })
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        $pkl = $pengajuan?->pkl;
        $perusahaan = $pengajuan?->perusahaan;

        if (!$pkl || !$perusahaan) {
            $fallbackPkl = Pkl::with(['pengajuanPerusahaan.perusahaan'])
                ->whereHas('pengajuanPerusahaan.prapkl', function ($query) use ($siswa) {
                    $query->where('id_siswa', $siswa->id_siswa);
                })
                ->latest('id_pkl')
                ->first();

            $pkl ??= $fallbackPkl;
            $perusahaan ??= $fallbackPkl?->pengajuanPerusahaan?->perusahaan;
        }

        return [
            'siswa' => $siswa,
            'perusahaan' => $perusahaan,
            'pkl' => $pkl,
        ];
    }

    /**
     * Menampilkan daftar riwayat catatan kunjungan guru pembimbing (Read-Only).
     * Endpoint: GET /visit (name: visit.index)
     */
    public function index(): Response
    {
        $context = $this->getStudentCompanyContext();
        $siswa = $context['siswa'];
        $perusahaan = $context['perusahaan'];
        $pkl = $context['pkl'];

        $riwayatVisit = [];

        if ($perusahaan) {
            $allowedGuruIds = $this->resolveAllowedGuruIdsForPkl($pkl);
            $riwayatVisit = Visit::with(['guru', 'perusahaan'])
                ->where('id_perusahaan', $perusahaan->id_perusahaan)
                ->when(!empty($allowedGuruIds), fn ($q) => $q->whereIn('id_guru', $allowedGuruIds))
                ->orderBy('tanggal_visit', 'desc')
                ->orderBy('id_visit', 'desc')
                ->get()
                ->map(function (Visit $item) {
                    return [
                        'id_visit' => $item->id_visit,
                        'tanggal_visit' => $item->tanggal_visit ? $item->tanggal_visit->format('Y-m-d') : null,
                        'catatan' => $item->catatan,
                        'created_at' => $item->created_at
                            ? $item->created_at->copy()->timezone(AbsensiService::TIMEZONE)->format('Y-m-d H:i')
                            : null,
                        'guru' => $item->guru ? [
                            'nama_guru' => $item->guru->nama_guru,
                            'nomor_induk_kepegawaian' => $item->guru->nomor_induk_kepegawaian,
                            'jabatan' => $item->guru->jabatan,
                        ] : null,
                    ];
                })
                ->toArray();
        }

        return Inertia::render('Student/Visit/Index', [
            'riwayatVisit' => $riwayatVisit,
            'perusahaan' => $perusahaan ? [
                'nama_perusahaan' => $perusahaan->nama_perusahaan,
                'alamat_perusahaan' => $perusahaan->alamat_perusahaan,
                'bidang_usaha' => $perusahaan->bidang_usaha,
            ] : null,
            'siswa' => $siswa ? [
                'nama_lengkap' => $siswa->nama_lengkap,
                'nis' => $siswa->nis,
                'kelas_siswa' => $siswa->kelas_siswa,
            ] : null,
        ]);
    }

    /**
     * Menampilkan detail catatan kunjungan guru pembimbing (Read-Only).
     * Endpoint: GET /visit/{id} (name: visit.show)
     */
    public function show(int|string $id): Response
    {
        $context = $this->getStudentCompanyContext();
        $perusahaan = $context['perusahaan'];
        $pkl = $context['pkl'];

        if (!is_numeric($id)) {
            abort(404, 'Catatan kunjungan tidak ditemukan.');
        }

        $visit = Visit::with(['guru', 'perusahaan'])
            ->where('id_visit', (int) $id)
            ->first();

        if (!$visit) {
            abort(404, 'Catatan kunjungan tidak ditemukan.');
        }

        $allowedGuruIds = $this->resolveAllowedGuruIdsForPkl($pkl);
        $matchesPerusahaan = $perusahaan && (int) $visit->id_perusahaan === (int) $perusahaan->id_perusahaan;
        $matchesGuru = empty($allowedGuruIds) || in_array((int) $visit->id_guru, $allowedGuruIds, true);

        if (!$matchesPerusahaan || !$matchesGuru) {
            abort(403, 'Akses ditolak. Anda tidak memiliki akses ke catatan kunjungan pembimbing atau perusahaan lain.');
        }

        return Inertia::render('Student/Visit/Show', [
            'visit' => [
                'id_visit' => $visit->id_visit,
                'tanggal_visit' => $visit->tanggal_visit ? $visit->tanggal_visit->format('Y-m-d') : null,
                'catatan' => $visit->catatan,
                'created_at' => $visit->created_at
                    ? $visit->created_at->copy()->timezone(AbsensiService::TIMEZONE)->format('Y-m-d H:i')
                    : null,
                'guru' => $visit->guru ? [
                    'nama_guru' => $visit->guru->nama_guru,
                    'nomor_induk_kepegawaian' => $visit->guru->nomor_induk_kepegawaian,
                    'jabatan' => $visit->guru->jabatan,
                ] : null,
                'perusahaan' => $visit->perusahaan ? [
                    'nama_perusahaan' => $visit->perusahaan->nama_perusahaan,
                    'alamat_perusahaan' => $visit->perusahaan->alamat_perusahaan,
                    'bidang_usaha' => $visit->perusahaan->bidang_usaha,
                ] : null,
            ],
        ]);
    }

    /**
     * Mengambil guru pembimbing aktif saat ini ditambah guru pembimbing lama dari riwayat pengalihan
     * agar siswa tetap dapat membaca catatan visit guru sebelumnya setelah dialihkan oleh Admin.
     *
     * @return array<int, int>
     */
    private function resolveAllowedGuruIdsForPkl(?Pkl $pkl): array
    {
        if (!$pkl) {
            return [];
        }

        $ids = [];
        if ($pkl->id_guru) {
            $ids[] = (int) $pkl->id_guru;
        }

        $previousIds = RiwayatPengalihanPembimbing::where('id_pkl', $pkl->id_pkl)
            ->pluck('id_guru_lama')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($ids, $previousIds)));
    }
}

