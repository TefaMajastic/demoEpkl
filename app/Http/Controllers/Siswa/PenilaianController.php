<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\IndikatorPenilaian;
use App\Models\KategoriPenilaian;
use App\Models\PengajuanPerusahaan;
use App\Models\PenilaianDetail;
use App\Models\Pkl;
use App\Models\Siswa;
use App\Services\PenilaianService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class PenilaianController
 *
 * Mengelola Sinkronisasi CP oleh Siswa (UC-NIL-01) serta pemantauan nilai hasil PKL
 * secara Read-Only: Nilai Soft Skills (UC-NIL-02), Nilai Keterampilan & Keterampilan Baru (UC-NIL-03),
 * dan Nilai Laporan & Presentasi PKL (UC-NIL-04).
 */
class PenilaianController extends Controller
{
    public const CP_DESCRIPTIONS = [
        4 => 'Pada akhir fase F, peserta didik mampu menerapkan etika berkomunikasi secara lisan dan tulisan, integritas (antara lain jujur, disiplin, komitmen, dan tanggung jawab), etos kerja, bekerja secara mandiri and/atau bekerja di dalam tim, kepedulian sosial dan lingkungan, serta ketaatan terhadap norma, K3LH, dan POS yang berlaku di dunia kerja.',
        5 => 'Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis pada pekerjaan sesuai POS yang berlaku di dunia kerja.',
        6 => 'Pada akhir fase F, peserta didik mampu menerapkan kompetensi teknis baru sesuai kompetensi teknis yang belum tuntas dipelajari sesuai konsekuensi keahlian.',
        7 => 'Pada akhir fase F, peserta didik mampu melakukan analisis usaha secara mandiri.',
    ];

    /**
     * Mengambil tanggal pembaruan penilaian terbaru secara null-safe.
     */
    private function extractLastUpdated(Collection $details): ?string
    {
        $latestTimestamp = $details
            ->map(fn (PenilaianDetail $d) => $d->tanggal_penilaian ?? $d->created_at)
            ->filter()
            ->sortDesc()
            ->first();

        return $latestTimestamp
            ? Carbon::parse($latestTimestamp)->format('d M Y')
            : null;
    }

    /**
     * Mengurutkan detail penilaian siswa dari yang paling baru.
     */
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
     * Menyusun payload standar indikator + skor PenilaianDetail secara null-safe.
     *
     * @return array{items: array<int, array<string, mixed>>, kkm: int, lastUpdated: ?string}
     */
    private function buildCategoryPayload(
        ?Pkl $pkl,
        ?KategoriPenilaian $kategori,
        callable $detailMatcher,
    ): array {
        $kkm = (int) ($kategori?->nilai_minimal ?? 75);
        $matchedDetails = $this->getSortedDetails($pkl)
            ->filter(fn (PenilaianDetail $detail) => $detailMatcher($detail, $kategori))
            ->values();

        $indikatorList = $kategori?->indikatorPenilaian ?? collect();

        $items = $indikatorList->isNotEmpty()
            ? $indikatorList->map(function ($indikator) use ($matchedDetails, $kkm) {
                $detail = $matchedDetails->firstWhere('id_indikator', $indikator->id_indikator);

                return [
                    'id' => $indikator->id_indikator,
                    'teks' => $indikator->nama_indikator,
                    'indikator' => $indikator->nama_indikator,
                    'kkm' => $kkm,
                    'nilai' => $detail?->nilai,
                    'catatan' => $detail?->catatan,
                ];
            })->values()->all()
            : $matchedDetails->map(fn (PenilaianDetail $detail) => [
                'id' => $detail->id_indikator ?? $detail->id_penilaian,
                'teks' => $detail->indikator?->nama_indikator ?? '-',
                'indikator' => $detail->indikator?->nama_indikator ?? '-',
                'kkm' => $kkm,
                'nilai' => $detail->nilai,
                'catatan' => $detail->catatan,
            ])->values()->all();

        return [
            'items' => $items,
            'kkm' => $kkm,
            'lastUpdated' => $this->extractLastUpdated($matchedDetails),
        ];
    }

