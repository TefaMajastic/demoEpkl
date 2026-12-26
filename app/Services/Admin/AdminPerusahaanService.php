<?php

namespace App\Services\Admin;

use App\Models\AdminActivityLog;
use App\Models\Guru;
use App\Models\PembimbingPerusahaan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\User;
use App\Services\AbsensiService;
use App\Services\Dudi\DudiAccessService;
use App\Support\InputSanitizer;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Menyusun data daftar perusahaan mitra, sebaran siswa Top 5, kelengkapan data bulk,
 * CRUD perusahaan mitra, serta pengelompokan siswa per pasangan pembimbing.
 */
class AdminPerusahaanService
{
    public function __construct(
        private readonly AdminActivityLogger $activityLogger,
        private readonly DudiAccessService $dudiAccessService,
    ) {
    }
    /**
     * @return array<string, mixed>
     */
    public function buildIndexPayload(): array
    {
        $companies = Perusahaan::with([
            'pembimbingPerusahaan',
            'pengajuan.pkl.guru',
            'pengajuan.pkl.pembimbingPerusahaan',
        ])
            ->orderBy('nama_perusahaan')
            ->get();

        $allPkls = Pkl::with(['pengajuanPerusahaan.perusahaan', 'guru', 'pembimbingPerusahaan'])->get();
        $totalSiswaPkl = $allPkls->count();

        $withMentorAndGuru = $allPkls->filter(fn (Pkl $p) => $p->id_guru !== null && $p->id_pembimbing !== null)->count();
        $missingMentor = $allPkls->filter(fn (Pkl $p) => $p->id_pembimbing === null)->count();
        $missingGuruOrCompany = max(0, $totalSiswaPkl - $withMentorAndGuru - $missingMentor);

        $pct = fn (int $count): int => $totalSiswaPkl > 0 ? (int) round(($count / $totalSiswaPkl) * 100) : 0;

        $rows = $companies->map(function (Perusahaan $company) {
            $pkls = $company->pengajuan
                ->pluck('pkl')
                ->filter()
                ->values();

            $mentorNames = $pkls->map(fn (Pkl $p) => $p->pembimbingPerusahaan?->nama_pembimbing)
                ->concat($company->pembimbingPerusahaan->pluck('nama_pembimbing'))
                ->filter()
                ->unique()
                ->values();

            $guruNames = $pkls->map(fn (Pkl $p) => $p->guru?->nama_guru)
                ->filter()
                ->unique()
                ->values();

            return [
                'id_perusahaan' => (int) $company->id_perusahaan,
                'kode' => sprintf('PR-%03d', $company->id_perusahaan),
                'nama_perusahaan' => $company->nama_perusahaan,
                'alamat_perusahaan' => $company->alamat_perusahaan ?? '',
                'bidang_usaha' => $company->bidang_usaha ?: 'Industri Mitra',
                'kota' => $company->kota ?: '-',
                'kota_raw' => $company->kota ?? '',
                'kode_pos' => $company->kode_pos ?? '',
                'nomor_telepon' => $company->nomor_telepon ?? '',
                'email' => $company->email ?? '',
                'website' => $company->website ?? '',
                'nama_pimpinan_perusahaan' => $company->nama_pimpinan_perusahaan ?? '',
                'jabatan_pimpinan' => $company->jabatan_pimpinan ?? '',
                'kuota_maksimal' => $company->kuota_maksimal,
                'radius_absensi' => $company->radius_absensi ?? 100,
                'latitude' => $company->latitude !== null ? (float) $company->latitude : null,
                'longitude' => $company->longitude !== null ? (float) $company->longitude : null,
                'usulan_koordinat_status' => $company->usulan_koordinat_status,
                'status_kerjasama' => $company->status_kerjasama ?? 'Aktif',
                'is_active' => (bool) $company->is_active,
                'mentors' => $mentorNames->all(),
                'mentor_count' => $mentorNames->count(),
                'gurus' => $guruNames->all(),
                'guru_count' => $guruNames->count(),
                'siswa_count' => $pkls->count(),
            ];
        })->values();

        $topCompanies = $rows
            ->sortByDesc('siswa_count')
            ->take(5)
            ->map(fn (array $c) => [
                'id_perusahaan' => $c['id_perusahaan'],
                'nama_perusahaan' => $c['nama_perusahaan'],
                'siswa_count' => $c['siswa_count'],
            ])
            ->values()
            ->all();

        $bidangOptions = $rows->pluck('bidang_usaha')->filter()->unique()->sort()->values()->all();

        return [
            'lastSyncLabel' => $this->resolveLastSyncLabel(),
            'stats' => [
                'totalPerusahaan' => $companies->where('is_active', true)->count(),
                'totalSiswaPkl' => $totalSiswaPkl,
                'totalPembimbingPerusahaan' => PembimbingPerusahaan::count(),
                'totalPembimbingSekolah' => Guru::whereRaw("LOWER(COALESCE(status, 'aktif')) = 'aktif'")->count(),
            ],
            'topCompanies' => $topCompanies,
            'completeness' => [
                'tervalidasi' => $pct($withMentorAndGuru),
                'menungguPembimbing' => $pct($missingMentor),
                'belumLengkap' => $pct($missingGuruOrCompany),
            ],
            'bidangOptions' => $bidangOptions,
            'companies' => $rows->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, ?User $admin): Perusahaan
    {
        $cleanName = InputSanitizer::cleanWhitespace($data['nama_perusahaan']);
        $targetKey = InputSanitizer::normalizeMasterKey($cleanName);
        foreach (Perusahaan::query()->get(['nama_perusahaan']) as $existing) {
            if (InputSanitizer::normalizeMasterKey($existing->nama_perusahaan) === $targetKey) {
                throw ValidationException::withMessages([
                    'nama_perusahaan' => "Perusahaan '{$existing->nama_perusahaan}' sudah terdaftar di data master.",
                ]);
            }
        }

        $hasCoords = isset($data['latitude'], $data['longitude'])
            && $data['latitude'] !== null && $data['latitude'] !== ''
            && $data['longitude'] !== null && $data['longitude'] !== '';

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => $cleanName,
            'alamat_perusahaan' => InputSanitizer::cleanWhitespace($data['alamat_perusahaan'] ?? '') ?: null,
            'kota' => InputSanitizer::cleanWhitespace($data['kota'] ?? '') ?: null,
            'kode_pos' => InputSanitizer::cleanWhitespace($data['kode_pos'] ?? '') ?: null,
            'nomor_telepon' => InputSanitizer::cleanPhone($data['nomor_telepon'] ?? ''),
            'email' => InputSanitizer::cleanWhitespace($data['email'] ?? '') ?: null,
            'website' => InputSanitizer::cleanWhitespace($data['website'] ?? '') ?: null,
            'bidang_usaha' => InputSanitizer::cleanWhitespace($data['bidang_usaha'] ?? '') ?: 'Industri Mitra PKL',
            'nama_pimpinan_perusahaan' => InputSanitizer::cleanWhitespace($data['nama_pimpinan_perusahaan'] ?? '') ?: null,
            'jabatan_pimpinan' => InputSanitizer::cleanWhitespace($data['jabatan_pimpinan'] ?? '') ?: null,
            'kuota_maksimal' => isset($data['kuota_maksimal']) && $data['kuota_maksimal'] !== '' ? (int) $data['kuota_maksimal'] : null,
            'radius_absensi' => isset($data['radius_absensi']) && $data['radius_absensi'] !== '' ? (int) $data['radius_absensi'] : 100,
            'latitude' => $hasCoords ? (float) $data['latitude'] : null,
            'longitude' => $hasCoords ? (float) $data['longitude'] : null,
            'koordinat_confirmed_at' => $hasCoords ? now() : null,
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $this->activityLogger->log(
            $admin,
            "Perusahaan mitra baru ditambahkan: {$perusahaan->nama_perusahaan}.",
            ($perusahaan->kota ?: '-') . ' • Master Perusahaan'
        );

        return $perusahaan;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Perusahaan $perusahaan, array $data, ?User $admin): Perusahaan
    {
        $payload = [
            'nama_perusahaan' => InputSanitizer::cleanWhitespace($data['nama_perusahaan']),
            'alamat_perusahaan' => InputSanitizer::cleanWhitespace($data['alamat_perusahaan'] ?? '') ?: null,
            'kota' => InputSanitizer::cleanWhitespace($data['kota'] ?? '') ?: null,
            'kode_pos' => InputSanitizer::cleanWhitespace($data['kode_pos'] ?? '') ?: null,
            'nomor_telepon' => InputSanitizer::cleanPhone($data['nomor_telepon'] ?? ''),
            'email' => InputSanitizer::cleanWhitespace($data['email'] ?? '') ?: null,
            'website' => InputSanitizer::cleanWhitespace($data['website'] ?? '') ?: null,
            'bidang_usaha' => InputSanitizer::cleanWhitespace($data['bidang_usaha'] ?? '') ?: 'Industri Mitra PKL',
            'nama_pimpinan_perusahaan' => InputSanitizer::cleanWhitespace($data['nama_pimpinan_perusahaan'] ?? '') ?: null,
            'jabatan_pimpinan' => InputSanitizer::cleanWhitespace($data['jabatan_pimpinan'] ?? '') ?: null,
            'kuota_maksimal' => isset($data['kuota_maksimal']) && $data['kuota_maksimal'] !== '' ? (int) $data['kuota_maksimal'] : null,
            'radius_absensi' => isset($data['radius_absensi']) && $data['radius_absensi'] !== '' ? (int) $data['radius_absensi'] : 100,
        ];

        $hasCoords = array_key_exists('latitude', $data) && array_key_exists('longitude', $data)
            && $data['latitude'] !== null && $data['latitude'] !== ''
            && $data['longitude'] !== null && $data['longitude'] !== '';

        if ($hasCoords) {
            $payload['latitude'] = (float) $data['latitude'];
            $payload['longitude'] = (float) $data['longitude'];
            $payload['koordinat_confirmed_at'] = now();
            if ($perusahaan->usulan_koordinat_status === 'pending') {
                $payload['usulan_koordinat_status'] = 'approved';
            }
        }

        $perusahaan->update($payload);

        $this->activityLogger->log(
            $admin,
            "Data perusahaan diperbarui: {$perusahaan->nama_perusahaan}.",
            ($perusahaan->kota ?: '-') . ' • Master Perusahaan'
        );

        return $perusahaan;
    }

    public function toggleActive(Perusahaan $perusahaan, ?User $admin): Perusahaan
    {
        $next = ! (bool) $perusahaan->is_active;
        $perusahaan->update([
            'is_active' => $next,
            'status_kerjasama' => $next ? 'Aktif' : 'Nonaktif',
        ]);

        $this->activityLogger->log(
            $admin,
            'Status perusahaan ' . ($next ? 'diaktifkan' : 'dinonaktifkan') . ": {$perusahaan->nama_perusahaan}.",
            'Master Perusahaan'
        );

        return $perusahaan;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDetailPayload(Perusahaan $perusahaan): array
    {
        $pkls = Pkl::with([
            'guru.jurusan',
            'pembimbingPerusahaan',
            'pengajuanPerusahaan.prapkl.siswa.jurusan',
        ])
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $perusahaan->id_perusahaan))
            ->orderBy('id_pkl')
            ->get();

        $groups = $pkls
            ->groupBy(fn (Pkl $p) => ($p->id_pembimbing ?: 0) . ':' . ($p->id_guru ?: 0))
            ->map(function (Collection $groupPkls, string $groupKey) {
                $sample = $groupPkls->first();
                $mentor = $sample?->pembimbingPerusahaan;
                $guru = $sample?->guru;

                return [
                    'group_key' => $groupKey,
                    'id_pembimbing' => $mentor?->id_pembimbing ? (int) $mentor->id_pembimbing : null,
                    'pembimbing_nama' => $mentor?->nama_pembimbing ?? 'Belum ditetapkan',
                    'pembimbing_jabatan' => $mentor?->jabatan ?: 'Pembimbing Industri',
                    'id_guru' => $guru?->id_guru ? (int) $guru->id_guru : null,
                    'guru_nama' => $guru?->nama_guru ?? 'Belum ditetapkan',
                    'guru_jurusan' => $guru?->jurusan?->kode_jurusan ? ('Produktif ' . $guru->jurusan->kode_jurusan) : 'Guru Pembimbing',
                    'students' => $groupPkls->map(function (Pkl $pkl) {
                        $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
                        $statusRaw = strtolower(trim((string) ($pkl->status ?? 'aktif')));

                        return [
                            'id_pkl' => (int) $pkl->id_pkl,
                            'nis' => $siswa?->nis ?? '-',
                            'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                            'kelas_jurusan' => trim(($siswa?->kelas_siswa ?? '') ?: ($siswa?->jurusan?->kode_jurusan ?? '-')),
                            'divisi' => $siswa?->jurusan?->nama_jurusan ?? '-',
                            'status_label' => match ($statusRaw) {
                                'selesai' => 'Selesai',
                                'gugur' => 'Tidak Lulus',
                                default => 'Aktif PKL',
                            },
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        $mentorOptions = $pkls->map(fn (Pkl $p) => $p->pembimbingPerusahaan?->nama_pembimbing)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $guruOptions = $pkls->map(fn (Pkl $p) => $p->guru?->nama_guru)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $picLabel = $perusahaan->nama_pimpinan_perusahaan
            ? trim($perusahaan->nama_pimpinan_perusahaan . ($perusahaan->jabatan_pimpinan ? " ({$perusahaan->jabatan_pimpinan})" : ''))
            : null;

        return [
            'lastSyncLabel' => $this->resolveLastSyncLabel(),
            'perusahaan' => [
                'id_perusahaan' => (int) $perusahaan->id_perusahaan,
                'kode' => sprintf('PR-%03d', $perusahaan->id_perusahaan),
                'nama_perusahaan' => $perusahaan->nama_perusahaan,
                'bidang_usaha' => $perusahaan->bidang_usaha ?: 'Industri Mitra',
                'alamat' => $perusahaan->alamat_perusahaan ?: 'Alamat belum tercatat',
                'kota' => $perusahaan->kota ?: '',
                'pic' => $picLabel,
                'is_active' => (bool) $perusahaan->is_active,
            ],
            'stats' => [
                'totalSiswa' => $pkls->count(),
                'totalMentor' => count($mentorOptions),
                'totalGuru' => count($guruOptions),
            ],
            'mentorOptions' => $mentorOptions,
            'guruOptions' => $guruOptions,
            'groups' => $groups,
            'dudiAccess' => $this->dudiAccessService->buildAccessSummary($perusahaan),
        ];
    }

    private function resolveLastSyncLabel(): string
    {
        $lastBulkLog = AdminActivityLog::query()
            ->where('aktivitas', 'like', '%Bulk upload%')
            ->orderByDesc('created_at')
            ->value('created_at');

        $timestamp = $lastBulkLog ?? Perusahaan::max('updated_at');
        if (! $timestamp) {
            return 'Belum ada sinkronisasi';
        }

        return Carbon::parse($timestamp)
            ->timezone(AbsensiService::TIMEZONE)
            ->locale('id')
            ->translatedFormat('d M Y');
    }
}
