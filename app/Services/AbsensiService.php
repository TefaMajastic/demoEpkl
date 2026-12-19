<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\File;
use App\Models\Guru;
use App\Models\PengajuanPerusahaan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Shared helper service for Presensi (Siswa & Guru) so geofencing,
 * MinIO/S3 file resolution, today's state, and multi-day izin grouping stay consistent.
 */
class AbsensiService
{
    public const DEFAULT_RADIUS_METERS = 100;
    public const TIMEZONE = 'Asia/Jakarta';

    public const PATH_PREFIX_DATANG = 'absensi-datang/';
    public const PATH_PREFIX_PULANG = 'absensi-pulang/';
    public const PATH_PREFIX_IZIN = 'surat-izin/';

    public function resolveStudentActivePkl(?User $user): ?Pkl
    {
        if (!$user || !$user->hasRole('siswa')) {
            return null;
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return null;
        }

        $pengajuan = PengajuanPerusahaan::with(['pkl.pengajuanPerusahaan.perusahaan'])
            ->whereHas('prapkl', fn ($q) => $q->where('id_siswa', $siswa->id_siswa))
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        $pkl = $pengajuan?->pkl;

        if (!$pkl) {
            $pkl = Pkl::with(['pengajuanPerusahaan.perusahaan'])
                ->whereHas('pengajuanPerusahaan.prapkl', fn ($q) => $q->where('id_siswa', $siswa->id_siswa))
                ->latest('id_pkl')
                ->first();
        }

        return $pkl;
    }

    public function resolveCurrentGuru(?User $user): ?Guru
    {
        if (!$user) {
            return null;
        }

        return Guru::where('id_user', $user->id_user)->first();
    }

    public function resolveRadiusMeters(?Perusahaan $perusahaan): int
    {
        if ($perusahaan && (int) $perusahaan->radius_absensi > 0) {
            return (int) $perusahaan->radius_absensi;
        }

        return self::DEFAULT_RADIUS_METERS;
    }

    /**
     * Haversine great-circle distance between two WGS84 coordinates in meters.
     */
    public function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusMeters = 6371000.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        $c = 2 * asin(min(1.0, sqrt($a)));

