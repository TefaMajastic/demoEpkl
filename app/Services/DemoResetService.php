<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\JurnalHarian;
use App\Models\NilaiAkhir;
use App\Models\PenilaianDetail;
use App\Models\Pkl;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Database\Seeders\PenilaianMasterSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Layanan khusus Mode Demo/Presentasi untuk mereset data operasional spesifik per siswa
 * (Presensi, Jurnal, Visit, Laporan/Nilai, Yudisium, Sinkronisasi CP) tanpa menyentuh
 * data Pra-PKL ataupun penempatan PKL.
 */
class DemoResetService
{
    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly GuruBimbinganService $bimbinganService,
    ) {
    }

    /**
     * Menyusun daftar siswa yang dapat dikelola beserta ringkasan status data demo saat ini.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getResetOptionsForUser(?Guru $guru, User $user): array
    {
        if (!$guru && !$user->hasRole('admin')) {
            return [];
        }

        $todayStr = Carbon::now(AbsensiService::TIMEZONE)->toDateString();
        $pkls = $this->bimbinganService->getVisiblePklsForUser($guru, $user);

        if ($pkls->isEmpty()) {
            return [];
        }

        $pklIds = $pkls->pluck('id_pkl')->filter()->values();
        $perusahaanIds = $pkls
            ->map(fn (Pkl $p) => $p->pengajuanPerusahaan?->id_perusahaan)
            ->filter()
            ->unique()
            ->values();

        $todayAbsensiByPkl = Absensi::whereIn('id_pkl', $pklIds)
            ->whereDate('tanggal', $todayStr)
            ->orderByDesc('id_absensi')
            ->get()
            ->groupBy('id_pkl');

        $totalAbsensiByPkl = Absensi::whereIn('id_pkl', $pklIds)
            ->selectRaw('id_pkl, COUNT(*) as total')
            ->groupBy('id_pkl')
            ->pluck('total', 'id_pkl');

        $todayJurnalByPkl = JurnalHarian::whereIn('id_pkl', $pklIds)
            ->whereDate('tanggal', $todayStr)
            ->pluck('id_jurnal', 'id_pkl');

        $totalJurnalByPkl = JurnalHarian::whereIn('id_pkl', $pklIds)
            ->selectRaw('id_pkl, COUNT(*) as total')
            ->groupBy('id_pkl')
            ->pluck('total', 'id_pkl');

        $todayVisitsByCompany = $perusahaanIds->isEmpty()
            ? collect()
            : Visit::whereIn('id_perusahaan', $perusahaanIds)
                ->whereDate('tanggal_visit', $todayStr)
                ->when(
                    !$user->hasRole('admin') && !$user->hasRole('kaprodi') && $guru,
                    fn ($q) => $q->where('id_guru', $guru->id_guru)
                )
                ->get()
                ->groupBy('id_perusahaan');

        $reportRubricIds = collect(PenilaianMasterSeeder::LAPORAN_RUBRIC_INDICATORS)
            ->pluck('id')
            ->all();

        $cpDetailsByPkl = PenilaianDetail::whereIn('id_pkl', $pklIds)
            ->whereIn('id_indikator', [4, 5, 6, 7])
            ->get()
            ->groupBy('id_pkl');

        $reportDetailsByPkl = PenilaianDetail::whereIn('id_pkl', $pklIds)
            ->whereIn('id_indikator', $reportRubricIds)
            ->whereNotNull('nilai')
            ->get()
            ->groupBy('id_pkl');

        return $pkls->map(function (Pkl $pkl) use (
            $todayAbsensiByPkl,
            $totalAbsensiByPkl,
            $todayJurnalByPkl,
            $totalJurnalByPkl,
            $todayVisitsByCompany,
            $cpDetailsByPkl,
            $reportDetailsByPkl
        ) {
            $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
            $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;
            $perusahaanId = $perusahaan?->id_perusahaan;
            $todayAbsensi = ($todayAbsensiByPkl->get($pkl->id_pkl) ?? collect())->first();

            $todayAbsensiLabel = 'Kosong';
            if ($todayAbsensi) {
                $status = trim((string) ($todayAbsensi->status ?? 'Masuk'));
                if (strtolower($status) === 'masuk') {
                    $in = $todayAbsensi->jam_datang ? substr($todayAbsensi->jam_datang, 0, 5) : '—';
                    $out = $todayAbsensi->jam_pulang ? substr($todayAbsensi->jam_pulang, 0, 5) : '—';
                    $todayAbsensiLabel = "Masuk ({$in} / {$out})";
                } else {
                    $approval = $todayAbsensi->status_approval_izin_sakit
                        ? " ({$todayAbsensi->status_approval_izin_sakit})"
                        : '';
                    $todayAbsensiLabel = "{$status}{$approval}";
                }
            }

            $nilaiAkhir = $pkl->nilaiAkhir;
            $hasPdf = ($nilaiAkhir?->files?->count() ?? 0) > 0;
            $isRatified = $nilaiAkhir !== null && (
                $nilaiAkhir->approved_lulus_by_kaprodi !== null
                || !empty($nilaiAkhir->kelulusan)
                || strtolower((string) $pkl->status) === 'selesai'
            );

            $cpFilledCount = ($cpDetailsByPkl->get($pkl->id_pkl) ?? collect())
                ->filter(fn (PenilaianDetail $d) => trim((string) $d->catatan) !== '')
                ->count();

            $reportScoreCount = ($reportDetailsByPkl->get($pkl->id_pkl) ?? collect())->count();
            $todayVisitCount = $perusahaanId
                ? ($todayVisitsByCompany->get($perusahaanId) ?? collect())->count()
                : 0;

            return [
                'id_pkl' => $pkl->id_pkl,
                'nama' => $siswa?->nama_lengkap ?? 'Siswa',
                'username' => $siswa?->user?->username ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                'todayAbsensiExists' => $todayAbsensi !== null,
                'todayAbsensiLabel' => $todayAbsensiLabel,
                'totalAbsensi' => (int) ($totalAbsensiByPkl->get($pkl->id_pkl) ?? 0),
                'todayJurnalExists' => $todayJurnalByPkl->has($pkl->id_pkl),
                'totalJurnal' => (int) ($totalJurnalByPkl->get($pkl->id_pkl) ?? 0),
                'todayVisitExists' => $todayVisitCount > 0,
                'todayVisitCount' => $todayVisitCount,
                'hasPdf' => $hasPdf,
                'reportScoreCount' => $reportScoreCount,
                'isRatified' => $isRatified,
                'ratifiedLabel' => $nilaiAkhir?->kelulusan ?: (strtolower((string) $pkl->status) === 'selesai' ? 'Selesai' : 'Belum'),
                'cpFilledCount' => $cpFilledCount,
            ];
        })->values()->all();
    }

    /**
     * Mereset modul spesifik milik satu PKL siswa tanpa menyentuh Pra-PKL/penempatan.
     *
     * @return array{deleted: int, message: string}
     */
    public function resetModule(Pkl $pkl, string $module, ?Guru $guru, User $user): array
    {
        $todayStr = Carbon::now(AbsensiService::TIMEZONE)->toDateString();
        $siswaNama = $pkl->pengajuanPerusahaan?->prapkl?->siswa?->nama_lengkap ?? 'Siswa';
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

        return DB::transaction(function () use ($pkl, $module, $guru, $user, $todayStr, $siswaNama, $perusahaan) {
            switch ($module) {
                case 'presensi_hari_ini':
                    $rows = Absensi::with('files')
                        ->where('id_pkl', $pkl->id_pkl)
                        ->whereDate('tanggal', $todayStr)
                        ->get();
                    $count = $this->deleteAbsensiRows($rows);

                    return [
                        'deleted' => $count,
                        'message' => $count > 0
                            ? "Presensi hari ini milik {$siswaNama} berhasil direset ({$count} data). Tombol Check In siswa aktif kembali."
                            : "Tidak ada data presensi hari ini untuk {$siswaNama}.",
                    ];

                case 'presensi_semua':
                    $rows = Absensi::with('files')
                        ->where('id_pkl', $pkl->id_pkl)
                        ->get();
                    $count = $this->deleteAbsensiRows($rows);

                    return [
                        'deleted' => $count,
                        'message' => $count > 0
                            ? "Seluruh riwayat presensi {$siswaNama} ({$count} catatan & lampiran) berhasil direset."
                            : "Riwayat presensi {$siswaNama} sudah kosong.",
                    ];

                case 'jurnal_hari_ini':
                    $rows = JurnalHarian::with('files')
                        ->where('id_pkl', $pkl->id_pkl)
                        ->whereDate('tanggal', $todayStr)
                        ->get();
                    $count = $rows->count();
                    foreach ($rows as $row) {
                        foreach ($row->files as $file) {
                            $this->absensiService->deleteFileIfOrphaned($file);
                        }
                        $row->delete();
                    }

                    return [
                        'deleted' => $count,
                        'message' => $count > 0
                            ? "Jurnal harian hari ini milik {$siswaNama} berhasil direset."
                            : "Tidak ada entri jurnal hari ini untuk {$siswaNama}.",
                    ];

                case 'visit_hari_ini':
                    if (!$perusahaan) {
                        return [
                            'deleted' => 0,
                            'message' => "Perusahaan penempatan {$siswaNama} tidak ditemukan.",
                        ];
                    }

                    $query = Visit::where('id_perusahaan', $perusahaan->id_perusahaan)
                        ->whereDate('tanggal_visit', $todayStr);

                    if (!$user->hasRole('admin') && !$user->hasRole('kaprodi') && $guru) {
                        $query->where('id_guru', $guru->id_guru);
                    }

                    $count = $query->delete();

                    return [
                        'deleted' => $count,
                        'message' => $count > 0
                            ? "Catatan monitoring visit hari ini untuk {$perusahaan->nama_perusahaan} berhasil direset ({$count} entri)."
                            : "Tidak ada catatan visit hari ini di {$perusahaan->nama_perusahaan}.",
                    ];

                case 'pengesahan_kelulusan':
                    $nilaiAkhir = NilaiAkhir::where('id_pkl', $pkl->id_pkl)->first();
                    $changed = 0;

                    if ($nilaiAkhir && ($nilaiAkhir->approved_lulus_by_kaprodi !== null || $nilaiAkhir->kelulusan !== null || $nilaiAkhir->total_nilai !== null || $nilaiAkhir->catatan !== null)) {
                        $nilaiAkhir->update([
                            'approved_lulus_by_kaprodi' => null,
                            'kelulusan' => null,
                            'total_nilai' => null,
                            'catatan' => null,
                            'updated_at' => now(),
                        ]);
                        $changed++;
                    }

                    if (strtolower((string) $pkl->status) !== 'aktif') {
                        $pkl->update(['status' => 'aktif']);
                        $changed++;
                    }

                    return [
                        'deleted' => $changed,
                        'message' => $changed > 0
                            ? "Status kelulusan & pengesahan Kaprodi untuk {$siswaNama} berhasil dibuka kembali."
                            : "Pengesahan kelulusan {$siswaNama} memang belum dikunci.",
                    ];

                case 'laporan_dan_nilai':
                    $reportRubricIds = collect(PenilaianMasterSeeder::LAPORAN_RUBRIC_INDICATORS)
                        ->pluck('id')
                        ->all();

                    $deletedScores = PenilaianDetail::where('id_pkl', $pkl->id_pkl)
                        ->whereIn('id_indikator', $reportRubricIds)
                        ->delete();

                    $nilaiAkhir = NilaiAkhir::with('files')
                        ->where('id_pkl', $pkl->id_pkl)
                        ->first();
                    $deletedFiles = 0;

                    if ($nilaiAkhir) {
                        foreach ($nilaiAkhir->files as $file) {
                            $this->absensiService->deleteFileIfOrphaned($file);
                            $deletedFiles++;
                        }
                        $nilaiAkhir->delete();
                    }

                    if (strtolower((string) $pkl->status) !== 'aktif') {
                        $pkl->update(['status' => 'aktif']);
                    }

                    return [
                        'deleted' => $deletedScores + $deletedFiles,
                        'message' => "PDF laporan ({$deletedFiles} file), nilai rubrik laporan ({$deletedScores} butir), dan yudisium {$siswaNama} berhasil direset.",
                    ];

                case 'sinkronisasi_cp':
                    $deletedCp = PenilaianDetail::where('id_pkl', $pkl->id_pkl)
                        ->whereIn('id_indikator', [4, 5, 6, 7])
                        ->delete();

                    return [
                        'deleted' => $deletedCp,
                        'message' => $deletedCp > 0
                            ? "Isian Sinkronisasi CP milik {$siswaNama} ({$deletedCp} butir) berhasil direset."
                            : "Isian Sinkronisasi CP {$siswaNama} sudah kosong.",
                    ];
            }

            return ['deleted' => 0, 'message' => 'Aksi reset tidak dikenali.'];
        });
    }

    /**
     * @param  iterable<int, Absensi>  $rows
     */
    private function deleteAbsensiRows(iterable $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            foreach ($row->files as $file) {
                $this->absensiService->deleteFileIfOrphaned($file);
            }
            $row->delete();
            $count++;
        }

        return $count;
    }
}
