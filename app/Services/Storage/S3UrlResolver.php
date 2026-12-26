<?php

namespace App\Services\Storage;

use App\Models\File;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;

/**
 * Resolver terpusat untuk menentukan disk aktif (`s3` vs `public`) dan menghasilkan
 * URL akses file yang kompatibel baik untuk MinIO Docker lokal maupun S3 cloud HTTPS.
 */
class S3UrlResolver
{
    public function resolveStorageDisk(): string
    {
        $s3Config = config('filesystems.disks.s3', []);

        if (! empty($s3Config['key']) && ! empty($s3Config['secret']) && ! empty($s3Config['bucket'])) {
            return 's3';
        }

        return 'public';
    }

    public function resolveFileUrl(?File $file, int $ttlMinutes = 120): ?string
    {
        if (! $file || empty($file->path)) {
            return null;
        }

        $diskName = $file->storage_disk ?: 'public';

        return $this->resolvePathUrl($diskName, $file->path, $ttlMinutes);
    }

    public function resolvePathUrl(string $diskName, string $path, int $ttlMinutes = 120): ?string
    {
        if (trim($path) === '') {
            return null;
        }

        if ($diskName === 's3') {
            $diskConfig = config('filesystems.disks.s3', []);
            if (empty($diskConfig['key']) || empty($diskConfig['bucket'])) {
                return null;
            }

            $adaptedConfig = $this->adaptLocalMinioEndpoint($diskConfig);

            return Storage::build($adaptedConfig)->temporaryUrl($path, now()->addMinutes($ttlMinutes));
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    public function resolveDiskInstanceUrl(FilesystemAdapter $disk, string $diskName, string $path, int $ttlMinutes = 120): string
    {
        if ($diskName === 's3' && $disk instanceof AwsS3V3Adapter) {
            $url = $this->resolvePathUrl('s3', $path, $ttlMinutes);
            if ($url !== null) {
                return $url;
            }

            return $disk->temporaryUrl($path, now()->addMinutes($ttlMinutes));
        }

        try {
            return $disk->temporaryUrl($path, now()->addMinutes($ttlMinutes));
        } catch (\Throwable) {
            return $disk->url($path);
        }
    }

    /**
     * Jika `AWS_URL` kosong dan endpoint S3 menunjuk ke host internal Docker (`minio` / `localhost` / `127.0.0.1`),
     * sesuaikan host endpoint dengan host request aktif agar URL presigned bisa dibuka dari browser client.
     *
     * @param  array<string, mixed>  $diskConfig
     * @return array<string, mixed>
     */
    private function adaptLocalMinioEndpoint(array $diskConfig): array
    {
        if (! empty($diskConfig['url'])) {
            return $diskConfig;
        }

        $endpoint = (string) ($diskConfig['endpoint'] ?? '');
        $endpointHost = strtolower((string) parse_url($endpoint, PHP_URL_HOST));

        if ($endpoint === '' || in_array($endpointHost, ['minio', 'localhost', '127.0.0.1'], true)) {
            $port = parse_url($endpoint, PHP_URL_PORT) ?: 9000;
            $requestHost = request()?->getHost() ?: 'localhost';
            $diskConfig['endpoint'] = "http://{$requestHost}:{$port}";
        }

        return $diskConfig;
    }
}
