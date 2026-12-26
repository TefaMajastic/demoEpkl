<?php

namespace Tests\Feature\Siswa;

use App\Models\Absensi;
use App\Models\File;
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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AbsensiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function fakeWebpUpload(string $filename = 'selfie.webp'): UploadedFile
    {
        // Minimal valid 1x1 VP8L lossless WebP binary payload
        $bytes = base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=');

        return UploadedFile::fake()->createWithContent($filename, $bytes);
    }

    private function createActiveStudentPkl(?array $companyCoords = ['lat' => -6.8364, 'lon' => 108.2272, 'radius' => null]): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 10, 30, 0, 'Asia/Jakarta'));
        Storage::fake('public');
        config([
            'filesystems.disks.s3.key' => null,
            'filesystems.disks.s3.secret' => null,
            'filesystems.disks.s3.bucket' => null,
        ]);

        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);
        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);

        $userSiswa = User::create([
            'username' => 'siswa_absen_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userSiswa->roles()->attach($roleSiswa->id_role);

        $userGuru = User::create([
            'username' => 'guru_absen_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userGuru->roles()->attach($roleGuru->id_role);

        $userDudi = User::create([
            'username' => 'dudi_absen_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $periode = PeriodePkl::firstOrCreate(
            ['is_active' => true],
            [
                'nama_periode' => 'Gelombang 1 2026/2027',
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Ganjil',
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2026-12-31',
            ]
        );

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'Majastic Studio',
            'alamat_perusahaan' => 'Kawasan Inovasi Majalengka',
            'latitude' => $companyCoords['lat'] ?? null,
            'longitude' => $companyCoords['lon'] ?? null,
            'radius_absensi' => $companyCoords['radius'] ?? null,
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $guru = Guru::create([
            'id_user' => $userGuru->id_user,
            'nama_guru' => 'Ahmad Hidayat, S.Pd.',
            'jabatan' => 'Guru Pembimbing',
            'status' => 'aktif',
        ]);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'nama_pembimbing' => 'Budi Santoso',
            'jabatan' => 'Mentor DUDI',
        ]);

        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '0021' . random_int(1000, 9999),
            'nama_lengkap' => 'Andi Pratama',
            'kelas_siswa' => 'XII TKJ 1',
            'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId('TKJ'),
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
            'tanggal_pengajuan' => '2026-07-01',
            'tanggal_respon' => '2026-07-01',
        ]);

        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guru->id_guru,
            'id_pembimbing' => $pembimbing->id_pembimbing,
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        return compact('userSiswa', 'userGuru', 'siswa', 'guru', 'perusahaan', 'pkl');
    }

    public function test_student_can_check_in_and_check_out_with_geofencing_webp_and_server_time(): void
    {
        ['userSiswa' => $user, 'pkl' => $pkl] = $this->createActiveStudentPkl();

        // Check-In at 10:30 inside default 100m radius: status must be 'Masuk' (no automatic late status)
        $this->actingAs($user)
            ->post(route('kehadiran.check-in'), [
                'latitude' => -6.83641,
                'longitude' => 108.22721,
                'foto' => $this->fakeWebpUpload('datang.webp'),
            ])
            ->assertRedirect(route('kehadiran.index'))
            ->assertSessionHas('success');

        $absensi = Absensi::where('id_pkl', $pkl->id_pkl)->first();
        $this->assertNotNull($absensi);
        $this->assertSame('2026-12-18', Carbon::parse($absensi->tanggal)->toDateString());
        $this->assertSame('10:30:00', $absensi->jam_datang);
        $this->assertNull($absensi->jam_pulang);
        $this->assertSame('Masuk', $absensi->status);
        $this->assertNull($absensi->status_approval_izin_sakit);

        $fileDatang = File::where('reference_type', Absensi::class)
            ->where('reference_id', $absensi->id_absensi)
            ->first();
        $this->assertNotNull($fileDatang);
        $this->assertStringStartsWith('absensi-datang/' . $pkl->id_pkl . '/', $fileDatang->path);
        Storage::disk('public')->assertExists($fileDatang->path);

        // Shared Inertia state now shows 'can_checkout'
        $this->actingAs($user)
            ->get(route('kehadiran.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiToday.state', 'can_checkout')
                ->has('riwayatAbsensi', 1)
            );

        // Duplicate Check-In on same day must be rejected
        $this->actingAs($user)
            ->post(route('kehadiran.check-in'), [
                'latitude' => -6.8364,
                'longitude' => 108.2272,
                'foto' => $this->fakeWebpUpload('datang2.webp'),
            ])
            ->assertSessionHasErrors('absensi');

        // Advance time to 16:45 for Check-Out
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 16, 45, 0, 'Asia/Jakarta'));

        // Out-of-radius Check-Out (> 100m default) must be blocked
        $this->actingAs($user)
            ->post(route('kehadiran.check-out'), [
                'latitude' => -6.8500,
                'longitude' => 108.2500,
                'foto' => $this->fakeWebpUpload('pulang_far.webp'),
            ])
            ->assertSessionHasErrors('gps');

        // Valid Check-Out inside radius succeeds
        $this->actingAs($user)
            ->post(route('kehadiran.check-out'), [
                'latitude' => -6.83645,
                'longitude' => 108.22725,
                'foto' => $this->fakeWebpUpload('pulang.webp'),
            ])
            ->assertRedirect(route('kehadiran.index'))
            ->assertSessionHas('success');

        $absensi->refresh();
        $this->assertSame('16:45:00', $absensi->jam_pulang);

        $files = File::where('reference_type', Absensi::class)
            ->where('reference_id', $absensi->id_absensi)
            ->get();
        $this->assertCount(2, $files);
        $this->assertTrue($files->contains(fn ($f) => str_starts_with($f->path, 'absensi-pulang/')));

        // Shared Inertia state & history page show separated foto_datang / foto_pulang and completed state
        $this->actingAs($user)
            ->get(route('kehadiran.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiToday.state', 'completed')
                ->where('riwayatAbsensi.0.jam_datang', '10:30')
                ->where('riwayatAbsensi.0.jam_pulang', '16:45')
                ->where('riwayatAbsensi.0.foto_datang', fn ($url) => !empty($url))
                ->where('riwayatAbsensi.0.foto_pulang', fn ($url) => !empty($url))
            );
    }

    public function test_check_in_rejects_outside_radius_and_allows_company_without_coords(): void
    {
        ['userSiswa' => $user] = $this->createActiveStudentPkl(['lat' => -6.8364, 'lon' => 108.2272, 'radius' => null]);

        // ~3 km away -> rejected by 100m default fallback radius
        $this->actingAs($user)
            ->post(route('kehadiran.check-in'), [
                'latitude' => -6.8600,
                'longitude' => 108.2400,
                'foto' => $this->fakeWebpUpload('far.webp'),
            ])
            ->assertSessionHasErrors('gps');

        $this->assertSame(0, Absensi::count());

        // Check-Out without Check-In is rejected
        $this->actingAs($user)
            ->post(route('kehadiran.check-out'), [
                'latitude' => -6.8364,
                'longitude' => 108.2272,
                'foto' => $this->fakeWebpUpload('checkout_first.webp'),
            ])
            ->assertSessionHasErrors('absensi');

        // Student placed at company without GPS coordinates can still check-in and records GPS
        ['userSiswa' => $userNoCoords, 'pkl' => $pklNoCoords] = $this->createActiveStudentPkl(['lat' => null, 'lon' => null, 'radius' => null]);

        $this->actingAs($userNoCoords)
            ->post(route('kehadiran.check-in'), [
                'latitude' => -6.9123,
                'longitude' => 107.6123,
                'foto' => $this->fakeWebpUpload('nocoords.webp'),
            ])
            ->assertRedirect(route('kehadiran.index'));

        $this->assertDatabaseHas('absensi', [
            'id_pkl' => $pklNoCoords->id_pkl,
            'status' => 'Masuk',
        ]);
    }

    public function test_student_can_resubmit_rejected_izin_to_overwrite_but_cannot_overwrite_active_or_manual_alpa(): void
    {
        ['userSiswa' => $user, 'pkl' => $pkl] = $this->createActiveStudentPkl();

        $oldRejected = Absensi::create([
            'id_pkl' => $pkl->id_pkl,
            'tanggal' => '2026-12-18',
            'status' => 'Alpa',
            'keterangan' => 'Demam tinggi | Ditolak Guru: Foto buram',
            'status_approval_izin_sakit' => 'rejected',
        ]);

        Storage::disk('public')->put('surat-izin/' . $pkl->id_pkl . '/old.png', 'old-bytes');
        $oldFile = File::create([
            'reference_type' => Absensi::class,
            'reference_id' => $oldRejected->id_absensi,
            'uploaded_by' => $user->id_user,
            'ori_name' => 'old.png',
            'stored_name' => 'old.png',
            'path' => 'surat-izin/' . $pkl->id_pkl . '/old.png',
            'mime_type' => 'image/png',
            'size' => 9,
            'storage_disk' => 'public',
        ]);

        // Re-submitting on rejected date overwrites row in place & replaces file
        $this->actingAs($user)
            ->post(route('kehadiran.pengajuan-izin'), [
                'type' => 'sakit',
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'deskripsi' => 'Surat dokter resmi jelas terbaca',
                'dokumen' => [UploadedFile::fake()->image('surat_baru.png')],
            ])
            ->assertRedirect(route('kehadiran.index'))
            ->assertSessionHas('success');

        $oldRejected->refresh();
        $this->assertSame('Sakit', $oldRejected->status);
        $this->assertSame('pending', $oldRejected->status_approval_izin_sakit);
        $this->assertSame('Surat dokter resmi jelas terbaca', $oldRejected->keterangan);
        $this->assertDatabaseMissing('files', ['id_file' => $oldFile->id_file]);
        Storage::disk('public')->assertMissing('surat-izin/' . $pkl->id_pkl . '/old.png');

        // Re-submitting over now-pending date must be blocked
        $this->actingAs($user)
            ->post(route('kehadiran.pengajuan-izin'), [
                'type' => 'izin',
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'deskripsi' => 'Coba dobel pending',
                'dokumen' => [UploadedFile::fake()->image('dobel.png')],
            ])
            ->assertSessionHasErrors('tanggal_mulai');

        // Manual Alpa (status_approval_izin_sakit = null) also blocks izin submission
        Absensi::create([
            'id_pkl' => $pkl->id_pkl,
            'tanggal' => '2026-12-17',
            'status' => 'Alpa',
            'keterangan' => 'Tidak hadir tanpa keterangan',
            'status_approval_izin_sakit' => null,
        ]);

        $this->actingAs($user)
            ->post(route('kehadiran.pengajuan-izin'), [
                'type' => 'izin',
                'tanggal_mulai' => '2026-12-17',
                'tanggal_selesai' => '2026-12-17',
                'deskripsi' => 'Mencoba menimpa Alpa manual',
                'dokumen' => [UploadedFile::fake()->image('manual_alpa.png')],
            ])
            ->assertSessionHasErrors('tanggal_mulai');
    }

    public function test_student_can_check_in_over_rejected_izin_today_and_old_file_is_deleted(): void
    {
        ['userSiswa' => $user, 'pkl' => $pkl] = $this->createActiveStudentPkl(['lat' => -6.8369, 'lon' => 108.2277, 'radius' => 100]);
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 8, 5, 0, 'Asia/Jakarta'));

        $rejectedToday = Absensi::create([
            'id_pkl' => $pkl->id_pkl,
            'tanggal' => '2026-12-18',
            'status' => 'Alpa',
            'keterangan' => 'Ditolak: surat kurang jelas',
            'status_approval_izin_sakit' => 'rejected',
        ]);

        Storage::disk('public')->put('surat-izin/' . $pkl->id_pkl . '/rejected.png', 'old-bytes');
        $oldFile = File::create([
            'reference_type' => Absensi::class,
            'reference_id' => $rejectedToday->id_absensi,
            'uploaded_by' => $user->id_user,
            'ori_name' => 'rejected.png',
            'stored_name' => 'rejected.png',
            'path' => 'surat-izin/' . $pkl->id_pkl . '/rejected.png',
            'mime_type' => 'image/png',
            'size' => 9,
            'storage_disk' => 'public',
        ]);

        // Status tombol hari ini harus terbuka kembali untuk Check-In
        $this->actingAs($user)
            ->get(route('kehadiran.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiToday.state', 'can_checkin')
                ->where('presensiToday.status_approval', 'rejected')
            );

        // Check-In fisik di lokasi perusahaan menimpa record rejected & membersihkan file izin lama
        $this->actingAs($user)
            ->post(route('kehadiran.check-in'), [
                'latitude' => -6.8369,
                'longitude' => 108.2277,
                'foto' => $this->fakeWebpUpload('checkin_after_reject.webp'),
            ])
            ->assertRedirect(route('kehadiran.index'))
            ->assertSessionHas('success');

        $rejectedToday->refresh();
        $this->assertSame('Masuk', $rejectedToday->status);
        $this->assertSame('08:05:00', $rejectedToday->jam_datang);
        $this->assertNull($rejectedToday->status_approval_izin_sakit);
        $this->assertNull($rejectedToday->keterangan);
        $this->assertDatabaseMissing('files', ['id_file' => $oldFile->id_file]);
        Storage::disk('public')->assertMissing('surat-izin/' . $pkl->id_pkl . '/rejected.png');

        // Alpa manual guru (status_approval_izin_sakit = null) di hari ini tetap diblokir
        $rejectedToday->update([
            'status' => 'Alpa',
            'jam_datang' => null,
            'status_approval_izin_sakit' => null,
        ]);

        $this->actingAs($user)
            ->get(route('kehadiran.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiToday.state', 'blocked_by_status')
            );
    }
}
