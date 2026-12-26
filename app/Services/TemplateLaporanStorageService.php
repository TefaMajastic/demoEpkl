<?php

namespace App\Services;

use App\Services\Storage\S3UrlResolver;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Mengelola pembacaan file template & aturan penulisan laporan PKL dari folder khusus di MinIO/Storage
 * tanpa hardcode di repository dan tanpa menambah tabel database.
 */
class TemplateLaporanStorageService
{
    public const SLOT_PREFIXES = [
        'aturan_penulisan' => 'template-laporan/aturan-penulisan',
        'template_cover' => 'template-laporan/template-cover',
        'isi_laporan' => 'template-laporan/isi-laporan',
    ];

    public const SLOT_LABELS = [
        'aturan_penulisan' => 'Aturan Penulisan',
        'template_cover' => 'Template Cover',
        'isi_laporan' => 'Isi Laporan PKL',
    ];

    private readonly S3UrlResolver $s3UrlResolver;

    public function __construct(?S3UrlResolver $s3UrlResolver = null)
    {
        $this->s3UrlResolver = $s3UrlResolver ?? new S3UrlResolver();
    }

    /**
     * Mengambil metadata & URL unduhan sementara untuk 3 slot template laporan dari MinIO/Storage.
     *
     * @return array<string, array<string, mixed>|null>
     */
    public function getAllTemplates(): array
    {
        $diskName = $this->resolveDisk();
        $disk = Storage::disk($diskName);
        $templates = [];

        foreach (self::SLOT_PREFIXES as $slot => $prefix) {
            $templates[$slot] = $this->resolveSlotTemplate($disk, $diskName, $slot, $prefix);
        }

        return $templates;
    }

    /**
     * Mengunggah / mengganti file PDF aktif pada salah satu dari 3 slot template laporan.
     *
     * @return array<string, mixed>|null
     */
    public function uploadSlot(string $slot, UploadedFile $file): ?array
    {
        if (! isset(self::SLOT_PREFIXES[$slot])) {
            throw new InvalidArgumentException("Slot template tidak dikenal: {$slot}");
        }

        $diskName = $this->resolveDisk();
        $disk = Storage::disk($diskName);
        $prefix = self::SLOT_PREFIXES[$slot];

        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug($baseName ?: $slot) ?: $slot;
        $targetFileName = $slug . '-' . now()->format('YmdHis') . '.pdf';

        $oldFiles = $disk->files($prefix);
        $storedPath = $disk->putFileAs($prefix, $file, $targetFileName);

        foreach ($oldFiles as $oldPath) {
            if ($oldPath !== $storedPath) {
                $disk->delete($oldPath);
            }
        }

        return $this->resolveSlotTemplate($disk, $diskName, $slot, $prefix);
    }

    /**
     * Menghapus seluruh file PDF aktif pada slot template laporan tertentu.
     */
    public function deleteSlot(string $slot): void
    {
        if (! isset(self::SLOT_PREFIXES[$slot])) {
            throw new InvalidArgumentException("Slot template tidak dikenal: {$slot}");
        }

        $disk = Storage::disk($this->resolveDisk());
        $prefix = self::SLOT_PREFIXES[$slot];

        foreach ($disk->files($prefix) as $existingPath) {
            $disk->delete($existingPath);
        }
    }

    /**
     * Memilih disk storage aktif (prioritaskan S3/MinIO jika terkonfigurasi).
     */
    public function resolveDisk(): string
    {
        if (! empty(config('filesystems.disks.s3.key'))) {
            return 's3';
        }

        return config('filesystems.default', 'local') ?: 'local';
    }

    /**
     * Mencari file PDF aktif di dalam subfolder slot tertentu.
     *
     * @return array<string, mixed>|null
     */
    private function resolveSlotTemplate(FilesystemAdapter $disk, string $diskName, string $slot, string $prefix): ?array
    {
        $files = array_values(array_filter(
            $disk->files($prefix),
            static fn (string $path): bool => str_ends_with(strtolower($path), '.pdf')
        ));

        if ($files === []) {
            return null;
        }

        usort($files, static fn (string $a, string $b): int => $disk->lastModified($b) <=> $disk->lastModified($a));

        $activePath = $files[0];
        $sizeBytes = (int) $disk->size($activePath);

        return [
            'slot' => $slot,
            'label' => self::SLOT_LABELS[$slot] ?? $slot,
            'path' => $activePath,
            'file_name' => basename($activePath),
            'size_bytes' => $sizeBytes,
            'size_label' => $this->formatSize($sizeBytes),
            'url' => $this->resolveFileUrl($disk, $diskName, $activePath),
        ];
    }

    private function resolveFileUrl(FilesystemAdapter $disk, string $diskName, string $path): string
    {
        return $this->s3UrlResolver->resolveDiskInstanceUrl($disk, $diskName, $path);
    }

    private function formatSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 0) . ' KB';
        }

        return $bytes . ' B';
    }
}
