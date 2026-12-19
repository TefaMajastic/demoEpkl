<?php

namespace Tests\Feature\Siswa;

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

class BimbinganTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudentPkl(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta'));

        $roleSiswa = Role::create(['role_name' => 'siswa']);
        $roleGuru = Role::create(['role_name' => 'guru']);
        $roleDudi = Role::create(['role_name' => 'dudi']);

        $userSiswa = User::create([
            'username' => 'siswa_bimbingan_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userSiswa->roles()->attach($roleSiswa->id_role);

        $userGuru = User::create([
            'username' => 'guru_bimbingan_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userGuru->roles()->attach($roleGuru->id_role);

        $userDudi = User::create([
            'username' => 'dudi_bimbingan_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $periode = PeriodePkl::create([
            'nama_periode' => 'Gelombang 1 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT Majastic Teknologi',
            'alamat_perusahaan' => 'Majalengka',
            'status_kerjasama' => 'aktif',
            'is_active' => true,
        ]);

        $guru = Guru::create([
            'id_user' => $userGuru->id_user,
            'nama_guru' => 'Pembimbing Sekolah',
            'jabatan' => 'Guru Pembimbing',
            'status' => 'aktif',
        ]);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'nama_pembimbing' => 'Mentor DUDI',
            'jabatan' => 'Tech Lead',
        ]);

        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '105228888',
            'nama_lengkap' => 'Siswa Bimbingan Test',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId('RPL'),
            'status' => 'aktif',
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
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'approved_by_kaprodi' => $guru->id_guru,
            'status_approval' => 'approved',
            'tanggal_pengajuan' => '2026-10-25',
            'tanggal_respon' => '2026-10-26',
        ]);

        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guru->id_guru,
            'id_pembimbing' => $pembimbing->id_pembimbing,
            'status' => 'aktif',
        ]);

        return [$userSiswa, $userGuru, $pkl];
    }

    public function test_guest_and_non_student_cannot_access_bimbingan_routes(): void
    {
        [, $userGuru] = $this->createActiveStudentPkl();

        $this->get('/bimbingan')->assertRedirect('/login');
        $this->post('/bimbingan')->assertRedirect('/login');

        $this->actingAs($userGuru)
            ->get('/bimbingan')
            ->assertRedirect('/guru/dashboard');
    }

    public function test_active_student_can_view_bimbingan_with_cloud_templates_and_upload_then_replace_pdf(): void
    {
        config(['filesystems.disks.s3.key' => null, 'filesystems.default' => 'local']);
        Storage::fake('public');
        Storage::fake('local');

        Storage::disk('local')->put('template-laporan/aturan-penulisan/Standar_Aturan_Penulisan_2026.pdf', 'aturan');
        Storage::disk('local')->put('template-laporan/template-cover/Template_Cover.pdf', 'cover');

        [$userSiswa, , $pkl] = $this->createActiveStudentPkl();

        $this->actingAs($userSiswa)
            ->get('/bimbingan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Bimbingan/Index')
                ->where('templates.aturan_penulisan.file_name', 'Standar_Aturan_Penulisan_2026.pdf')
                ->where('templates.template_cover.file_name', 'Template_Cover.pdf')
                ->where('templates.isi_laporan', null)
                ->where('activeFile', null)
            );

        $firstPdf = UploadedFile::fake()->create('Laporan_Draft_1.pdf', 512, 'application/pdf');

        $this->actingAs($userSiswa)
            ->post('/bimbingan', ['laporan' => $firstPdf])
            ->assertRedirect(route('bimbingan.index'))
            ->assertSessionHas('success');

        $nilaiAkhir = NilaiAkhir::where('id_pkl', $pkl->id_pkl)->first();
        $this->assertNotNull($nilaiAkhir);
        $this->assertNull($nilaiAkhir->approved_lulus_by_kaprodi);

        $firstFile = $nilaiAkhir->files()->first();
        $this->assertNotNull($firstFile);
        $this->assertSame('Laporan_Draft_1.pdf', $firstFile->ori_name);
        Storage::disk('public')->assertExists($firstFile->path);

        $secondPdf = UploadedFile::fake()->create('Laporan_Final_Revisi.pdf', 700, 'application/pdf');

        $this->actingAs($userSiswa)
            ->post('/bimbingan', ['laporan' => $secondPdf])
            ->assertRedirect(route('bimbingan.index'))
            ->assertSessionHas('success');

        $filesAfterReplace = File::where('reference_type', NilaiAkhir::class)
            ->where('reference_id', $nilaiAkhir->id_nilaiakhir)
            ->get();

        $this->assertCount(1, $filesAfterReplace);
        $this->assertSame('Laporan_Final_Revisi.pdf', $filesAfterReplace->first()->ori_name);
        Storage::disk('public')->assertMissing($firstFile->path);
        Storage::disk('public')->assertExists($filesAfterReplace->first()->path);

        $this->actingAs($userSiswa)
            ->get('/bimbingan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Bimbingan/Index')
                ->where('activeFile.file_name', 'Laporan_Final_Revisi.pdf')
            );
    }

    public function test_upload_rejects_non_pdf_file(): void
    {
        Storage::fake('public');
        [$userSiswa] = $this->createActiveStudentPkl();

        $invalidFile = UploadedFile::fake()->create('dokumen.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $this->actingAs($userSiswa)
            ->from('/bimbingan')
            ->post('/bimbingan', ['laporan' => $invalidFile])
            ->assertRedirect('/bimbingan')
            ->assertSessionHasErrors('laporan');
    }
}
