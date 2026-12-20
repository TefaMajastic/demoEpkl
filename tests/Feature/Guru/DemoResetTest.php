<?php

namespace Tests\Feature\Guru;

use App\Models\Absensi;
use App\Models\File;
use App\Models\Guru;
use App\Models\JurnalHarian;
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
use App\Models\Visit;
use Carbon\Carbon;
use Database\Seeders\JurusanSeeder;
use Database\Seeders\PenilaianMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DemoResetTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedDemoFixtures(): array
    {
        $this->seed([JurusanSeeder::class, PenilaianMasterSeeder::class]);
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 10, 0, 0, 'Asia/Jakarta'));
        Storage::fake('public');
        config([
            'app.demo_reset_enabled' => true,
            'filesystems.disks.s3.key' => null,
            'filesystems.disks.s3.secret' => null,
            'filesystems.disks.s3.bucket' => null,
        ]);

        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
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

        $rplId = JurusanSeeder::resolveId('RPL');

        $makePair = function (string $suffix, string $companyName) use ($roleGuru, $roleSiswa, $roleDudi, $periode, $rplId) {
            $perusahaan = Perusahaan::create([
                'nama_perusahaan' => $companyName,
                'alamat_perusahaan' => 'Kebayoran Lama',
                'status_kerjasama' => 'Aktif',
                'is_active' => true,
                'latitude' => -6.228237,
                'longitude' => 106.786019,
            ]);

            $userDudi = User::create([
                'username' => "dudi_{$suffix}_" . uniqid(),
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $userDudi->roles()->attach($roleDudi->id_role);
            $pembimbing = PembimbingPerusahaan::create([
                'id_user' => $userDudi->id_user,
                'id_perusahaan' => $perusahaan->id_perusahaan,
                'nama_pembimbing' => "Mentor {$suffix}",
            ]);

            $userGuru = User::create([
                'username' => "guru_{$suffix}_" . uniqid(),
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $userGuru->roles()->attach($roleGuru->id_role);
            $guru = Guru::create([
                'id_user' => $userGuru->id_user,
                'nama_guru' => "Guru {$suffix}",
                'jabatan' => 'Guru Pembimbing',
                'id_jurusan' => $rplId,
                'status' => 'aktif',
            ]);

            $userSiswa = User::create([
                'username' => "siswa_{$suffix}_" . uniqid(),
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $userSiswa->roles()->attach($roleSiswa->id_role);
            $siswa = Siswa::create([
                'id_user' => $userSiswa->id_user,
                'nis' => '100' . random_int(1000, 9999),
                'nama_lengkap' => "Siswa {$suffix}",
                'kelas_siswa' => 'XII RPL 1',
                'id_jurusan' => $rplId,
                'status' => 'Aktif',
            ]);

            $praPkl = PraPkl::create([
                'id_siswa' => $siswa->id_siswa,
                'id_periode' => $periode->id_periode,
                'approved_by_kaprodi' => $guru->id_guru,
                'status_approval' => 'approved',
            ]);

            $pengajuan = PengajuanPerusahaan::create([
                'id_prapkl' => $praPkl->id_prapkl,
                'id_perusahaan' => $perusahaan->id_perusahaan,
                'approved_by_kaprodi' => $guru->id_guru,
                'status_approval' => 'approved',
            ]);

            $pkl = Pkl::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_guru' => $guru->id_guru,
                'id_pembimbing' => $pembimbing->id_pembimbing,
                'status' => 'aktif',
                'tanggal_mulai' => '2026-07-06',
                'tanggal_selesai' => '2026-12-31',
            ]);

            return compact('userGuru', 'guru', 'userSiswa', 'siswa', 'perusahaan', 'praPkl', 'pengajuan', 'pkl');
        };

        return [
            'a' => $makePair('A', 'Mitra Uji A'),
            'b' => $makePair('B', 'Mitra Uji B'),
        ];
    }

    public function test_demo_reset_resets_specific_modules_and_files_while_keeping_prapkl_intact(): void
    {
        $fx = $this->seedDemoFixtures();
        $userGuru = $fx['a']['userGuru'];
        $guru = $fx['a']['guru'];
        $pkl = $fx['a']['pkl'];
        $perusahaan = $fx['a']['perusahaan'];

        // Seed today + yesterday Absensi + files
        Storage::disk('public')->put("absensi-datang/{$pkl->id_pkl}/today.webp", 'img');
        Storage::disk('public')->put("absensi-datang/{$pkl->id_pkl}/yesterday.webp", 'img');

        $absToday = Absensi::create([
            'id_pkl' => $pkl->id_pkl,
            'tanggal' => '2026-12-20',
            'jam_datang' => '08:00:00',
            'status' => 'Masuk',
        ]);
        File::create([
            'reference_type' => Absensi::class,
            'reference_id' => $absToday->id_absensi,
            'ori_name' => 'today.webp',
            'stored_name' => 'today.webp',
            'path' => "absensi-datang/{$pkl->id_pkl}/today.webp",
            'mime_type' => 'image/webp',
            'size' => 3,
            'storage_disk' => 'public',
        ]);

        $absYesterday = Absensi::create([
            'id_pkl' => $pkl->id_pkl,
            'tanggal' => '2026-12-19',
            'jam_datang' => '08:00:00',
            'status' => 'Masuk',
        ]);
        File::create([
            'reference_type' => Absensi::class,
            'reference_id' => $absYesterday->id_absensi,
            'ori_name' => 'yesterday.webp',
            'stored_name' => 'yesterday.webp',
            'path' => "absensi-datang/{$pkl->id_pkl}/yesterday.webp",
            'mime_type' => 'image/webp',
            'size' => 3,
            'storage_disk' => 'public',
        ]);

        // Seed today Jurnal, today Visit, CP, Report PDF + Scores + Ratification
        JurnalHarian::create([
            'id_pkl' => $pkl->id_pkl,
            'tanggal' => '2026-12-20',
            'kegiatan' => 'Uji jurnal hari ini',
            'status' => 'pending',
        ]);
        Visit::create([
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'id_guru' => $guru->id_guru,
            'tanggal_visit' => '2026-12-20',
            'catatan' => 'Visit uji hari ini',
        ]);
        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => 4,
            'catatan' => 'Uraian CP 1',
        ]);
        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => 1,
            'nilai' => 90,
        ]);
        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => 9,
            'nilai' => 88,
        ]);

        Storage::disk('public')->put("laporan/{$pkl->id_pkl}/laporan.pdf", '%PDF');
        $nilaiAkhir = NilaiAkhir::create([
            'id_pkl' => $pkl->id_pkl,
            'approved_lulus_by_kaprodi' => $guru->id_guru,
            'total_nilai' => 88,
            'kelulusan' => 'Lulus',
        ]);
        File::create([
            'reference_type' => NilaiAkhir::class,
            'reference_id' => $nilaiAkhir->id_nilaiakhir,
            'ori_name' => 'laporan.pdf',
            'stored_name' => 'laporan.pdf',
            'path' => "laporan/{$pkl->id_pkl}/laporan.pdf",
            'mime_type' => 'application/pdf',
            'size' => 4,
            'storage_disk' => 'public',
        ]);
        $pkl->update(['status' => 'selesai']);

        // Dashboard shows Demo Reset card enabled
        $this->actingAs($userGuru)
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('demoReset.enabled', true)
                ->where('demoReset.students.0.id_pkl', $pkl->id_pkl)
                ->where('demoReset.students.0.todayAbsensiExists', true)
            );

        // 1. Reset presensi_hari_ini removes today only & cleans storage file
        $this->actingAs($userGuru)
            ->post('/guru/demo-reset', ['id_pkl' => $pkl->id_pkl, 'module' => 'presensi_hari_ini'])
            ->assertRedirect('/guru/dashboard')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('absensi', ['id_absensi' => $absToday->id_absensi]);
        $this->assertDatabaseHas('absensi', ['id_absensi' => $absYesterday->id_absensi]);
        Storage::disk('public')->assertMissing("absensi-datang/{$pkl->id_pkl}/today.webp");
        Storage::disk('public')->assertExists("absensi-datang/{$pkl->id_pkl}/yesterday.webp");

        // 2. Reset jurnal_hari_ini & visit_hari_ini
        $this->actingAs($userGuru)
            ->post('/guru/demo-reset', ['id_pkl' => $pkl->id_pkl, 'module' => 'jurnal_hari_ini'])
            ->assertRedirect('/guru/dashboard');
        $this->assertDatabaseCount('jurnal_harian', 0);

        $this->actingAs($userGuru)
            ->post('/guru/demo-reset', ['id_pkl' => $pkl->id_pkl, 'module' => 'visit_hari_ini'])
            ->assertRedirect('/guru/dashboard');
        $this->assertDatabaseCount('visit', 0);

        // 3. Reset pengesahan_kelulusan keeps PDF & rubric scores intact
        $this->actingAs($userGuru)
            ->post('/guru/demo-reset', ['id_pkl' => $pkl->id_pkl, 'module' => 'pengesahan_kelulusan'])
            ->assertRedirect('/guru/dashboard');
        $nilaiAkhir->refresh();
        $this->assertNull($nilaiAkhir->approved_lulus_by_kaprodi);
        $this->assertNull($nilaiAkhir->kelulusan);
        $this->assertSame('aktif', $pkl->fresh()->status);
        Storage::disk('public')->assertExists("laporan/{$pkl->id_pkl}/laporan.pdf");

        // 4. Reset laporan_dan_nilai clears PDF + indicator 9 but keeps Sikap (1) & CP (4)
        $this->actingAs($userGuru)
            ->post('/guru/demo-reset', ['id_pkl' => $pkl->id_pkl, 'module' => 'laporan_dan_nilai'])
            ->assertRedirect('/guru/dashboard');
        Storage::disk('public')->assertMissing("laporan/{$pkl->id_pkl}/laporan.pdf");
        $this->assertDatabaseMissing('penilaian_detail', ['id_pkl' => $pkl->id_pkl, 'id_indikator' => 9]);
        $this->assertDatabaseHas('penilaian_detail', ['id_pkl' => $pkl->id_pkl, 'id_indikator' => 1]);
        $this->assertDatabaseHas('penilaian_detail', ['id_pkl' => $pkl->id_pkl, 'id_indikator' => 4]);

        // 5. Reset sinkronisasi_cp clears indicator 4, keeps Sikap (1)
        $this->actingAs($userGuru)
            ->post('/guru/demo-reset', ['id_pkl' => $pkl->id_pkl, 'module' => 'sinkronisasi_cp'])
            ->assertRedirect('/guru/dashboard');
        $this->assertDatabaseMissing('penilaian_detail', ['id_pkl' => $pkl->id_pkl, 'id_indikator' => 4]);
        $this->assertDatabaseHas('penilaian_detail', ['id_pkl' => $pkl->id_pkl, 'id_indikator' => 1]);

        // Pra-PKL & placement untouched
        $this->assertDatabaseHas('prapkl', ['id_prapkl' => $fx['a']['praPkl']->id_prapkl]);
        $this->assertDatabaseHas('pengajuan_perusahaan', ['id_pengajuan' => $fx['a']['pengajuan']->id_pengajuan]);
        $this->assertDatabaseHas('pkl', ['id_pkl' => $pkl->id_pkl]);
    }

    public function test_demo_reset_enforces_scope_role_and_env_toggle(): void
    {
        $fx = $this->seedDemoFixtures();

        // Cross-guru reset forbidden
        $this->actingAs($fx['a']['userGuru'])
            ->post('/guru/demo-reset', [
                'id_pkl' => $fx['b']['pkl']->id_pkl,
                'module' => 'presensi_hari_ini',
            ])
            ->assertStatus(403);

        // Siswa forbidden
        $this->actingAs($fx['a']['userSiswa'])
            ->post('/guru/demo-reset', [
                'id_pkl' => $fx['a']['pkl']->id_pkl,
                'module' => 'presensi_hari_ini',
            ])
            ->assertStatus(403);

        // Disabled via config/env -> 403 + hidden on dashboard
        config(['app.demo_reset_enabled' => false]);

        $this->actingAs($fx['a']['userGuru'])
            ->get('/guru/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('demoReset.enabled', false)
                ->where('demoReset.students', [])
            );

        $this->actingAs($fx['a']['userGuru'])
            ->post('/guru/demo-reset', [
                'id_pkl' => $fx['a']['pkl']->id_pkl,
                'module' => 'presensi_hari_ini',
            ])
            ->assertStatus(403);
    }
}
