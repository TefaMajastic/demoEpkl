<?php

namespace Tests\Feature\Guru;

use App\Models\File;
use App\Models\Guru;
use App\Models\JurnalHarian;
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
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuruJurnalTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedJurnalFixtures(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 15, 0, 0, 'Asia/Jakarta')->utc());

        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleKaprodi = Role::firstOrCreate(['role_name' => 'kaprodi']);
        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);
        $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);

        $periode = PeriodePkl::create([
            'nama_periode' => 'Gelombang 1 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-11-02',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        $companyA = Perusahaan::create([
            'nama_perusahaan' => 'Majastic Studio',
            'alamat_perusahaan' => 'Kawasan Inovasi Majalengka',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $userDudi = User::create([
            'username' => 'dudi_gj_' . uniqid(),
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

        $guruA = $createGuru($roleGuru, 'guru_gj_a_' . uniqid(), 'Bapak Guru A', 'RPL');
        $guruB = $createGuru($roleKaprodi, 'guru_gj_b_' . uniqid(), 'Bapak Kaprodi TKJ', 'TKJ');

        $placeStudent = function (
            Guru $guru,
            string $username,
            string $nama,
            string $nis
        ) use ($roleSiswa, $periode, $companyA, $pembimbing): array {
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
                'id_perusahaan' => $companyA->id_perusahaan,
                'approved_by_kaprodi' => $guru->id_guru,
                'status_approval' => 'approved',
                'tanggal_pengajuan' => '2026-10-25',
                'tanggal_respon' => '2026-10-27',
            ]);

            $pkl = Pkl::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_guru' => $guru->id_guru,
                'id_pembimbing' => $pembimbing->id_pembimbing,
                'status' => 'aktif',
                'tanggal_mulai' => '2026-11-02',
                'tanggal_selesai' => '2026-12-31',
            ]);

            return ['user' => $userSiswa, 'siswa' => $siswa, 'pkl' => $pkl];
        };

        $studentA = $placeStudent($guruA['guru'], 'siswa_gj_a_' . uniqid(), 'Siswa Jurnal A', '105250001');
        $studentB = $placeStudent($guruB['guru'], 'siswa_gj_b_' . uniqid(), 'Siswa Jurnal B', '105250002');

        return compact('guruA', 'guruB', 'studentA', 'studentB', 'userDudi');
    }

    public function test_guru_only_sees_own_students_journals_with_synced_weeks_and_statuses(): void
    {
        $fixtures = $this->seedJurnalFixtures();

        $created = Carbon::create(2026, 11, 25, 14, 0, 0, 'Asia/Jakarta')->utc();
        $edited = Carbon::create(2026, 11, 25, 16, 15, 0, 'Asia/Jakarta')->utc();

        $jurnalVerifiedEdited = new JurnalHarian([
            'id_pkl' => $fixtures['studentA']['pkl']->id_pkl,
            'tanggal' => '2026-11-25',
            'kegiatan' => 'Mengerjakan integrasi endpoint API autentikasi.',
            'catatan' => 'Selesai tepat waktu.',
            'status' => 'diverifikasi',
        ]);
        $jurnalVerifiedEdited->timestamps = false;
        $jurnalVerifiedEdited->created_at = $created;
        $jurnalVerifiedEdited->updated_at = $edited;
        $jurnalVerifiedEdited->save();

        File::create([
            'reference_type' => JurnalHarian::class,
            'reference_id' => $jurnalVerifiedEdited->id_jurnal,
            'uploaded_by' => $fixtures['userDudi']->id_user,
            'ori_name' => 'paraf-dudi.png',
            'stored_name' => 'paraf-dudi.png',
            'path' => 'paraf-jurnal/1/paraf-dudi.png',
            'mime_type' => 'image/png',
            'size' => 1200,
            'storage_disk' => 'public',
        ]);

        $jurnalPending = JurnalHarian::create([
            'id_pkl' => $fixtures['studentA']['pkl']->id_pkl,
            'tanggal' => '2026-11-26',
            'kegiatan' => 'Menyusun dokumentasi skema tabel PKL.',
            'catatan' => null,
            'status' => 'pending',
        ]);

        $jurnalRejected = JurnalHarian::create([
            'id_pkl' => $fixtures['studentA']['pkl']->id_pkl,
            'tanggal' => '2026-11-27',
            'kegiatan' => 'Review kode UI.',
            'catatan' => 'Perlu dirinci.',
            'status' => 'rejected',
        ]);

        // Jurnal milik siswa guru B tidak boleh muncul di index guru A
        JurnalHarian::create([
            'id_pkl' => $fixtures['studentB']['pkl']->id_pkl,
            'tanggal' => '2026-11-27',
            'kegiatan' => 'Aktivitas siswa guru B.',
            'status' => 'approved',
        ]);

        // 2026-11-02 = Minggu 1 -> 2026-11-25..27 = Minggu 4 (selaras dengan Siswa\JurnalController)
        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/jurnal')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Jurnal/Index')
                ->where('todayIso', '2026-11-27')
                ->has('studentSchedules', 1)
                ->where('studentSchedules.0.currentWeekKey', 'Minggu 4')
                ->has('jurnalItems', 3)
                ->where('jurnalItems.0.id', $jurnalRejected->id_jurnal)
                ->where('jurnalItems.0.parafDudi', 'Perlu Revisi')
                ->where('jurnalItems.0.minggu', 'Minggu 4')
                ->where('jurnalItems.1.id', $jurnalPending->id_jurnal)
                ->where('jurnalItems.1.parafDudi', 'Menunggu Paraf')
                ->where('jurnalItems.1.keterangan', '-')
                ->where('jurnalItems.1.statusEdit', 'Belum Diedit')
                ->where('jurnalItems.2.id', $jurnalVerifiedEdited->id_jurnal)
                ->where('jurnalItems.2.parafDudi', 'Sudah Diparaf')
                ->where('jurnalItems.2.statusEdit', 'Telah Diedit')
                ->where('jurnalItems.2.parafImageUrl', asset('storage/paraf-jurnal/1/paraf-dudi.png'))
            );
    }

    public function test_guru_can_view_jurnal_detail_without_dummy_paraf_and_cross_guru_is_blocked(): void
    {
        $fixtures = $this->seedJurnalFixtures();

        $jurnalWithoutPng = JurnalHarian::create([
            'id_pkl' => $fixtures['studentA']['pkl']->id_pkl,
            'tanggal' => '2026-11-27',
            'kegiatan' => 'Pengujian unit modul jurnal siswa.',
            'catatan' => null,
            'status' => 'diverifikasi',
        ]);

        // Status terverifikasi dari seeder/alias tetap menampilkan parafDudi = Sudah Diparaf namun parafImageUrl null jika belum ada file PNG
        $this->actingAs($fixtures['guruA']['user'])
            ->get("/guru/jurnal/{$jurnalWithoutPng->id_jurnal}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Jurnal/Show')
                ->where('jurnalData.nama', 'Siswa Jurnal A')
                ->where('jurnalData.parafDudi', 'Sudah Diparaf')
                ->where('jurnalData.parafImageUrl', null)
                ->where('jurnalData.keterangan', '-')
                ->where('jurnalData.createdAt', '27 Nov 2026, 15.00')
            );

        // Read-only guard: tidak ada endpoint ubah atau hapus dari sisi Guru
        $this->actingAs($fixtures['guruA']['user'])
            ->delete("/guru/jurnal/{$jurnalWithoutPng->id_jurnal}")
            ->assertStatus(405);

        // Guru B ditolak mengakses jurnal milik siswa bimbingan Guru A
        $this->actingAs($fixtures['guruB']['user'])
            ->get("/guru/jurnal/{$jurnalWithoutPng->id_jurnal}")
            ->assertStatus(403);

        $this->actingAs($fixtures['guruA']['user'])
            ->get('/guru/jurnal/999999')
            ->assertStatus(404);

        $this->actingAs($fixtures['studentA']['user'])
            ->get('/guru/jurnal')
            ->assertStatus(403);
    }
}