        return $earthRadiusMeters * $c;
    }

    public function resolveStorageDisk(): string
    {
        if (config('filesystems.default') === 'public') {
            return 'public';
        }

        $s3Config = config('filesystems.disks.s3', []);

        if (!empty($s3Config['key']) && !empty($s3Config['secret']) && !empty($s3Config['bucket'])) {
            return 's3';
        }

        return 'public';
    }

    public function resolveFileUrl(?File $file): ?string
    {
        if (!$file || empty($file->path)) {
            return null;
        }

        $disk = $file->storage_disk ?: 'public';

        return $this->resolvePathUrl($disk, $file->path);
    }

    /**
     * Resolve public/temporary download URL without assuming localhost:9000 outside Docker MinIO.
     */
    public function resolvePathUrl(string $disk, string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        if ($disk === 's3') {
            $diskConfig = config('filesystems.disks.s3', []);
            $publicEndpoint = trim((string) ($diskConfig['public_endpoint'] ?? ''));
            $configuredEndpoint = trim((string) ($diskConfig['endpoint'] ?? ''));

            if ($publicEndpoint !== '') {
                $diskConfig['endpoint'] = $publicEndpoint;

                return Storage::build($diskConfig)->temporaryUrl($path, now()->addMinutes(120));
            }

            // Di Docker Compose lokal, host internal "minio" perlu diarahkan ke host browser.
            $parsedHost = strtolower((string) parse_url($configuredEndpoint, PHP_URL_HOST));
            if ($parsedHost === 'minio') {
                $host = request() ? request()->getHost() : 'localhost';
                $diskConfig['endpoint'] = 'http://' . $host . ':9000';

                return Storage::build($diskConfig)->temporaryUrl($path, now()->addMinutes(120));
            }

            if (!empty($diskConfig['url'])) {
                return Storage::build($diskConfig)->url($path);
            }

            if (!empty($diskConfig['key']) && !empty($diskConfig['bucket'])) {
                return Storage::build($diskConfig)->temporaryUrl($path, now()->addMinutes(120));
            }

            return null;
        }

        if ($disk === 'public') {
            try {
                return Storage::disk('public')->url($path);
            } catch (\Throwable) {
                return asset('storage/' . ltrim($path, '/'));
            }
        }

        try {
            return Storage::disk($disk)->temporaryUrl($path, now()->addMinutes(120));
        } catch (\Throwable) {
            return Storage::disk($disk)->url($path);
        }
    }

    public function deleteFileIfOrphaned(File $fileRecord): void
    {
        $path = $fileRecord->path;
        $disk = $fileRecord->storage_disk ?: 'public';

        $fileRecord->delete();

        if (!empty($path) && !File::where('path', $path)->exists()) {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }

    /**
     * Memisahkan lampiran polymorphic Absensi menjadi foto datang, foto pulang, dan dokumen izin.
     *
     * @return array{foto_datang: ?File, foto_pulang: ?File, surat_izin: Collection<int, File>}
     */
    public function splitAbsensiFiles(Collection $files): array
    {
        $fotoDatang = $files->first(
            fn (File $file) => str_starts_with((string) $file->path, self::PATH_PREFIX_DATANG)
        );
        $fotoPulang = $files->first(
            fn (File $file) => str_starts_with((string) $file->path, self::PATH_PREFIX_PULANG)
        );
        $suratIzin = $files->filter(
            fn (File $file) => str_starts_with((string) $file->path, self::PATH_PREFIX_IZIN)
        )->values();

        // Fallback aman bila terdapat file lama di luar konvensi folder
        if ($fotoDatang === null && $fotoPulang === null && $suratIzin->isEmpty() && $files->isNotEmpty()) {
            $first = $files->first();
            if ($first && str_starts_with((string) $first->mime_type, 'image/')) {
                $fotoDatang = $first;
            } elseif ($first) {
                $suratIzin = collect([$first]);
            }
        }

        return [
            'foto_datang' => $fotoDatang,
            'foto_pulang' => $fotoPulang,
            'surat_izin' => $suratIzin,
        ];
    }

    /**
     * Mengambil status presensi siswa pada tanggal server hari ini untuk tombol Sidebar & Modal.
     */
    public function resolvePresensiTodayState(User $user): array
    {
        $pkl = $this->resolveStudentActivePkl($user);

        if (!$pkl) {
            return [
                'state' => 'no_pkl',
                'status' => null,
                'status_approval' => null,
                'jam_datang' => null,
                'jam_pulang' => null,
                'perusahaan' => null,
            ];
        }

        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;
        $todayStr = Carbon::now(self::TIMEZONE)->toDateString();

        $todayRecord = Absensi::where('id_pkl', $pkl->id_pkl)
            ->whereDate('tanggal', $todayStr)
            ->latest('id_absensi')
            ->first();

        $state = 'can_checkin';
        if ($todayRecord) {
            $statusLower = strtolower(trim((string) $todayRecord->status));
            if ($statusLower === 'masuk' && empty($todayRecord->jam_pulang)) {
                $state = 'can_checkout';
            } elseif ($statusLower === 'masuk' && !empty($todayRecord->jam_pulang)) {
                $state = 'completed';
            } else {
                $state = 'blocked_by_status';
            }
        }

        return [
            'state' => $state,
            'status' => $todayRecord?->status,
            'status_approval' => $todayRecord?->status_approval_izin_sakit,
            'jam_datang' => $todayRecord?->jam_datang ? substr($todayRecord->jam_datang, 0, 5) : null,
            'jam_pulang' => $todayRecord?->jam_pulang ? substr($todayRecord->jam_pulang, 0, 5) : null,
            'perusahaan' => $perusahaan ? [
                'nama_perusahaan' => $perusahaan->nama_perusahaan,
                'latitude' => $perusahaan->latitude !== null ? (float) $perusahaan->latitude : null,
                'longitude' => $perusahaan->longitude !== null ? (float) $perusahaan->longitude : null,
                'radius_absensi' => $this->resolveRadiusMeters($perusahaan),
            ] : null,
        ];
    }

    /**
     * Mengelompokkan pengajuan Izin/Sakit (termasuk multi-hari yang dibuat dalam satu pengajuan)
     * menjadi daftar kartu untuk Portal Guru.
     *
     * @return array<int, array<string, mixed>>
     */
    public function groupIzinRequests(Collection $records, ?Guru $viewerGuru = null): array
    {
        $filtered = $records->filter(function (Absensi $item) {
            return in_array($item->status, ['Izin', 'Sakit'], true)
                || $item->status_approval_izin_sakit !== null;
        })->sortBy([
            ['id_pkl', 'asc'],
            ['tanggal', 'asc'],
            ['id_absensi', 'asc'],
        ])->values();

        if ($filtered->isEmpty()) {
            return [];
        }

        $groups = [];
        $currentGroup = null;
        $prevDate = null;
        $prevSig = null;

        foreach ($filtered as $record) {
            $currDate = $record->tanggal ? Carbon::parse($record->tanggal)->startOfDay() : null;
            $filePaths = $record->files->pluck('path')->filter()->sort()->values()->all();
            $currSig = implode('|', $filePaths);

            $canMerge = false;
            if ($currentGroup !== null && $currDate !== null && $prevDate !== null) {
                $firstRec = $currentGroup['records'][0];
                $sameBatch = (int) $firstRec->id_pkl === (int) $record->id_pkl
                    && (string) $firstRec->status === (string) $record->status
                    && (string) $firstRec->status_approval_izin_sakit === (string) $record->status_approval_izin_sakit
                    && (string) $firstRec->keterangan === (string) $record->keterangan
                    && $prevSig === $currSig;

                if ($sameBatch && $currDate->isSameDay($prevDate->copy()->addDay())) {
                    $canMerge = true;
                }
            }

            if ($canMerge) {
                $currentGroup['records'][] = $record;
                $currentGroup['endDate'] = $currDate;
            } else {
                if ($currentGroup !== null) {
                    $groups[] = $currentGroup;
                }
                $currentGroup = [
                    'records' => [$record],
                    'startDate' => $currDate,
                    'endDate' => $currDate,
                ];
            }

            $prevDate = $currDate;
            $prevSig = $currSig;
        }

        if ($currentGroup !== null) {
            $groups[] = $currentGroup;
        }

        $mapped = array_map(function (array $group) use ($viewerGuru) {
            /** @var Absensi $first */
            $first = $group['records'][0];
            $pkl = $first->pkl;
            $siswa = $pkl?->pengajuanPerusahaan?->prapkl?->siswa;
            $perusahaan = $pkl?->pengajuanPerusahaan?->perusahaan;

            $startLabel = $group['startDate']
                ? $group['startDate']->locale('id')->translatedFormat('d M Y')
                : '-';
            $endLabel = $group['endDate']
                ? $group['endDate']->locale('id')->translatedFormat('d M Y')
                : '-';
            $rentang = $startLabel === $endLabel ? $startLabel : "{$startLabel} – {$endLabel}";

            $approvalRaw = $first->status_approval_izin_sakit ?? 'pending';
            $statusBadge = match ($approvalRaw) {
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                default => 'Menunggu approval',
            };

            $split = $this->splitAbsensiFiles($first->files);
            $attachments = $split['surat_izin']->map(function (File $file) {
                $ext = strtolower(pathinfo((string) $file->ori_name, PATHINFO_EXTENSION));

                return [
                    'id_file' => $file->id_file,
                    'ori_name' => $file->ori_name,
                    'mime_type' => $file->mime_type,
                    'is_pdf' => $ext === 'pdf' || $file->mime_type === 'application/pdf',
                    'url' => $this->resolveFileUrl($file),
                ];
            })->values()->all();

            $jenisLabel = in_array($first->status, ['Izin', 'Sakit'], true)
                ? $first->status
                : 'Izin/Sakit (Ditolak)';

            return [
                'id' => $first->id_absensi,
                'id_pkl' => $pkl?->id_pkl,
                'id_guru' => $pkl?->id_guru,
                'namaGuruPembimbing' => $pkl?->guru?->nama_guru ?? '-',
                'canManage' => $viewerGuru ? (int) $pkl?->id_guru === (int) $viewerGuru->id_guru : true,
                'absensiIds' => array_map(fn (Absensi $r) => $r->id_absensi, $group['records']),
                'nama' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                'jenis' => $jenisLabel,
                'rentang' => $rentang,
                'hariCount' => count($group['records']),
                'alasan' => $first->keterangan ?: '-',
                'statusRaw' => $approvalRaw,
                'status' => $statusBadge,
                'suratLabel' => count($attachments) > 0
                    ? 'Lihat surat bukti (' . count($attachments) . ')'
                    : 'Tidak ada lampiran',
                'attachments' => $attachments,
                '_sortPending' => $approvalRaw === 'pending' ? 0 : 1,
                '_sortDate' => $group['startDate']?->timestamp ?? 0,
            ];
        }, $groups);

        usort($mapped, function (array $a, array $b) {
            if ($a['_sortPending'] !== $b['_sortPending']) {
                return $a['_sortPending'] <=> $b['_sortPending'];
            }

            return $b['_sortDate'] <=> $a['_sortDate'];
        });

        return array_map(function (array $item) {
            unset($item['_sortPending'], $item['_sortDate']);

            return $item;
        }, $mapped);
    }

    public function resolveGuruPendingIzinCount(?User $user): int
    {
        $guru = $this->resolveCurrentGuru($user);
        if (!$guru) {
            return 0;
        }

        $pendingRows = Absensi::with(['files', 'pkl'])
            ->whereHas('pkl', fn ($q) => $q->where('id_guru', $guru->id_guru))
            ->where('status_approval_izin_sakit', 'pending')
            ->get();

        return count($this->groupIzinRequests($pendingRows));
    }
}
