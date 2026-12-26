<?php

namespace App\Services\Siswa;

use App\Models\IndikatorPenilaian;
use App\Models\KategoriPenilaian;
use App\Models\PengajuanPerusahaan;
use App\Models\PenilaianDetail;
use App\Models\Pkl;
use App\Models\Siswa;
use App\Models\User;
use App\Services\PenilaianService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Service terfokus untuk pemantauan & input Penilaian dari sisi Siswa (UC-NIL-01 s/d UC-NIL-04 + Rekap Akhir).
 */
class SiswaPenilaianService
{
    public const CP_DESCRIPTIONS = [
        4 => 'Pada akhir fase F, peserta didik mampu menerapkan etika berkomunikasi secara lisan dan tulisan, integritas (antara lain jujur, disiplin, komitmen, dan tanggung jawab), etos kerja, bekerja secara mandiri dan/atau bekerja di dalam tim, kepedulian sosial dan lingkungan, serta ketaatan terhadap norma, K3LH, dan POS yang berlaku di dunia kerja.',
        5 => 'Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis pada pekerjaan sesuai POS yang berlaku di dunia kerja.',
        6 => 'Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis baru sesuai kompetensi teknis yang belum tuntas dipelajari sesuai konsekuensi keahlian.',
        7 => 'Pada akhir fase F, peserta didik mampu melakukan analisis usaha secara mandiri.',
    ];

    public function __construct(private readonly PenilaianService $penilaianService)
    {
    }

    public function getStudentPklWithScores(User $user): ?Pkl
    {
        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return null;
        }

        $relations = [
            'penilaianDetail.indikator.kategori',
            'pembimbingPerusahaan',
            'guru',
            'nilaiAkhir.kaprodi',
            'nilaiAkhir.files',
        ];

        $pengajuan = PengajuanPerusahaan::with(array_merge(
            array_map(fn (string $r) => "pkl.{$r}", $relations),
            ['prapkl.periode', 'prapkl.siswa.jurusan', 'perusahaan']
        ))
            ->whereHas('prapkl', fn ($query) => $query->where('id_siswa', $siswa->id_siswa))
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        $pkl = $pengajuan?->pkl;

        if (! $pkl) {
            $pkl = Pkl::with(array_merge(
                $relations,
                ['pengajuanPerusahaan.prapkl.periode', 'pengajuanPerusahaan.prapkl.siswa.jurusan', 'pengajuanPerusahaan.perusahaan']
            ))
                ->whereHas('pengajuanPerusahaan.prapkl', fn ($query) => $query->where('id_siswa', $siswa->id_siswa))
                ->latest('id_pkl')
                ->first();
        }

        return $pkl;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildSinkronisasiCpItems(?Pkl $pkl): array
    {
        $savedNotes = $pkl
            ? PenilaianDetail::where('id_pkl', $pkl->id_pkl)
                ->whereIn('id_indikator', [4, 5, 6, 7])
                ->pluck('catatan', 'id_indikator')
                ->toArray()
            : [];

        $indicators = IndikatorPenilaian::where('id_kategori', 3)
            ->whereIn('id_indikator', [4, 5, 6, 7])
            ->orderBy('id_indikator')
            ->get();

        $cpItems = $indicators->map(function (IndikatorPenilaian $indicator) use ($savedNotes) {
            $id = (int) $indicator->id_indikator;

            return [
                'id_indikator' => $id,
                'nama_indikator' => $indicator->nama_indikator,
                'cp_description' => self::CP_DESCRIPTIONS[$id] ?? $indicator->nama_indikator,
                'catatan' => $savedNotes[$id] ?? '',
            ];
        })->values()->toArray();

        if (count($cpItems) !== 4) {
            return collect([4, 5, 6, 7])->map(fn (int $id) => [
                'id_indikator' => $id,
                'nama_indikator' => 'CP ' . ($id - 3),
                'cp_description' => self::CP_DESCRIPTIONS[$id],
                'catatan' => $savedNotes[$id] ?? '',
            ])->toArray();
        }

        return $cpItems;
    }

