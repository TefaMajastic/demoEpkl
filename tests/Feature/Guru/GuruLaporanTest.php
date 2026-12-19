<?php

namespace Tests\Feature\Guru;

use App\Models\File;
use App\Models\Guru;
use App\Models\NilaiAkhir;
use App\Models\PembimbingPerusahaan;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuruLaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedLaporanFixtures(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 14, 30, 0, 'Asia/Jakarta')->utc());
        Storage::fake('public');

        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleKaprodi = Role::firstOrCreate(['role_name' => 'kaprodi']);
        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);
        $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);

        $periode = PeriodePkl::create([
            'nama_periode' => 'Gelombang 1 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        $company = Perusahaan::create([
            'nama_perusahaan' => 'Majastic Studio',
            'alamat_perusahaan' => 'Kawasan Inovasi Majalengka',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $userDudi = User::create([
            'username' => 'dudi_gl_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $company->id_perusahaan,
            'nama_pembimbing' => 'Mentor Goweb',
        ]);

        $createGuru = function (Role $role, string $username, string $nama, string $jurusanCode = 'RPL'): array {
            $user = User::create([
                'username' => $username,
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $user->roles()->attach($role->id_role);

            $guru = Guru::create([
                'id_user' => $user->id_user,
                'nomor_induk_kepegawaian' => '19870101201501' . rand(1000, 9999),
                'nama_guru' => $nama,
                'jabatan' => 'Guru Pembimbing',
                'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId($jurusanCode),
                'status' => 'aktif',
            ]);

            return ['user' => $user, 'guru' => $guru];
        };

        $guruA = $createGuru($roleGuru, 'guru_gl_a_' . uniqid(), 'Bapak Guru A', 'RPL');
        $guruB = $createGuru($roleKaprodi, 'guru_gl_b_' . uniqid(), 'Bapak Kaprodi TKJ', 'TKJ');

        $placeStudent = function (
            Guru $guru,
            string $username,
            string $nama,
            string $nis,
            string $phone
        ) use ($roleSiswa, $periode, $company, $pembimbing): array {
            $userSiswa = User::create([
                'username' => $username,
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $userSiswa->roles()->attach($roleSiswa->id_role);

            $siswa = Siswa::create([
                'id_user' => $userSiswa->id_user,
                'nis' => $nis,
                'nama_lengkap' => $nama,
                'kelas_siswa' => 'XI RPL A',
                'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId('RPL'),
                'nomor_telepon_siswa' => $phone,
            ]);

            $praPkl = PraPkl::create([
                'id_siswa' => $siswa->id_siswa,
                'id_periode' => $periode->id_periode,
                'approved_by_kaprodi' => $guru->id_guru,
                'status_approval' => 'approved',
                'approved_at' => now(),
            ]);

            $pengajuan = PengajuanPerusahaan::create([
                'id_prapkl' => $praPkl->id_prapkl,
                'id_perusahaan' => $company->id_perusahaan,
                'approved_by_kaprodi' => $guru->id_guru,
                'status_approval' => 'approved',
                'tanggal_pengajuan' => '2026-07-01',
                'tanggal_respon' => '2026-07-03',
            ]);

            $pkl = Pkl::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_guru' => $guru->id_guru,
                'id_pembimbing' => $pembimbing->id_pembimbing,
                'status' => 'aktif',
                'tanggal_mulai' => '2026-07-06',
                'tanggal_selesai' => '2026-12-31',
            ]);

            return ['user' => $userSiswa, 'siswa' => $siswa, 'pkl' => $pkl];
        };

        $studentUploaded = $placeStudent($guruA['guru'], 'siswa_gl_1_' . uniqid(), 'Siswa Laporan Satu', '105260001', '081234567890');
        $studentPending = $placeStudent($guruA['guru'], 'siswa_gl_2_' . uniqid(), 'Siswa Laporan Dua', '105260002', '081299998888');
        $studentOtherGuru = $placeStudent($guruB['guru'], 'siswa_gl_3_' . uniqid(), 'Siswa Guru Lain', '105260003', '081300001111');

        $pdfPath = 'laporan-pkl/' . $studentUploaded['pkl']->id_pkl . '/laporan_satu.pdf';
        Storage::disk('public')->put($pdfPath, "%PDF-1.4\n% Dummy PDF body\n");

        $nilaiAkhirA = NilaiAkhir::create([
            'id_pkl' => $studentUploaded['pkl']->id_pkl,
            'updated_at' => now(),
        ]);

        File::create([
            'reference_type' => NilaiAkhir::class,
            'reference_id' => $nilaiAkhirA->id_nilaiakhir,
            'uploaded_by' => $studentUploaded['user']->id_user,
            'ori_name' => 'Laporan_PKL_Siswa_Satu.pdf',
            'stored_name' => 'laporan_satu.pdf',
            'path' => $pdfPath,
            'mime_type' => 'application/pdf',
            'size' => 2048,
            'storage_disk' => 'public',
        ]);

        $otherPdfPath = 'laporan-pkl/' . $studentOtherGuru['pkl']->id_pkl . '/laporan_other.pdf';
        Storage::disk('public')->put($otherPdfPath, "%PDF-1.4\n% Other Guru PDF\n");

        $nilaiAkhirB = NilaiAkhir::create([
            'id_pkl' => $studentOtherGuru['pkl']->id_pkl,
            'updated_at' => now(),
        ]);

        File::create([
            'reference_type' => NilaiAkhir::class,
            'reference_id' => $nilaiAkhirB->id_nilaiakhir,
            'uploaded_by' => $studentOtherGuru['user']->id_user,
            'ori_name' => 'Laporan_Guru_Lain.pdf',
            'stored_name' => 'laporan_other.pdf',
            'path' => $otherPdfPath,
            'mime_type' => 'application/pdf',
            'size' => 4096,
            'storage_disk' => 'public',
        ]);

        return compact('guruA', 'guruB', 'studentUploaded', 'studentPending', 'studentOtherGuru');
    }

    public function test_guru_laporan_index_and_show_are_scoped_and_expose_real_file_metadata(): void
    {
        $fixtures = $this->seedLaporanFixtures();
        $idUploaded = $fixtures['studentUploaded']['pkl']->id_pkl;
        $idPending = $fixtures['studentPending']['pkl']->id_pkl;

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/laporan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Laporan/Index')
                ->has('laporanItems', 2)
                ->where('laporanItems.0.id', $idPending)
                ->where('laporanItems.0.statusUpload', 'Belum diunggah')
                ->where('laporanItems.0.fileName', null)
                ->where('laporanItems.1.id', $idUploaded)
                ->where('laporanItems.1.statusUpload', 'Terunggah')
                ->where('laporanItems.1.fileName', 'Laporan_PKL_Siswa_Satu.pdf')
                ->where('laporanItems.1.fileSize', '2 KB')
                ->where('laporanItems.1.tanggalUpload', '19 Des 2026')
            );

        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/laporan/{$idUploaded}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Laporan/Show')
                ->where('laporanData.nama', 'Siswa Laporan Satu')
                ->where('laporanData.teleponSiswa', '081234567890')
                ->where('laporanData.statusUpload', 'Terunggah')
                ->where('laporanData.fileName', 'Laporan_PKL_Siswa_Satu.pdf')
                ->where('laporanData.waktuUpload', '19 Des 2026, 14.30')
                ->where('laporanData.previewUrl', route('guru.laporan.preview', ['id' => $idUploaded]))
                ->where('laporanData.downloadUrl', route('guru.laporan.download', ['id' => $idUploaded]))
            );

        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/laporan/{$idPending}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Laporan/Show')
                ->where('laporanData.statusUpload', 'Belum diunggah')
                ->where('laporanData.fileName', null)
                ->where('laporanData.previewUrl', null)
            );
    }

    public function test_guru_can_preview_and_download_pdf_and_cross_guru_is_blocked(): void
    {
        $fixtures = $this->seedLaporanFixtures();
        $idUploaded = $fixtures['studentUploaded']['pkl']->id_pkl;
        $idPending = $fixtures['studentPending']['pkl']->id_pkl;

        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/laporan/{$idUploaded}/preview")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $downloadResponse = $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/laporan/{$idUploaded}/download")
            ->assertOk();

        $this->assertStringContainsString(
            'Laporan_PKL_Siswa_Satu.pdf',
            (string) $downloadResponse->headers->get('content-disposition')
        );

        // Pending student without PDF returns 404 on preview & download
        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/laporan/{$idPending}/preview")
            ->assertStatus(404);
        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/laporan/{$idPending}/download")
            ->assertStatus(404);

        // Cross-guru blocked with 403
        $this->actingAs($fixtures['guruB']['user'])
            ->get("/guru/laporan/{$idUploaded}")
            ->assertStatus(403);
        $this->actingAs($fixtures['guruB']['user'])
            ->get("/guru/laporan/{$idUploaded}/preview")
            ->assertStatus(403);
        $this->actingAs($fixtures['guruB']['user'])
            ->get("/guru/laporan/{$idUploaded}/download")
            ->assertStatus(403);

        // Student forbidden from guru routes
        $this->actingAs($fixtures['studentUploaded']['user'])
            ->get('/guru/laporan')
            ->assertStatus(403);

        // Missing PKL returns 404
        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/laporan/999999')
            ->assertStatus(404);
    }

    public function test_student_pdf_replace_in_bimbingan_immediately_updates_guru_laporan(): void
    {
        $fixtures = $this->seedLaporanFixtures();
        $idUploaded = $fixtures['studentUploaded']['pkl']->id_pkl;

        // Guru upload disk config in test defaults to public unless S3 configured; ensure disk matches SiswaBimbinganController
        config(['filesystems.disks.s3.key' => null, 'filesystems.disks.s3.secret' => null, 'filesystems.disks.s3.bucket' => null]);

        $newPdf = UploadedFile::fake()->create('Laporan_Revisi_Final.pdf', 300, 'application/pdf');

        $this->actingAs($fixtures['studentUploaded']['user'])
            ->post('/bimbingan', ['laporan' => $newPdf])
            ->assertRedirect('/bimbingan');

        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/laporan/{$idUploaded}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->where('laporanData.fileName', 'Laporan_Revisi_Final.pdf')
                ->where('laporanData.statusUpload', 'Terunggah')
            );
    }
}
