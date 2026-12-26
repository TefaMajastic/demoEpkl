<?php

namespace Tests\Feature\Guru;

use App\Models\Absensi;
use App\Models\File;
use App\Models\Guru;
use App\Models\JurnalHarian;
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
use App\Models\Visit;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\JurusanSeeder;
use Database\Seeders\PklSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuruMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedTwoGurusMasterFixtures(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 19, 15, 0, 0, 'Asia/Jakarta')->utc());
        $this->seed(JurusanSeeder::class);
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

        $perusahaanA = Perusahaan::create([
            'nama_perusahaan' => 'Majastic Studio',
            'alamat_perusahaan' => 'Kawasan Inovasi Majalengka',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $perusahaanB = Perusahaan::create([
            'nama_perusahaan' => 'Global Solusi Sistem',
            'alamat_perusahaan' => 'Gedung Sate Area, Bandung',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $userDudi = User::create([
            'username' => 'dudi_master_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $perusahaanA->id_perusahaan,
            'nama_pembimbing' => 'Mentor Goweb',
            'jabatan' => 'Lead Developer',
        ]);

        $createGuru = function (Role $role, string $username, string $nama, string $nip, string $jabatan, ?string $jurusanCode = 'RPL'): array {
            $user = User::create([
                'username' => $username,
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $user->roles()->attach($role->id_role);

            $guru = Guru::create([
                'id_user' => $user->id_user,
                'nomor_induk_kepegawaian' => $nip,
                'nama_guru' => $nama,
                'nomor_telepon' => '+62 813-0000-1111',
                'jabatan' => $jabatan,
                'id_jurusan' => $jurusanCode ? JurusanSeeder::resolveId($jurusanCode) : null,
                'status' => 'aktif',
            ]);

            return ['user' => $user, 'guru' => $guru];
        };

        $guruA = $createGuru($roleGuru, 'guru_master_a_' . uniqid(), 'Guru Pembimbing A', '198701012015011001', 'Guru Pembimbing', 'RPL');
        $guruB = $createGuru($roleKaprodi, 'kaprodi_master_b_' . uniqid(), 'Kaprodi B', '198401012011011002', 'Kepala Program Studi', 'DKV');

        $placeStudent = function (
            Guru $guru,
            Perusahaan $perusahaan,
            string $username,
            string $nama,
            string $nis,
            string $jurusan,
            string $statusPkl,
            string $tanggalSelesai = '2026-12-31'
        ) use ($roleSiswa, $periode, $pembimbing): Pkl {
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
                'id_jurusan' => JurusanSeeder::resolveId($jurusan),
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

            return Pkl::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_guru' => $guru->id_guru,
                'id_pembimbing' => $pembimbing->id_pembimbing,
                'status' => $statusPkl,
                'tanggal_mulai' => '2026-07-06',
                'tanggal_selesai' => $tanggalSelesai,
            ]);
        };

        $pklA1 = $placeStudent($guruA['guru'], $perusahaanA, 'siswa_a1_' . uniqid(), 'Siswa Bimbingan A1', '105220001', 'Rekayasa Perangkat Lunak', 'aktif', '2026-12-31');
        $pklA2 = $placeStudent($guruA['guru'], $perusahaanB, 'siswa_a2_' . uniqid(), 'Siswa Bimbingan A2', '105220002', 'Teknik Komputer Jaringan', 'aktif', '2026-12-18');
        $pklB1 = $placeStudent($guruB['guru'], $perusahaanA, 'siswa_b1_' . uniqid(), 'Siswa Bimbingan B1', '105220003', 'Desain Komunikasi Visual', 'aktif', '2026-12-31');

        return [
            'periode' => $periode,
            'guruA' => $guruA,
            'guruB' => $guruB,
            'perusahaanA' => $perusahaanA,
            'perusahaanB' => $perusahaanB,
            'pembimbing' => $pembimbing,
            'pklA1' => $pklA1,
            'pklA2' => $pklA2,
            'pklB1' => $pklB1,
        ];
    }

    public function test_guru_and_kaprodi_login_redirect_goes_to_guru_dashboard(): void
    {
        $fixtures = $this->seedTwoGurusMasterFixtures();

        $this->post('/login', [
            'username' => $fixtures['guruA']['user']->username,
            'password' => 'password',
        ])->assertRedirect('/guru/dashboard');

        $this->post('/logout');

        $this->post('/login', [
            'username' => $fixtures['guruB']['user']->username,
            'password' => 'password',
        ])->assertRedirect('/guru/dashboard');
    }

    public function test_dashboard_and_siswa_index_are_strictly_scoped_per_guru(): void
    {
        $fixtures = $this->seedTwoGurusMasterFixtures();

        Absensi::create([
            'id_pkl' => $fixtures['pklA1']->id_pkl,
            'tanggal' => '2026-12-17',
            'status' => 'izin',
            'keterangan' => 'Keperluan keluarga',
            'status_approval_izin_sakit' => 'pending',
        ]);

        JurnalHarian::create([
            'id_pkl' => $fixtures['pklA1']->id_pkl,
            'tanggal' => '2026-12-17',
            'kegiatan' => 'Setup API autentikasi dan migrasi database.',
            'status' => 'diverifikasi',
        ]);

        Visit::create([
            'id_perusahaan' => $fixtures['perusahaanA']->id_perusahaan,
            'id_guru' => $fixtures['guruA']['guru']->id_guru,
            'tanggal_visit' => '2026-12-16',
            'catatan' => 'Monitoring progres bulan Desember',
        ]);

        $nilaiAkhir = NilaiAkhir::create([
            'id_pkl' => $fixtures['pklA2']->id_pkl,
            'total_nilai' => 68,
            'kelulusan' => 'remedial',
            'updated_at' => now(),
        ]);

        File::create([
            'reference_type' => NilaiAkhir::class,
            'reference_id' => $nilaiAkhir->id_nilaiakhir,
            'uploaded_by' => $fixtures['guruA']['user']->id_user,
            'ori_name' => 'Laporan_PKL_A2.pdf',
            'stored_name' => 'laporan_a2.pdf',
            'path' => 'laporan-pkl/2/laporan_a2.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'storage_disk' => 'public',
        ]);

        // Guru A sees exact scoped KPIs & only A1 + A2
        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Dashboard')
                ->where('guruInfo.nama_guru', 'Guru Pembimbing A')
                ->where('stats.totalSiswa', 2)
                ->where('stats.totalPerusahaan', 2)
                ->where('stats.sedangPkl', 1)
                ->where('stats.izinPending', 1)
                ->where('stats.laporanUploaded', 1)
                ->where('stats.remedialCount', 1)
                ->has('activities', 4)
            );

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/siswa?status=Selesai')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Siswa/Index')
                ->where('initialStatus', 'Selesai')
                ->has('students', 2)
                ->where('students.0.nama', 'Siswa Bimbingan A2')
                ->where('students.0.status', 'Menunggu Penilaian')
                ->where('students.0.program', 'TKJ')
                ->where('students.1.nama', 'Siswa Bimbingan A1')
                ->where('students.1.status', 'Sedang PKL')
                ->where('students.1.program', 'RPL')
            );

        // Guru B (Kaprodi DKV) sees only B1 (DKV) and NOT A1 (RPL) or A2 (TKJ)
        $this->actingAs($fixtures['guruB']['user'])
            ->get('/guru/siswa')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Siswa/Index')
                ->has('students', 1)
                ->where('students.0.nama', 'Siswa Bimbingan B1')
                ->where('students.0.program', 'DKV')
            );
    }

    public function test_siswa_show_returns_real_details_and_blocks_cross_guru_access(): void
    {
        $fixtures = $this->seedTwoGurusMasterFixtures();

        $absensi = Absensi::create([
            'id_pkl' => $fixtures['pklA1']->id_pkl,
            'tanggal' => '2026-12-17',
            'jam_datang' => '07:50:00',
            'status' => 'Masuk',
        ]);

        Absensi::create([
            'id_pkl' => $fixtures['pklA1']->id_pkl,
            'tanggal' => '2026-12-16',
            'status' => 'Izin',
            'status_approval_izin_sakit' => 'approved',
        ]);

        $jurnal = JurnalHarian::create([
            'id_pkl' => $fixtures['pklA1']->id_pkl,
            'tanggal' => '2026-12-17',
            'kegiatan' => 'Pengujian endpoint REST API',
            'status' => 'diverifikasi',
        ]);

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/siswa/' . $fixtures['pklA1']->id_pkl)
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Siswa/Show')
                ->where('studentData.nama', 'Siswa Bimbingan A1')
                ->where('studentData.latestPresensiId', $absensi->id_absensi)
                ->where('studentData.latestJurnalId', $jurnal->id_jurnal)
                ->where('studentData.presensiSummary', '1 hadir • 1 izin • 0 sakit')
                ->where('studentData.jurnalSummary', '1 jurnal • 1 terverifikasi')
            );

        // Guru B (Kaprodi DKV) cannot inspect Guru A's RPL student detail
        $this->actingAs($fixtures['guruB']['user'])
            ->get('/guru/siswa/' . $fixtures['pklA1']->id_pkl)
            ->assertStatus(403);

        // Nonexistent ID returns 404
        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/siswa/999999')
            ->assertStatus(404);
    }

    public function test_guru_profil_page_loads_real_data_and_updates_phone_number(): void
    {
        $fixtures = $this->seedTwoGurusMasterFixtures();

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/profil')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Profil/Index')
                ->where('guruProfile.nama_guru', 'Guru Pembimbing A')
                ->where('guruProfile.nomor_telepon', '+62 813-0000-1111')
                ->where('studentCount', 2)
            );

        $this->actingAs($fixtures['guruA']['user'])
            ->patch('/guru/profil', [
                'nomor_telepon' => '+62 819-7777-8888',
            ])
            ->assertRedirect('/guru/profil')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('guru', [
            'id_guru' => $fixtures['guruA']['guru']->id_guru,
            'nomor_telepon' => '+62 819-7777-8888',
        ]);

        // Reject short / invalid phone
        $this->actingAs($fixtures['guruA']['user'])
            ->from('/guru/profil')
            ->patch('/guru/profil', [
                'nomor_telepon' => '123',
            ])
            ->assertRedirect('/guru/profil')
            ->assertSessionHasErrors('nomor_telepon');
    }

    public function test_pkl_seeder_is_idempotent_and_places_students_across_companies_and_gurus(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(PklSeeder::class);
        // Re-run second time to guarantee zero duplicates
        $this->seed(PklSeeder::class);

        $this->assertDatabaseCount('pembimbing_perusahaan', 8);
        $this->assertDatabaseCount('pkl', 13);

        $guruPembimbing = Guru::whereHas('user', fn ($q) => $q->where('username', 'guru_pembimbing'))->firstOrFail();
        $kaprodi = Guru::whereHas('user', fn ($q) => $q->where('username', 'kaprodi_rpl'))->firstOrFail();

        $this->assertNotEmpty($guruPembimbing->nomor_induk_kepegawaian);
        $this->assertNotEmpty($guruPembimbing->nomor_telepon);
        $this->assertSame('aktif', $guruPembimbing->status);

        $this->assertSame(10, Pkl::where('id_guru', $guruPembimbing->id_guru)->count());
        $this->assertSame(3, Pkl::where('id_guru', $kaprodi->id_guru)->count());
        $this->assertDatabaseHas('users', ['username' => 'admin_tefa']);
    }

    public function test_kaprodi_sees_same_jurusan_students_read_only_and_is_blocked_from_other_jurusan_and_execution(): void
    {
        $fixtures = $this->seedTwoGurusMasterFixtures();

        // Buat Kaprodi khusus RPL tanpa siswa bimbingan langsung (0 owned PKL)
        $roleKaprodi = Role::firstOrCreate(['role_name' => 'kaprodi']);
        $userKaprodiRpl = User::create([
            'username' => 'kaprodi_rpl_monitor_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userKaprodiRpl->roles()->attach($roleKaprodi->id_role);
        Guru::create([
            'id_user' => $userKaprodiRpl->id_user,
            'nama_guru' => 'Kaprodi Monitoring RPL',
            'jabatan' => 'Kepala Program Studi',
            'id_jurusan' => JurusanSeeder::resolveId('RPL'),
            'status' => 'aktif',
        ]);

        $izinRpl = Absensi::create([
            'id_pkl' => $fixtures['pklA1']->id_pkl,
            'tanggal' => '2026-12-17',
            'status' => 'Izin',
            'keterangan' => 'Urusan keluarga',
            'status_approval_izin_sakit' => 'pending',
        ]);

        // Kaprodi RPL memantau pklA1 (RPL), TIDAK melihat pklA2 (TKJ) ataupun pklB1 (DKV)
        $this->actingAs($userKaprodiRpl)
            ->get('/guru/siswa')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isKaprodi', true)
                ->has('students', 1)
                ->where('students.0.nama', 'Siswa Bimbingan A1')
                ->where('students.0.isOwnerGuru', false)
            );

        $this->actingAs($userKaprodiRpl)
            ->get('/guru/siswa/' . $fixtures['pklA1']->id_pkl)
            ->assertOk();
        $this->actingAs($userKaprodiRpl)
            ->get('/guru/siswa/' . $fixtures['pklB1']->id_pkl)
            ->assertStatus(403);

        // Kaprodi RPL boleh pantau presensi pklA1, tapi dilarang approve/tolak atau tandai Alpa milik guru lain
        $this->actingAs($userKaprodiRpl)
            ->get('/guru/presensi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('izinItems', 1)
                ->where('izinItems.0.canManage', false)
            );

        $this->actingAs($userKaprodiRpl)
            ->post('/guru/presensi/izin/keputusan', [
                'absensi_ids' => [$izinRpl->id_absensi],
                'decision' => 'approved',
            ])
            ->assertStatus(403);

        $this->actingAs($userKaprodiRpl)
            ->post('/guru/presensi/alpa', [
                'id_pkl' => $fixtures['pklA1']->id_pkl,
                'tanggal' => '2026-12-18',
            ])
            ->assertStatus(403);
    }

    public function test_unfinished_previous_period_pkl_stays_visible_while_finished_old_pkl_is_hidden_by_default(): void
    {
        $fixtures = $this->seedTwoGurusMasterFixtures();

        // Nonaktifkan periode awal (jadi periode lama), lalu aktifkan periode baru
        $fixtures['periode']->update(['is_active' => false]);
        $newPeriode = PeriodePkl::create([
            'nama_periode' => 'Gelombang 2 2027',
            'tahun_ajaran' => '2027/2028',
            'semester' => 'Genap',
            'tanggal_mulai' => '2027-01-05',
            'tanggal_selesai' => '2027-06-30',
            'is_active' => true,
        ]);

        // Set pklA2 (periode lama) sebagai Selesai & disahkan Lulus oleh Kaprodi
        NilaiAkhir::create([
            'id_pkl' => $fixtures['pklA2']->id_pkl,
            'approved_lulus_by_kaprodi' => $fixtures['guruB']['guru']->id_guru,
            'total_nilai' => 88,
            'kelulusan' => 'Lulus',
            'updated_at' => now(),
        ]);
        $fixtures['pklA2']->update(['status' => 'selesai']);

        // pklA1 masih belum selesai dari periode lama -> wajib tetap terlihat meski periode baru aktif!
        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/siswa')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('students', 1)
                ->where('students.0.nama', 'Siswa Bimbingan A1')
            );

        // Bila difilter eksplisit ke periode lama, A1 dan A2 keduanya muncul
        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/siswa?periode=' . $fixtures['periode']->id_periode)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('students', 2)
                ->where('students.0.status', 'Selesai')
            );
    }

    public function test_admin_login_redirects_to_bulk_upload_and_is_isolated_from_guru_and_siswa_routes(): void
    {
        $roleAdmin = Role::firstOrCreate(['role_name' => 'admin']);
        $admin = User::create([
            'username' => 'admin_redirect_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $admin->roles()->attach($roleAdmin->id_role);

        $this->post('/login', [
            'username' => $admin->username,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get('/admin')
            ->assertRedirect('/admin/dashboard');

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get('/guru/dashboard')
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get('/guru/antrean')
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get('/prapkl/validasi')
            ->assertStatus(403);
    }
}
