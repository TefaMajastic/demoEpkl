<?php

namespace App\Services\Dudi;

use App\Models\Absensi;
use App\Models\File;
use App\Models\JurnalHarian;
use App\Models\PembimbingPerusahaan;
use App\Models\Pkl;
use App\Models\User;
use App\Services\AbsensiService;
use App\Services\JurnalService;
use App\Services\Storage\S3UrlResolver;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola operasional harian Portal DUDI: scoping berbasis perusahaan, ringkasan dashboard,
 * paraf jurnal PNG (satuan & massal dengan timestamps=false), presensi & anomali,
 * serta konfirmasi jadwal hari kerja & titik GPS perusahaan.
 */
class DudiPortalService
{
    public const SIGNATURE_PREFIX = 'dudi-signatures/';

    public const JURNAL_PARAF_PREFIX = 'paraf-jurnal/';

    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly S3UrlResolver $s3UrlResolver,
        private readonly DudiGradingService $gradingService,
    ) {
    }

    public function resolveMentor(?User $user): ?PembimbingPerusahaan
    {
        if (! $user) {
            return null;
        }

        return PembimbingPerusahaan::with(['perusahaan.pengusulKoordinatSiswa', 'signatureFile'])
            ->where('id_user', $user->id_user)
            ->first();
    }

    /**
     * Mengambil seluruh PKL aktif/berjalan pada perusahaan mentor ini.
     *
     * @return Collection<int, Pkl>
     */
    public function getCompanyPkls(PembimbingPerusahaan $mentor): Collection
    {
        return Pkl::with([
            'guru',
            'pembimbingPerusahaan',
            'pengajuanPerusahaan.perusahaan',
            'pengajuanPerusahaan.prapkl.siswa.jurusan',
            'pengajuanPerusahaan.prapkl.periode',
            'jurnalHarian.files',
            'absensi.files',
            'penilaianDetail.indikator.kategori',
            'nilaiAkhir.files',
            'nilaiAkhir.kaprodi',
        ])
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $mentor->id_perusahaan))
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn(DB::raw('LOWER(status)'), ['gugur', 'dibatalkan']))
            ->orderByDesc('id_pkl')
            ->get();
    }

    public function canAccessPkl(PembimbingPerusahaan $mentor, Pkl $pkl): bool
    {
        $pkl->loadMissing('pengajuanPerusahaan');

        return (int) $pkl->pengajuanPerusahaan?->id_perusahaan === (int) $mentor->id_perusahaan;
    }

    /**
     * @return array{pendingJurnalCount: int}
     */
    public function buildNavBadges(User $user): array
    {
        $mentor = $this->resolveMentor($user);
        if (! $mentor) {
            return ['pendingJurnalCount' => 0];
        }

        $pklIds = Pkl::query()
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $mentor->id_perusahaan))
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn(DB::raw('LOWER(status)'), ['gugur', 'dibatalkan']))
            ->pluck('id_pkl');

        $pending = $pklIds->isEmpty()
            ? 0
            : JurnalHarian::query()
                ->whereIn('id_pkl', $pklIds)
                ->whereRaw("LOWER(COALESCE(status, 'pending')) = 'pending'")
                ->count();

        return ['pendingJurnalCount' => $pending];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDashboardPayload(PembimbingPerusahaan $mentor): array
    {
        $pkls = $this->getCompanyPkls($mentor);
        $perusahaan = $mentor->perusahaan;

        $pendingJurnalCount = 0;
        $pendingSchedules = [];

        foreach ($pkls as $pkl) {
            $pendingJurnalCount += ($pkl->jurnalHarian ?? collect())
                ->filter(fn (JurnalHarian $j) => ! JurnalService::isVerifiedStatus($j->status) && ! JurnalService::isRejectedStatus($j->status))
                ->count();

            if ($pkl->jadwal_kerja_confirmed_by_dudi === null) {
                $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
                $pendingSchedules[] = [
                    'id_pkl' => (int) $pkl->id_pkl,
                    'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                    'kelas' => $siswa?->kelas_siswa ?? '-',
                    'work_days' => $pkl->getEffectiveWorkDays(),
                    'work_days_label' => $pkl->formatWorkDaysLabel(),
                    'jam_masuk' => $pkl->jam_masuk_jadwal,
                    'jam_pulang' => $pkl->jam_pulang_jadwal,
                    'is_set_by_student' => $pkl->hasConfiguredWorkSchedule(),
                ];
            }
        }

        $gradingList = $this->gradingService->buildGradingList($pkls);
        $gradedCount = collect($gradingList)->where('dudi_complete', true)->count();

        $pendingGps = null;
        if ($perusahaan && $perusahaan->usulan_koordinat_status === 'pending' && $perusahaan->usulan_latitude !== null && $perusahaan->usulan_longitude !== null) {
            $lat = (float) $perusahaan->usulan_latitude;
            $lng = (float) $perusahaan->usulan_longitude;
            $pendingGps = [
                'nama_perusahaan' => $perusahaan->nama_perusahaan,
                'latitude' => $lat,
                'longitude' => $lng,
                'nama_pengusul' => $perusahaan->pengusulKoordinatSiswa?->nama_lengkap ?? 'Siswa PKL',
                'google_maps_url' => "https://www.google.com/maps?q={$lat},{$lng}",
            ];
        }

        return [
            'mentor' => [
                'id_pembimbing' => (int) $mentor->id_pembimbing,
                'nama_pembimbing' => $mentor->nama_pembimbing,
                'jabatan' => $mentor->jabatan ?: 'Pembimbing Industri',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra',
                'has_saved_signature' => $mentor->signatureFile !== null,
                'has_pin' => $mentor->hasPin(),
            ],
            'stats' => [
                'totalSiswa' => $pkls->count(),
                'pendingJurnal' => $pendingJurnalCount,
                'gradedSiswa' => $gradedCount,
                'ungradedSiswa' => max(0, $pkls->count() - $gradedCount),
                'pendingScheduleCount' => count($pendingSchedules),
            ],
            'pendingSchedules' => $pendingSchedules,
            'pendingGps' => $pendingGps,
            'students' => $gradingList,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildJurnalPayload(PembimbingPerusahaan $mentor): array
    {
        $pkls = $this->getCompanyPkls($mentor);
        $pklMap = $pkls->keyBy('id_pkl');

        $items = $pkls->isEmpty()
            ? []
            : JurnalHarian::with('files')
                ->whereIn('id_pkl', $pkls->pluck('id_pkl'))
                ->orderByDesc('tanggal')
                ->orderByDesc('id_jurnal')
                ->get()
                ->map(function (JurnalHarian $j) use ($pklMap) {
                    /** @var Pkl|null $pkl */
                    $pkl = $pklMap->get($j->id_pkl);
                    $siswa = $pkl?->pengajuanPerusahaan?->prapkl?->siswa;
                    $parafFile = ($j->files ?? collect())->sortByDesc('id_file')->first();

                    return [
                        'id_jurnal' => (int) $j->id_jurnal,
                        'id_pkl' => (int) $j->id_pkl,
                        'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                        'kelas' => $siswa?->kelas_siswa ?? '-',
                        'tanggal_iso' => $j->tanggal ? Carbon::parse($j->tanggal)->toDateString() : '',
                        'tanggal_label' => $j->tanggal
                            ? Carbon::parse($j->tanggal)->locale('id')->translatedFormat('l, d M Y')
                            : '-',
                        'kegiatan' => $j->kegiatan ?? '',
                        'catatan' => $j->catatan ?? '',
                        'status_raw' => strtolower(trim((string) ($j->status ?? 'pending'))),
                        'status_label' => JurnalService::mapGuruParafStatus($j->status),
                        'is_verified' => JurnalService::isVerifiedStatus($j->status),
                        'is_rejected' => JurnalService::isRejectedStatus($j->status),
                        'is_edited' => JurnalService::isEdited($j),
                        'paraf_url' => $parafFile ? $this->s3UrlResolver->resolveFileUrl($parafFile) : null,
                    ];
                })
                ->values()
                ->all();

        $studentOptions = $pkls->map(fn (Pkl $p) => $p->pengajuanPerusahaan?->prapkl?->siswa?->nama_lengkap)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'items' => $items,
            'studentOptions' => $studentOptions,
            'savedSignatureUrl' => $mentor->signatureFile
                ? $this->s3UrlResolver->resolveFileUrl($mentor->signatureFile)
                : null,
        ];
    }

    /**
     * Menyimpan tanda tangan default pembimbing (PNG murni) agar paraf selanjutnya cukup 1-klik.
     */
    public function saveDefaultSignature(PembimbingPerusahaan $mentor, string $base64Png, User $user): File
    {
        $pngBinary = $this->decodePngDataUrl($base64Png);
        $diskName = $this->absensiService->resolveStorageDisk();
        $disk = Storage::disk($diskName);

        $path = self::SIGNATURE_PREFIX . "mentor_{$mentor->id_pembimbing}_" . now()->format('YmdHis') . '.png';
        $disk->put($path, $pngBinary, 'public');

        $oldFiles = File::query()
            ->where('reference_type', PembimbingPerusahaan::class)
            ->where('reference_id', $mentor->id_pembimbing)
            ->get();

        $file = File::create([
            'reference_type' => PembimbingPerusahaan::class,
            'reference_id' => $mentor->id_pembimbing,
            'path' => $path,
            'storage_disk' => $diskName,
            'ori_name' => "paraf_pembimbing_{$mentor->id_pembimbing}.png",
            'stored_name' => basename($path),
            'mime_type' => 'image/png',
            'size' => strlen($pngBinary),
            'uploaded_by' => $user->id_user,
        ]);

        foreach ($oldFiles as $old) {
            if (! empty($old->path) && Storage::disk($old->storage_disk ?: 'public')->exists($old->path)) {
                Storage::disk($old->storage_disk ?: 'public')->delete($old->path);
            }
            $old->delete();
        }

        return $file;
    }

    /**
     * Memaraf satu atau beberapa jurnal sekaligus (batch) memakai canvas PNG baru atau paraf tersimpan.
     * Menjaga `jurnal_harian.updated_at` tetap utuh (`timestamps = false`) sesuai aturan bisnis Obsidian.
     *
     * @param  array<int, int>  $jurnalIds
     */
    public function parafJurnals(
        PembimbingPerusahaan $mentor,
        array $jurnalIds,
        ?string $base64Png,
        bool $saveAsDefault,
        User $user
    ): int {
        $pngBinary = null;

        if ($base64Png !== null && trim($base64Png) !== '') {
            $pngBinary = $this->decodePngDataUrl($base64Png);
            if ($saveAsDefault || $mentor->signatureFile === null) {
                $this->saveDefaultSignature($mentor, $base64Png, $user);
            }
        } elseif ($mentor->signatureFile && ! empty($mentor->signatureFile->path)) {
            $sigDisk = $mentor->signatureFile->storage_disk ?: 'public';
            if (Storage::disk($sigDisk)->exists($mentor->signatureFile->path)) {
                $pngBinary = Storage::disk($sigDisk)->get($mentor->signatureFile->path);
            }
        }

        if (! $pngBinary) {
            throw ValidationException::withMessages([
                'signature' => 'Silakan buat tanda tangan terlebih dahulu di kanvas paraf.',
            ]);
        }

        $companyPklIds = Pkl::query()
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $mentor->id_perusahaan))
            ->pluck('id_pkl');

        $jurnals = JurnalHarian::query()
            ->whereIn('id_jurnal', $jurnalIds)
            ->whereIn('id_pkl', $companyPklIds)
            ->get();

        if ($jurnals->isEmpty()) {
            throw ValidationException::withMessages([
                'jurnal_ids' => 'Tidak ada jurnal valid yang dipilih.',
            ]);
        }

        $diskName = $this->absensiService->resolveStorageDisk();
        $disk = Storage::disk($diskName);
        $count = 0;

        DB::transaction(function () use ($jurnals, $pngBinary, $diskName, $disk, $user, &$count) {
            foreach ($jurnals as $jurnal) {
                $path = self::JURNAL_PARAF_PREFIX . "pkl_{$jurnal->id_pkl}/jurnal_{$jurnal->id_jurnal}_" . now()->format('YmdHis') . '.png';
                $disk->put($path, $pngBinary, 'public');

                File::query()
                    ->where('reference_type', JurnalHarian::class)
                    ->where('reference_id', $jurnal->id_jurnal)
                    ->delete();

                File::create([
                    'reference_type' => JurnalHarian::class,
                    'reference_id' => $jurnal->id_jurnal,
                    'path' => $path,
                    'storage_disk' => $diskName,
                    'ori_name' => "paraf_jurnal_{$jurnal->id_jurnal}.png",
                    'stored_name' => basename($path),
                    'mime_type' => 'image/png',
                    'size' => strlen($pngBinary),
                    'uploaded_by' => $user->id_user,
                ]);

                // Wajib timestamps=false agar updated_at tidak bergeser & tidak memicu watermark "Telah Diedit"
                $jurnal->timestamps = false;
                $jurnal->status = 'approved';
                $jurnal->save();
                $count++;
            }
        });

        return $count;
    }

    public function requestJurnalRevision(PembimbingPerusahaan $mentor, JurnalHarian $jurnal, string $catatan): void
    {
        $jurnal->loadMissing('pkl.pengajuanPerusahaan');
        if (! $jurnal->pkl || ! $this->canAccessPkl($mentor, $jurnal->pkl)) {
            abort(403, 'Jurnal ini bukan milik siswa di perusahaan Anda.');
        }

        $jurnal->timestamps = false;
        $jurnal->status = 'rejected';
        $jurnal->catatan = '[Catatan Pembimbing DUDI] ' . trim($catatan);
        $jurnal->save();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildPresensiPayload(PembimbingPerusahaan $mentor): array
    {
        $pkls = $this->getCompanyPkls($mentor);
        $pklMap = $pkls->keyBy('id_pkl');

        $rows = $pkls->isEmpty()
            ? []
            : Absensi::with('files')
                ->whereIn('id_pkl', $pkls->pluck('id_pkl'))
                ->orderByDesc('tanggal')
                ->orderByDesc('id_absensi')
                ->limit(150)
                ->get()
                ->map(function (Absensi $a) use ($pklMap) {
                    /** @var Pkl|null $pkl */
                    $pkl = $pklMap->get($a->id_pkl);
                    $siswa = $pkl?->pengajuanPerusahaan?->prapkl?->siswa;
                    $photoFile = ($a->files ?? collect())->first();

                    return [
                        'id_absensi' => (int) $a->id_absensi,
                        'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                        'kelas' => $siswa?->kelas_siswa ?? '-',
                        'tanggal_label' => $a->tanggal
                            ? Carbon::parse($a->tanggal)->locale('id')->translatedFormat('d M Y')
                            : '-',
                        'jam_datang' => $a->jam_datang ? substr((string) $a->jam_datang, 0, 5) : '-',
                        'jam_pulang' => $a->jam_pulang ? substr((string) $a->jam_pulang, 0, 5) : '-',
                        'status' => ucfirst(strtolower(trim((string) ($a->status ?? '-')))),
                        'keterangan' => $a->keterangan ?? '',
                        'foto_url' => $photoFile ? $this->s3UrlResolver->resolveFileUrl($photoFile) : null,
                    ];
                })
                ->values()
                ->all();

        $studentOptions = $pkls->map(fn (Pkl $p) => $p->pengajuanPerusahaan?->prapkl?->siswa?->nama_lengkap)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        return [
            'rows' => $rows,
            'studentOptions' => $studentOptions,
        ];
    }

    public function recordPresensiAnomaly(PembimbingPerusahaan $mentor, Absensi $absensi, string $catatan, bool $markAsAlpa): void
    {
        $absensi->loadMissing('pkl.pengajuanPerusahaan');
        if (! $absensi->pkl || ! $this->canAccessPkl($mentor, $absensi->pkl)) {
            abort(403, 'Presensi ini bukan milik siswa di perusahaan Anda.');
        }

        $tag = '[Anomali DUDI] ' . trim($catatan);
        $existing = trim((string) ($absensi->keterangan ?? ''));
        $mergedNote = $existing !== '' ? "{$existing} | {$tag}" : $tag;

        $update = ['keterangan' => $mergedNote];
        if ($markAsAlpa) {
            $update['status'] = 'Alpa';
        }

        $absensi->update($update);
    }

    /**
     * @param  array<int, int>|null  $overrideDays
     */
    public function confirmStudentSchedule(
        PembimbingPerusahaan $mentor,
        Pkl $pkl,
        ?array $overrideDays = null,
        ?string $jamMasuk = null,
        ?string $jamPulang = null
    ): void {
        if (! $this->canAccessPkl($mentor, $pkl)) {
            abort(403, 'Siswa ini tidak terdaftar di perusahaan Anda.');
        }

        $update = [
            'jadwal_kerja_confirmed_by_dudi' => $mentor->id_pembimbing,
            'jadwal_kerja_set_at' => $pkl->jadwal_kerja_set_at ?? now(),
        ];

        if ($overrideDays !== null && $overrideDays !== []) {
            $clean = array_values(array_unique(array_map('intval', $overrideDays)));
            sort($clean);
            $update['hari_kerja'] = $clean;
        }
        if ($jamMasuk !== null) {
            $update['jam_masuk_jadwal'] = $jamMasuk !== '' ? $jamMasuk : null;
        }
        if ($jamPulang !== null) {
            $update['jam_pulang_jadwal'] = $jamPulang !== '' ? $jamPulang : null;
        }

        $pkl->update($update);
    }

    public function confirmCompanyGps(PembimbingPerusahaan $mentor, string $keputusan, ?string $catatan = null): void
    {
        $perusahaan = $mentor->perusahaan;
        if (! $perusahaan) {
            abort(404);
        }

        if ($keputusan === 'approved') {
            if ($perusahaan->usulan_latitude === null || $perusahaan->usulan_longitude === null) {
                throw ValidationException::withMessages([
                    'gps' => 'Usulan koordinat GPS belum tersedia.',
                ]);
            }

            $perusahaan->update([
                'latitude' => $perusahaan->usulan_latitude,
                'longitude' => $perusahaan->usulan_longitude,
                'usulan_koordinat_status' => 'approved',
                'usulan_koordinat_catatan' => null,
                'koordinat_confirmed_by_dudi' => $mentor->id_pembimbing,
                'koordinat_confirmed_at' => now(),
            ]);

            return;
        }

        $perusahaan->update([
            'usulan_koordinat_status' => 'rejected',
            'usulan_koordinat_catatan' => trim((string) ($catatan ?? '')) ?: 'Titik GPS ditolak Pembimbing Industri. Silakan ajukan ulang di lokasi.',
        ]);
    }

    private function decodePngDataUrl(string $dataUrl): string
    {
        if (! preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=\r\n]+)$/', trim($dataUrl), $matches)) {
            throw ValidationException::withMessages([
                'signature' => 'Format tanda tangan tidak valid (wajib PNG).',
            ]);
        }

        $binary = base64_decode($matches[1], true);
        if ($binary === false || strlen($binary) < 64) {
            throw ValidationException::withMessages([
                'signature' => 'Gambar tanda tangan kosong atau rusak.',
            ]);
        }

        return $binary;
    }
}
