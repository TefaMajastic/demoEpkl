<?php

namespace Tests\Feature\Dudi;

use App\Models\Absensi;
use App\Models\File;
use App\Models\Guru;
use App\Models\IndikatorPenilaian;
use App\Models\JurnalHarian;
use App\Models\Jurusan;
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
use App\Services\PenilaianService;
use Carbon\Carbon;
use Database\Seeders\PenilaianMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DudiPortalTest extends TestCase
{
    use RefreshDatabase;

    private function samplePngDataUrl(): string
    {
        // Valid minimal 1x1 PNG padded > 64 bytes
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );

        return 'data:image/png;base64,' . base64_encode($png);
    }

    private function seedFixtures(): array
    {
        $this->seed(PenilaianMasterSeeder::class);

        $roleAdmin = Role::firstOrCreate(['role_name' => 'admin']);
        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleKaprodi = Role::firstOrCreate(['role_name' => 'kaprodi']);
        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);
        $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);

        $jurusan = Jurusan::firstOrCreate(
            ['kode_jurusan' => 'RPL'],
            ['nama_jurusan' => 'Rekayasa Perangkat Lunak']
        );

        $periode = PeriodePkl::create([
            'nama_periode' => 'PKL 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        $admin = User::create(['username' => 'admin_dudi_test', 'password' => Hash::make('password'), 'is_active' => true]);
        $admin->roles()->attach($roleAdmin->id_role);

        $userGuru = User::create(['username' => 'guru_dudi_test', 'password' => Hash::make('password'), 'is_active' => true]);
        $userGuru->roles()->attach($roleGuru->id_role);
        $guru = Guru::create([
            'id_user' => $userGuru->id_user,
            'nama_guru' => 'Guru Pembimbing A',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $userOtherGuru = User::create(['username' => 'guru_other_dudi', 'password' => Hash::make('password'), 'is_active' => true]);
        $userOtherGuru->roles()->attach($roleKaprodi->id_role);
        $otherGuru = Guru::create([
            'id_user' => $userOtherGuru->id_user,
            'nama_guru' => 'Kaprodi B',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $companyA = Perusahaan::create([
            'nama_perusahaan' => 'PT Mitra Utama',
            'alamat_perusahaan' => 'Jl. Majalengka No. 10',
            'kota' => 'Majalengka',
            'usulan_latitude' => -6.836400,
            'usulan_longitude' => 108.227800,
            'usulan_koordinat_status' => 'pending',
            'is_active' => true,
        ]);

        $companyB = Perusahaan::create([
            'nama_perusahaan' => 'PT Perusahaan Lain',
            'alamat_perusahaan' => 'Bandung',
            'is_active' => true,
        ]);

        $userDudiB = User::create(['username' => 'dudi_other_pt', 'password' => Hash::make('password'), 'is_active' => true]);
        $userDudiB->roles()->attach($roleDudi->id_role);
        $mentorB = PembimbingPerusahaan::create([
            'id_user' => $userDudiB->id_user,
            'id_perusahaan' => $companyB->id_perusahaan,
            'nama_pembimbing' => 'Mentor Perusahaan B',
            'jabatan' => 'Manager',
            'created_at' => now(),
        ]);

        $userSiswa = User::create(['username' => '102488001', 'password' => Hash::make('password'), 'is_active' => true]);
        $userSiswa->roles()->attach($roleSiswa->id_role);
        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '102488001',
            'nama_lengkap' => 'Siswa Magang A',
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
            'id_perusahaan' => $companyA->id_perusahaan,
            'status_approval' => 'approved',
        ]);

        // Sengaja id_pembimbing = null (meniru hasil Bulk Upload sebelum mentor aktivasi!)
        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guru->id_guru,
            'id_pembimbing' => null,
            'status' => 'Aktif',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        return compact('admin', 'userGuru', 'guru', 'userOtherGuru', 'otherGuru', 'companyA', 'companyB', 'userDudiB', 'mentorB', 'userSiswa', 'siswa', 'pkl');
    }

    public function test_magic_link_issuance_pin_activation_auto_binding_and_revocation(): void
    {
        $ctx = $this->seedFixtures();

        // Siswa & Guru non-pembimbing perusahaan ditolak 403
        $this->actingAs($ctx['userSiswa'])->postJson("/admin/perusahaan/{$ctx['companyA']->id_perusahaan}/dudi-link")->assertStatus(403);
        $this->actingAs($ctx['userOtherGuru'])->postJson("/guru/perusahaan/{$ctx['companyA']->id_perusahaan}/dudi-link")->assertStatus(403);

        // Guru pembimbing pemilik menerbitkan Magic Link -> otomatis buat akun pembimbing_dudi
        $issued = $this->actingAs($ctx['userGuru'])
            ->postJson("/guru/perusahaan/{$ctx['companyA']->id_perusahaan}/dudi-link")
            ->assertOk()
            ->json();

        $this->assertStringContainsString('/dudi/masuk/', $issued['url']);
        $token = basename($issued['url']);

        // Keluar sebagai guru -> buka link sebagai guest -> tampil form aktivasi 1x (needsSetup = true)
        $this->post('/logout');
        $this->get("/dudi/masuk/{$token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dudi/Access/Enter')
                ->where('invalid', false)
                ->where('needsSetup', true)
            );

        // Aktivasi pertama dengan Nama, Jabatan, & PIN 6 digit
        $this->post("/dudi/masuk/{$token}", [
            'nama_pembimbing' => 'Pak Hendra Industri',
            'jabatan' => 'Lead Developer',
            'nomor_telepon' => '08123456789',
            'pin' => '123456',
            'pin_confirmation' => '123456',
        ])->assertRedirect('/dudi/dashboard');

        // Auto-binding harus mengisi pkl.id_pembimbing yang semula NULL
        $mentor = PembimbingPerusahaan::where('id_perusahaan', $ctx['companyA']->id_perusahaan)->firstOrFail();
        $this->assertSame('Pak Hendra Industri', $mentor->nama_pembimbing);
        $this->assertSame($mentor->id_pembimbing, $ctx['pkl']->fresh()->id_pembimbing);

        // Logout -> buka link lagi -> perlu PIN (PIN salah ditolak, PIN benar masuk)
        $this->post('/logout');
        $this->get("/dudi/masuk/{$token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('needsSetup', false));

        $this->post("/dudi/masuk/{$token}", ['pin' => '000000'])
            ->assertSessionHasErrors('pin');

        $this->post("/dudi/masuk/{$token}", ['pin' => '123456'])
            ->assertRedirect('/dudi/dashboard');

        // Admin mencabut link -> link lama langsung tidak valid
        $this->post('/logout');
        $this->actingAs($ctx['admin'])
            ->delete("/admin/perusahaan/{$ctx['companyA']->id_perusahaan}/dudi-link")
            ->assertRedirect("/admin/perusahaan/{$ctx['companyA']->id_perusahaan}");

        $this->post('/logout');
        $this->get("/dudi/masuk/{$token}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('invalid', true));
    }

    public function test_dudi_portal_paraf_batch_grading_presensi_schedule_gps_and_isolation(): void
    {
        $ctx = $this->seedFixtures();
        Storage::fake('public');
        config(['filesystems.disks.s3.key' => null]);

        // Terbitkan & aktifkan mentor untuk companyA
        $issued = $this->actingAs($ctx['admin'])
            ->postJson("/admin/perusahaan/{$ctx['companyA']->id_perusahaan}/dudi-link")
            ->assertOk()
            ->json();
        $token = basename($issued['url']);
        $this->post('/logout');
        $this->post("/dudi/masuk/{$token}", [
            'nama_pembimbing' => 'Ibu Mentor A',
            'jabatan' => 'HRD Manager',
            'pin' => '654321',
            'pin_confirmation' => '654321',
        ])->assertRedirect('/dudi/dashboard');

        $mentorA = PembimbingPerusahaan::with('user')->where('id_perusahaan', $ctx['companyA']->id_perusahaan)->firstOrFail();

        // Semua halaman DUDI render 200 untuk mentorA, 403 untuk siswa
        foreach (['/dudi/dashboard', '/dudi/jurnal', '/dudi/penilaian', "/dudi/penilaian/{$ctx['pkl']->id_pkl}", '/dudi/presensi', '/dudi/profil'] as $uri) {
            $this->actingAs($mentorA->user)->get($uri)->assertOk();
            $this->actingAs($ctx['userSiswa'])->get($uri)->assertStatus(403);
        }

        // Mentor perusahaan lain ditolak 403
        $this->actingAs($ctx['userDudiB'])->get("/dudi/penilaian/{$ctx['pkl']->id_pkl}")->assertStatus(403);

        // Buat 3 jurnal pada tanggal berbeda dengan created_at == updated_at
        $baseTime = Carbon::create(2026, 8, 10, 16, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($baseTime);
        $j1 = JurnalHarian::create(['id_pkl' => $ctx['pkl']->id_pkl, 'tanggal' => '2026-08-10', 'kegiatan' => 'Setup repo', 'status' => 'pending']);
        $j2 = JurnalHarian::create(['id_pkl' => $ctx['pkl']->id_pkl, 'tanggal' => '2026-08-11', 'kegiatan' => 'Coding API', 'status' => 'pending']);
        $j3 = JurnalHarian::create(['id_pkl' => $ctx['pkl']->id_pkl, 'tanggal' => '2026-08-12', 'kegiatan' => 'Testing UI', 'status' => 'pending']);

        // Geser jam ke depan lalu paraf j1 dengan canvas PNG -> updated_at HARUS tetap sama dengan created_at!
        Carbon::setTestNow($baseTime->copy()->addHours(5));
        $this->actingAs($mentorA->user)
            ->post("/dudi/jurnal/{$j1->id_jurnal}/paraf", [
                'signature' => $this->samplePngDataUrl(),
                'save_as_default' => true,
            ])
            ->assertRedirect('/dudi/jurnal');

        $j1->refresh();
        $this->assertSame('approved', $j1->status);
        $this->assertTrue($j1->created_at->equalTo($j1->updated_at));
        $this->assertSame(1, File::where('reference_type', PembimbingPerusahaan::class)->where('reference_id', $mentorA->id_pembimbing)->count());
        $this->assertSame(1, File::where('reference_type', JurnalHarian::class)->where('reference_id', $j1->id_jurnal)->count());

        // Paraf massal j2 & j3 pakai tanda tangan tersimpan (signature = null, 1-klik!)
        $this->actingAs($mentorA->user)
            ->post('/dudi/jurnal/paraf-massal', [
                'jurnal_ids' => [$j2->id_jurnal, $j3->id_jurnal],
            ])
            ->assertRedirect('/dudi/jurnal');

        $this->assertSame('approved', $j2->fresh()->status);
        $this->assertSame('approved', $j3->fresh()->status);
        $this->assertTrue($j2->fresh()->created_at->equalTo($j2->fresh()->updated_at));

        // Penilaian Industri Terpadu (Sikap 50%, Teknis 20%, Ket. Baru 10%)
        $sikapIds = IndikatorPenilaian::where('id_kategori', PenilaianMasterSeeder::KATEGORI_SIKAP_ID)->pluck('id_indikator');
        $teknisId = IndikatorPenilaian::where('id_kategori', PenilaianMasterSeeder::KATEGORI_TEKNIS_ID)->value('id_indikator');
        $ketBaruId = IndikatorPenilaian::where('id_kategori', PenilaianMasterSeeder::KATEGORI_KET_BARU_ID)->value('id_indikator');

        $scoreItems = [];
        foreach ($sikapIds as $id) {
            $scoreItems[] = ['id_indikator' => $id, 'nilai' => 90];
        }
        $scoreItems[] = ['id_indikator' => $teknisId, 'nilai' => 85];
        $scoreItems[] = ['id_indikator' => $ketBaruId, 'nilai' => 80, 'catatan' => 'Docker & Deployment'];

        $this->actingAs($mentorA->user)
            ->post("/dudi/penilaian/{$ctx['pkl']->id_pkl}", ['items' => $scoreItems])
            ->assertRedirect('/dudi/penilaian');

        $computed = app(PenilaianService::class)->computeScoresForPkl($ctx['pkl']->fresh(['penilaianDetail.indikator.kategori', 'nilaiAkhir.files', 'nilaiAkhir.kaprodi']));
        $this->assertSame(90, $computed['sikapDudi']);
        $this->assertSame(85, $computed['teknisDudi']);
        $this->assertSame(80, $computed['keterampilanBaruDudi']);

        // Kunci setelah Kaprodi mengesahkan Lulus -> tidak bisa diubah lagi oleh DUDI
        NilaiAkhir::updateOrCreate(
            ['id_pkl' => $ctx['pkl']->id_pkl],
            [
                'approved_lulus_by_kaprodi' => $ctx['otherGuru']->id_guru,
                'kelulusan' => 'Lulus',
                'total_nilai' => 88,
                'updated_at' => now(),
            ]
        );
        $this->actingAs($mentorA->user)
            ->post("/dudi/penilaian/{$ctx['pkl']->id_pkl}", ['items' => [['id_indikator' => $teknisId, 'nilai' => 50]]])
            ->assertSessionHasErrors('nilai');

        // Presensi Anomali + ubah ke Alpa
        $absensi = Absensi::create([
            'id_pkl' => $ctx['pkl']->id_pkl,
            'tanggal' => '2026-08-10',
            'jam_datang' => '08:00:00',
            'status' => 'Masuk',
        ]);
        $this->actingAs($mentorA->user)
            ->post("/dudi/presensi/{$absensi->id_absensi}/anomali", [
                'catatan' => 'Siswa tidak berada di kantor setelah check-in.',
                'mark_as_alpa' => true,
            ])
            ->assertRedirect('/dudi/presensi');
        $absensi->refresh();
        $this->assertSame('Alpa', $absensi->status);
        $this->assertStringContainsString('[Anomali DUDI]', (string) $absensi->keterangan);

        // Konfirmasi Jadwal Kerja & GPS perusahaan oleh DUDI
        $this->actingAs($mentorA->user)
            ->post("/dudi/jadwal/{$ctx['pkl']->id_pkl}/konfirmasi", [
                'hari_kerja' => [1, 2, 3, 4, 5, 6],
                'jam_masuk' => '08:00',
                'jam_pulang' => '16:00',
            ])
            ->assertRedirect('/dudi/dashboard');
        $this->assertSame($mentorA->id_pembimbing, (int) $ctx['pkl']->fresh()->jadwal_kerja_confirmed_by_dudi);
        $this->assertSame([1, 2, 3, 4, 5, 6], $ctx['pkl']->fresh()->getEffectiveWorkDays());

        $this->actingAs($mentorA->user)
            ->post('/dudi/gps/konfirmasi', ['keputusan' => 'approved'])
            ->assertRedirect('/dudi/dashboard');
        $ctx['companyA']->refresh();
        $this->assertSame('approved', $ctx['companyA']->usulan_koordinat_status);
        $this->assertSame($mentorA->id_pembimbing, (int) $ctx['companyA']->koordinat_confirmed_by_dudi);
        $this->assertEqualsWithDelta(-6.8364, (float) $ctx['companyA']->latitude, 0.0001);

        Carbon::setTestNow();
    }
}
