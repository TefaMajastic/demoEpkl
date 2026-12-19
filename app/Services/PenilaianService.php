<?php

namespace App\Services;

use App\Models\NilaiAkhir;
use App\Models\PenilaianDetail;
use App\Models\Pkl;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PenilaianMasterSeeder;
use Illuminate\Support\Collection;

/**
 * Shared service for PKL Final Grading (UC-NIL-06 & UC-NIL-07) so weighted calculation
 * (50% Sikap, 20% Keterampilan, 10% Ket. Baru DUDI, 20% Laporan & Presentasi),
 * 9-indicator rubric mapping, and Kaprodi ratification rules stay 100% consistent
 * across Portal Guru, Portal Kaprodi, Dashboard, and Siswa Nilai Akhir.
 */
class PenilaianService
{
    public const KKM = 75;

    public const WEIGHT_SIKAP = 50;
    public const WEIGHT_TEKNIS = 20;
    public const WEIGHT_KET_BARU = 10;
    public const WEIGHT_LAPORAN = 20;

    /**
     * Definisi 9 indikator laporan/presentasi beserta keyword matching untuk fleksibilitas.
     *
     * @var array<string, array{id: int, label: string, group: string, keywords: array<int, string>}>
     */
    public const RUBRIC_FIELDS = [
        'analisisUsaha' => [
            'id' => 9,
            'label' => 'Analisis Usaha Secara Mandiri melalui Pembuatan Laporan dan Presentasi',
            'group' => 'analisis',
            'keywords' => ['analisis usaha'],
        ],
        'bab1' => [
            'id' => 10,
            'label' => 'Bab I Pendahuluan (latar belakang, tujuan)',
            'group' => 'laporan',
            'keywords' => ['bab i ', 'bab 1 ', 'pendahuluan'],
        ],
        'bab2' => [
            'id' => 11,
            'label' => 'Bab II Proses Pelaksanaan (waktu, tempat, alat, proses pengerjaan, K3LH, hasil)',
            'group' => 'laporan',
            'keywords' => ['bab ii ', 'bab 2 ', 'proses pelaksanaan'],
        ],
        'bab3' => [
            'id' => 12,
            'label' => 'Bab III Temuan (keterlaksanaan, manfaat, tindak lanjut, analisis & rencana usaha)',
            'group' => 'laporan',
            'keywords' => ['bab iii ', 'bab 3 ', 'temuan'],
        ],
        'bab4' => [
            'id' => 13,
            'label' => 'Bab IV Penutup (kesimpulan, saran)',
            'group' => 'laporan',
            'keywords' => ['bab iv ', 'bab 4 ', 'penutup'],
        ],
        'format' => [
            'id' => 14,
            'label' => 'Format Penulisan Laporan (sistematika, kaidah bahasa EYD, diketik & dijilid rapi)',
            'group' => 'laporan',
            'keywords' => ['format penulisan'],
        ],
        'penyajian' => [
            'id' => 15,
            'label' => 'Kemampuan Berbicara di Depan Umum (Penyajian, Isi, Logika, Penampilan)',
            'group' => 'presentasi',
            'keywords' => ['berbicara di depan umum', 'kemampuan berbicara', 'penyajian'],
        ],
        'bahasa' => [
            'id' => 16,
            'label' => 'Penguasaan Materi Presentasi & Tanya Jawab',
            'group' => 'presentasi',
            'keywords' => ['penguasaan materi', 'tanya jawab'],
        ],
        'tanyaJawab' => [
            'id' => 17,
            'label' => 'Kualitas Media Presentasi (Slide/Visual)',
            'group' => 'presentasi',
            'keywords' => ['media presentasi', 'slide'],
        ],
    ];

    public function __construct(private readonly GuruBimbinganService $bimbinganService)
    {
    }

