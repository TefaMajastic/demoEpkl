<?php

namespace App\Services;

use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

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
        if ($diskName === 's3' && $disk instanceof AwsS3V3Adapter) {
            $resolved = app(AbsensiService::class)->resolvePathUrl('s3', $path);
            if ($resolved) {
                return $resolved;
            }

            return $disk->temporaryUrl($path, now()->addMinutes(120));
        }

        try {
            return $disk->temporaryUrl($path, now()->addMinutes(120));
        } catch (\Throwable) {
            return $disk->url($path);
        }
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
