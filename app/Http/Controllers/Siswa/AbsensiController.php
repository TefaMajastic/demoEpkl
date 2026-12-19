<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\StoreAbsensiFotoRequest;
use App\Http\Requests\Siswa\StoreIzinSakitRequest;
use App\Models\Absensi;
use App\Models\File;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class AbsensiController
 *
 * Mengelola fungsionalitas Presensi Check-In (UC-ABS-01), Check-Out (UC-ABS-02),
 * Pengajuan & Pengajuan Ulang Izin/Sakit (UC-ABS-03), dan Rekapitulasi Kehadiran (UC-ABS-04).
 */
class AbsensiController extends Controller
{
    public function __construct(private readonly AbsensiService $absensiService)
    {
    }

    private function getPklAktifOrFail(): Pkl
    {
        $pkl = $this->absensiService->resolveStudentActivePkl(Auth::user());

        if (!$pkl) {
            throw ValidationException::withMessages([
                'error' => 'Data penempatan PKL aktif Anda tidak ditemukan. Pastikan Anda telah memiliki status penempatan PKL.',
            ]);
        }

        return $pkl;
    }

    private function validateGeofencing(?Perusahaan $perusahaan, float $lat, float $lon): void
    {
        if (!$perusahaan || $perusahaan->latitude === null || $perusahaan->longitude === null) {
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

        if (!$path) {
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
     * Menampilkan tabel rekapitulasi riwayat presensi siswa PKL (UC-ABS-04).
     * Rute: GET /kehadiran (name: kehadiran.index)
     */
    public function index(Request $request): Response
    {
        $pkl = $this->absensiService->resolveStudentActivePkl(Auth::user());

        $riwayatAbsensi = [];
        $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if ($pkl) {
            $records = Absensi::with(['files'])
                ->where('id_pkl', $pkl->id_pkl)
                ->orderBy('tanggal', 'desc')
                ->orderBy('id_absensi', 'desc')
                ->get();

            $riwayatAbsensi = $records->map(function (Absensi $item) use ($hariIndo, $bulanIndo) {
                $tanggalFormatted = '-';
                $tanggalRaw = null;

                if ($item->tanggal) {
                    $c = Carbon::parse($item->tanggal);
                    $tanggalRaw = $c->toDateString();
                    $hari = $hariIndo[$c->dayOfWeek] ?? '';
                    $tgl = $c->day;
                    $bln = $bulanIndo[$c->month] ?? '';
                    $thn = $c->year;
                    $tanggalFormatted = "{$hari}, {$tgl} {$bln} {$thn}";
                }

                $split = $this->absensiService->splitAbsensiFiles($item->files);
                $fotoDatangUrl = $this->absensiService->resolveFileUrl($split['foto_datang']);
                $fotoPulangUrl = $this->absensiService->resolveFileUrl($split['foto_pulang']);
                $dokumenIzinUrl = $this->absensiService->resolveFileUrl($split['surat_izin']->first());

                $rawStatus = trim((string) ($item->status ?? 'Masuk'));

                return [
                    'id_absensi' => $item->id_absensi,
                    'tanggal' => $tanggalFormatted,
                    'tanggal_raw' => $tanggalRaw,
                    'jam_datang' => $item->jam_datang ? substr($item->jam_datang, 0, 5) : '-',
                    'jam_pulang' => $item->jam_pulang ? substr($item->jam_pulang, 0, 5) : '-',
                    'paraf_datang' => 'Otomatis',
                    'paraf_pulang' => 'Otomatis',
                    'foto' => $fotoDatangUrl ?? $dokumenIzinUrl,
                    'foto_datang' => $fotoDatangUrl,
                    'foto_pulang' => $fotoPulangUrl,
                    'dokumen_izin' => $dokumenIzinUrl,
                    'paraf_pembimbing' => null,
                    'status' => $rawStatus,
                    'keterangan' => $item->keterangan,
                    'status_approval' => $item->status_approval_izin_sakit,
                ];
            })->toArray();
        }

        return Inertia::render('Student/Absensi/Index', [
            'riwayatAbsensi' => $riwayatAbsensi,
        ]);
    }

    /**
     * Mencatat presensi masuk siswa dengan jam server, geofencing, dan foto WebP (UC-ABS-01).
     * Rute: POST /kehadiran/check-in (name: kehadiran.check-in)
     */
    public function checkIn(StoreAbsensiFotoRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $pkl = $this->getPklAktifOrFail();
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

        $validated = $request->validated();
        $lat = (float) $validated['latitude'];
        $lon = (float) $validated['longitude'];

        $this->validateGeofencing($perusahaan, $lat, $lon);

        $now = Carbon::now(AbsensiService::TIMEZONE);
        $today = $now->toDateString();
        $jamDatang = $now->format('H:i:s');
        $disk = $this->absensiService->resolveStorageDisk();
        $uploadedPaths = [];

        DB::beginTransaction();
        try {
            $existing = Absensi::where('id_pkl', $pkl->id_pkl)
                ->whereDate('tanggal', $today)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                throw ValidationException::withMessages([
                    'absensi' => "Presensi untuk hari ini ({$today}) sudah tercatat dengan status {$existing->status}.",
                ]);
            }

            $absensi = Absensi::create([
                'id_pkl' => $pkl->id_pkl,
                'tanggal' => $today,
                'jam_datang' => $jamDatang,
                'jam_pulang' => null,
                'latitude_datang' => $lat,
                'longitude_datang' => $lon,
                'status' => 'Masuk',
                'keterangan' => null,
                'status_approval_izin_sakit' => null,
            ]);

            $this->storeAbsensiFileRecord(
                $request->file('foto'),
                AbsensiService::PATH_PREFIX_DATANG . $pkl->id_pkl,
                $disk,
                $absensi->id_absensi,
                $user->id_user,
                $uploadedPaths
            );

            DB::commit();

            return redirect()
                ->route('kehadiran.index')
                ->with('success', "Check-In berhasil dicatat pada pukul {$now->format('H:i')}.");
        } catch (ValidationException $e) {
            DB::rollBack();
            foreach ($uploadedPaths as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            foreach ($uploadedPaths as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }

            return back()->withErrors([
                'error' => 'Gagal mencatat Check-In: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Mencatat presensi pulang siswa dengan jam server, geofencing, dan foto bukti selesai kerja (UC-ABS-02).
     * Rute: POST /kehadiran/check-out (name: kehadiran.check-out)
     */
    public function checkOut(StoreAbsensiFotoRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $pkl = $this->getPklAktifOrFail();
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

        $validated = $request->validated();
        $lat = (float) $validated['latitude'];
        $lon = (float) $validated['longitude'];

        $this->validateGeofencing($perusahaan, $lat, $lon);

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

            if (!$existing || strtolower(trim((string) $existing->status)) !== 'masuk' || empty($existing->jam_datang)) {
                throw ValidationException::withMessages([
                    'absensi' => 'Check-Out ditolak karena Anda belum melakukan Check-In hadir pada hari ini.',
                ]);
            }

            if (!empty($existing->jam_pulang)) {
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
                $request->file('foto'),
                AbsensiService::PATH_PREFIX_PULANG . $pkl->id_pkl,
                $disk,
                $existing->id_absensi,
                $user->id_user,
                $uploadedPaths
            );

            DB::commit();

            return redirect()
                ->route('kehadiran.index')
                ->with('success', "Check-Out berhasil dicatat pada pukul {$now->format('H:i')}.");
        } catch (ValidationException $e) {
            DB::rollBack();
            foreach ($uploadedPaths as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            foreach ($uploadedPaths as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }

            return back()->withErrors([
                'error' => 'Gagal mencatat Check-Out: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Menampilkan formulir pengajuan izin PKL (UC-ABS-03).
     * Rute: GET /kehadiran/izin (name: kehadiran.izin)
     */
    public function createIzin(): Response
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('siswa')) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
        }

        return Inertia::render('Student/Kehadiran/FormPengajuan', [
            'type' => 'izin',
        ]);
    }

    /**
     * Menampilkan formulir laporan sakit PKL (UC-ABS-03).
     * Rute: GET /kehadiran/sakit (name: kehadiran.sakit)
     */
    public function createSakit(): Response
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('siswa')) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
        }

        return Inertia::render('Student/Kehadiran/FormPengajuan', [
            'type' => 'sakit',
        ]);
    }

    /**
     * Menyimpan pengajuan izin/sakit (atau menimpa pengajuan yang ditolak 'rejected') beserta lampiran bukti (UC-ABS-03).
     * Rute: POST /kehadiran/pengajuan-izin (name: kehadiran.pengajuan-izin)
     */
    public function storeIzinSakit(StoreIzinSakitRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $pkl = $this->getPklAktifOrFail();

        $validated = $request->validated();
        $type = strtolower($validated['type']);
        $statusName = $type === 'sakit' ? 'Sakit' : 'Izin';

        $startDate = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $endDate = Carbon::parse($validated['tanggal_selesai'])->startOfDay();
        $period = CarbonPeriod::create($startDate, $endDate);

        $targetDates = [];
        foreach ($period as $date) {
            $targetDates[] = $date->toDateString();
        }

        // Cek bentrok tanggal: izinkan menimpa HANYA jika record sebelumnya berstatus approval 'rejected'
        $existingRecords = Absensi::with('files')
            ->where('id_pkl', $pkl->id_pkl)
            ->whereDate('tanggal', '>=', $startDate->toDateString())
            ->whereDate('tanggal', '<=', $endDate->toDateString())
            ->orderBy('tanggal')
            ->get()
            ->filter(
                fn (Absensi $item) => $item->tanggal
                    && in_array(Carbon::parse($item->tanggal)->toDateString(), $targetDates, true)
            )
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
                        'keterangan' => $validated['deskripsi'],
                        'status_approval_izin_sakit' => 'pending',
                    ]);

                    $targetAbsensiList[] = $rejectedRecord;
                } else {
                    $absensi = Absensi::create([
                        'id_pkl' => $pkl->id_pkl,
                        'tanggal' => $tglStr,
                        'jam_datang' => null,
                        'jam_pulang' => null,
                        'status' => $statusName,
                        'keterangan' => $validated['deskripsi'],
                        'status_approval_izin_sakit' => 'pending',
                    ]);

                    $targetAbsensiList[] = $absensi;
                }
            }

            $uploadedFiles = $request->file('dokumen', []);
            $folderPath = AbsensiService::PATH_PREFIX_IZIN . $pkl->id_pkl;

            foreach ($uploadedFiles as $file) {
                $originalName = $file->getClientOriginalName();
                $storedName = $file->hashName();
                $path = Storage::disk($disk)->putFileAs($folderPath, $file, $storedName);

                if (!$path) {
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

            // Hapus blob lama dari storage hanya setelah transaksi berhasil & tidak dipakai baris tanggal lain
            foreach ($replacedFileCandidates as $candidate) {
                if (!empty($candidate['path']) && !File::where('path', $candidate['path'])->exists()) {
                    if (Storage::disk($candidate['disk'])->exists($candidate['path'])) {
                        Storage::disk($candidate['disk'])->delete($candidate['path']);
                    }
                }
            }

            $isResubmit = $rejectedByDate->isNotEmpty();

            return redirect()
                ->route('kehadiran.index')
                ->with('success', $isResubmit
                    ? "Pengajuan ulang {$statusName} berhasil dikirim menggantikan data yang ditolak sebelumnya dan menunggu persetujuan guru pembimbing."
                    : "Pengajuan {$statusName} berhasil dikirim dan menunggu persetujuan guru pembimbing.");
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($uploadedPaths as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }

            return back()->withErrors([
                'error' => 'Gagal memproses pengajuan: ' . $e->getMessage(),
            ]);
        }
    }
}