    /**
     * @param  array<int, array{id_indikator: int|string, catatan?: ?string}>  $cpItems
     */
    public function saveSinkronisasiCp(Pkl $pkl, array $cpItems): void
    {
        DB::transaction(function () use ($pkl, $cpItems) {
            foreach ($cpItems as $item) {
                $penilaianDetail = PenilaianDetail::firstOrNew([
                    'id_pkl' => $pkl->id_pkl,
                    'id_indikator' => (int) $item['id_indikator'],
                ]);

                $penilaianDetail->catatan = trim((string) ($item['catatan'] ?? ''));
                $penilaianDetail->nilai = null;
                $penilaianDetail->tanggal_penilaian = now()->toDateString();

                if (! $penilaianDetail->exists) {
                    $penilaianDetail->created_at = now();
                }

                $penilaianDetail->save();
            }
        });
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, kkm: int, lastUpdated: ?string}
     */
    public function buildSoftSkillsPayload(User $user, ?Pkl $pkl): array
    {
        $kategoriSikap = KategoriPenilaian::with([
            'indikatorPenilaian' => fn ($query) => $query->orderBy('id_indikator'),
        ])
            ->where(function ($query) {
                $query->where('id_kategori', 1)
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%sikap%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%non-teknis%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%soft skill%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%softskill%']);
            })
            ->orderBy('id_kategori')
            ->first();

        return $this->buildCategoryPayload(
            $user,
            $pkl,
            $kategoriSikap,
            function (PenilaianDetail $detail, ?KategoriPenilaian $kategori) {
                $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
                if (str_contains($kategoriName, 'sinkronisasi cp')) {
                    return false;
                }
                if ($kategori && $detail->indikator?->id_kategori === $kategori->id_kategori) {
                    return true;
                }

                return str_contains($kategoriName, 'sikap')
                    || str_contains($kategoriName, 'non-teknis')
                    || str_contains($kategoriName, 'soft skill')
                    || str_contains($kategoriName, 'softskill');
            }
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function buildKeterampilanPayload(User $user, ?Pkl $pkl): array
    {
        $kategoriTeknis = KategoriPenilaian::with([
            'indikatorPenilaian' => fn ($query) => $query->orderBy('id_indikator'),
        ])
            ->where(function ($query) {
                $query->where('id_kategori', 2)
                    ->orWhere(function ($sub) {
                        $sub->whereRaw('LOWER(nama_kategori) LIKE ?', ['%keterampilan%'])
                            ->whereRaw('LOWER(nama_kategori) NOT LIKE ?', ['%baru%']);
                    })
                    ->orWhere(function ($sub) {
                        $sub->whereRaw('LOWER(nama_kategori) LIKE ?', ['%teknis%'])
                            ->whereRaw('LOWER(nama_kategori) NOT LIKE ?', ['%non-teknis%'])
                            ->whereRaw('LOWER(nama_kategori) NOT LIKE ?', ['%baru%']);
                    });
            })
            ->orderBy('id_kategori')
            ->first();

        $payload = $this->buildCategoryPayload(
            $user,
            $pkl,
            $kategoriTeknis,
            function (PenilaianDetail $detail, ?KategoriPenilaian $kategori) {
                $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
                if (str_contains($kategoriName, 'sinkronisasi cp') || str_contains($kategoriName, 'baru')) {
                    return false;
                }
                if ($kategori && $detail->indikator?->id_kategori === $kategori->id_kategori) {
                    return true;
                }

                return str_contains($kategoriName, 'keterampilan')
                    || (str_contains($kategoriName, 'teknis') && ! str_contains($kategoriName, 'non-teknis'));
            }
        );

        $pembimbingDudi = $pkl?->pembimbingPerusahaan;

        return [
            'indikatorItems' => $payload['items'],
            'kkm' => $payload['kkm'],
            'lastUpdated' => $payload['lastUpdated'],
            'pembimbing' => $pembimbingDudi ? [
                'nama' => $pembimbingDudi->nama_pembimbing,
                'jabatan' => $pembimbingDudi->jabatan ?? 'Pembimbing Perusahaan (DUDI)',
            ] : null,
            'namaSiswa' => $user->siswa?->nama_lengkap ?? $user->username ?? 'Siswa',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildKeterampilanBaruPayload(User $user, ?Pkl $pkl): array
    {
        $kategoriBaru = KategoriPenilaian::with([
            'indikatorPenilaian' => fn ($query) => $query->orderBy('id_indikator'),
        ])
            ->whereRaw('LOWER(nama_kategori) NOT LIKE ?', ['%sinkronisasi cp%'])
            ->where(function ($query) {
                $query->whereRaw('LOWER(nama_kategori) LIKE ?', ['%keterampilan baru%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%teknis baru%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%kompetensi baru%']);
            })
            ->orderBy('id_kategori')
            ->first();

        $allDetails = $this->getSortedDetails($pkl);

        if ($kategoriBaru) {
            $payload = $this->buildCategoryPayload(
                $user,
                $pkl,
                $kategoriBaru,
                fn (PenilaianDetail $detail, ?KategoriPenilaian $kategori) => $detail->indikator?->id_kategori === $kategori?->id_kategori
            );
        } else {
            $siswaJurusanId = $pkl?->pengajuanPerusahaan?->prapkl?->siswa?->id_jurusan ?? $user->siswa?->id_jurusan;
            $extraIndicators = IndikatorPenilaian::query()
                ->whereHas('kategori', fn ($q) => $q->whereRaw('LOWER(nama_kategori) NOT LIKE ?', ['%sinkronisasi cp%']))
                ->where(function ($q) use ($siswaJurusanId) {
                    $q->whereNull('id_jurusan');
                    if ($siswaJurusanId !== null) {
                        $q->orWhere('id_jurusan', $siswaJurusanId);
                    }
                })
                ->where(function ($q) {
                    $q->whereRaw('LOWER(nama_indikator) LIKE ?', ['%keterampilan baru%'])
                        ->orWhereRaw('LOWER(nama_indikator) LIKE ?', ['%teknis baru%'])
                        ->orWhereRaw('LOWER(nama_indikator) LIKE ?', ['%kompetensi baru%']);
                })
                ->orderBy('id_indikator')
                ->get();

            $matchedDetails = $allDetails->filter(function (PenilaianDetail $detail) use ($extraIndicators) {
                if ($extraIndicators->contains('id_indikator', $detail->id_indikator)) {
                    return true;
                }

                $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');

                return $detail->nilai !== null && (
                    str_contains($indikatorName, 'keterampilan baru')
                    || str_contains($indikatorName, 'teknis baru')
                    || str_contains($indikatorName, 'kompetensi baru')
                );
            })->values();

            $kkm = 75;
            $payload = [
                'items' => $this->mapIndicatorsOrDetails($extraIndicators, $matchedDetails, $kkm),
                'kkm' => $kkm,
                'lastUpdated' => $this->extractLastUpdated($matchedDetails),
            ];
        }

        $cp3Detail = $allDetails->first(function (PenilaianDetail $detail) {
            $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
            $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');

            return str_contains($kategoriName, 'sinkronisasi cp')
                && (str_contains($indikatorName, 'teknis baru') || str_contains($indikatorName, 'cp 3'));
        });

        return [
            'indikatorItems' => $payload['items'],
            'kkm' => $payload['kkm'],
            'lastUpdated' => $payload['lastUpdated'],
            'cpCatatan' => $cp3Detail?->catatan,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildLaporanPayload(?Pkl $pkl): array
    {
        $allDetails = $this->getSortedDetails($pkl);

        $laporanDetails = $allDetails->filter(function (PenilaianDetail $detail) {
            $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
            $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');

            if (str_contains($kategoriName, 'sinkronisasi cp')) {
                return false;
            }

            return str_contains($kategoriName, 'laporan')
                || str_contains($kategoriName, 'presentasi')
                || str_contains($kategoriName, 'analisis usaha')
                || str_contains($kategoriName, 'sidang')
                || str_contains($indikatorName, 'analisis usaha')
                || str_contains($indikatorName, 'bab i')
                || str_contains($indikatorName, 'format penulisan')
                || str_contains($indikatorName, 'presentasi')
                || str_contains($indikatorName, 'berbicara')
                || str_contains($indikatorName, 'penguasaan materi');
        })->values();

        $kategoriLaporan = KategoriPenilaian::query()
            ->where(function ($query) {
                $query->whereRaw('LOWER(nama_kategori) LIKE ?', ['%laporan%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%presentasi%']);
            })
            ->first();

        $kkm = (int) ($kategoriLaporan?->nilai_minimal ?? 75);
        $analisisDetail = $this->findMatchingDetail($laporanDetails, ['analisis usaha']);

        $panduanRubrik = [
            ['id' => 1, 'no' => '01', 'indikator' => 'Laporan PKL', 'isHeader' => true, 'isSub' => false, 'parentId' => null, 'keywords' => []],
            ['id' => 2, 'no' => '', 'indikator' => 'a. Bab I Pendahuluan (latar belakang, tujuan)', 'isHeader' => false, 'isSub' => true, 'parentId' => 1, 'keywords' => ['bab i ', 'bab 1 ', 'pendahuluan']],
            ['id' => 3, 'no' => '', 'indikator' => 'b. Bab II Proses Pelaksanaan (waktu dan tempat, alat dan perlengkapan, gambar kerja, proses pengerjaan, keselamatan kerja, hasil yang dicapai)', 'isHeader' => false, 'isSub' => true, 'parentId' => 1, 'keywords' => ['bab ii ', 'bab 2 ', 'proses pelaksanaan']],
            ['id' => 4, 'no' => '', 'indikator' => 'c. Bab III Temuan (keterlaksanaan, manfaat, tindak lanjut, analisis dan rencana usaha)', 'isHeader' => false, 'isSub' => true, 'parentId' => 1, 'keywords' => ['bab iii ', 'bab 3 ', 'temuan']],
            ['id' => 5, 'no' => '', 'indikator' => 'd. Bab IV Penutup (kesimpulan, saran)', 'isHeader' => false, 'isSub' => true, 'parentId' => 1, 'keywords' => ['bab iv ', 'bab 4 ', 'penutup']],
            ['id' => 6, 'no' => '', 'indikator' => 'e. Format Penulisan laporan (sistematika, kaidah bahasa sesuai EYD, diketik rapi, dijilid rapi)', 'isHeader' => false, 'isSub' => true, 'parentId' => 1, 'keywords' => ['format penulisan']],
            ['id' => 7, 'no' => '02', 'indikator' => 'PRESENTASI', 'isHeader' => true, 'isSub' => false, 'parentId' => null, 'keywords' => []],
            ['id' => 8, 'no' => '', 'indikator' => 'a. Kemampuan Berbicara di Depan Umum', 'isHeader' => false, 'isSub' => true, 'parentId' => 7, 'keywords' => ['berbicara di depan umum', 'kemampuan berbicara']],
            ['id' => 9, 'no' => '', 'indikator' => 'b. Penguasaan Materi Presentasi', 'isHeader' => false, 'isSub' => true, 'parentId' => 7, 'keywords' => ['penguasaan materi']],
            ['id' => 10, 'no' => '', 'indikator' => 'c. Kualitas Media Presentasi (Slide/Visual)', 'isHeader' => false, 'isSub' => true, 'parentId' => 7, 'keywords' => ['media presentasi', 'slide']],
        ];

        $panduanItems = array_map(function (array $row) use ($laporanDetails) {
            $matched = ! empty($row['keywords']) ? $this->findMatchingDetail($laporanDetails, $row['keywords']) : null;

            return [
                'id' => $row['id'],
                'no' => $row['no'],
                'indikator' => $row['indikator'],
                'isHeader' => $row['isHeader'],
                'isSub' => $row['isSub'],
                'parentId' => $row['parentId'],
                'nilai' => $matched?->nilai,
            ];
        }, $panduanRubrik);

        return [
            'analisisItems' => [[
                'id' => 1,
                'no' => '01',
                'indikator' => 'Peserta didik mampu melakukan analisis usaha secara mandiri melalui pembuatan laporan dan presentasi',
                'nilai' => $analisisDetail?->nilai,
            ]],
            'panduanItems' => $panduanItems,
            'kkm' => $kkm,
            'lastUpdated' => $this->extractLastUpdated($laporanDetails),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildNilaiAkhirPayload(User $user, ?Pkl $pkl): array
    {
        $siswa = $pkl?->pengajuanPerusahaan?->prapkl?->siswa
            ?? Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        $perusahaan = $pkl?->pengajuanPerusahaan?->perusahaan;
        $periode = $pkl?->pengajuanPerusahaan?->prapkl?->periode;

        $scores = $pkl
            ? $this->penilaianService->computeScoresForPkl($pkl)
            : [
                'sikapDudi' => null,
                'teknisDudi' => null,
                'keterampilanBaruDudi' => null,
                'laporanPresentasi' => null,
                'totalNilai' => null,
                'statusKelulusan' => 'Belum lengkap',
                'statusPengesahan' => 'Menunggu penempatan PKL aktif',
                'catatan' => '',
            ];

        $pembimbingDudi = $pkl?->pembimbingPerusahaan;
        $kaprodi = $pkl?->nilaiAkhir?->kaprodi;
        $guruPembimbing = $pkl?->guru;

        return [
            'studentInfo' => [
                'nama' => $siswa?->nama_lengkap ?? $user->username,
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'jurusan' => $siswa?->jurusan?->nama_jurusan ?? '-',
                'tahunAjaran' => $periode?->tahun_ajaran ?? '2026/2027',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
            ],
            'gradeItems' => [
                ['no' => '01', 'kompetensi' => 'Nilai Soft Skill / Sikap Kerja', 'bobot' => '50%', 'nilai' => $scores['sikapDudi']],
                ['no' => '02', 'kompetensi' => 'Nilai Keterampilan Teknis (Hard Skill)', 'bobot' => '20%', 'nilai' => $scores['teknisDudi']],
                ['no' => '03', 'kompetensi' => 'Nilai Keterampilan Baru (DUDI)', 'bobot' => '10%', 'nilai' => $scores['keterampilanBaruDudi']],
                ['no' => '04', 'kompetensi' => 'Analisis Usaha, Laporan PKL & Presentasi', 'bobot' => '20%', 'nilai' => $scores['laporanPresentasi']],
            ],
            'totalNilai' => $scores['totalNilai'],
            'kelulusan' => $scores['statusKelulusan'],
            'statusPengesahan' => $scores['statusPengesahan'],
            'catatan' => $scores['catatan'],
            'signatures' => [
                'dudi' => [
                    'nama' => $pembimbingDudi?->nama_pembimbing ?? 'Pembimbing Industri',
                    'jabatan' => $pembimbingDudi?->jabatan ?? 'Pembimbing Perusahaan (DUDI)',
                ],
                'sekolah' => [
                    'nama' => $kaprodi?->nama_guru ?? $guruPembimbing?->nama_guru ?? 'Kepala Program Studi',
                    'jabatan' => $kaprodi?->jabatan ?? ($kaprodi ? 'Kepala Program Studi' : ($guruPembimbing?->jabatan ?? 'Guru Pembimbing')),
                    'isApproved' => $scores['statusKelulusan'] === 'Lulus',
                ],
            ],
        ];
    }

    private function extractLastUpdated(Collection $details): ?string
    {
        $latestTimestamp = $details
            ->map(fn (PenilaianDetail $d) => $d->tanggal_penilaian ?? $d->created_at)
            ->filter()
            ->sortDesc()
            ->first();

        return $latestTimestamp ? Carbon::parse($latestTimestamp)->format('d M Y') : null;
    }

    private function getSortedDetails(?Pkl $pkl): Collection
    {
        return ($pkl?->penilaianDetail ?? collect())
            ->sortByDesc(fn (PenilaianDetail $d) => [
                $d->tanggal_penilaian?->timestamp ?? 0,
                $d->created_at?->timestamp ?? 0,
                $d->id_penilaian ?? 0,
            ]);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, kkm: int, lastUpdated: ?string}
     */
    private function buildCategoryPayload(
        User $user,
        ?Pkl $pkl,
        ?KategoriPenilaian $kategori,
        callable $detailMatcher,
    ): array {
        $kkm = (int) ($kategori?->nilai_minimal ?? 75);
        $matchedDetails = $this->getSortedDetails($pkl)
            ->filter(fn (PenilaianDetail $detail) => $detailMatcher($detail, $kategori))
            ->values();

        $siswaJurusanId = $pkl?->pengajuanPerusahaan?->prapkl?->siswa?->id_jurusan ?? $user->siswa?->id_jurusan;

        $indikatorList = ($kategori?->indikatorPenilaian ?? collect())
            ->filter(fn ($ind) => $ind->id_jurusan === null || ($siswaJurusanId !== null && (int) $ind->id_jurusan === (int) $siswaJurusanId))
            ->values();

        return [
            'items' => $this->mapIndicatorsOrDetails($indikatorList, $matchedDetails, $kkm),
            'kkm' => $kkm,
            'lastUpdated' => $this->extractLastUpdated($matchedDetails),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function mapIndicatorsOrDetails(Collection $indicators, Collection $matchedDetails, int $kkm): array
    {
        if ($indicators->isNotEmpty()) {
            return $indicators->map(function ($indikator) use ($matchedDetails, $kkm) {
                $detail = $matchedDetails->firstWhere('id_indikator', $indikator->id_indikator);

                return [
                    'id' => $indikator->id_indikator,
                    'teks' => $indikator->nama_indikator,
                    'indikator' => $indikator->nama_indikator,
                    'kkm' => $kkm,
                    'nilai' => $detail?->nilai,
                    'catatan' => $detail?->catatan,
                ];
            })->values()->all();
        }

        return $matchedDetails->map(fn (PenilaianDetail $detail) => [
            'id' => $detail->id_indikator ?? $detail->id_penilaian,
            'teks' => $detail->indikator?->nama_indikator ?? '-',
            'indikator' => $detail->indikator?->nama_indikator ?? '-',
            'kkm' => $kkm,
            'nilai' => $detail->nilai,
            'catatan' => $detail->catatan,
        ])->values()->all();
    }

    private function findMatchingDetail(Collection $details, array $keywords): ?PenilaianDetail
    {
        return $details->first(function (PenilaianDetail $detail) use ($keywords) {
            $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');
            if ($indikatorName === '') {
                return false;
            }

            foreach ($keywords as $keyword) {
                if (str_contains($indikatorName, strtolower($keyword))) {
                    return true;
                }
            }

            return false;
        });
    }
}
