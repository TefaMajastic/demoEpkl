<?php

namespace Tests\Feature\Siswa;

use App\Models\Guru;
use App\Models\PembimbingPerusahaan;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\RiwayatPengalihanPembimbing;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VisitTest extends TestCase
{
    use RefreshDatabase;

    private function seedStudentVisitFixtures(): array
    {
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

        $companyA = Perusahaan::create([
            'nama_perusahaan' => 'Majastic Studio',
            'alamat_perusahaan' => 'Kawasan Inovasi Majalengka',
            'bidang_usaha' => 'UI/UX',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $companyB = Perusahaan::create([
            'nama_perusahaan' => 'PT Mitra Kedua',
            'alamat_perusahaan' => 'Bandung',
            'bidang_usaha' => 'RPL',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $userDudi = User::create([
            'username' => 'dudi_sv_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $companyA->id_perusahaan,
            'nama_pembimbing' => 'Mentor Goweb',
        ]);

        $createGuru = function (string $username, string $nama) use ($roleGuru): array {
            $user = User::create([
                'username' => $username,
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $user->roles()->attach($roleGuru->id_role);

            $guru = Guru::create([
                'id_user' => $user->id_user,
                'nomor_induk_kepegawaian' => '19870101201501' . rand(1000, 9999),
                'nama_guru' => $nama,
                'jabatan' => 'Guru Pembimbing',
                'status' => 'aktif',
            ]);

            return ['user' => $user, 'guru' => $guru];
        };

        $guruA = $createGuru('guru_sv_a_' . uniqid(), 'Bapak Guru A');
        $guruB = $createGuru('guru_sv_b_' . uniqid(), 'Ibu Guru B');

        $userSiswa = User::create([
            'username' => 'siswa_sv_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userSiswa->roles()->attach($roleSiswa->id_role);

        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '105240001',
            'nama_lengkap' => 'Siswa Visit Uji',
            'kelas_siswa' => 'XI RPL A',
            'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId('RPL'),
        ]);

        $praPkl = PraPkl::create([
            'id_siswa' => $siswa->id_siswa,
            'id_periode' => $periode->id_periode,
            'approved_by_kaprodi' => $guruA['guru']->id_guru,
            'status_approval' => 'approved',
            'approved_at' => now(),
        ]);

        $pengajuan = PengajuanPerusahaan::create([
            'id_prapkl' => $praPkl->id_prapkl,
            'id_perusahaan' => $companyA->id_perusahaan,
            'approved_by_kaprodi' => $guruA['guru']->id_guru,
            'status_approval' => 'approved',
            'tanggal_pengajuan' => '2026-07-01',
            'tanggal_respon' => '2026-07-03',
        ]);

        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guruA['guru']->id_guru,
            'id_pembimbing' => $pembimbing->id_pembimbing,
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-06',
            'tanggal_selesai' => '2026-12-31',
        ]);

        return [
            'userSiswa' => $userSiswa,
            'guruA' => $guruA,
            'guruB' => $guruB,
            'companyA' => $companyA,
            'companyB' => $companyB,
            'pkl' => $pkl,
        ];
    }

    public function test_guest_and_guru_cannot_access_student_visit_routes(): void
    {
        $fixtures = $this->seedStudentVisitFixtures();

        $this->get('/visit')->assertRedirect('/login');

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/visit')
            ->assertRedirect('/guru/dashboard');
    }

    public function test_student_only_sees_visits_from_own_company_and_own_guru_read_only(): void
    {
        $fixtures = $this->seedStudentVisitFixtures();

        $visitOwn = Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $fixtures['guruA']['guru']->id_guru,
            'tanggal_visit' => '2026-12-19',
            'catatan' => 'Evaluasi resmi untuk siswa bimbingan Guru A.',
            'created_at' => Carbon::create(2026, 12, 19, 10, 15, 0, 'Asia/Jakarta')->utc(),
        ]);

        // Visit oleh guru berbeda di perusahaan yang sama tidak boleh muncul
        $visitOtherGuruSameCompany = Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $fixtures['guruB']['guru']->id_guru,
            'tanggal_visit' => '2026-12-18',
            'catatan' => 'Catatan milik Guru B di lokasi yang sama.',
            'created_at' => now(),
        ]);

        // Visit oleh guru yang sama di perusahaan lain juga tidak boleh muncul
        $visitOwnGuruOtherCompany = Visit::create([
            'id_perusahaan' => $fixtures['companyB']->id_perusahaan,
            'id_guru' => $fixtures['guruA']['guru']->id_guru,
            'tanggal_visit' => '2026-12-17',
            'catatan' => 'Catatan di perusahaan lain.',
            'created_at' => now(),
        ]);

        $this->actingAs($fixtures['userSiswa'])
            ->get('/visit')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Visit/Index')
                ->has('riwayatVisit', 1)
                ->where('riwayatVisit.0.id_visit', $visitOwn->id_visit)
                ->where('riwayatVisit.0.catatan', 'Evaluasi resmi untuk siswa bimbingan Guru A.')
                ->where('riwayatVisit.0.created_at', '2026-12-19 10:15')
            );

        $this->actingAs($fixtures['userSiswa'])
            ->get("/visit/{$visitOwn->id_visit}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Visit/Show')
                ->where('visit.id_visit', $visitOwn->id_visit)
                ->where('visit.guru.nama_guru', 'Bapak Guru A')
            );

        // Ditolak akses 403 ke visit guru lain atau perusahaan lain
        $this->actingAs($fixtures['userSiswa'])
            ->get("/visit/{$visitOtherGuruSameCompany->id_visit}")
            ->assertStatus(403);

        $this->actingAs($fixtures['userSiswa'])
            ->get("/visit/{$visitOwnGuruOtherCompany->id_visit}")
            ->assertStatus(403);

        $this->actingAs($fixtures['userSiswa'])
            ->get('/visit/999999')
            ->assertStatus(404);
    }

    public function test_student_retains_previous_guru_visits_after_reassignment_only(): void
    {
        $fixtures = $this->seedStudentVisitFixtures();

        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $userGuruC = User::create([
            'username' => 'guru_sv_c_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userGuruC->roles()->attach($roleGuru->id_role);
        $guruC = Guru::create([
            'id_user' => $userGuruC->id_user,
            'nomor_induk_kepegawaian' => '19880101201501' . rand(1000, 9999),
            'nama_guru' => 'Bapak Guru C',
            'jabatan' => 'Guru Pembimbing',
            'status' => 'aktif',
        ]);

        $visitOldGuru = Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $fixtures['guruA']['guru']->id_guru,
            'tanggal_visit' => '2026-12-10',
            'catatan' => 'Visit sebelum pengalihan pembimbing.',
            'created_at' => now(),
        ]);

        // Alihkan PKL dari guruA ke guruB dan catat riwayatnya
        $fixtures['pkl']->update(['id_guru' => $fixtures['guruB']['guru']->id_guru]);
        RiwayatPengalihanPembimbing::create([
            'id_pkl' => $fixtures['pkl']->id_pkl,
            'id_guru_lama' => $fixtures['guruA']['guru']->id_guru,
            'id_guru_baru' => $fixtures['guruB']['guru']->id_guru,
            'alasan' => 'Penyesuaian beban bimbingan',
        ]);

        $visitNewGuru = Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $fixtures['guruB']['guru']->id_guru,
            'tanggal_visit' => '2026-12-20',
            'catatan' => 'Visit setelah pengalihan pembimbing.',
            'created_at' => now(),
        ]);

        $visitUnrelatedGuru = Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $guruC->id_guru,
            'tanggal_visit' => '2026-12-21',
            'catatan' => 'Visit guru tidak terkait.',
            'created_at' => now(),
        ]);

        $this->actingAs($fixtures['userSiswa'])
            ->get('/visit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Visit/Index')
                ->has('riwayatVisit', 2)
                ->where('riwayatVisit.0.id_visit', $visitNewGuru->id_visit)
                ->where('riwayatVisit.1.id_visit', $visitOldGuru->id_visit)
            );

        $this->actingAs($fixtures['userSiswa'])->get("/visit/{$visitOldGuru->id_visit}")->assertOk();
        $this->actingAs($fixtures['userSiswa'])->get("/visit/{$visitNewGuru->id_visit}")->assertOk();
        $this->actingAs($fixtures['userSiswa'])->get("/visit/{$visitUnrelatedGuru->id_visit}")->assertStatus(403);
    }
}
