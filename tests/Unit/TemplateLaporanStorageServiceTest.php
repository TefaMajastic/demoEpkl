<?php

namespace Tests\Unit;

use App\Services\TemplateLaporanStorageService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TemplateLaporanStorageServiceTest extends TestCase
{
    public function test_returns_null_slots_when_template_folder_is_empty(): void
    {
        config(['filesystems.disks.s3.key' => null, 'filesystems.default' => 'local']);
        Storage::fake('local');

        $service = new TemplateLaporanStorageService();
        $templates = $service->getAllTemplates();

        $this->assertNull($templates['aturan_penulisan']);
        $this->assertNull($templates['template_cover']);
        $this->assertNull($templates['isi_laporan']);
    }

    public function test_resolves_pdf_templates_from_dedicated_s3_subfolders(): void
    {
        config(['filesystems.disks.s3.key' => 'minioadmin']);
        Storage::fake('s3');

        Storage::disk('s3')->put('template-laporan/aturan-penulisan/Standar_Aturan_Penulisan_2026.pdf', 'pdf-aturan');
        Storage::disk('s3')->put('template-laporan/aturan-penulisan/notes.txt', 'ignored-non-pdf');
        Storage::disk('s3')->put('template-laporan/template-cover/Template_Cover.pdf', 'pdf-cover');
        Storage::disk('s3')->put('template-laporan/isi-laporan/Isi_Laporan_PKL.pdf', 'pdf-isi');

        $service = new TemplateLaporanStorageService();
        $templates = $service->getAllTemplates();

        $this->assertSame('Standar_Aturan_Penulisan_2026.pdf', $templates['aturan_penulisan']['file_name']);
        $this->assertSame('Aturan Penulisan', $templates['aturan_penulisan']['label']);
        $this->assertSame('Template_Cover.pdf', $templates['template_cover']['file_name']);
        $this->assertSame('Isi_Laporan_PKL.pdf', $templates['isi_laporan']['file_name']);
        $this->assertNotEmpty($templates['aturan_penulisan']['url']);
    }
}
