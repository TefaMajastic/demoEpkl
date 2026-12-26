<?php

namespace App\Services;

use App\Models\PeriodePkl;
use Illuminate\Support\Facades\Storage;

/**
 * Mengelola baca/tulis jadwal kegiatan & pembekalan PKL berbasis file JSON di MinIO/Storage
 * tanpa menambah tabel database (berlaku global untuk seluruh peserta PKL).
 */
class JadwalStorageService
{
    public const KEGIATAN_PATH = 'jadwal/kegiatan.json';
    public const PEMBEKALAN_PATH = 'jadwal/pembekalan.json';

    public function resolveDefaultTahunAjaran(): string
    {
        try {
            $active = PeriodePkl::query()
                ->where('is_active', true)
                ->orderByDesc('id_periode')
                ->value('tahun_ajaran');

            if (is_string($active) && trim($active) !== '') {
                return trim($active);
            }
        } catch (\Throwable) {
        }

        return '2026/2027';
    }

    /**
     * Mengambil data jadwal kegiatan PKL dari storage, atau fallback ke data default awal.
     *
     * @return array{tahun_ajaran: string, items: array<int, array<string, mixed>>, catatan: array<int, string>}
     */
    public function getKegiatan(): array
    {
        return $this->readJson(self::KEGIATAN_PATH, $this->defaultKegiatan());
    }

    /**
     * Menyimpan pembaruan jadwal kegiatan PKL oleh Admin ke file JSON di storage.
     */
    public function saveKegiatan(array $payload): void
    {
        $data = [
            'tahun_ajaran' => (string) ($payload['tahun_ajaran'] ?? $this->resolveDefaultTahunAjaran()),
            'items' => array_values($payload['items'] ?? []),
            'catatan' => array_values($payload['catatan'] ?? []),
        ];

        $this->writeJson(self::KEGIATAN_PATH, $data);
    }

    /**
     * Mengambil data jadwal pembekalan PKL dari storage, atau fallback ke data default awal.
     * Menormalisasi format lama (hari_tanggal/materi/keterangan) ke format baku 5 kolom.
     *
     * @return array{tahun_ajaran: string, items: array<int, array<string, string>>}
     */
    public function getPembekalan(): array
    {
        $data = $this->readJson(self::PEMBEKALAN_PATH, $this->defaultPembekalan());
        $data['items'] = $this->normalizePembekalanItems($data['items'] ?? []);

        return $data;
    }

