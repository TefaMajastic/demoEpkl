<?php

namespace Tests\Feature\Guru;

use App\Models\Guru;
use App\Models\PembimbingPerusahaan;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuruVisitTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedVisitFixtures(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 14, 0, 0, 'Asia/Jakarta'));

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

        $companyA = Perusahaan::create([
            'nama_perusahaan' => 'Majastic Studio',
            'alamat_perusahaan' => 'Kawasan Inovasi Majalengka',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $companyB = Perusahaan::create([
            'nama_perusahaan' => 'Global Solusi Sistem',
            'alamat_perusahaan' => 'Gedung Sate Area, Bandung',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $companyUnassigned = Perusahaan::create([
            'nama_perusahaan' => 'PT Mitra Luar',
            'alamat_perusahaan' => 'Jakarta',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $userDudi = User::create([
            'username' => 'dudi_visit_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $companyA->id_perusahaan,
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

        $guruA = $createGuru($roleGuru, 'guru_visit_a_' . uniqid(), 'Bapak Guru A', 'RPL');
        $guruB = $createGuru($roleKaprodi, 'guru_visit_b_' . uniqid(), 'Bapak Kaprodi TKJ', 'TKJ');

        $placeStudent = function (
            Guru $guru,
            Perusahaan $perusahaan,
            string $username,
            string $nama,
            string $nis
        ) use ($roleSiswa, $periode, $pembimbing): array {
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

        $studentA1 = $placeStudent($guruA['guru'], $companyA, 'siswa_v_a1_' . uniqid(), 'Siswa A Satu', '105230001');
        $studentA2 = $placeStudent($guruA['guru'], $companyA, 'siswa_v_a2_' . uniqid(), 'Siswa A Dua', '105230002');
        $studentB1 = $placeStudent($guruB['guru'], $companyA, 'siswa_v_b1_' . uniqid(), 'Siswa B Satu', '105230003');

        return [
            'guruA' => $guruA,
            'guruB' => $guruB,
            'companyA' => $companyA,
            'companyB' => $companyB,
            'companyUnassigned' => $companyUnassigned,
            'studentA1' => $studentA1,
            'studentA2' => $studentA2,
            'studentB1' => $studentB1,
        ];
    }

    public function test_guru_can_view_scoped_visits_and_create_form_with_server_wib_date(): void
    {
        $fixtures = $this->seedVisitFixtures();

        Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $fixtures['guruA']['guru']->id_guru,
            'tanggal_visit' => '2026-12-10',
            'catatan' => 'Evaluasi awal kinerja siswa di Majastic Studio.',
            'created_at' => Carbon::create(2026, 12, 10, 10, 30, 0, 'Asia/Jakarta')->utc(),
        ]);

        // Visit milik guru B di perusahaan sama tidak boleh bocor ke guru A
        Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $fixtures['guruB']['guru']->id_guru,
            'tanggal_visit' => '2026-12-11',
            'catatan' => 'Kunjungan pembimbing B.',
            'created_at' => Carbon::create(2026, 12, 11, 9, 0, 0, 'Asia/Jakarta')->utc(),
        ]);

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/visit')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Visit/Index')
                ->has('visits', 1)
                ->where('visits.0.perusahaan', 'Majastic Studio')
                ->where('visits.0.siswaDisplay', 'Siswa A Satu, Siswa A Dua')
                ->where('visits.0.tanggal', '10 Des 2026')
            );

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/visit/create')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Visit/Create')
                ->where('guruName', 'Bapak Guru A')
                ->where('serverDate', '19 Desember 2026')
                ->where('serverShortDate', '19 Des 2026')
                ->has('companyOptions', 1)
                ->where('companyOptions.0.id_perusahaan', $fixtures['companyA']->id_perusahaan)
                ->where('companyOptions.0.visited_today', false)
                ->has('companyOptions.0.students', 2)
            );
    }

    public function test_guru_can_store_visit_with_locked_server_date_and_immutable_rules(): void
    {
        $fixtures = $this->seedVisitFixtures();

        // Kirim tanggal_visit palsu untuk memastikan server mengabaikannya
        $response = $this->actingAs($fixtures['guruA']['user'])
            ->post('/guru/visit', [
                'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
                'tanggal_visit' => '2020-01-01',
                'catatan' => 'Siswa aktif mengerjakan modul API dan berkolaborasi baik dengan tim DUDI.',
                'paraf_confirmed' => true,
            ]);

        $visit = Visit::where('id_guru', $fixtures['guruA']['guru']->id_guru)->firstOrFail();

        $response->assertRedirect(route('guru.visit.show', ['id' => $visit->id_visit, 'saved' => 1]));
        $this->assertSame('2026-12-19', $visit->tanggal_visit->format('Y-m-d'));

        // Detail halaman tampil dengan toast tersimpan & daftar siswa bimbingan di perusahaan
        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/visit/{$visit->id_visit}?saved=1")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Visit/Show')
                ->where('saved', true)
                ->where('visitData.perusahaan', 'Majastic Studio')
                ->where('visitData.tanggalLengkap', '19 Desember 2026')
                ->where('visitData.siswaDisplay', 'Siswa A Satu, Siswa A Dua')
                ->where('visitData.guru', 'Bapak Guru A')
            );

        // Tidak ada endpoint edit/hapus (immutability rule)
        $this->actingAs($fixtures['guruA']['user'])
            ->delete("/guru/visit/{$visit->id_visit}")
            ->assertStatus(405);
    }

    public function test_store_blocks_duplicate_same_day_unassigned_company_and_missing_paraf(): void
    {
        $fixtures = $this->seedVisitFixtures();

        // Missing paraf & short catatan
        $this->actingAs($fixtures['guruA']['user'])
            ->from('/guru/visit/create')
            ->post('/guru/visit', [
                'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
                'catatan' => 'Singkat',
                'paraf_confirmed' => false,
            ])
            ->assertRedirect('/guru/visit/create')
            ->assertSessionHasErrors(['catatan', 'paraf_confirmed']);

        // Unassigned company rejected
        $this->actingAs($fixtures['guruA']['user'])
            ->from('/guru/visit/create')
            ->post('/guru/visit', [
                'id_perusahaan' => $fixtures['companyUnassigned']->id_perusahaan,
                'catatan' => 'Mencoba mencatat kunjungan di perusahaan yang bukan bimbingan.',
                'paraf_confirmed' => true,
            ])
            ->assertRedirect('/guru/visit/create')
            ->assertSessionHasErrors('id_perusahaan');

        // Store first valid visit today
        $this->actingAs($fixtures['guruA']['user'])
            ->post('/guru/visit', [
                'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
                'catatan' => 'Kunjungan pertama hari ini di perusahaan mitra.',
                'paraf_confirmed' => true,
            ])
            ->assertRedirect();

        // Second visit same guru + company + day rejected
        $this->actingAs($fixtures['guruA']['user'])
            ->from('/guru/visit/create')
            ->post('/guru/visit', [
                'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
                'catatan' => 'Mencoba input visit kedua di tanggal yang sama.',
                'paraf_confirmed' => true,
            ])
            ->assertRedirect('/guru/visit/create')
            ->assertSessionHasErrors('id_perusahaan');

        // Another guru with students at same company CAN still log their own visit today
        $this->actingAs($fixtures['guruB']['user'])
            ->post('/guru/visit', [
                'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
                'catatan' => 'Kunjungan Kaprodi B memantau siswa B1 pada hari yang sama.',
                'paraf_confirmed' => true,
            ])
            ->assertRedirect();

        // On next WIB day, guru A can log another visit for companyA
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 9, 0, 0, 'Asia/Jakarta'));
        $this->actingAs($fixtures['guruA']['user'])
            ->post('/guru/visit', [
                'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
                'catatan' => 'Kunjungan lanjutan keesokan harinya.',
                'paraf_confirmed' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('visit', 3);
    }

    public function test_cross_guru_cannot_view_another_gurus_visit_detail(): void
    {
        $fixtures = $this->seedVisitFixtures();

        $visitGuruA = Visit::create([
            'id_perusahaan' => $fixtures['companyA']->id_perusahaan,
            'id_guru' => $fixtures['guruA']['guru']->id_guru,
            'tanggal_visit' => '2026-12-19',
            'catatan' => 'Catatan khusus siswa guru A.',
            'created_at' => now(),
        ]);

        $this->actingAs($fixtures['guruB']['user'])
            ->get("/guru/visit/{$visitGuruA->id_visit}")
            ->assertStatus(403);

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/visit/999999')
            ->assertStatus(404);

        $this->actingAs($fixtures['studentA1']['user'])
            ->get('/guru/visit')
            ->assertStatus(403);
    }
}
