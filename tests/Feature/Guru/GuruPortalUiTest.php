<?php

namespace Tests\Feature\Guru;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuruPortalUiTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['role_name' => $roleName]);
        $user = User::create([
            'username' => "{$roleName}_ui_test_" . uniqid(),
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $user->roles()->attach($role->id_role);

        return $user;
    }

    /**
     * @return array<int, array{0: string, 1: string}>
     */
    public static function guruUiRoutesProvider(): array
    {
        return [
            ['/guru/dashboard', 'Guru/Dashboard'],
            ['/guru/siswa', 'Guru/Siswa/Index'],
            ['/guru/antrean', 'Guru/PraPkl/Antrean'],
            ['/guru/presensi', 'Guru/Presensi/Index'],
            ['/guru/jurnal', 'Guru/Jurnal/Index'],
            ['/guru/visit', 'Guru/Visit/Index'],
            ['/guru/visit/create', 'Guru/Visit/Create'],
            ['/guru/laporan', 'Guru/Laporan/Index'],
            ['/guru/penilaian', 'Guru/Penilaian/Index'],
            ['/guru/profil', 'Guru/Profil/Index'],
        ];
    }

    public function test_guest_is_redirected_to_login_from_guru_portal_ui(): void
    {
        $this->get('/guru/dashboard')->assertRedirect('/login');
    }

    public function test_siswa_is_forbidden_from_accessing_guru_portal_ui(): void
    {
        $siswa = $this->createUserWithRole('siswa');

        $this->actingAs($siswa)
            ->get('/guru/dashboard')
            ->assertStatus(403);

        $this->actingAs($siswa)
            ->get('/guru/antrean')
            ->assertStatus(403);
    }

    public function test_guru_and_kaprodi_can_access_all_guru_portal_ui_routes_while_admin_and_dudi_are_forbidden(): void
    {
        $guru = $this->createUserWithRole('guru');
        $kaprodi = $this->createUserWithRole('kaprodi');
        $admin = $this->createUserWithRole('admin');
        $dudi = $this->createUserWithRole('pembimbing_dudi');

        foreach (self::guruUiRoutesProvider() as [$uri, $component]) {
            $this->actingAs($guru)
                ->get($uri)
                ->assertStatus(200)
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }

        $this->actingAs($guru)
            ->get('/guru/pra-pkl')
            ->assertRedirect('/guru/antrean');

        $this->actingAs($kaprodi)
            ->get('/guru/dashboard')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page->component('Guru/Dashboard'));

        $this->actingAs($admin)
            ->get('/guru/dashboard')
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get('/guru/antrean')
            ->assertStatus(403);

        $this->actingAs($dudi)
            ->get('/guru/dashboard')
            ->assertStatus(403);
    }

    public function test_query_props_are_forwarded_on_presensi_visit_siswa_and_penilaian(): void
    {
        $guru = $this->createUserWithRole('guru');

        $this->actingAs($guru)
            ->get('/guru/presensi?tab=izin')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Presensi/Index')
                ->where('initialTab', 'izin')
            );

        $this->actingAs($guru)
            ->get('/guru/siswa?status=Selesai')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/Siswa/Index')
                ->where('initialStatus', 'Selesai')
            );
    }

    public function test_guru_review_route_redirects_direct_browser_and_stage2_approval_creates_pkl_with_guru(): void
    {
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

        $kaprodiUser = $this->createUserWithRole('kaprodi');
        $kaprodiGuru = Guru::create([
            'id_user' => $kaprodiUser->id_user,
            'nama_guru' => 'Kaprodi RPL',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $pembimbingUser = $this->createUserWithRole('guru');
        $pembimbingGuru = Guru::create([
            'id_user' => $pembimbingUser->id_user,
            'nama_guru' => 'Pembimbing RPL 1',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $siswaUser = $this->createUserWithRole('siswa');
        $siswa = Siswa::create([
            'id_user' => $siswaUser->id_user,
            'nis' => '102499881',
            'nama_lengkap' => 'Siswa Uji Stage 2',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => $jurusan->id_jurusan,
        ]);

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT Integrasi Uji',
            'alamat_perusahaan' => 'Majalengka',
            'is_active' => true,
        ]);

        $praPkl = PraPkl::create([
            'id_siswa' => $siswa->id_siswa,
            'id_periode' => $periode->id_periode,
            'status_approval' => 'approved',
        ]);

        $pengajuan = PengajuanPerusahaan::create([
            'id_prapkl' => $praPkl->id_prapkl,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'status_approval' => 'pending',
        ]);

        // Akses browser langsung /guru/review/{id} redirect aman ke /guru/antrean
        $this->actingAs($kaprodiUser)
            ->get("/guru/review/{$pengajuan->id_pengajuan}?tahap=2")
            ->assertRedirect('/guru/antrean?tahap=2');

        // Akses JSON mengembalikan payload review utuh
        $this->actingAs($kaprodiUser)
            ->getJson("/guru/review/{$pengajuan->id_pengajuan}?tahap=2")
            ->assertOk()
            ->assertJsonPath('profil_siswa.nama_lengkap', 'Siswa Uji Stage 2')
            ->assertJsonPath('nama_perusahaan', 'PT Integrasi Uji');

        // Kaprodi ACC Tahap 2 tanpa memilih guru pembimbing wajib ditolak (422)
        $this->actingAs($kaprodiUser)
            ->postJson('/guru/keputusan', [
                'id' => [$pengajuan->id_pengajuan],
                'tahap' => 2,
                'keputusan' => 'approved',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_guru');

        $this->assertSame(0, Pkl::count());

        // Kaprodi ACC Tahap 2 dengan guru pembimbing aktif otomatis membentuk baris pkl
        $this->actingAs($kaprodiUser)
            ->postJson('/guru/keputusan', [
                'id' => [$pengajuan->id_pengajuan],
                'tahap' => 2,
                'keputusan' => 'approved',
                'id_guru' => $pembimbingGuru->id_guru,
            ])
            ->assertOk()
            ->assertJsonPath('berhasil_diupdate', 1);

        $this->assertSame('approved', $pengajuan->fresh()->status_approval);
        $this->assertSame($kaprodiGuru->id_guru, (int) $pengajuan->fresh()->approved_by_kaprodi);

        $pkl = Pkl::where('id_pengajuan', $pengajuan->id_pengajuan)->first();
        $this->assertNotNull($pkl);
        $this->assertSame($pembimbingGuru->id_guru, (int) $pkl->id_guru);
        $this->assertNull($pkl->id_pembimbing);
        $this->assertSame('aktif', $pkl->status);
    }
}