    /**
     * Menyimpan pembaruan jadwal pembekalan PKL oleh Admin ke file JSON di storage.
     */
    public function savePembekalan(array $payload): void
    {
        $data = [
            'tahun_ajaran' => (string) ($payload['tahun_ajaran'] ?? $this->resolveDefaultTahunAjaran()),
            'items' => $this->normalizePembekalanItems($payload['items'] ?? []),
        ];

        $this->writeJson(self::PEMBEKALAN_PATH, $data);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array{no: string, kegiatan: string, pemateri: string, waktu: string, tempat: string}>
     */
    private function normalizePembekalanItems(array $items): array
    {
        $normalized = [];

        foreach (array_values($items) as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }

            $no = trim((string) ($row['no'] ?? ''));
            if ($no === '') {
                $no = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
            }

            $normalized[] = [
                'no' => $no,
                'kegiatan' => trim((string) ($row['kegiatan'] ?? $row['materi'] ?? '')),
                'pemateri' => trim((string) ($row['pemateri'] ?? '')) ?: '-',
                'waktu' => trim((string) ($row['waktu'] ?? $row['hari_tanggal'] ?? '')),
                'tempat' => trim((string) ($row['tempat'] ?? $row['keterangan'] ?? '')) ?: '-',
            ];
        }

        return $normalized;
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

    private function readJson(string $path, array $default): array
    {
        $disk = Storage::disk($this->resolveDisk());

        if (! $disk->exists($path)) {
            return $default;
        }

        $raw = $disk->get($path);
        if (! is_string($raw) || trim($raw) === '') {
            return $default;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? array_replace($default, $decoded) : $default;
    }

    private function writeJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        Storage::disk($this->resolveDisk())->put($path, $json, ['mimetype' => 'application/json']);
    }

    /**
     * @return array{tahun_ajaran: string, items: array<int, array<string, string>>, catatan: array<int, string>}
     */
    public function defaultKegiatan(): array
    {
        return [
            'tahun_ajaran' => $this->resolveDefaultTahunAjaran(),
            'items' => [
                ['no' => '01', 'kegiatan' => 'Sosialisasi PKL', 'waktu' => 'Maret 2025', 'tempat' => 'Sekolah'],
                ['no' => '02', 'kegiatan' => 'Pendataan dan Pengiriman surat lamaran PKL', 'waktu' => 'Maret 2025', 'tempat' => 'Sekolah'],
                ['no' => '03', 'kegiatan' => 'Pelepasan dan Pembekalan PKL', 'waktu' => 'Maret 2025', 'tempat' => 'Aula'],
                ['no' => '04', 'kegiatan' => 'Waktu Pelaksanaan PKL di DU/DI', 'waktu' => 'Maret 2025', 'tempat' => 'DU/DI'],
                ['no' => '05', 'kegiatan' => 'Monitoring ke 1 (Pengantaran Peserta PKL)', 'waktu' => 'Maret 2025', 'tempat' => 'DU/DI'],
                ['no' => '06', 'kegiatan' => 'Monitoring ke 2', 'waktu' => 'Maret 2025', 'tempat' => 'DU/DI'],
                ['no' => '07', 'kegiatan' => 'Monitoring ke 3 (Penjemputan Peserta PKL)', 'waktu' => 'Maret 2025', 'tempat' => 'DU/DI'],
                ['no' => '08', 'kegiatan' => 'Penyerahan Cindera Mata ke DU/DI', 'waktu' => 'Maret 2025', 'tempat' => 'DU/DI'],
                ['no' => '09', 'kegiatan' => 'Bimbingan Laporan dan Presentasi PKL', 'waktu' => 'Maret 2025', 'tempat' => 'Sekolah'],
                ['no' => '10', 'kegiatan' => 'Pengumpulan Sertifikat di Jurusan', 'waktu' => 'Maret 2025', 'tempat' => 'Sekolah'],
            ],
            'catatan' => [
                'Pada tanggal 30 Juni 2025 Pukul 08.00 di Aula, Seluruh siswa wajib hadir untuk mendapatkan pembekalan sebelum pemberangkatan PKL',
                'Pada tanggal 30 Juni 2025 Pukul 10.00 di Bengkel Kompetensi Keahlian, wajib hadir untuk mendapatkan pembekalan pada masing-masing Kompetensi Keahlian',
                'Pembekalan oleh Pembimbing PKL disesuaikan dengan kondisi yang ada.',
            ],
        ];
    }

    /**
     * @return array{tahun_ajaran: string, items: array<int, array<string, string>>}
     */
    public function defaultPembekalan(): array
    {
        return [
            'tahun_ajaran' => $this->resolveDefaultTahunAjaran(),
            'items' => [
                ['no' => '01', 'kegiatan' => 'Pembukaan', 'pemateri' => "Kepala Sekolah\nWakasek\nKomite", 'waktu' => '07.15 - 08.00', 'tempat' => 'Aula'],
                ['no' => '02', 'kegiatan' => 'Etos Kerja di DU/DI', 'pemateri' => "Jaja Sudrajat, S.Pd.\n(Ketua Pelaksana PKL)", 'waktu' => '08.00 - 08.30', 'tempat' => 'Aula'],
                ['no' => '03', 'kegiatan' => 'Kebijakan Program PKL', 'pemateri' => "Enceng Anas Kurniawan, S.Pd.\n(Sekretaris PKL)", 'waktu' => '08.30 - 09.00', 'tempat' => 'Aula'],
                ['no' => '04', 'kegiatan' => 'Istirahat dan konsentrasi keahlian', 'pemateri' => '-', 'waktu' => '09.00 - 09.30', 'tempat' => '(Istirahat)'],
                ['no' => '05', 'kegiatan' => 'Cara Pengisian Jurnal PKL', 'pemateri' => 'Kepala Konsentrasi Keahlian', 'waktu' => '10.00 - 10.30', 'tempat' => 'Bengkel'],
                ['no' => '06', 'kegiatan' => 'Administrasi PKL', 'pemateri' => 'Kepala Bengkel', 'waktu' => '10.30 - 11.00', 'tempat' => 'Bengkel'],
            ],
        ];
    }
}
