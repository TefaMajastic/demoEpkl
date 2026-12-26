<?php

namespace App\Services\Dudi;

use App\Models\IndikatorPenilaian;
use App\Models\NilaiAkhir;
use App\Models\PembimbingPerusahaan;
use App\Models\PenilaianDetail;
use App\Models\Pkl;
use App\Services\PenilaianService;
use Database\Seeders\PenilaianMasterSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menangani Penilaian Industri DUDI terpadu (Sikap 50%, Keterampilan 20%, Keterampilan Baru 10%)
 * sekaligus sinkronisasi ke `penilaian_detail` dan `nilai_akhir` (tanpa mengubah skor laporan Guru).
 */
class DudiGradingService
{
    public function __construct(private readonly PenilaianService $penilaianService)
    {
    }

    /**
     * @param  Collection<int, Pkl>  $pkls
     * @return array<int, array<string, mixed>>
     */
    public function buildGradingList(Collection $pkls): array
    {
        return $pkls->map(function (Pkl $pkl) {
            $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
            $scores = $this->penilaianService->computeScoresForPkl($pkl);

            $dudiComplete = $scores['sikapDudi'] !== null
                && $scores['teknisDudi'] !== null
                && $scores['keterampilanBaruDudi'] !== null;

            return [
                'id_pkl' => (int) $pkl->id_pkl,
                'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'jurusan' => $siswa?->jurusan?->kode_jurusan ?? '-',
                'sikap' => $scores['sikapDudi'],
                'keterampilan' => $scores['teknisDudi'],
                'keterampilan_baru' => $scores['keterampilanBaruDudi'],
                'dudi_complete' => $dudiComplete,
                'is_locked' => $scores['isLockedAfterLulus'],
                'status_kelulusan' => $scores['statusKelulusan'],
            ];
        })->values()->all();
    }

    /**
     * Menyusun payload lengkap form penilaian terpadu 1 siswa (6 Sikap + Teknis Jurusan + Ket. Baru + CP read-only).
     *
     * @return array<string, mixed>
     */
    public function buildStudentGradingForm(Pkl $pkl): array
    {
        $pkl->loadMissing([
            'pengajuanPerusahaan.prapkl.siswa.jurusan',
            'pengajuanPerusahaan.perusahaan',
            'penilaianDetail.indikator.kategori',
            'nilaiAkhir.files',
            'nilaiAkhir.kaprodi',
        ]);

        $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
        $jurusanId = $siswa?->id_jurusan;

        $detailsByIndicator = ($pkl->penilaianDetail ?? collect())
            ->sortByDesc('id_penilaian')
            ->unique('id_indikator')
            ->keyBy('id_indikator');

        $loadIndicators = function (int $kategoriId, bool $filterJurusan = false) use ($jurusanId, $detailsByIndicator): array {
            $query = IndikatorPenilaian::query()
                ->where('id_kategori', $kategoriId)
                ->orderBy('id_indikator');

            if ($filterJurusan) {
                $query->where(function ($q) use ($jurusanId) {
                    $q->whereNull('id_jurusan');
                    if ($jurusanId) {
                        $q->orWhere('id_jurusan', $jurusanId);
                    }
                });
            }

            return $query->get()->map(function (IndikatorPenilaian $ind) use ($detailsByIndicator) {
                $detail = $detailsByIndicator->get($ind->id_indikator);

                return [
                    'id_indikator' => (int) $ind->id_indikator,
                    'nama_indikator' => $ind->nama_indikator,
                    'nilai' => $detail?->nilai !== null ? (int) $detail->nilai : '',
                    'catatan' => $detail?->catatan ?? '',
                ];
            })->values()->all();
        };

        $scores = $this->penilaianService->computeScoresForPkl($pkl);

        return [
            'student' => [
                'id_pkl' => (int) $pkl->id_pkl,
                'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'jurusan' => $siswa?->jurusan?->nama_jurusan ?? '-',
                'perusahaan' => $pkl->pengajuanPerusahaan?->perusahaan?->nama_perusahaan ?? '-',
            ],
            'sikapIndicators' => $loadIndicators(PenilaianMasterSeeder::KATEGORI_SIKAP_ID),
            'teknisIndicators' => $loadIndicators(PenilaianMasterSeeder::KATEGORI_TEKNIS_ID, true),
            'ketBaruIndicators' => $loadIndicators(PenilaianMasterSeeder::KATEGORI_KET_BARU_ID),
            'sinkronisasiCp' => $loadIndicators(PenilaianMasterSeeder::KATEGORI_CP_ID),
            'summary' => [
                'sikap' => $scores['sikapDudi'],
                'keterampilan' => $scores['teknisDudi'],
                'keterampilan_baru' => $scores['keterampilanBaruDudi'],
                'total_nilai' => $scores['totalNilai'],
                'is_locked' => $scores['isLockedAfterLulus'],
                'status_kelulusan' => $scores['statusKelulusan'],
            ],
        ];
    }

