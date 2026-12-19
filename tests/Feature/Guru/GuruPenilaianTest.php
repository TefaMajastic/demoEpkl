<?php

namespace Tests\Feature\Guru;

use App\Models\File;
use App\Models\Guru;
use App\Models\KategoriPenilaian;
use App\Models\NilaiAkhir;
use App\Models\PembimbingPerusahaan;
use App\Models\PengajuanPerusahaan;
use App\Models\PenilaianDetail;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PenilaianMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuruPenilaianTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedPenilaianFixtures(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 15, 0, 0, 'Asia/Jakarta')->utc());
        $this->seed(PenilaianMasterSeeder::class);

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
            'username' => 'dudi_gpj_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $company->id_perusahaan,
            'nama_pembimbing' => 'Mentor Goweb',
            'jabatan' => 'Lead Developer',
        ]);

        $rplId = \Database\Seeders\JurusanSeeder::resolveId('RPL');

        $createGuru = function (Role $role, string $username, string $nama, string $jabatan) use ($rplId): array {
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
                'jabatan' => $jabatan,
                'id_jurusan' => $rplId,
                'status' => 'aktif',
            ]);

            return ['user' => $user, 'guru' => $guru];
        };

        $guruA = $createGuru($roleGuru, 'guru_pn_a_' . uniqid(), 'Bapak Guru A', 'Guru Pembimbing');
        $guruB = $createGuru($roleGuru, 'guru_pn_b_' . uniqid(), 'Ibu Guru B', 'Guru Pembimbing');
        $kaprodi = $createGuru($roleKaprodi, 'kaprodi_pn_' . uniqid(), 'Bapak Kaprodi RPL', 'Kepala Program Studi');

        $placeStudent = function (Guru $guru, string $username, string $nama, string $nis) use ($roleSiswa, $periode, $company, $pembimbing, $rplId): array {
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
                'kelas_siswa' => 'XII RPL A',
                'id_jurusan' => $rplId,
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
                'tanggal_selesai' => '2026-12-18',
            ]);

            return ['user' => $userSiswa, 'siswa' => $siswa, 'pkl' => $pkl];
        };

        $studentA = $placeStudent($guruA['guru'], 'siswa_pn_a_' . uniqid(), 'Siswa Nilai A', '105270001');
        $studentB = $placeStudent($guruB['guru'], 'siswa_pn_b_' . uniqid(), 'Siswa Nilai B', '105270002');

        return compact('guruA', 'guruB', 'kaprodi', 'studentA', 'studentB');
    }

    private function seedDudiScores(Pkl $pkl, int $sikap = 88, int $teknis = 85, int $ketBaru = 86): void
    {
        foreach ([1 => $sikap, 2 => $sikap, 3 => $teknis, 8 => $ketBaru] as $indId => $nilai) {
            PenilaianDetail::create([
                'id_pkl' => $pkl->id_pkl,
                'id_indikator' => $indId,
                'nilai' => $nilai,
                'tanggal_penilaian' => '2026-12-17',
                'created_at' => now(),
            ]);
        }
    }

    private function attachPdf(Pkl $pkl, User $uploader, string $name = 'Laporan_Final.pdf'): void
    {
        $nilaiAkhir = NilaiAkhir::firstOrCreate(
            ['id_pkl' => $pkl->id_pkl],
            ['updated_at' => now()]
        );

        File::create([
            'reference_type' => NilaiAkhir::class,
            'reference_id' => $nilaiAkhir->id_nilaiakhir,
            'uploaded_by' => $uploader->id_user,
            'ori_name' => $name,
            'stored_name' => 'laporan_final.pdf',
            'path' => "laporan-pkl/{$pkl->id_pkl}/laporan_final.pdf",
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'storage_disk' => 'public',
        ]);
    }

    public function test_penilaian_master_seeder_is_idempotent_with_official_weights(): void
    {
        $this->seed(PenilaianMasterSeeder::class);
        $this->seed(PenilaianMasterSeeder::class);

        $this->assertDatabaseCount('kategori_penilaian', 5);
        $this->assertSame(50, KategoriPenilaian::findOrFail(1)->bobot);
        $this->assertSame(20, KategoriPenilaian::findOrFail(2)->bobot);
        $this->assertSame(0, KategoriPenilaian::findOrFail(3)->bobot);
        $this->assertSame(10, KategoriPenilaian::findOrFail(4)->bobot);
        $this->assertSame(20, KategoriPenilaian::findOrFail(5)->bobot);
    }

    public function test_guru_is_scoped_to_own_students_while_kaprodi_sees_all_for_yudisium(): void
    {
        $fixtures = $this->seedPenilaianFixtures();

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/penilaian')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Penilaian/Index')
                ->where('isKaprodi', false)
                ->has('penilaianItems', 1)
                ->where('penilaianItems.0.nama', 'Siswa Nilai A')
            );

        $this->actingAs($fixtures['kaprodi']['user'])
            ->get('/guru/penilaian')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Penilaian/Index')
                ->where('isKaprodi', true)
                ->has('penilaianItems', 2)
            );

        // Cross-guru non-kaprodi forbidden from viewing/editing another guru's student
        $this->actingAs($fixtures['guruB']['user'])
            ->get('/guru/penilaian/' . $fixtures['studentA']['pkl']->id_pkl)
            ->assertStatus(403);
        $this->actingAs($fixtures['guruB']['user'])
            ->get('/guru/penilaian/' . $fixtures['studentA']['pkl']->id_pkl . '/edit')
            ->assertStatus(403);

        // Missing PKL returns 404
        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/penilaian/999999')
            ->assertStatus(404);
    }

    public function test_guru_report_grading_requires_pdf_calculates_integer_total_and_updates_student_views(): void
    {
        $fixtures = $this->seedPenilaianFixtures();
        $pklA = $fixtures['studentA']['pkl'];

        $this->seedDudiScores($pklA, 88, 85, 86);

        $rubricPayload = [
            'analisisUsaha' => 85,
            'bab1' => 84,
            'bab2' => 86,
            'bab3' => 85,
            'bab4' => 84,
            'format' => 86,
            'penyajian' => 85,
            'bahasa' => 86,
            'tanyaJawab' => 84,
            'usulanGuru' => 'Layak disahkan Lulus pada rapat yudisium.',
        ];

        // Gerbang 2: ditolak jika siswa belum mengunggah PDF laporan
        $this->actingAs($fixtures['guruA']['user'])
            ->from("/guru/penilaian/{$pklA->id_pkl}/edit")
            ->post("/guru/penilaian/{$pklA->id_pkl}", $rubricPayload)
            ->assertRedirect("/guru/penilaian/{$pklA->id_pkl}/edit")
            ->assertSessionHasErrors('penilaian');

        // Siswa mengunggah PDF laporan di /bimbingan
        $this->attachPdf($pklA, $fixtures['studentA']['user']);

        // Sikap=88 (50%), Teknis=85 (20%), KetBaru=86 (10%), Laporan=85 (20%) => 44+17+8.6+17 = 86.6 => 87
        $this->actingAs($fixtures['guruA']['user'])
            ->post("/guru/penilaian/{$pklA->id_pkl}", $rubricPayload)
            ->assertRedirect("/guru/penilaian/{$pklA->id_pkl}/edit")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('nilai_akhir', [
            'id_pkl' => $pklA->id_pkl,
            'total_nilai' => 87,
            'catatan' => 'Layak disahkan Lulus pada rapat yudisium.',
        ]);

        // Cek halaman Siswa /penilaian/Laporan dan /penilaian/akhir langsung memantulkan nilai asli
        $this->actingAs($fixtures['studentA']['user'])
            ->get('/penilaian/Laporan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/Laporan')
                ->where('analisisItems.0.nilai', 85)
                ->where('panduanItems.1.nilai', 84)
                ->where('panduanItems.7.nilai', 85)
                ->where('panduanItems.8.nilai', 86)
                ->where('panduanItems.9.nilai', 84)
            );

        $this->actingAs($fixtures['studentA']['user'])
            ->get('/penilaian/akhir')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/NilaiAkhir')
                ->where('studentInfo.nama', 'Siswa Nilai A')
                ->where('gradeItems.0.nilai', 88)
                ->where('gradeItems.1.nilai', 85)
                ->where('gradeItems.2.nilai', 86)
                ->where('gradeItems.3.nilai', 85)
                ->where('totalNilai', 87)
                ->where('kelulusan', 'Menunggu Pengesahan Kaprodi')
                ->where('signatures.sekolah.isApproved', false)
            );
    }

    public function test_kaprodi_ratifies_lulus_and_remedial_and_non_kaprodi_is_forbidden(): void
    {
        $fixtures = $this->seedPenilaianFixtures();
        $pklA = $fixtures['studentA']['pkl'];

        // Non-kaprodi guru ditolak mengesahkan kelulusan
        $this->actingAs($fixtures['guruA']['user'])
            ->post("/guru/penilaian/{$pklA->id_pkl}/pengesahan", [
                'kelulusan' => 'Lulus',
            ])
            ->assertStatus(403);

        // Kaprodi ditolak mengesahkan Lulus sebelum nilai 4 komponen + PDF lengkap
        $this->actingAs($fixtures['kaprodi']['user'])
            ->from("/guru/penilaian/{$pklA->id_pkl}")
            ->post("/guru/penilaian/{$pklA->id_pkl}/pengesahan", [
                'kelulusan' => 'Lulus',
            ])
            ->assertRedirect("/guru/penilaian/{$pklA->id_pkl}")
            ->assertSessionHasErrors('kelulusan');

        // Lengkapi DUDI (dengan nilai KetBaru < 75 dulu untuk uji jalur Remedial)
        $this->seedDudiScores($pklA, 85, 84, 70);
        $this->attachPdf($pklA, $fixtures['studentA']['user']);

        $payload = [
            'analisisUsaha' => 84,
            'bab1' => 84,
            'bab2' => 84,
            'bab3' => 84,
            'bab4' => 84,
            'format' => 84,
            'penyajian' => 84,
            'bahasa' => 84,
            'tanyaJawab' => 84,
            'usulanGuru' => 'Perlu perbaikan keterampilan baru.',
        ];
        $this->actingAs($fixtures['guruA']['user'])
            ->post("/guru/penilaian/{$pklA->id_pkl}", $payload)
            ->assertRedirect();

        // Lulus ditolak karena KetBaru 70 < KKM 75
        $this->actingAs($fixtures['kaprodi']['user'])
            ->from("/guru/penilaian/{$pklA->id_pkl}")
            ->post("/guru/penilaian/{$pklA->id_pkl}/pengesahan", [
                'kelulusan' => 'Lulus',
            ])
            ->assertSessionHasErrors('kelulusan');

        // Kaprodi tidak dapat memvonis Tidak Lulus secara subjektif di form pengesahan
        $this->actingAs($fixtures['kaprodi']['user'])
            ->from("/guru/penilaian/{$pklA->id_pkl}")
            ->post("/guru/penilaian/{$pklA->id_pkl}/pengesahan", [
                'kelulusan' => 'Tidak Lulus',
            ])
            ->assertSessionHasErrors('kelulusan');

        // Kaprodi menetapkan Remedial
        $this->actingAs($fixtures['kaprodi']['user'])
            ->post("/guru/penilaian/{$pklA->id_pkl}/pengesahan", [
                'kelulusan' => 'Remedial',
                'catatan' => 'Remedial komponen Keterampilan Baru DUDI.',
            ])
            ->assertRedirect("/guru/penilaian/{$pklA->id_pkl}")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('nilai_akhir', [
            'id_pkl' => $pklA->id_pkl,
            'kelulusan' => 'Remedial',
            'approved_lulus_by_kaprodi' => $fixtures['kaprodi']['guru']->id_guru,
        ]);

        // Setelah perbaikan nilai KetBaru menjadi 82 & Guru menyimpan ulang nilai
        $this->seedDudiScores($pklA, 85, 84, 82);
        $this->actingAs($fixtures['guruA']['user'])
            ->post("/guru/penilaian/{$pklA->id_pkl}", $payload)
            ->assertRedirect();

        // Kaprodi mengesahkan Lulus
        $this->actingAs($fixtures['kaprodi']['user'])
            ->post("/guru/penilaian/{$pklA->id_pkl}/pengesahan", [
                'kelulusan' => 'Lulus',
                'catatan' => 'Selamat, dinyatakan lulus PKL.',
            ])
            ->assertRedirect("/guru/penilaian/{$pklA->id_pkl}")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('nilai_akhir', [
            'id_pkl' => $pklA->id_pkl,
            'kelulusan' => 'Lulus',
            'approved_lulus_by_kaprodi' => $fixtures['kaprodi']['guru']->id_guru,
        ]);

        // Status PKL otomatis menjadi selesai setelah masa PKL berakhir & disahkan Lulus
        $this->assertDatabaseHas('pkl', [
            'id_pkl' => $pklA->id_pkl,
            'status' => 'selesai',
        ]);

        // Nilai guru terkunci setelah disahkan Lulus
        $this->actingAs($fixtures['guruA']['user'])
            ->from("/guru/penilaian/{$pklA->id_pkl}/edit")
            ->post("/guru/penilaian/{$pklA->id_pkl}", $payload)
            ->assertSessionHasErrors('penilaian');

        // Halaman Siswa /penilaian/akhir menampilkan Lulus + nama Kaprodi
        $this->actingAs($fixtures['studentA']['user'])
            ->get('/penilaian/akhir')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kelulusan', 'Lulus')
                ->where('signatures.sekolah.isApproved', true)
                ->where('signatures.sekolah.nama', 'Bapak Kaprodi RPL')
            );
    }
}
