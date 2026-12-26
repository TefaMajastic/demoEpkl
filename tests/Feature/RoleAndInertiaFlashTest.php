<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckRole;
use App\Models\PeriodePkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleAndInertiaFlashTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_role_middleware_uses_has_role_pivot_and_supports_multiple_roles(): void
    {
        $roleGuru = Role::create(['role_name' => 'guru']);
        $roleSiswa = Role::create(['role_name' => 'siswa']);

        $guruUser = User::create([
            'username' => 'guru_role_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $guruUser->roles()->attach($roleGuru->id_role);

        $siswaUser = User::create([
            'username' => 'siswa_role_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $siswaUser->roles()->attach($roleSiswa->id_role);

        $middleware = new CheckRole();

        $guruRequest = Request::create('/guru/visit', 'GET');
        $guruRequest->setUserResolver(fn () => $guruUser);

        $response = $middleware->handle($guruRequest, fn () => response('ok', 200), 'guru', 'kaprodi');
        $this->assertSame(200, $response->getStatusCode());

        $siswaRequest = Request::create('/guru/visit', 'GET');
        $siswaRequest->setUserResolver(fn () => $siswaUser);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $middleware->handle($siswaRequest, fn () => response('ok', 200), 'guru');
    }

    public function test_pembimbing_dudi_login_and_ensure_pkl_ready_redirect_to_dudi_dashboard(): void
    {
        $roleDudi = Role::create(['role_name' => 'pembimbing_dudi']);
        $dudiUser = User::create([
            'username' => 'dudi_login_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $dudiUser->roles()->attach($roleDudi->id_role);

        $this->post('/login', [
            'username' => 'dudi_login_test',
            'password' => 'password',
        ])->assertRedirect('/dudi/dashboard');

        $this->actingAs($dudiUser)
            ->get('/dashboard')
            ->assertRedirect('/dudi/dashboard');
    }

    public function test_inertia_shares_session_flash_messages(): void
    {
        $this->withSession(['success' => 'Data tersimpan.'])
            ->get('/login')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('flash.success', 'Data tersimpan.')
                ->where('flash.error', null)
            );
    }

    public function test_siswa_login_redirects_directly_to_dashboard_and_debug_route_is_removed(): void
    {
        $roleSiswa = Role::create(['role_name' => 'siswa']);
        PeriodePkl::create([
            'nama_periode' => 'Periode Test',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        // Siswa dengan profil lengkap diarahkan langsung ke /dashboard (tidak memutar ke /prapkl/validasi)
        $siswaUser = User::create([
            'username' => 'siswa_direct_login',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $siswaUser->roles()->attach($roleSiswa->id_role);
        Siswa::create([
            'id_user' => $siswaUser->id_user,
            'nis' => '109990001',
            'nama_lengkap' => 'Siswa Login Langsung',
        ]);

        $this->post('/login', [
            'username' => 'siswa_direct_login',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        // Akun siswa tanpa baris profil ditolak & di-logout dengan pesan jelas
        $this->post('/logout');
        $orphanUser = User::create([
            'username' => 'siswa_orphan_login',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $orphanUser->roles()->attach($roleSiswa->id_role);

        $this->post('/login', [
            'username' => 'siswa_orphan_login',
            'password' => 'password',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // Route debug /test-roles harus sudah dihapus
        $this->get('/test-roles')->assertNotFound();
    }

    public function test_prapkl_and_admin_routes_are_strictly_isolated_by_role(): void
    {
        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);
        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleKaprodi = Role::firstOrCreate(['role_name' => 'kaprodi']);
        $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);
        $roleAdmin = Role::firstOrCreate(['role_name' => 'admin']);

        $makeUser = function (Role $role, string $prefix): User {
            $user = User::create([
                'username' => "{$prefix}_" . uniqid(),
                'password' => Hash::make('password'),
                'is_active' => true,
            ]);
            $user->roles()->attach($role->id_role);

            return $user;
        };

        $siswa = $makeUser($roleSiswa, 'rbac_siswa');
        $guru = $makeUser($roleGuru, 'rbac_guru');
        $kaprodi = $makeUser($roleKaprodi, 'rbac_kaprodi');
        $dudi = $makeUser($roleDudi, 'rbac_dudi');
        $admin = $makeUser($roleAdmin, 'rbac_admin');

        $this->actingAs($siswa)->get('/prapkl/validasi')->assertOk();
        $this->actingAs($guru)->get('/prapkl/validasi')->assertStatus(403);
        $this->actingAs($kaprodi)->get('/prapkl/validasi')->assertStatus(403);
        $this->actingAs($dudi)->get('/prapkl/validasi')->assertStatus(403);
        $this->actingAs($admin)->get('/prapkl/validasi')->assertStatus(403);

        $this->actingAs($siswa)->get('/admin/bulk-upload')->assertStatus(403);
        $this->actingAs($guru)->get('/admin/bulk-upload')->assertStatus(403);
        $this->actingAs($kaprodi)->get('/admin/bulk-upload')->assertStatus(403);
        $this->actingAs($dudi)->get('/admin/bulk-upload')->assertStatus(403);
    }
}
