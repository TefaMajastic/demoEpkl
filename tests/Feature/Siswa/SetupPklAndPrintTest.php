<?php

namespace Tests\Feature\Siswa;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Jurusan;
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

class SetupPklAndPrintTest extends TestCase
{
    use RefreshDatabase;

    private function seedContext(): array
    {
        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleKaprodi = Role::firstOrCreate(['role_name' => 'kaprodi']);
        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);

        $jurusan = Jurusan::firstOrCreate(
            ['kode_jurusan' => 'RPL'],
            ['nama_jurusan' => 'Rekayasa Perangkat Lunak']
        );

        $periode = PeriodePkl::create([
            'nama_periode' => 'PKL 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-06',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        $userGuru = User::create(['username' => 'guru_setup', 'password' => Hash::make('password'), 'is_active' => true]);
        $userGuru->roles()->attach($roleGuru->id_role);
        $guru = Guru::create([
            'id_user' => $userGuru->id_user,
            'nama_guru' => 'Guru Pembimbing Setup',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $userOtherGuru = User::create(['username' => 'guru_lain', 'password' => Hash::make('password'), 'is_active' => true]);
        $userOtherGuru->roles()->attach($roleKaprodi->id_role);
        $otherGuru = Guru::create([
            'id_user' => $userOtherGuru->id_user,
            'nama_guru' => 'Kaprodi Non-Owner',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $company = Perusahaan::create([
            'nama_perusahaan' => 'CV Belum Ada GPS',
            'alamat_perusahaan' => 'Jl. Raya Majalengka',
            'kota' => 'Majalengka',
            'latitude' => null,
            'longitude' => null,
            'radius_absensi' => 100,
            'is_active' => true,
        ]);

        $userSiswa = User::create(['username' => '102490101', 'password' => Hash::make('password'), 'is_active' => true]);
        $userSiswa->roles()->attach($roleSiswa->id_role);
        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '102490101',
            'nama_lengkap' => 'Siswa Onboarding',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => $jurusan->id_jurusan,
        ]);

        $praPkl = PraPkl::create([
            'id_siswa' => $siswa->id_siswa,
            'id_periode' => $periode->id_periode,
            'status_approval' => 'approved',
        ]);

        $pengajuan = PengajuanPerusahaan::create([
            'id_prapkl' => $praPkl->id_prapkl,
            'id_perusahaan' => $company->id_perusahaan,
            'status_approval' => 'approved',
        ]);

        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guru->id_guru,
            'id_pembimbing' => null,
            'status' => 'Aktif',
            'tanggal_mulai' => '2026-07-06',
            'tanggal_selesai' => '2026-12-31',
        ]);

        return compact('userGuru', 'guru', 'userOtherGuru', 'otherGuru', 'company', 'userSiswa', 'siswa', 'pkl');
    }

    public function test_student_sets_work_schedule_once_locked_and_checkin_marks_outside_work_day(): void
    {
        $ctx = $this->seedContext();
        Storage::fake('public');
        config(['filesystems.disks.s3.key' => null]);

        // Siswa mengatur jadwal Senin-Sabtu (1..6) di awal PKL
        $this->actingAs($ctx['userSiswa'])
            ->post('/setup-pkl/jadwal-kerja', [
                'hari_kerja' => [1, 2, 3, 4, 5, 6],
                'jam_masuk' => '08:00',
                'jam_pulang' => '16:00',
            ])
            ->assertRedirect('/dashboard');

        $ctx['pkl']->refresh();
        $this->assertTrue($ctx['pkl']->hasConfiguredWorkSchedule());
        $this->assertSame([1, 2, 3, 4, 5, 6], $ctx['pkl']->getEffectiveWorkDays());
        $this->assertSame('Senin–Sabtu', $ctx['pkl']->formatWorkDaysLabel());

        // Siswa tidak boleh mengubah lagi setelah terkunci
        $this->actingAs($ctx['userSiswa'])
            ->post('/setup-pkl/jadwal-kerja', ['hari_kerja' => [1, 2, 3, 4, 5]])
            ->assertSessionHasErrors('hari_kerja');

        // Check-In di hari Minggu (ISO 7 = di luar Senin-Sabtu) -> tetap boleh masuk + catatan 'Di luar hari kerja yang tercatat'
        $webpBytes = base64_decode('UklGRh4AAABXRUJQVlA4TBEAAAAvAAAAAAfQ//73v/+BiOh/AAA=');
        Carbon::setTestNow(Carbon::create(2026, 7, 12, 9, 0, 0, 'Asia/Jakarta')); // Minggu
        $photo1 = UploadedFile::fake()->createWithContent('selfie_minggu.webp', $webpBytes);
        $this->actingAs($ctx['userSiswa'])
            ->post('/kehadiran/check-in', [
                'latitude' => -6.8364,
                'longitude' => 108.2278,
                'foto' => $photo1,
            ])
            ->assertRedirect();

        $absenMinggu = Absensi::where('id_pkl', $ctx['pkl']->id_pkl)->whereDate('tanggal', '2026-07-12')->firstOrFail();
        $this->assertSame('Di luar hari kerja yang tercatat', $absenMinggu->keterangan);

        // Check-In di hari Sabtu (ISO 6 = termasuk hari kerja Senin-Sabtu) -> keterangan null
        Carbon::setTestNow(Carbon::create(2026, 7, 11, 8, 5, 0, 'Asia/Jakarta')); // Sabtu
        $photo2 = UploadedFile::fake()->createWithContent('selfie_sabtu.webp', $webpBytes);
        $this->actingAs($ctx['userSiswa'])
            ->post('/kehadiran/check-in', [
                'latitude' => -6.8364,
                'longitude' => 108.2278,
                'foto' => $photo2,
            ])
            ->assertRedirect();

        $absenSabtu = Absensi::where('id_pkl', $ctx['pkl']->id_pkl)->whereDate('tanggal', '2026-07-11')->firstOrFail();
        $this->assertNull($absenSabtu->keterangan);

        // Halaman cetak standalone logbook siswa mencakup hari Sabtu (6 baris kosong untuk minggu 1: Sen 6 Jul .. Sab 11 Jul)
        $this->actingAs($ctx['userSiswa'])
            ->get('/journal/print?minggu=1')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Jurnal/Print')
                ->where('meta.hari_kerja_label', 'Senin–Sabtu')
                ->has('rows', 6)
            );

        // Guru pembimbing pemilik boleh ubah jadwal shift; Kaprodi non-pemilik ditolak 403
        $this->actingAs($ctx['userOtherGuru'])
            ->patch("/guru/siswa/{$ctx['pkl']->id_pkl}/jadwal-kerja", ['hari_kerja' => [1, 2, 3, 4, 5]])
            ->assertStatus(403);

        $this->actingAs($ctx['userGuru'])
            ->patch("/guru/siswa/{$ctx['pkl']->id_pkl}/jadwal-kerja", ['hari_kerja' => [1, 2, 3, 4, 5]])
            ->assertRedirect("/guru/siswa/{$ctx['pkl']->id_pkl}");
        $this->assertSame([1, 2, 3, 4, 5], $ctx['pkl']->fresh()->getEffectiveWorkDays());

        Carbon::setTestNow();
    }

