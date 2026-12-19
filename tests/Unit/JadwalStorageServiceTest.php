<?php

namespace Tests\Unit;

use App\Services\JadwalStorageService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class JadwalStorageServiceTest extends TestCase
{
    public function test_returns_default_kegiatan_and_pembekalan_when_json_missing(): void
    {
        config(['filesystems.disks.s3.key' => null, 'filesystems.default' => 'local']);
        Storage::fake('local');

        $service = new JadwalStorageService();
        $kegiatan = $service->getKegiatan();
        $pembekalan = $service->getPembekalan();

        $this->assertCount(10, $kegiatan['items']);
        $this->assertCount(3, $kegiatan['catatan']);
        $this->assertCount(6, $pembekalan['items']);
    }

    public function test_saves_and_reads_updated_jadwal_from_s3_json(): void
    {
        config(['filesystems.disks.s3.key' => 'minioadmin']);
        Storage::fake('s3');

        $service = new JadwalStorageService();
        $service->saveKegiatan([
            'tahun_ajaran' => '2026/2027',
            'items' => [
                ['no' => '01', 'kegiatan' => 'Sosialisasi Baru', 'waktu' => 'Juli 2026', 'tempat' => 'Aula'],
            ],
            'catatan' => ['Catatan uji coba'],
        ]);

        $service->savePembekalan([
            'tahun_ajaran' => '2026/2027',
            'items' => [
                ['no' => '01', 'kegiatan' => 'Sesi Pembekalan', 'pemateri' => 'Kaprodi', 'waktu' => '08.00 - 09.00', 'tempat' => 'Lab'],
            ],
        ]);

        Storage::disk('s3')->assertExists(JadwalStorageService::KEGIATAN_PATH);
        Storage::disk('s3')->assertExists(JadwalStorageService::PEMBEKALAN_PATH);

        $kegiatan = $service->getKegiatan();
        $pembekalan = $service->getPembekalan();

        $this->assertSame('2026/2027', $kegiatan['tahun_ajaran']);
        $this->assertSame('Sosialisasi Baru', $kegiatan['items'][0]['kegiatan']);
        $this->assertSame('Sesi Pembekalan', $pembekalan['items'][0]['kegiatan']);
    }
}