    /**
     * Menghitung seluruh komponen nilai, rata-rata rubrik 9 indikator,
     * nilai akhir terbobot (integer), dan status kelengkapan/kelulusan untuk satu PKL.
     *
     * @return array<string, mixed>
     */
    public function computeScoresForPkl(Pkl $pkl): array
    {
        $sortedDetails = ($pkl->penilaianDetail ?? collect())
            ->sortByDesc(fn (PenilaianDetail $d) => [
                $d->tanggal_penilaian?->timestamp ?? 0,
                $d->created_at?->timestamp ?? 0,
                $d->id_penilaian ?? 0,
            ]);

        // Deduplikasi agar setiap indikator memakai entri terbaru.
        $latestByIndicator = $sortedDetails
            ->filter(fn (PenilaianDetail $d) => $d->nilai !== null)
            ->unique('id_indikator')
            ->values();

        $sikapVals = [];
        $teknisVals = [];
        $ketBaruVals = [];

        foreach ($latestByIndicator as $detail) {
            $kategoriId = (int) ($detail->indikator?->id_kategori ?? 0);
            $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
            $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');

            // Kategori Sinkronisasi CP (id=3 / bobot 0) tidak pernah dihitung ke skor angka.
            if ($kategoriId === PenilaianMasterSeeder::KATEGORI_CP_ID || str_contains($kategoriName, 'sinkronisasi cp')) {
                continue;
            }

            $isKetBaru = $kategoriId === PenilaianMasterSeeder::KATEGORI_KET_BARU_ID
                || str_contains($kategoriName, 'baru')
                || str_contains($indikatorName, 'keterampilan baru')
                || str_contains($indikatorName, 'teknis baru')
                || str_contains($indikatorName, 'kompetensi baru');

            if ($isKetBaru) {
                $ketBaruVals[] = (int) $detail->nilai;
                continue;
            }

            $isSikap = $kategoriId === PenilaianMasterSeeder::KATEGORI_SIKAP_ID
                || str_contains($kategoriName, 'sikap')
                || str_contains($kategoriName, 'non-teknis')
                || str_contains($kategoriName, 'soft skill')
                || str_contains($kategoriName, 'softskill');

            if ($isSikap) {
                $sikapVals[] = (int) $detail->nilai;
                continue;
            }

            $isTeknis = $kategoriId === PenilaianMasterSeeder::KATEGORI_TEKNIS_ID
                || (str_contains($kategoriName, 'keterampilan') && !str_contains($kategoriName, 'baru'))
                || (str_contains($kategoriName, 'teknis') && !str_contains($kategoriName, 'non-teknis') && !str_contains($kategoriName, 'baru'));

            if ($isTeknis) {
                $teknisVals[] = (int) $detail->nilai;
            }
        }

        $sikapDudi = !empty($sikapVals) ? (int) round(array_sum($sikapVals) / count($sikapVals)) : null;
        $teknisDudi = !empty($teknisVals) ? (int) round(array_sum($teknisVals) / count($teknisVals)) : null;
        $keterampilanBaruDudi = !empty($ketBaruVals) ? (int) round(array_sum($ketBaruVals) / count($ketBaruVals)) : null;

        // Ekstrak 9 butir rubrik Analisis Usaha + Laporan PKL + Presentasi (prioritas exact ID, lalu fallback keyword).
        $rubrikLaporan = [];
        foreach (self::RUBRIC_FIELDS as $key => $spec) {
            $matched = $latestByIndicator->firstWhere('id_indikator', $spec['id']);

            if (!$matched) {
                $matched = $latestByIndicator->first(function (PenilaianDetail $detail) use ($spec) {
                    $katName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
                    if (str_contains($katName, 'sinkronisasi cp')) {
                        return false;
                    }
                    $indName = strtolower($detail->indikator?->nama_indikator ?? '');
                    foreach ($spec['keywords'] as $kw) {
                        if (str_contains($indName, $kw)) {
                            return true;
                        }
                    }
                    return false;
                });
            }

            $rubrikLaporan[$key] = $matched ? (int) $matched->nilai : null;
        }

        $laporanSubVals = collect(['bab1', 'bab2', 'bab3', 'bab4', 'format'])
            ->map(fn ($k) => $rubrikLaporan[$k])
            ->filter(fn ($v) => $v !== null)
            ->values();
        $presentasiSubVals = collect(['penyajian', 'bahasa', 'tanyaJawab'])
            ->map(fn ($k) => $rubrikLaporan[$k])
            ->filter(fn ($v) => $v !== null)
            ->values();
        $analisisVal = $rubrikLaporan['analisisUsaha'];

        $laporanAvg = $laporanSubVals->isNotEmpty() ? (int) round($laporanSubVals->avg()) : null;
        $presentasiAvg = $presentasiSubVals->isNotEmpty() ? (int) round($presentasiSubVals->avg()) : null;

        $allNineFilled = collect($rubrikLaporan)->every(fn ($v) => $v !== null);
        $laporanPresentasi = ($allNineFilled && $analisisVal !== null && $laporanAvg !== null && $presentasiAvg !== null)
            ? (int) round(($analisisVal + $laporanAvg + $presentasiAvg) / 3)
            : null;

        $nilaiAkhir = $pkl->nilaiAkhir;
        $latestPdf = ($nilaiAkhir?->files ?? collect())
            ->sortByDesc('id_file')
            ->first();
        $laporanUploaded = $latestPdf !== null;

        $allFourComplete = $sikapDudi !== null
            && $teknisDudi !== null
            && $keterampilanBaruDudi !== null
            && $laporanPresentasi !== null;

        $computedTotal = $allFourComplete
            ? (int) round(
                ($sikapDudi * (self::WEIGHT_SIKAP / 100))
                + ($teknisDudi * (self::WEIGHT_TEKNIS / 100))
                + ($keterampilanBaruDudi * (self::WEIGHT_KET_BARU / 100))
                + ($laporanPresentasi * (self::WEIGHT_LAPORAN / 100))
            )
            : null;

        $isCompleteReady = $allFourComplete && $laporanUploaded;

        $belowKkmComponents = array_filter([
            $sikapDudi,
            $teknisDudi,
            $keterampilanBaruDudi,
            $laporanPresentasi,
        ], fn ($score) => $score !== null && $score < self::KKM);

        $hasBelowKkm = !empty($belowKkmComponents) || ($computedTotal !== null && $computedTotal < self::KKM);

        $rawKelulusan = trim((string) ($nilaiAkhir?->kelulusan ?? ''));
        $normalizedKelulusan = strtolower($rawKelulusan);
        $isApprovedKaprodi = $nilaiAkhir?->approved_lulus_by_kaprodi !== null;
        $isDurationCompleted = $this->bimbinganService->isPklDurationEnded($pkl);
        $rawPklStatus = strtolower(trim((string) $pkl->status));

        if ($isApprovedKaprodi && $normalizedKelulusan === 'lulus') {
            $statusKelulusan = 'Lulus';
        } elseif (in_array($normalizedKelulusan, ['tidak lulus', 'tidak_lulus'], true) || $rawPklStatus === 'gugur') {
            $statusKelulusan = 'Tidak Lulus';
        } elseif ($normalizedKelulusan === 'remedial' || ($isCompleteReady && $hasBelowKkm)) {
            $statusKelulusan = 'Remedial';
        } elseif ($isCompleteReady) {
            $statusKelulusan = $isDurationCompleted ? 'Menunggu Pengesahan Kaprodi' : 'Siap Disahkan (Menunggu Akhir PKL)';
        } else {
            $statusKelulusan = 'Belum lengkap';
        }

        $kaprodiNama = $nilaiAkhir?->kaprodi?->nama_guru ?? 'Kaprodi';
        $statusPengesahan = match ($statusKelulusan) {
            'Lulus' => "Disahkan Lulus oleh {$kaprodiNama}",
            'Tidak Lulus' => 'Tidak Lulus (tidak menyelesaikan masa PKL / gagal memenuhi syarat hingga akhir periode)',
            'Remedial' => $normalizedKelulusan === 'remedial'
                ? "Remedial • arahan {$kaprodiNama} (menunggu perbaikan nilai)"
                : 'Komponen di bawah KKM 75 • perlu tindak lanjut remedial / perbaikan nilai',
            'Menunggu Pengesahan Kaprodi' => 'Lengkap 4/4 komponen, PDF, & masa PKL selesai • siap disahkan Lulus oleh Kaprodi',
            'Siap Disahkan (Menunggu Akhir PKL)' => '4/4 komponen & PDF sudah lengkap (>= KKM 75) • menunggu tanggal selesai masa PKL',
            default => 'Menunggu kelengkapan nilai DUDI, berkas PDF, & nilai laporan',
        };

        $canRatifyLulus = $isCompleteReady && !$hasBelowKkm && ($computedTotal ?? 0) >= self::KKM && $isDurationCompleted;
        $isLockedAfterLulus = ($isApprovedKaprodi && $normalizedKelulusan === 'lulus') || $statusKelulusan === 'Tidak Lulus';

        return [
            'sikapDudi' => $sikapDudi,
            'teknisDudi' => $teknisDudi,
            'keterampilanBaruDudi' => $keterampilanBaruDudi,
            'laporanPresentasi' => $laporanPresentasi,
            'laporanAvg' => $laporanAvg,
            'presentasiAvg' => $presentasiAvg,
            'rubrikLaporan' => $rubrikLaporan,
            'totalNilai' => $computedTotal,
            'laporanUploaded' => $laporanUploaded,
            'laporanFile' => $latestPdf?->ori_name,
            'isComplete4Components' => $isCompleteReady,
            'isDurationCompleted' => $isDurationCompleted,
            'canRatifyLulus' => $canRatifyLulus,
            'hasBelowKkm' => $hasBelowKkm,
            'isLockedAfterLulus' => $isLockedAfterLulus,
            'statusKelulusan' => $statusKelulusan,
            'statusPengesahan' => $statusPengesahan,
            'kelulusanRaw' => $rawKelulusan !== '' ? $rawKelulusan : null,
            'catatan' => $nilaiAkhir?->catatan ?? '',
        ];
    }

