<?php

namespace Tests\Feature;

use App\Http\Middleware\CheckRole;
use App\Models\Role;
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

    public function test_pembimbing_dudi_login_and_ensure_pkl_ready_redirect_to_dudi_jurnal(): void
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
        ])->assertRedirect('/dudi/jurnal');

        $this->actingAs($dudiUser)
            ->get('/dashboard')
            ->assertRedirect('/dudi/jurnal');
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
}
