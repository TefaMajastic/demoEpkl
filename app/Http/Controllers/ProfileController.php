<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Models\PengajuanPerusahaan;
use App\Models\Siswa;
use App\Models\User;
use App\Services\AbsensiService;
use App\Support\InputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public const PROFILE_PHOTO_PREFIX = 'profil-siswa/';

    public function __construct(private readonly AbsensiService $absensiService)
    {
    }

    /**
     * Ambil data profil siswa beserta perusahaan, foto profil, dan status kunci biodata.
     */
    private function getStudentProfileData(User $user, bool $includeMentor = true): array
    {
        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();

        $relations = ['perusahaan'];
        if ($includeMentor) {
            $relations[] = 'pkl.pembimbingPerusahaan';
        }

        $pengajuan = $siswa
            ? PengajuanPerusahaan::with($relations)
                ->whereHas('prapkl', fn ($query) => $query->where('id_siswa', $siswa->id_siswa))
                ->where('status_approval', 'approved')
                ->latest('id_pengajuan')
                ->first()
            : null;

        $foto = $siswa
            ? $siswa->files()
                ->where('mime_type', 'like', 'image/%')
                ->latest('id_file')
                ->first()
            : null;

        $fotoUrl = null;
        if ($foto) {
            $fotoUrl = $this->getProfilePhotoUrl($foto);
        }

        $data = [
            'siswa' => $siswa,
            'foto_profil' => $fotoUrl,
            'bidang_usaha' => $pengajuan?->perusahaan?->bidang_usaha,
            'locked_biodata' => [
                'tempat_lahir_siswa' => $this->isFilled($siswa?->tempat_lahir_siswa),
                'tanggal_lahir_siswa' => $siswa?->tanggal_lahir_siswa !== null,
                'jenis_kelamin' => $this->isFilled($siswa?->jenis_kelamin),
                'agama_siswa' => $this->isFilled($siswa?->agama_siswa),
            ],
        ];

        if ($includeMentor) {
            $pembimbing = $pengajuan?->pkl?->pembimbingPerusahaan;
            $data['mentor'] = [
                'nama' => $pembimbing?->nama_pembimbing ?? 'Belum ditentukan',
                'jabatan' => $pembimbing?->jabatan,
                'nomor_telepon' => $pembimbing?->nomor_telepon,
                'is_assigned' => $pembimbing !== null,
            ];
        }

        return $data;
    }

    private function isFilled(mixed $value): bool
    {
        return $value !== null && trim((string) $value) !== '';
    }

    private function getProfilePhotoUrl(File $foto): string
    {
        $disk = $foto->storage_disk ?? 'public';

        if ($disk === 's3') {
            $diskConfig = config('filesystems.disks.s3', []);
            $endpoint = (string) ($diskConfig['endpoint'] ?? '');
            $endpointHost = parse_url($endpoint, PHP_URL_HOST);

            // Rewrite host internal Docker/MinIO lokal ke host browser agar presigned URL bisa dibuka.
            if (empty($diskConfig['url']) && in_array($endpointHost, ['minio', 'localhost', '127.0.0.1'], true)) {
                $scheme = parse_url($endpoint, PHP_URL_SCHEME) ?: 'http';
                $port = parse_url($endpoint, PHP_URL_PORT) ?: 9000;
                $host = request() ? request()->getHost() : 'localhost';
                $diskConfig['endpoint'] = "{$scheme}://{$host}:{$port}";
            }

            return Storage::build($diskConfig)->temporaryUrl($foto->path, now()->addMinutes(120));
        }

        return Storage::disk($disk)->url($foto->path);
    }

    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        return Inertia::render('Student/Profile/Index', [
            ...$this->getStudentProfileData($user, true),
            'flash_success' => session('success'),
        ]);
    }

    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render(
            'Student/Profile/Edit',
            $this->getStudentProfileData($user, false)
        );
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $siswa = Siswa::where('id_user', $user->id_user)->firstOrFail();

        $rules = [
            'nomor_telepon_siswa' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'alamat_siswa' => ['required', 'string', 'max:500'],
            'foto_profil' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
        ];

        $messages = [
            'nomor_telepon_siswa.required' => 'Nomor telepon wajib diisi.',
            'nomor_telepon_siswa.max' => 'Nomor telepon maksimal 30 karakter.',
            'nomor_telepon_siswa.regex' => 'Format nomor telepon tidak valid.',
            'alamat_siswa.required' => 'Alamat tempat tinggal wajib diisi.',
            'alamat_siswa.max' => 'Alamat tempat tinggal maksimal 500 karakter.',
            'foto_profil.image' => 'Foto profil harus berupa file gambar.',
            'foto_profil.mimes' => 'Format foto profil harus JPG, JPEG, PNG, atau WebP.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
            'tempat_lahir_siswa.max' => 'Tempat lahir maksimal 100 karakter.',
            'tanggal_lahir_siswa.date' => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir_siswa.before' => 'Tanggal lahir harus sebelum hari ini.',
            'jenis_kelamin.in' => 'Pilih jenis kelamin Laki-laki atau Perempuan.',
            'agama_siswa.max' => 'Agama maksimal 50 karakter.',
        ];

        // Biodata resmi hanya boleh dilengkapi siswa jika masih kosong di database (sekali isi lalu terkunci).
        $editableBiodata = [
            'tempat_lahir_siswa' => !$this->isFilled($siswa->tempat_lahir_siswa),
            'tanggal_lahir_siswa' => $siswa->tanggal_lahir_siswa === null,
            'jenis_kelamin' => !$this->isFilled($siswa->jenis_kelamin),
            'agama_siswa' => !$this->isFilled($siswa->agama_siswa),
        ];

        if ($editableBiodata['tempat_lahir_siswa']) {
            $rules['tempat_lahir_siswa'] = ['nullable', 'string', 'max:100'];
        }
        if ($editableBiodata['tanggal_lahir_siswa']) {
            $rules['tanggal_lahir_siswa'] = ['nullable', 'date', 'before:today'];
        }
        if ($editableBiodata['jenis_kelamin']) {
            $rules['jenis_kelamin'] = ['nullable', 'in:Laki-laki,Perempuan'];
        }
        if ($editableBiodata['agama_siswa']) {
            $rules['agama_siswa'] = ['nullable', 'in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Kepercayaan,Lainnya'];
        }

        $validated = $request->validate($rules, $messages);

        $updatePayload = [
            'nomor_telepon_siswa' => InputSanitizer::cleanPhone($validated['nomor_telepon_siswa']) ?? '',
            'alamat_siswa' => InputSanitizer::cleanWhitespace($validated['alamat_siswa']),
        ];

        if ($editableBiodata['tempat_lahir_siswa'] && $this->isFilled($validated['tempat_lahir_siswa'] ?? null)) {
            $updatePayload['tempat_lahir_siswa'] = trim((string) $validated['tempat_lahir_siswa']);
        }
        if ($editableBiodata['tanggal_lahir_siswa'] && !empty($validated['tanggal_lahir_siswa'])) {
            $updatePayload['tanggal_lahir_siswa'] = $validated['tanggal_lahir_siswa'];
        }
        if ($editableBiodata['jenis_kelamin'] && $this->isFilled($validated['jenis_kelamin'] ?? null)) {
            $updatePayload['jenis_kelamin'] = trim((string) $validated['jenis_kelamin']);
        }
        if ($editableBiodata['agama_siswa'] && $this->isFilled($validated['agama_siswa'] ?? null)) {
            $updatePayload['agama_siswa'] = trim((string) $validated['agama_siswa']);
        }

        $newFile = $request->file('foto_profil');
        $wantsRemovePhoto = (bool) ($validated['hapus_foto'] ?? false) && !$newFile;
        $disk = $this->absensiService->resolveStorageDisk();
        $uploadedPath = null;
        $oldFilesToDelete = [];

        try {
            if ($newFile) {
                $extension = strtolower($newFile->getClientOriginalExtension() ?: $newFile->guessExtension() ?: 'jpg');
                $storedName = Str::uuid()->toString() . '.' . $extension;
                $folder = self::PROFILE_PHOTO_PREFIX . $siswa->id_siswa;
                $uploadedPath = Storage::disk($disk)->putFileAs($folder, $newFile, $storedName);

                if ($uploadedPath === false) {
                    throw new \RuntimeException('Gagal menyimpan foto profil ke penyimpanan.');
                }
            }

            DB::transaction(function () use ($siswa, $user, $updatePayload, $newFile, $wantsRemovePhoto, $disk, $uploadedPath, &$oldFilesToDelete) {
                $siswa->update($updatePayload);

                if ($newFile || $wantsRemovePhoto) {
                    $existingPhotos = $siswa->files()
                        ->where('mime_type', 'like', 'image/%')
                        ->get();

                    foreach ($existingPhotos as $oldPhoto) {
                        $oldFilesToDelete[] = [
                            'path' => $oldPhoto->path,
                            'disk' => $oldPhoto->storage_disk ?: 'public',
                        ];
                        $oldPhoto->delete();
                    }
                }

                if ($newFile && $uploadedPath) {
                    $siswa->files()->create([
                        'uploaded_by' => $user->id_user,
                        'ori_name' => $newFile->getClientOriginalName(),
                        'stored_name' => basename($uploadedPath),
                        'path' => $uploadedPath,
                        'mime_type' => $newFile->getMimeType() ?: 'image/jpeg',
                        'size' => $newFile->getSize() ?: 0,
                        'storage_disk' => $disk,
                    ]);
                }
            });

            // Bersihkan file fisik lama di MinIO / storage setelah transaksi commit agar tidak ada file yatim.
            foreach ($oldFilesToDelete as $oldFile) {
                if (
                    !empty($oldFile['path'])
                    && $oldFile['path'] !== $uploadedPath
                    && !File::where('path', $oldFile['path'])->exists()
                    && Storage::disk($oldFile['disk'])->exists($oldFile['path'])
                ) {
                    Storage::disk($oldFile['disk'])->delete($oldFile['path']);
                }
            }
        } catch (\Throwable $e) {
            if ($uploadedPath && Storage::disk($disk)->exists($uploadedPath)) {
                Storage::disk($disk)->delete($uploadedPath);
            }

            return back()->withErrors([
                'foto_profil' => 'Terjadi kesalahan saat menyimpan profil. Silakan coba lagi.',
            ]);
        }

        $message = $newFile
            ? 'Profil dan foto berhasil diperbarui.'
            : ($wantsRemovePhoto ? 'Profil diperbarui dan foto berhasil dihapus.' : 'Data profil berhasil diperbarui.');

        return Redirect::route('profile.index')->with('success', $message);
    }

    // hapus aku n sementara di hold dulu ya
    // public function destroy(Request $request)
    // {
    //     $request->validate([
    //         'password' => ['required', 'current_password'],
    //     ]);

    //     $user = $request->user();

    //     Auth::logout();

    //     // Hapus data user (Data siswa/guru akan ikut terhapus atau tertinggal tergantung setting onDelete di migrasi)
    //     $user->delete();

    //     $request->session()->invalidate();
    //     $request->session()->regenerateToken();

    //     return Redirect::to('/');
    // }
}
