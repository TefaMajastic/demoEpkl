<?php

namespace App\Services\Siswa;

use App\Models\Absensi;
use App\Models\File;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\User;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Menangani mutasi transaksional Presensi Siswa: Check-In, Check-Out, serta pengajuan &
 * pengajuan ulang Izin/Sakit beserta validasi geofencing dan upload berkas dengan rollback aman.
 */
class SiswaAbsensiMutationService
{
    public function __construct(private readonly AbsensiService $absensiService)
    {
    }

    public function getPklAktifOrFail(?User $user): Pkl
    {
        $pkl = $this->absensiService->resolveStudentActivePkl($user);

        if (! $pkl) {
            throw ValidationException::withMessages([
                'error' => 'Data penempatan PKL aktif Anda tidak ditemukan. Pastikan Anda telah memiliki status penempatan PKL.',
            ]);
        }

        return $pkl;
    }

    public function recordCheckIn(User $user, float $lat, float $lon, UploadedFile $foto): string
    {
        $pkl = $this->getPklAktifOrFail($user);
        $this->validateGeofencing($pkl->pengajuanPerusahaan?->perusahaan, $lat, $lon);

        $now = Carbon::now(AbsensiService::TIMEZONE);
        $today = $now->toDateString();
        $jamDatang = $now->format('H:i:s');
        $disk = $this->absensiService->resolveStorageDisk();
        $uploadedPaths = [];
        $replacedFileCandidates = [];

        DB::beginTransaction();
        try {
            $existing = Absensi::with('files')
                ->where('id_pkl', $pkl->id_pkl)
                ->whereDate('tanggal', $today)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status_approval_izin_sakit !== 'rejected') {
                throw ValidationException::withMessages([
                    'absensi' => "Presensi untuk hari ini ({$today}) sudah tercatat dengan status {$existing->status}.",
                ]);
            }

            $isOutsideWorkDay = ! $pkl->isWorkDay($now->dayOfWeekIso);
            $attributes = [
                'jam_datang' => $jamDatang,
                'jam_pulang' => null,
                'latitude_datang' => $lat,
                'longitude_datang' => $lon,
                'status' => 'Masuk',
                'keterangan' => $isOutsideWorkDay ? 'Di luar hari kerja yang tercatat' : null,
                'status_approval_izin_sakit' => null,
            ];

            if ($existing && $existing->status_approval_izin_sakit === 'rejected') {
                foreach ($existing->files as $oldFile) {
                    $replacedFileCandidates[] = [
                        'path' => $oldFile->path,
                        'disk' => $oldFile->storage_disk ?: 'public',
                    ];
                    $oldFile->delete();
                }

                $existing->update($attributes);
                $absensi = $existing;
            } else {
                $absensi = Absensi::create(array_merge($attributes, [
                    'id_pkl' => $pkl->id_pkl,
                    'tanggal' => $today,
                ]));
            }

            $this->storeAbsensiFileRecord(
                $foto,
                AbsensiService::PATH_PREFIX_DATANG . $pkl->id_pkl,
                $disk,
                $absensi->id_absensi,
                $user->id_user,
                $uploadedPaths
            );

            DB::commit();
            $this->cleanupReplacedFiles($replacedFileCandidates);

            return $isOutsideWorkDay
                ? "Check-In berhasil dicatat pada pukul {$now->format('H:i')} (Di luar hari kerja yang tercatat)."
                : "Check-In berhasil dicatat pada pukul {$now->format('H:i')}.";
        } catch (ValidationException $e) {
            DB::rollBack();
            $this->rollbackUploadedPaths($disk, $uploadedPaths);
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->rollbackUploadedPaths($disk, $uploadedPaths);
            throw $e;
        }
    }

    public function recordCheckOut(User $user, float $lat, float $lon, UploadedFile $foto): string
    {
        $pkl = $this->getPklAktifOrFail($user);
        $this->validateGeofencing($pkl->pengajuanPerusahaan?->perusahaan, $lat, $lon);

        $now = Carbon::now(AbsensiService::TIMEZONE);
        $today = $now->toDateString();
        $jamPulang = $now->format('H:i:s');
        $disk = $this->absensiService->resolveStorageDisk();
        $uploadedPaths = [];

        DB::beginTransaction();
        try {
            $existing = Absensi::where('id_pkl', $pkl->id_pkl)
                ->whereDate('tanggal', $today)
                ->lockForUpdate()
                ->first();

            if (! $existing || strtolower(trim((string) $existing->status)) !== 'masuk' || empty($existing->jam_datang)) {
                throw ValidationException::withMessages([
                    'absensi' => 'Check-Out ditolak karena Anda belum melakukan Check-In hadir pada hari ini.',
                ]);
            }

            if (! empty($existing->jam_pulang)) {
                throw ValidationException::withMessages([
                    'absensi' => 'Anda sudah melakukan Check-Out pada hari ini.',
                ]);
            }

            $existing->update([
                'jam_pulang' => $jamPulang,
                'latitude_pulang' => $lat,
                'longitude_pulang' => $lon,
            ]);

            $this->storeAbsensiFileRecord(
                $foto,
                AbsensiService::PATH_PREFIX_PULANG . $pkl->id_pkl,
                $disk,
                $existing->id_absensi,
                $user->id_user,
                $uploadedPaths
            );

            DB::commit();

            return "Check-Out berhasil dicatat pada pukul {$now->format('H:i')}.";
        } catch (ValidationException $e) {
            DB::rollBack();
            $this->rollbackUploadedPaths($disk, $uploadedPaths);
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->rollbackUploadedPaths($disk, $uploadedPaths);
            throw $e;
        }
    }

    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function submitIzinSakit(
        User $user,
        string $type,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $deskripsi,
        array $uploadedFiles
    ): string {
        $pkl = $this->getPklAktifOrFail($user);
        $statusName = strtolower($type) === 'sakit' ? 'Sakit' : 'Izin';

        $startDate = Carbon::parse($tanggalMulai)->startOfDay();
        $endDate = Carbon::parse($tanggalSelesai)->startOfDay();
        $targetDates = [];
        foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
            $targetDates[] = $date->toDateString();
        }

        $existingRecords = Absensi::with('files')
            ->where('id_pkl', $pkl->id_pkl)
            ->whereDate('tanggal', '>=', $startDate->toDateString())
            ->whereDate('tanggal', '<=', $endDate->toDateString())
            ->orderBy('tanggal')
            ->get()
            ->filter(fn (Absensi $item) => $item->tanggal && in_array(Carbon::parse($item->tanggal)->toDateString(), $targetDates, true))
            ->values();

        $nonOverwritable = $existingRecords->filter(
            fn (Absensi $item) => $item->status_approval_izin_sakit !== 'rejected'
        );

        if ($nonOverwritable->isNotEmpty()) {
            $daftarBentrok = $nonOverwritable->map(function (Absensi $item) {
                $tgl = $item->tanggal ? Carbon::parse($item->tanggal)->format('d-m-Y') : '-';
                $status = $item->status ?? 'Tercatat';
                if ($item->status_approval_izin_sakit) {
                    $status .= " - {$item->status_approval_izin_sakit}";
                }

                return "{$tgl} ({$status})";
            })->implode(', ');

            throw ValidationException::withMessages([
                'tanggal_mulai' => "Pengajuan ditolak karena sudah ada catatan presensi/pengajuan aktif pada tanggal: {$daftarBentrok}.",
            ]);
        }

        $rejectedByDate = $existingRecords
            ->filter(fn (Absensi $item) => $item->status_approval_izin_sakit === 'rejected')
            ->keyBy(fn (Absensi $item) => Carbon::parse($item->tanggal)->toDateString());

        $disk = $this->absensiService->resolveStorageDisk();
        $uploadedPaths = [];
        $replacedFileCandidates = [];

        DB::beginTransaction();
        try {
            $targetAbsensiList = [];

            foreach ($targetDates as $tglStr) {
                if ($rejectedByDate->has($tglStr)) {
                    /** @var Absensi $rejectedRecord */
                    $rejectedRecord = $rejectedByDate->get($tglStr);

                    foreach ($rejectedRecord->files as $oldFile) {
                        $replacedFileCandidates[] = [
                            'path' => $oldFile->path,
                            'disk' => $oldFile->storage_disk ?: 'public',
                        ];
                        $oldFile->delete();
                    }

                    $rejectedRecord->update([
                        'jam_datang' => null,
                        'jam_pulang' => null,
                        'status' => $statusName,
                        'keterangan' => $deskripsi,
                        'status_approval_izin_sakit' => 'pending',
                    ]);

                    $targetAbsensiList[] = $rejectedRecord;
                } else {
                    $targetAbsensiList[] = Absensi::create([
                        'id_pkl' => $pkl->id_pkl,
                        'tanggal' => $tglStr,
                        'jam_datang' => null,
                        'jam_pulang' => null,
                        'status' => $statusName,
                        'keterangan' => $deskripsi,
                        'status_approval_izin_sakit' => 'pending',
                    ]);
                }
            }

            $folderPath = AbsensiService::PATH_PREFIX_IZIN . $pkl->id_pkl;

            foreach ($uploadedFiles as $file) {
                $originalName = $file->getClientOriginalName();
                $storedName = $file->hashName();
                $path = Storage::disk($disk)->putFileAs($folderPath, $file, $storedName);

                if (! $path) {
                    throw new \RuntimeException("Gagal mengunggah berkas {$originalName} ke penyimpanan.");
                }

                $uploadedPaths[] = $path;

                foreach ($targetAbsensiList as $absensiItem) {
                    File::create([
                        'reference_type' => Absensi::class,
                        'reference_id' => $absensiItem->id_absensi,
                        'uploaded_by' => $user->id_user,
                        'ori_name' => $originalName,
                        'stored_name' => $storedName,
                        'path' => $path,
                        'mime_type' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                        'storage_disk' => $disk,
                    ]);
                }
            }

            DB::commit();
            $this->cleanupReplacedFiles($replacedFileCandidates);

            return $rejectedByDate->isNotEmpty()
                ? "Pengajuan ulang {$statusName} berhasil dikirim menggantikan data yang ditolak sebelumnya dan menunggu persetujuan guru pembimbing."
                : "Pengajuan {$statusName} berhasil dikirim dan menunggu persetujuan guru pembimbing.";
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->rollbackUploadedPaths($disk, $uploadedPaths);
            throw $e;
        }
    }

    private function validateGeofencing(?Perusahaan $perusahaan, float $lat, float $lon): void
    {
        if (! $perusahaan || $perusahaan->latitude === null || $perusahaan->longitude === null) {
            return;
        }

        $radius = $this->absensiService->resolveRadiusMeters($perusahaan);
        $distance = $this->absensiService->calculateDistanceMeters(
            $lat,
            $lon,
            (float) $perusahaan->latitude,
            (float) $perusahaan->longitude
        );

        if ($distance > $radius) {
            $rounded = (int) round($distance);
            throw ValidationException::withMessages([
                'gps' => "Anda berada di luar area kantor mitra ({$rounded} meter dari titik kantor, batas maksimal {$radius} meter).",
            ]);
        }
    }

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    private function storeAbsensiFileRecord(
        UploadedFile $uploadedFile,
        string $folder,
        string $disk,
        int $absensiId,
        int $userId,
        array &$uploadedPaths
    ): File {
        $originalName = $uploadedFile->getClientOriginalName();
        $storedName = $uploadedFile->hashName();
        $path = Storage::disk($disk)->putFileAs(rtrim($folder, '/'), $uploadedFile, $storedName);

        if (! $path) {
            throw new \RuntimeException("Gagal mengunggah berkas {$originalName} ke penyimpanan.");
        }

        $uploadedPaths[] = $path;

        return File::create([
            'reference_type' => Absensi::class,
            'reference_id' => $absensiId,
            'uploaded_by' => $userId,
            'ori_name' => $originalName,
            'stored_name' => $storedName,
            'path' => $path,
            'mime_type' => $uploadedFile->getClientMimeType(),
            'size' => $uploadedFile->getSize(),
            'storage_disk' => $disk,
        ]);
    }

    /**
     * @param  array<int, array{path: string, disk: string}>  $candidates
     */
    private function cleanupReplacedFiles(array $candidates): void
    {
        foreach ($candidates as $candidate) {
            if (! empty($candidate['path']) && ! File::where('path', $candidate['path'])->exists()) {
                if (Storage::disk($candidate['disk'])->exists($candidate['path'])) {
                    Storage::disk($candidate['disk'])->delete($candidate['path']);
                }
            }
        }
    }

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    private function rollbackUploadedPaths(string $disk, array $uploadedPaths): void
    {
        foreach ($uploadedPaths as $path) {
            if (Storage::disk($disk)->exists($path)) {
                Storage::disk($disk)->delete($path);
            }
        }
    }
}