    /**
     * Mengambil data PKL aktif siswa beserta relasi penilaianDetail -> indikator -> kategori dan pembimbing.
     */
    private function getStudentPklWithScores(): ?Pkl
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('siswa')) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
        }

        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return null;
        }

        $pengajuan = PengajuanPerusahaan::with([
            'pkl.penilaianDetail.indikator.kategori',
            'pkl.pembimbingPerusahaan',
            'pkl.guru',
            'pkl.nilaiAkhir.kaprodi',
            'pkl.nilaiAkhir.files',
            'prapkl.periode',
            'prapkl.siswa.jurusan',
            'perusahaan',
        ])
            ->whereHas('prapkl', function ($query) use ($siswa) {
                $query->where('id_siswa', $siswa->id_siswa);
            })
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        $pkl = $pengajuan?->pkl;

        if (!$pkl) {
            $pkl = Pkl::with([
                'penilaianDetail.indikator.kategori',
                'pembimbingPerusahaan',
                'guru',
                'nilaiAkhir.kaprodi',
                'nilaiAkhir.files',
                'pengajuanPerusahaan.prapkl.periode',
                'pengajuanPerusahaan.prapkl.siswa.jurusan',
                'pengajuanPerusahaan.perusahaan',
            ])
                ->whereHas('pengajuanPerusahaan.prapkl', function ($query) use ($siswa) {
                    $query->where('id_siswa', $siswa->id_siswa);
                })
                ->latest('id_pkl')
                ->first();
        }

        return $pkl;
    }

    /**
     * Menampilkan halaman Sinkronisasi Capaian Pembelajaran (CP) Siswa (UC-NIL-01).
     * Endpoint: GET /penilaian/SinkronisasiCP (name: penilaian.sinkronisasi)
     */
    public function sinkronisasiCp(): Response
    {
        $pkl = $this->getStudentPklWithScores();

        $savedNotes = [];
        if ($pkl) {
            $savedNotes = PenilaianDetail::where('id_pkl', $pkl->id_pkl)
                ->whereIn('id_indikator', [4, 5, 6, 7])
                ->get()
                ->pluck('catatan', 'id_indikator')
                ->toArray();
        }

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
            $cpItems = collect([4, 5, 6, 7])->map(function (int $id) use ($savedNotes) {
                return [
                    'id_indikator' => $id,
                    'nama_indikator' => 'CP ' . ($id - 3),
                    'cp_description' => self::CP_DESCRIPTIONS[$id],
                    'catatan' => $savedNotes[$id] ?? '',
                ];
            })->toArray();
        }

        return Inertia::render('Student/Penilaian/SinkronisasiCP', [
            'cpItems' => $cpItems,
        ]);
    }

    /**
     * Menyimpan / memperbarui teks Sinkronisasi CP Siswa (UC-NIL-01).
     * Endpoint: POST /penilaian/SinkronisasiCP (name: penilaian.sinkronisasi.store)
     */
    public function storeSinkronisasiCp(Request $request): RedirectResponse
    {
        $pkl = $this->getStudentPklWithScores();

        if (!$pkl) {
            throw ValidationException::withMessages([
                'cp' => 'Data penempatan PKL aktif Anda tidak ditemukan.',
            ]);
        }

        $validated = $request->validate([
            'cp_items' => ['required', 'array', 'size:4'],
            'cp_items.*.id_indikator' => ['required', 'integer', 'in:4,5,6,7', 'distinct'],
            'cp_items.*.catatan' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($pkl, $validated) {
            foreach ($validated['cp_items'] as $item) {
                $indicatorId = (int) $item['id_indikator'];

                $penilaianDetail = PenilaianDetail::firstOrNew([
                    'id_pkl' => $pkl->id_pkl,
                    'id_indikator' => $indicatorId,
                ]);

                $penilaianDetail->catatan = trim($item['catatan'] ?? '');
                $penilaianDetail->nilai = null;
                $penilaianDetail->tanggal_penilaian = now()->toDateString();

                if (!$penilaianDetail->exists) {
                    $penilaianDetail->created_at = now();
                }

                $penilaianDetail->save();
            }
        });

        return redirect()->route('penilaian.sinkronisasi')
            ->with('success', 'Sinkronisasi capaian pembelajaran berhasil disimpan.');
    }

    /**
     * Mencari record PenilaianDetail yang cocok dengan kata kunci indikator / kategori laporan.
     */
    private function findMatchingDetail(Collection $details, array $keywords, array $categoryHints = []): ?PenilaianDetail
    {
        return $details->first(function (PenilaianDetail $detail) use ($keywords, $categoryHints) {
            $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');
            $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');

            if ($indikatorName === '') {
                return false;
            }

            // Jika categoryHints diisi, pastikan cocok atau kategori bukan sikap/keterampilan/cp
            if (!empty($categoryHints)) {
                $matchesCategory = false;
                foreach ($categoryHints as $catHint) {
                    if (str_contains($kategoriName, $catHint) || str_contains($indikatorName, $catHint)) {
                        $matchesCategory = true;
                        break;
                    }
                }
                if (!$matchesCategory) {
                    return false;
                }
            }

            foreach ($keywords as $keyword) {
                if (str_contains($indikatorName, strtolower($keyword))) {
                    return true;
                }
            }

            return false;
        });
    }

    /**
     * Menampilkan halaman pemantauan Nilai Sikap / Soft Skills PKL siswa secara Read-Only (UC-NIL-02).
     * Endpoint: GET /penilaian/SoftSkills (name: penilaian.softskills)
     */
    public function softSkills(): Response
    {
        $pkl = $this->getStudentPklWithScores();

        // Ambil kategori Sikap / Soft Skills beserta daftar indikator bakunya (anti N+1)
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

        $payload = $this->buildCategoryPayload(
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

        return Inertia::render('Student/Penilaian/SoftSkills', [
            'indikatorItems' => $payload['items'],
            'kkm' => $payload['kkm'],
            'lastUpdated' => $payload['lastUpdated'],
        ]);
    }

    /**
     * Menampilkan halaman pemantauan Nilai Keterampilan PKL siswa secara Read-Only (UC-NIL-03).
     * Endpoint: GET /penilaian/Keterampilan (name: penilaian.keterampilan)
     */
    public function keterampilan(): Response
    {
        $pkl = $this->getStudentPklWithScores();

        // Ambil kategori Teknis / Keterampilan (kecualikan Non-Teknis & Keterampilan Baru)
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

                return (str_contains($kategoriName, 'keterampilan')
                    || (str_contains($kategoriName, 'teknis') && !str_contains($kategoriName, 'non-teknis')));
            }
        );

        $pembimbingDudi = $pkl?->pembimbingPerusahaan;
        $guruPembimbing = $pkl?->guru;

        if ($pembimbingDudi) {
            $pembimbing = [
                'nama' => $pembimbingDudi->nama_pembimbing,
                'jabatan' => $pembimbingDudi->jabatan ?? 'Pembimbing Perusahaan (DUDI)',
            ];
        } elseif ($guruPembimbing) {
            $pembimbing = [
                'nama' => $guruPembimbing->nama_guru,
                'jabatan' => $guruPembimbing->kaprodi ? 'Kepala Program Studi' : 'Guru Pembimbing',
            ];
        } else {
            $pembimbing = null;
        }

        $namaSiswa = Auth::user()?->siswa?->nama_lengkap
            ?? Auth::user()?->username
            ?? 'Siswa';

        return Inertia::render('Student/Penilaian/Keterampilan', [
            'indikatorItems' => $payload['items'],
            'kkm' => $payload['kkm'],
            'lastUpdated' => $payload['lastUpdated'],
            'pembimbing' => $pembimbing,
            'namaSiswa' => $namaSiswa,
        ]);
    }

    /**
     * Menampilkan halaman pemantauan Nilai Keterampilan Baru siswa secara Read-Only (UC-NIL-03).
     * Endpoint: GET /penilaian/KeterampilanBaru (name: penilaian.keterampilanbaru)
     */
    public function keterampilanBaru(): Response
    {
        $pkl = $this->getStudentPklWithScores();

        // Cari kategori khusus Keterampilan Baru / Teknis Baru (jika sudah disemai oleh Lead/Admin)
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
                $pkl,
                $kategoriBaru,
                fn (PenilaianDetail $detail, ?KategoriPenilaian $kategori) =>
                    $detail->indikator?->id_kategori === $kategori?->id_kategori
            );
        } else {
            // Cek apakah ada indikator terpisah bertema Keterampilan Baru / Teknis Baru (di luar kategori CP)
            $extraIndicators = IndikatorPenilaian::query()
                ->whereHas('kategori', fn ($q) => $q->whereRaw('LOWER(nama_kategori) NOT LIKE ?', ['%sinkronisasi cp%']))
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

                // Sertakan detail nilai Keterampilan/Teknis Baru yang memang memiliki skor angka
                return $detail->nilai !== null && (
                    str_contains($indikatorName, 'keterampilan baru')
                    || str_contains($indikatorName, 'teknis baru')
                    || str_contains($indikatorName, 'kompetensi baru')
                );
            })->values();

            $kkm = 75;
            $items = $extraIndicators->isNotEmpty()
                ? $extraIndicators->map(function (IndikatorPenilaian $indikator) use ($matchedDetails, $kkm) {
                    $detail = $matchedDetails->firstWhere('id_indikator', $indikator->id_indikator);

                    return [
                        'id' => $indikator->id_indikator,
                        'teks' => $indikator->nama_indikator,
                        'indikator' => $indikator->nama_indikator,
                        'kkm' => $kkm,
                        'nilai' => $detail?->nilai,
                        'catatan' => $detail?->catatan,
                    ];
                })->values()->all()
                : $matchedDetails->map(fn (PenilaianDetail $detail) => [
                    'id' => $detail->id_indikator ?? $detail->id_penilaian,
                    'teks' => $detail->indikator?->nama_indikator ?? '-',
                    'indikator' => $detail->indikator?->nama_indikator ?? '-',
                    'kkm' => $kkm,
                    'nilai' => $detail->nilai,
                    'catatan' => $detail->catatan,
                ])->values()->all();

            $payload = [
                'items' => $items,
                'kkm' => $kkm,
                'lastUpdated' => $this->extractLastUpdated($matchedDetails),
            ];
        }

        // Ambil uraian CP 3 (Kompetensi Teknis Baru) dari Sinkronisasi CP sebagai referensi Read-Only jika sudah diisi siswa
        $cp3Detail = $allDetails->first(function (PenilaianDetail $detail) {
            $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
            $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');

            return str_contains($kategoriName, 'sinkronisasi cp')
                && (str_contains($indikatorName, 'teknis baru') || str_contains($indikatorName, 'cp 3'));
        });

        return Inertia::render('Student/Penilaian/KeterampilanBaru', [
            'indikatorItems' => $payload['items'],
            'kkm' => $payload['kkm'],
            'lastUpdated' => $payload['lastUpdated'],
            'cpCatatan' => $cp3Detail?->catatan,
        ]);
    }

    /**
     * Menampilkan halaman pemantauan Nilai Laporan & Presentasi PKL siswa secara Read-Only (UC-NIL-04).
     * Endpoint: GET /penilaian/Laporan (name: penilaian.laporan)
     */
    public function laporan(): Response
    {
        $pkl = $this->getStudentPklWithScores();

        // Pkl -> PenilaianDetail -> IndikatorPenilaian -> KategoriPenilaian
        // Gunakan getSortedDetails agar nilai terbaru selalu muncul duluan saat ada pembaruan
        $allDetails = $this->getSortedDetails($pkl);

        // Filter agar hanya mengambil detail penilaian yang relevan dengan Analisis Usaha / Laporan / Presentasi
        $laporanDetails = $allDetails->filter(function (PenilaianDetail $detail) {
            $kategoriName = strtolower($detail->indikator?->kategori?->nama_kategori ?? '');
            $indikatorName = strtolower($detail->indikator?->nama_indikator ?? '');

            // Abaikan kategori Sinkronisasi CP (nilai null & bobot 0)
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

        // Ambil KKM secara dinamis dari KategoriPenilaian terkait (null-safe fallback ke 75)
        $kategoriLaporan = KategoriPenilaian::query()
            ->where(function ($query) {
                $query->whereRaw('LOWER(nama_kategori) LIKE ?', ['%laporan%'])
                    ->orWhereRaw('LOWER(nama_kategori) LIKE ?', ['%presentasi%']);
            })
            ->first();

        $kkm = $kategoriLaporan?->nilai_minimal ?? 75;

        // Definisi rubrik resmi Analisis Usaha (Tabel 1)
        $analisisDetail = $this->findMatchingDetail($laporanDetails, ['analisis usaha']);
        $analisisItems = [
            [
                'id' => 1,
                'no' => '01',
                'indikator' => 'Peserta didik mampu melakukan analisis usaha secara mandiri melalui pembuatan laporan dan presentasi',
                'nilai' => $analisisDetail?->nilai,
            ],
        ];

        // Definisi rubrik resmi Panduan Penilaian Laporan & Presentasi (Tabel 2)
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
            $matched = !empty($row['keywords'])
                ? $this->findMatchingDetail($laporanDetails, $row['keywords'])
                : null;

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

        // Ambil tanggal penilaian terbaru secara null-safe
        $lastUpdated = $this->extractLastUpdated($laporanDetails);

        return Inertia::render('Student/Penilaian/Laporan', [
            'analisisItems' => $analisisItems,
            'panduanItems' => $panduanItems,
            'kkm' => (int) $kkm,
            'lastUpdated' => $lastUpdated,
        ]);
    }

    /**
     * Menampilkan rekapitulasi Nilai Akhir PKL siswa (50% Sikap, 20% Keterampilan,
     * 10% Keterampilan Baru DUDI, 20% Analisis Usaha, Laporan & Presentasi) secara Read-Only.
     * Endpoint: GET /penilaian/akhir (name: penilaian.akhir)
     */
    public function nilaiAkhir(PenilaianService $penilaianService): Response
    {
        $user = Auth::user();
        $pkl = $this->getStudentPklWithScores();
        $siswa = $pkl?->pengajuanPerusahaan?->prapkl?->siswa
            ?? Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        $perusahaan = $pkl?->pengajuanPerusahaan?->perusahaan;
        $periode = $pkl?->pengajuanPerusahaan?->prapkl?->periode;

        $scores = $pkl
            ? $penilaianService->computeScoresForPkl($pkl)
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

        $gradeItems = [
            [
                'no' => '01',
                'kompetensi' => 'Nilai Soft Skill / Sikap Kerja',
                'bobot' => '50%',
                'nilai' => $scores['sikapDudi'],
            ],
            [
                'no' => '02',
                'kompetensi' => 'Nilai Keterampilan Teknis (Hard Skill)',
                'bobot' => '20%',
                'nilai' => $scores['teknisDudi'],
            ],
            [
                'no' => '03',
                'kompetensi' => 'Nilai Keterampilan Baru (DUDI)',
                'bobot' => '10%',
                'nilai' => $scores['keterampilanBaruDudi'],
            ],
            [
                'no' => '04',
                'kompetensi' => 'Analisis Usaha, Laporan PKL & Presentasi',
                'bobot' => '20%',
                'nilai' => $scores['laporanPresentasi'],
            ],
        ];

        $pembimbingDudi = $pkl?->pembimbingPerusahaan;
        $kaprodi = $pkl?->nilaiAkhir?->kaprodi;
        $guruPembimbing = $pkl?->guru;

        return Inertia::render('Student/Penilaian/NilaiAkhir', [
            'studentInfo' => [
                'nama' => $siswa?->nama_lengkap ?? $user->username,
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'jurusan' => $siswa?->jurusan?->nama_jurusan ?? '-',
                'tahunAjaran' => $periode?->tahun_ajaran ?? '2026/2027',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
            ],
            'gradeItems' => $gradeItems,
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
        ]);
    }
}