    /**
     * Menyimpan nilai Sikap, Keterampilan Teknis, dan Keterampilan Baru dari Pembimbing DUDI.
     *
     * @param  array<int, array{id_indikator: int, nilai: int, catatan?: ?string}>  $items
     */
    public function storeScores(PembimbingPerusahaan $mentor, Pkl $pkl, array $items): void
    {
        $pkl->loadMissing(['penilaianDetail.indikator.kategori', 'nilaiAkhir.files', 'nilaiAkhir.kaprodi']);
        $scoresBefore = $this->penilaianService->computeScoresForPkl($pkl);

        if ($scoresBefore['isLockedAfterLulus']) {
            throw ValidationException::withMessages([
                'nilai' => 'Nilai siswa ini sudah disahkan Lulus oleh Kaprodi dan terkunci.',
            ]);
        }

        $allowedKategoriIds = [
            PenilaianMasterSeeder::KATEGORI_SIKAP_ID,
            PenilaianMasterSeeder::KATEGORI_TEKNIS_ID,
            PenilaianMasterSeeder::KATEGORI_KET_BARU_ID,
        ];

        $validIndikatorIds = IndikatorPenilaian::query()
            ->whereIn('id_kategori', $allowedKategoriIds)
            ->pluck('id_indikator')
            ->flip()
            ->all();

        $today = now('Asia/Jakarta')->toDateString();

        DB::transaction(function () use ($pkl, $mentor, $items, $validIndikatorIds, $today) {
            foreach ($items as $item) {
                $indId = (int) $item['id_indikator'];
                if (! isset($validIndikatorIds[$indId])) {
                    continue;
                }

                $existing = PenilaianDetail::query()
                    ->where('id_pkl', $pkl->id_pkl)
                    ->where('id_indikator', $indId)
                    ->orderByDesc('id_penilaian')
                    ->first();

                $payload = [
                    'nilai' => (int) $item['nilai'],
                    'catatan' => isset($item['catatan']) && trim((string) $item['catatan']) !== ''
                        ? trim((string) $item['catatan'])
                        : ($existing?->catatan),
                    'tanggal_penilaian' => $today,
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    PenilaianDetail::create(array_merge($payload, [
                        'id_pkl' => $pkl->id_pkl,
                        'id_indikator' => $indId,
                    ]));
                }
            }

            if ($pkl->id_pembimbing === null) {
                $pkl->update(['id_pembimbing' => $mentor->id_pembimbing]);
            }

            // Segarkan total_nilai jika nilai_akhir sudah ada (atau seluruh 4 komponen sudah lengkap)
            $pkl->load(['penilaianDetail.indikator.kategori', 'nilaiAkhir.files', 'nilaiAkhir.kaprodi']);
            $recomputed = $this->penilaianService->computeScoresForPkl($pkl);

            if ($recomputed['totalNilai'] !== null) {
                $nilaiAkhir = NilaiAkhir::firstOrCreate(
                    ['id_pkl' => $pkl->id_pkl],
                    ['updated_at' => now()]
                );

                $updateNilai = [
                    'total_nilai' => (int) $recomputed['totalNilai'],
                    'updated_at' => now(),
                ];

                // Bila sebelumnya Remedial, reset kelulusan agar dievaluasi ulang oleh Kaprodi
                if (strtolower(trim((string) ($nilaiAkhir->kelulusan ?? ''))) === 'remedial') {
                    $updateNilai['kelulusan'] = null;
                    $updateNilai['approved_lulus_by_kaprodi'] = null;
                }

                $nilaiAkhir->update($updateNilai);
            }
        });
    }
}
