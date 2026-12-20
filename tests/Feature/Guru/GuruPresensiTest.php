<?php

namespace Tests\Feature\Guru;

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

class GuruPresensiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedTwoGurusWithStudents(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 18, 9, 0, 0, 'Asia/Jakarta'));
        Storage::fake('public');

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

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'Majastic Studio',
            'alamat_perusahaan' => 'Kawasan Inovasi Majalengka',
            'status_kerjasama' => 'Aktif',
            'is_active' => true,
        ]);

        $userDudi = User::create([
            'username' => 'dudi_gp_' . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'nama_pembimbing' => 'Budi Santoso',
        ]);

        $createGuruStudentPair = function (string $suffix, string $namaSiswa, string $nis) use ($roleGuru, $roleSiswa, $periode, $perusahaan, $pembimbing) {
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
                'nis' => $nis,
                'nama_lengkap' => $namaSiswa,
                'kelas_siswa' => 'XII TKJ 1',
                'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId('TKJ'),
                'status' => 'aktif',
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
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2026-12-31',
            ]);

            return compact('userGuru', 'guru', 'userSiswa', 'siswa', 'pkl');
        };

        $pairA = $createGuruStudentPair('A', 'Siti Nurhaliza', '002102');
        $pairB = $createGuruStudentPair('B', 'Bagas Saputra', '002109');

        return ['a' => $pairA, 'b' => $pairB];
    }

    public function test_guru_only_views_own_bimbingan_presensi_and_multi_day_izin_grouping(): void
    {
        $data = $this->seedTwoGurusWithStudents();
        $pklA = $data['a']['pkl'];
        $pklA->pengajuanPerusahaan->perusahaan->update([
            'latitude' => -6.8364,
            'longitude' => 108.2272,
            'radius_absensi' => 100,
        ]);
        $pklB = $data['b']['pkl'];

        // Seed 1 Masuk record for Guru A's student with datang + pulang photos
        $masukA = Absensi::create([
            'id_pkl' => $pklA->id_pkl,
            'tanggal' => '2026-12-15',
            'jam_datang' => '08:05:00',
            'jam_pulang' => '16:10:00',
            'latitude_datang' => -6.8364,
            'longitude_datang' => 108.2272,
            'status' => 'Masuk',
        ]);
        File::create([
            'reference_type' => Absensi::class,
            'reference_id' => $masukA->id_absensi,
            'ori_name' => 'datang.webp',
            'stored_name' => 'datang.webp',
            'path' => "absensi-datang/{$pklA->id_pkl}/datang.webp",
            'mime_type' => 'image/webp',
            'size' => 100,
            'storage_disk' => 'public',
        ]);
        File::create([
            'reference_type' => Absensi::class,
            'reference_id' => $masukA->id_absensi,
            'ori_name' => 'pulang.webp',
            'stored_name' => 'pulang.webp',
            'path' => "absensi-pulang/{$pklA->id_pkl}/pulang.webp",
            'mime_type' => 'image/webp',
            'size' => 100,
            'storage_disk' => 'public',
        ]);

        // Seed 2 consecutive Izin days from 1 batch for Guru A's student
        $sharedIzinPath = "surat-izin/{$pklA->id_pkl}/surat1.png";
        foreach (['2026-12-16', '2026-12-17'] as $tgl) {
            $izinRow = Absensi::create([
                'id_pkl' => $pklA->id_pkl,
                'tanggal' => $tgl,
                'status' => 'Izin',
                'keterangan' => 'Acara keluarga di luar kota',
                'status_approval_izin_sakit' => 'pending',
            ]);
            File::create([
                'reference_type' => Absensi::class,
                'reference_id' => $izinRow->id_absensi,
                'ori_name' => 'surat1.png',
                'stored_name' => 'surat1.png',
                'path' => $sharedIzinPath,
                'mime_type' => 'image/png',
                'size' => 100,
                'storage_disk' => 'public',
            ]);
        }

        // Seed 1 record for Guru B's student (must NOT appear for Guru A)
        $masukB = Absensi::create([
            'id_pkl' => $pklB->id_pkl,
            'tanggal' => '2026-12-15',
            'jam_datang' => '07:55:00',
            'status' => 'Masuk',
        ]);

        // Guru A sees only 3 rows in rekap, 1 grouped pending izin card, and badge count = 1
        $this->actingAs($data['a']['userGuru'])
            ->get('/guru/presensi?tab=izin')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Presensi/Index')
                ->where('initialTab', 'izin')
                ->where('guruNavBadges.pendingIzinCount', 1)
                ->has('presensiItems', 3)
                ->has('izinItems', 1)
                ->where('izinItems.0.hariCount', 2)
                ->where('izinItems.0.status', 'Menunggu approval')
            );

        // Guru A can view Guru A detail with separated fotoDatangUrl and fotoPulangUrl
        $this->actingAs($data['a']['userGuru'])
            ->get("/guru/presensi/{$masukA->id_absensi}")
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Presensi/Show')
                ->where('presensiData.fotoDatangUrl', fn ($v) => str_contains($v, 'absensi-datang'))
                ->where('presensiData.fotoPulangUrl', fn ($v) => str_contains($v, 'absensi-pulang'))
            );

        // Guru A gets 403 accessing Guru B's student record
        $this->actingAs($data['a']['userGuru'])
            ->get("/guru/presensi/{$masukB->id_absensi}")
            ->assertStatus(403);
    }

    public function test_guru_can_approve_and_reject_izin_with_keterangan_append_and_id_guru_authorization(): void
    {
        $data = $this->seedTwoGurusWithStudents();
        $pklA = $data['a']['pkl'];
        $pklA->pengajuanPerusahaan->perusahaan->update([
            'latitude' => -6.8364,
            'longitude' => 108.2272,
            'radius_absensi' => 100,
        ]);
        $pklB = $data['b']['pkl'];

        $izinA1 = Absensi::create([
            'id_pkl' => $pklA->id_pkl,
            'tanggal' => '2026-12-16',
            'status' => 'Sakit',
            'keterangan' => 'Demam sejak malam',
            'status_approval_izin_sakit' => 'pending',
        ]);
        $izinA2 = Absensi::create([
            'id_pkl' => $pklA->id_pkl,
            'tanggal' => '2026-12-17',
            'status' => 'Sakit',
            'keterangan' => 'Demam sejak malam',
            'status_approval_izin_sakit' => 'pending',
        ]);
        $izinB = Absensi::create([
            'id_pkl' => $pklB->id_pkl,
            'tanggal' => '2026-12-16',
            'status' => 'Izin',
            'keterangan' => 'Keperluan keluarga',
            'status_approval_izin_sakit' => 'pending',
        ]);

        // Cross-guru approval forbidden
        $this->actingAs($data['a']['userGuru'])
            ->post('/guru/presensi/izin/keputusan', [
                'absensi_ids' => [$izinB->id_absensi],
                'decision' => 'approved',
            ])
            ->assertStatus(403);

        // Rejecting Guru A's multi-day batch sets status='Alpa', status_approval_izin_sakit='rejected', appends note
        $this->actingAs($data['a']['userGuru'])
            ->post('/guru/presensi/izin/keputusan', [
                'absensi_ids' => [$izinA1->id_absensi, $izinA2->id_absensi],
                'decision' => 'rejected',
                'catatan_penolakan' => 'Lampiran surat dokter tidak terbaca',
            ])
            ->assertRedirect('/guru/presensi?tab=izin');

        $izinA1->refresh();
        $izinA2->refresh();

        $this->assertSame('Alpa', $izinA1->status);
        $this->assertSame('rejected', $izinA1->status_approval_izin_sakit);
        $this->assertSame('Demam sejak malam | Ditolak Guru: Lampiran surat dokter tidak terbaca', $izinA1->keterangan);
        $this->assertSame('Alpa', $izinA2->status);
        $this->assertSame('rejected', $izinA2->status_approval_izin_sakit);

        // Approve flow on another pending request
        $this->actingAs($data['b']['userGuru'])
            ->post('/guru/presensi/izin/keputusan', [
                'absensi_ids' => [$izinB->id_absensi],
                'decision' => 'approved',
            ])
            ->assertRedirect('/guru/presensi?tab=izin');

        $izinB->refresh();
        $this->assertSame('Izin', $izinB->status);
        $this->assertSame('approved', $izinB->status_approval_izin_sakit);
    }

    public function test_guru_can_mark_and_cancel_manual_alpa_with_conflict_and_future_guards(): void
    {
        $data = $this->seedTwoGurusWithStudents();
        $pklA = $data['a']['pkl'];
        $pklA->pengajuanPerusahaan->perusahaan->update([
            'latitude' => -6.8364,
            'longitude' => 108.2272,
            'radius_absensi' => 100,
        ]);
        $pklB = $data['b']['pkl'];

        // Future date is rejected
        $this->actingAs($data['a']['userGuru'])
            ->post('/guru/presensi/alpa', [
                'id_pkl' => $pklA->id_pkl,
                'tanggal' => '2026-12-19',
                'catatan' => 'Besok alpa',
            ])
            ->assertSessionHasErrors('tanggal');

        // Cross-guru marking forbidden
        $this->actingAs($data['a']['userGuru'])
            ->post('/guru/presensi/alpa', [
                'id_pkl' => $pklB->id_pkl,
                'tanggal' => '2026-12-18',
            ])
            ->assertStatus(403);

        // Valid manual Alpa on today succeeds
        $this->actingAs($data['a']['userGuru'])
            ->post('/guru/presensi/alpa', [
                'id_pkl' => $pklA->id_pkl,
                'tanggal' => '2026-12-18',
                'catatan' => 'Tidak hadir tanpa konfirmasi',
            ])
            ->assertRedirect('/guru/presensi')
            ->assertSessionHas('success');

        $manualAlpa = Absensi::where('id_pkl', $pklA->id_pkl)
            ->whereDate('tanggal', '2026-12-18')
            ->first();
        $this->assertNotNull($manualAlpa);
        $this->assertSame('Alpa', $manualAlpa->status);
        $this->assertNull($manualAlpa->status_approval_izin_sakit);

        // Marking Alpa on date that already has record must fail
        $this->actingAs($data['a']['userGuru'])
            ->post('/guru/presensi/alpa', [
                'id_pkl' => $pklA->id_pkl,
                'tanggal' => '2026-12-18',
            ])
            ->assertSessionHasErrors('tanggal');

        // Rejected izin Alpa row CANNOT be deleted via cancel-manual-alpa endpoint
        $rejectedAlpa = Absensi::create([
            'id_pkl' => $pklA->id_pkl,
            'tanggal' => '2026-12-14',
            'status' => 'Alpa',
            'keterangan' => 'Ditolak',
            'status_approval_izin_sakit' => 'rejected',
        ]);

        $this->actingAs($data['a']['userGuru'])
            ->delete("/guru/presensi/alpa/{$rejectedAlpa->id_absensi}")
            ->assertSessionHasErrors('alpa');
        $this->assertDatabaseHas('absensi', ['id_absensi' => $rejectedAlpa->id_absensi]);

        // Manual Alpa CAN be cancelled by owning guru
        $this->actingAs($data['a']['userGuru'])
            ->delete("/guru/presensi/alpa/{$manualAlpa->id_absensi}")
            ->assertRedirect('/guru/presensi')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('absensi', ['id_absensi' => $manualAlpa->id_absensi]);
    }

    public function test_student_checkin_and_checkout_flow_safely_to_guru_across_conditions(): void
    {
        Storage::fake('public');
        config([
            'filesystems.disks.s3.key' => null,
            'filesystems.disks.s3.secret' => null,
            'filesystems.disks.s3.bucket' => null,
        ]);

        $data = $this->seedTwoGurusWithStudents();
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 8, 15, 0, 'Asia/Jakarta'));
        $userSiswa = $data['a']['userSiswa'];
        $userGuru = $data['a']['userGuru'];
        $pklA = $data['a']['pkl'];
        $pklA->pengajuanPerusahaan->perusahaan->update([
            'latitude' => -6.8364,
            'longitude' => 108.2272,
            'radius_absensi' => 100,
        ]);

        // Kondisi 1: Check-In saja (belum Check-Out) -> langsung terbaca di Guru dengan foto datang & pulang "—"
        $webpBytes = base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=');

        $this->actingAs($userSiswa)
            ->post('/kehadiran/check-in', [
                'latitude' => -6.8364,
                'longitude' => 108.2272,
                'foto' => UploadedFile::fake()->createWithContent('datang.webp', $webpBytes),
            ])
            ->assertRedirect('/kehadiran')
            ->assertSessionHas('success');

        $absensi = Absensi::where('id_pkl', $pklA->id_pkl)->latest('id_absensi')->firstOrFail();
        $this->assertSame('2026-12-20', Carbon::parse($absensi->tanggal)->toDateString());

        $this->actingAs($userGuru)
            ->get('/guru/presensi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiItems.0.id', $absensi->id_absensi)
                ->where('presensiItems.0.status', 'Masuk')
                ->where('presensiItems.0.datang', '08:15')
                ->where('presensiItems.0.pulang', '—')
                ->where('presensiStats.0.value', 1)
            );

        $this->actingAs($userGuru)
            ->get("/guru/presensi/{$absensi->id_absensi}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiData.datang', '08:15')
                ->where('presensiData.pulang', '—')
                ->where('presensiData.koordinatDatang', '-6.8364, 108.2272')
                ->where('presensiData.koordinatPulang', null)
                ->where('presensiData.fotoPulangUrl', null)
                ->where('presensiData.fotoDatangUrl', fn ($url) => is_string($url) && str_contains($url, 'absensi-datang/'))
            );

        // Kondisi 2: Check-Out di luar radius ditolak (jam_pulang tetap null di Guru)
        Carbon::setTestNow(Carbon::create(2026, 12, 20, 17, 5, 0, 'Asia/Jakarta'));
        $this->actingAs($userSiswa)
            ->post('/kehadiran/check-out', [
                'latitude' => -6.228237,
                'longitude' => 106.786019,
                'foto' => UploadedFile::fake()->createWithContent('pulang_far.webp', $webpBytes),
            ])
            ->assertSessionHasErrors('gps');

        $this->assertNull($absensi->fresh()->jam_pulang);

        // Kondisi 3: Check-Out sah -> jam pulang, koordinat pulang, & kedua foto WebP tampil di Guru
        $this->actingAs($userSiswa)
            ->post('/kehadiran/check-out', [
                'latitude' => -6.83642,
                'longitude' => 108.22722,
                'foto' => UploadedFile::fake()->createWithContent('pulang_ok.webp', $webpBytes),
            ])
            ->assertRedirect('/kehadiran')
            ->assertSessionHas('success');

        $this->actingAs($userGuru)
            ->get("/guru/presensi/{$absensi->id_absensi}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiData.datang', '08:15')
                ->where('presensiData.pulang', '17:05')
                ->where('presensiData.koordinatDatang', '-6.8364, 108.2272')
                ->where('presensiData.koordinatPulang', '-6.83642, 108.22722')
                ->where('presensiData.fotoDatangUrl', fn ($url) => is_string($url) && str_contains($url, 'absensi-datang/'))
                ->where('presensiData.fotoPulangUrl', fn ($url) => is_string($url) && str_contains($url, 'absensi-pulang/'))
            );

        // Kondisi 4: Perusahaan tanpa koordinat (null) tetap bisa Check-In hari berikutnya & masuk ke Guru
        $perusahaan = $pklA->pengajuanPerusahaan->perusahaan;
        $perusahaan->update(['latitude' => null, 'longitude' => null]);

        Carbon::setTestNow(Carbon::create(2026, 12, 21, 7, 50, 0, 'Asia/Jakarta'));
        $this->actingAs($userSiswa)
            ->post('/kehadiran/check-in', [
                'latitude' => -6.228237,
                'longitude' => 106.786019,
                'foto' => UploadedFile::fake()->createWithContent('datang_null_coords.webp', $webpBytes),
            ])
            ->assertRedirect('/kehadiran')
            ->assertSessionHas('success');

        $absensiNextDay = Absensi::where('id_pkl', $pklA->id_pkl)
            ->latest('id_absensi')
            ->firstOrFail();
        $this->assertSame('2026-12-21', Carbon::parse($absensiNextDay->tanggal)->toDateString());

        $this->actingAs($userGuru)
            ->get("/guru/presensi/{$absensiNextDay->id_absensi}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('presensiData.datang', '07:50')
                ->where('presensiData.koordinatDatang', '-6.228237, 106.786019')
            );

        // Kondisi 5: Jika tanggal sudah ditandai Alpa manual oleh Guru, Check-In siswa ditolak (tidak menimpa)
        $this->actingAs($userGuru)
            ->post('/guru/presensi/alpa', [
                'id_pkl' => $pklA->id_pkl,
                'tanggal' => '2026-12-19',
                'catatan' => 'Tidak hadir tanpa kabar',
            ])
            ->assertRedirect('/guru/presensi');

        Carbon::setTestNow(Carbon::create(2026, 12, 19, 8, 0, 0, 'Asia/Jakarta'));
        $this->actingAs($userSiswa)
            ->post('/kehadiran/check-in', [
                'latitude' => -6.228237,
                'longitude' => 106.786019,
                'foto' => UploadedFile::fake()->createWithContent('blocked.webp', $webpBytes),
            ])
            ->assertSessionHasErrors('absensi');
    }
}
