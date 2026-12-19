<?php

namespace Tests\Feature\Siswa;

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

class JurnalTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudentPkl(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 0, 0, 'Asia/Jakarta'));

        $roleSiswa = Role::create(['role_name' => 'siswa']);
        $roleGuru = Role::create(['role_name' => 'guru']);
        $roleDudi = Role::create(['role_name' => 'dudi']);

        $userSiswa = User::create([
            'username' => 'siswa_jurnal_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userSiswa->roles()->attach($roleSiswa->id_role);

        $userGuru = User::create([
            'username' => 'guru_jurnal_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userGuru->roles()->attach($roleGuru->id_role);

        $userDudi = User::create([
            'username' => 'dudi_jurnal_test',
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
            'nis' => '105229999',
            'nama_lengkap' => 'Siswa Jurnal Test',
            'kelas_siswa' => 'XI RPL 1',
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
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        return compact('userSiswa', 'userDudi', 'pembimbing', 'siswa', 'pkl', 'periode');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_and_unready_student_cannot_access_journal_routes(): void
    {
        $this->get('/journal')->assertRedirect('/login');
        $this->post('/journal', ['kegiatan' => 'Test'])->assertRedirect('/login');

        $roleSiswa = Role::create(['role_name' => 'siswa']);
        $unreadyUser = User::create([
            'username' => 'siswa_belum_pkl',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $unreadyUser->roles()->attach($roleSiswa->id_role);

        $this->actingAs($unreadyUser)->get('/journal')->assertRedirect('/prapkl/validasi');
        $this->actingAs($unreadyUser)->post('/journal', ['kegiatan' => 'Test'])->assertRedirect('/prapkl/validasi');
    }

    public function test_active_student_can_view_read_only_journal_page(): void
    {
        $data = $this->createActiveStudentPkl();

        $this->actingAs($data['userSiswa'])->get('/journal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Jurnal/Index')
                ->where('today.iso', '2026-11-28')
                ->where('sudahIsiHariIni', false)
                ->where('hasActivePkl', true)
            );
    }

    public function test_student_can_store_journal_with_server_date(): void
    {
        $data = $this->createActiveStudentPkl();

        $this->actingAs($data['userSiswa'])->post('/journal', [
            'tanggal' => '2026-11-01',
            'kegiatan' => 'Membuat endpoint API dan integrasi Inertia.',
            'catatan' => 'Berjalan lancar bersama mentor.',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/journal');

        $this->assertDatabaseHas('jurnal_harian', [
            'id_pkl' => $data['pkl']->id_pkl,
            'tanggal' => '2026-11-28',
            'kegiatan' => 'Membuat endpoint API dan integrasi Inertia.',
            'catatan' => 'Berjalan lancar bersama mentor.',
            'status' => 'pending',
        ]);

        $this->assertDatabaseMissing('jurnal_harian', [
            'id_pkl' => $data['pkl']->id_pkl,
            'tanggal' => '2026-11-01',
        ]);
    }

    public function test_duplicate_journal_on_same_day_is_rejected(): void
    {
        $data = $this->createActiveStudentPkl();

        JurnalHarian::create([
            'id_pkl' => $data['pkl']->id_pkl,
            'tanggal' => '2026-11-28',
            'kegiatan' => 'Entri pertama hari ini.',
            'status' => 'pending',
        ]);

        $this->actingAs($data['userSiswa'])->from('/journal')->post('/journal', [
            'kegiatan' => 'Entri kedua di hari yang sama.',
        ])
            ->assertRedirect('/journal')
            ->assertSessionHasErrors([
                'tanggal' => 'Jurnal untuk hari ini sudah pernah dibuat',
            ]);

        $this->assertSame(1, JurnalHarian::where('id_pkl', $data['pkl']->id_pkl)
            ->whereDate('tanggal', '2026-11-28')
            ->count());
    }

    public function test_kegiatan_is_required(): void
    {
        $data = $this->createActiveStudentPkl();

        $this->actingAs($data['userSiswa'])->from('/journal')->post('/journal', [
            'kegiatan' => '   ',
        ])
            ->assertRedirect('/journal')
            ->assertSessionHasErrors('kegiatan');
    }

    public function test_student_can_edit_pending_journal_but_cannot_edit_approved_journal(): void
    {
        $data = $this->createActiveStudentPkl();

        $pending = JurnalHarian::create([
            'id_pkl' => $data['pkl']->id_pkl,
            'tanggal' => '2026-11-28',
            'kegiatan' => 'Kegiatan lama.',
            'status' => 'pending',
        ]);

        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 5, 0, 'Asia/Jakarta'));

        $this->actingAs($data['userSiswa'])->put('/journal/' . $pending->id_jurnal, [
            'kegiatan' => 'Kegiatan dikoreksi.',
            'catatan' => 'Catatan dikoreksi.',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/journal');

        $pending->refresh();
        $this->assertSame('Kegiatan dikoreksi.', $pending->kegiatan);
        $this->assertSame('Catatan dikoreksi.', $pending->catatan);
        $this->assertSame('pending', $pending->status);

        $this->actingAs($data['userSiswa'])->get('/journal')
            ->assertInertia(fn (Assert $page) => $page
                ->where('jurnal.0.is_edited', true)
            );

        $approved = JurnalHarian::create([
            'id_pkl' => $data['pkl']->id_pkl,
            'tanggal' => '2026-11-29',
            'kegiatan' => 'Sudah terverifikasi.',
            'status' => 'approved',
        ]);

        $this->actingAs($data['userSiswa'])->from('/journal')->put('/journal/' . $approved->id_jurnal, [
            'kegiatan' => 'Tidak boleh berubah.',
        ])
            ->assertRedirect('/journal')
            ->assertSessionHasErrors('general');

        $this->assertSame('Sudah terverifikasi.', $approved->fresh()->kegiatan);
    }

    public function test_journal_page_exposes_edited_watermark(): void
    {
        $data = $this->createActiveStudentPkl();

        $journal = JurnalHarian::create([
            'id_pkl' => $data['pkl']->id_pkl,
            'tanggal' => '2026-11-28',
            'kegiatan' => 'Kegiatan awal.',
            'status' => 'pending',
        ]);

        Carbon::setTestNow(Carbon::create(2026, 11, 28, 10, 5, 0, 'Asia/Jakarta'));

        $this->actingAs($data['userSiswa'])->put('/journal/' . $journal->id_jurnal, [
            'kegiatan' => 'Kegiatan dikoreksi.',
            'catatan' => null,
        ])->assertSessionHasNoErrors();

        $this->actingAs($data['userSiswa'])->get('/journal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Jurnal/Index')
                ->where('jurnal.0.is_edited', true)
            );
    }
}
