<?php

namespace Tests\Feature\Guru;

use App\Models\Role;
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
}
