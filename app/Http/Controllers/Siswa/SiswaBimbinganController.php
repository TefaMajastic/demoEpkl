<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\NilaiAkhir;
use App\Models\PengajuanPerusahaan;
use App\Models\Pkl;
use App\Models\Siswa;
use App\Services\GuruBimbinganService;
use App\Services\TemplateLaporanStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SiswaBimbinganController extends Controller
{
    private function getPklAktif($user): ?Pkl
    {
        if (! $user || ! $user->hasRole('siswa')) {
            return null;
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return null;
        }

        $pengajuan = PengajuanPerusahaan::with(['pkl'])
            ->whereHas('prapkl', function ($query) use ($siswa) {
                $query->where('id_siswa', $siswa->id_siswa);
            })
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        $pkl = $pengajuan?->pkl;

        if (! $pkl) {
            $pkl = Pkl::whereHas('pengajuanPerusahaan.prapkl', function ($query) use ($siswa) {
                $query->where('id_siswa', $siswa->id_siswa);
            })->latest('id_pkl')->first();
        }

        return $pkl;
    }

    private function resolveStorageDisk(): string
    {
        $config = config('filesystems.disks.s3', []);

        if (! empty($config['key']) && ! empty($config['secret']) && ! empty($config['bucket'])) {
            return 's3';
        }

        return 'public';
    }

    private function resolveFileUrl(?File $file): ?string
    {
        return app(\App\Services\AbsensiService::class)->resolveFileUrl($file);
    }

    public function index(TemplateLaporanStorageService $templateService): Response
    {
        $user = Auth::user();
        $pkl = $this->getPklAktif($user);

        if (! $pkl) {
            return Inertia::render('Student/Bimbingan/Index', [
                'templates' => $templateService->getAllTemplates(),
                'activeFile' => null,
            ]);
        }

        $nilaiAkhir = $pkl->nilaiAkhir()->first();
        $activeFile = $nilaiAkhir
            ? $nilaiAkhir->files()->latest('id_file')->first()
            : null;

        return Inertia::render('Student/Bimbingan/Index', [
            'templates' => $templateService->getAllTemplates(),
            'activeFile' => $activeFile ? [
                'id_file' => $activeFile->id_file,
                'file_name' => $activeFile->ori_name,
                'size_label' => GuruBimbinganService::formatBytes((int) $activeFile->size),
                'uploaded_at' => optional($activeFile->created_at)->format('d/m/Y H:i'),
                'url' => $this->resolveFileUrl($activeFile),
            ] : null,
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $pkl = $this->getPklAktif($user);

        if (! $pkl) {
            throw ValidationException::withMessages([
                'laporan' => 'Data penempatan PKL aktif Anda tidak ditemukan.',
            ]);
        }

        $validated = $request->validate([
            'laporan' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $disk = $this->resolveStorageDisk();
        $file = $validated['laporan'];
        $oldFiles = [];
        $uploadedPath = null;

        DB::beginTransaction();

        try {
            $nilaiAkhir = NilaiAkhir::firstOrCreate(
                ['id_pkl' => $pkl->id_pkl],
                ['updated_at' => now()]
            );

            $oldFiles = $nilaiAkhir->files()->get();

            $storedName = $file->hashName();
            $folder = 'laporan-pkl/' . $pkl->id_pkl;
            $uploadedPath = Storage::disk($disk)->putFileAs($folder, $file, $storedName);

            if (! $uploadedPath) {
                throw new \RuntimeException('Gagal mengunggah laporan PDF.');
            }

            File::create([
                'reference_type' => NilaiAkhir::class,
                'reference_id' => $nilaiAkhir->id_nilaiakhir,
                'uploaded_by' => $user->id_user,
                'ori_name' => $file->getClientOriginalName(),
                'stored_name' => $storedName,
                'path' => $uploadedPath,
                'mime_type' => $file->getClientMimeType() ?: 'application/pdf',
                'size' => $file->getSize() ?: 0,
                'storage_disk' => $disk,
            ]);

            $nilaiAkhir->update([
                'updated_at' => now(),
            ]);

            foreach ($oldFiles as $oldFile) {
                $oldFile->delete();
            }

            DB::commit();

            foreach ($oldFiles as $oldFile) {
                if ($oldFile->path !== $uploadedPath) {
                    Storage::disk($oldFile->storage_disk ?: 'public')->delete($oldFile->path);
                }
            }

            return redirect()->route('bimbingan.index')
                ->with('success', 'Laporan PDF berhasil diunggah dan menggantikan file lama.');
        } catch (\Throwable $e) {
            DB::rollBack();

            if ($uploadedPath) {
                Storage::disk($disk)->delete($uploadedPath);
            }

            throw ValidationException::withMessages([
                'laporan' => 'Gagal mengunggah laporan PDF: ' . $e->getMessage(),
            ]);
        }
    }
}