    public function test_student_proposes_company_gps_and_owning_guru_confirms_or_rejects(): void
    {
        $ctx = $this->seedContext();

        // Siswa mengirim usulan koordinat GPS
        $this->actingAs($ctx['userSiswa'])
            ->post('/setup-pkl/koordinat', [
                'latitude' => -6.836412,
                'longitude' => 108.227834,
            ])
            ->assertRedirect('/dashboard');

        $ctx['company']->refresh();
        $this->assertSame('pending', $ctx['company']->usulan_koordinat_status);
        $this->assertNull($ctx['company']->latitude);

        // Guru yang bukan pembimbing di perusahaan ini ditolak 403
        $this->actingAs($ctx['userOtherGuru'])
            ->post("/guru/koordinat/{$ctx['company']->id_perusahaan}/keputusan", ['keputusan' => 'approved'])
            ->assertStatus(403);

        // Guru pembimbing menolak dulu dengan catatan
        $this->actingAs($ctx['userGuru'])
            ->post("/guru/koordinat/{$ctx['company']->id_perusahaan}/keputusan", [
                'keputusan' => 'rejected',
                'catatan' => 'Titik GPS bergeser ke jalan raya.',
            ])
            ->assertRedirect('/guru/dashboard');

        $ctx['company']->refresh();
        $this->assertSame('rejected', $ctx['company']->usulan_koordinat_status);
        $this->assertNull($ctx['company']->latitude);

        // Siswa mengajukan ulang lalu Guru Pembimbing menyetujui -> koordinat resmi aktif
        $this->actingAs($ctx['userSiswa'])
            ->post('/setup-pkl/koordinat', [
                'latitude' => -6.836500,
                'longitude' => 108.227900,
            ])
            ->assertRedirect('/dashboard');

        $this->actingAs($ctx['userGuru'])
            ->post("/guru/koordinat/{$ctx['company']->id_perusahaan}/keputusan", ['keputusan' => 'approved'])
            ->assertRedirect('/guru/dashboard');

        $ctx['company']->refresh();
        $this->assertSame('approved', $ctx['company']->usulan_koordinat_status);
        $this->assertEqualsWithDelta(-6.8365, (float) $ctx['company']->latitude, 0.0001);
        $this->assertEqualsWithDelta(108.2279, (float) $ctx['company']->longitude, 0.0001);
        $this->assertSame($ctx['guru']->id_guru, (int) $ctx['company']->koordinat_confirmed_by_guru);
        $this->assertNotNull($ctx['company']->koordinat_confirmed_at);

        // Setelah terkonfirmasi, siswa tidak bisa menimpa koordinat resmi perusahaan
        $this->actingAs($ctx['userSiswa'])
            ->post('/setup-pkl/koordinat', [
                'latitude' => -6.100000,
                'longitude' => 106.800000,
            ])
            ->assertSessionHasErrors('koordinat');

        // Koordinat [0, 0] & jam pulang lebih awal dari jam masuk wajib ditolak
        Perusahaan::where('id_perusahaan', $ctx['company']->id_perusahaan)->update(['latitude' => null, 'longitude' => null]);
        $this->actingAs($ctx['userSiswa'])
            ->post('/setup-pkl/koordinat', ['latitude' => 0, 'longitude' => 0])
            ->assertSessionHasErrors('latitude');

        $ctx['pkl']->update(['jadwal_kerja_set_at' => null]);
        $this->actingAs($ctx['userSiswa'])
            ->post('/setup-pkl/jadwal-kerja', [
                'hari_kerja' => [1, 2, 3, 4, 5],
                'jam_masuk' => '08:00',
                'jam_pulang' => '05:00',
            ])
            ->assertSessionHasErrors('jam_pulang');
    }
}