    /**
     * Memformat payload standar Penilaian untuk Portal Guru (Index, Edit, Show).
     *
     * @return array<string, mixed>
     */
    public function formatGuruPenilaianItem(Pkl $pkl, User $viewer): array
    {
        $viewerGuru = $this->bimbinganService->resolveCurrentGuru($viewer);
        $base = $this->bimbinganService->formatStudentListItem($pkl, $viewerGuru);
        $scores = $this->computeScoresForPkl($pkl);

        $absensiList = $pkl->absensi ?? collect();
        $hadir = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'masuk')->count();
        $izin = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'izin' && $a->status_approval_izin_sakit !== 'rejected')->count();
        $sakit = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'sakit' && $a->status_approval_izin_sakit !== 'rejected')->count();
        $alpa = $absensiList->filter(fn ($a) => strtolower(trim((string) $a->status)) === 'alpa')->count();

        $hadirSummary = $absensiList->isNotEmpty()
            ? "{$hadir} hadir • {$izin} izin • {$sakit} sakit" . ($alpa > 0 ? " • {$alpa} alpa" : '')
            : 'Belum ada data presensi PKL';

        $isOwnerGuru = $viewerGuru && (int) $pkl->id_guru === (int) $viewerGuru->id_guru;
        $isKaprodi = $viewer->hasRole('kaprodi')
            && $this->bimbinganService->canAccessPkl($viewerGuru, $viewer, $pkl);

        return array_merge($base, $scores, [
            'id_guru' => $pkl->id_guru,
            'namaGuruPembimbing' => $pkl->guru?->nama_guru ?? '-',
            'hadirSummary' => $hadirSummary,
            'usulanGuru' => $scores['catatan'],
            'canEditNilaiGuru' => $isOwnerGuru,
            'canApproveKelulusan' => $isKaprodi,
            'approvedAtLabel' => $pkl->nilaiAkhir?->updated_at
                ? $this->bimbinganService->formatDateShort(
                    Carbon::parse($pkl->nilaiAkhir->updated_at)
                        ->copy()
                        ->timezone(AbsensiService::TIMEZONE)
                        ->toDateString()
                )
                : null,
        ]);
    }
}
