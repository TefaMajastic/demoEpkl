<?php

namespace Tests\Feature;

use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsurePklReady;
use App\Models\File;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function createStudentProfile(): array
    {
        $this->withoutMiddleware(EnsurePklReady::class);

        $user = User::create([
            'username' => 'profile_student_test',
            'password' => 'password',
            'is_active' => true,
        ]);

        $siswa = Siswa::create([
            'id_user' => $user->id_user,
            'nis' => '105220001',
            'nama_lengkap' => 'Siswa Profil Test',
            'nomor_telepon_siswa' => '081234567890',
            'alamat_siswa' => 'Alamat lama',
        ]);

        return compact('user', 'siswa');
    }

    public function test_profile_page_is_displayed(): void
    {
        $data = $this->createStudentProfile();

        $response = $this
            ->actingAs($data['user'])
            ->get('/profile');

        $response->assertOk();
    }

    public function test_student_can_update_profile_contact_information(): void
    {
        $data = $this->createStudentProfile();

        $response = $this
            ->actingAs($data['user'])
            ->patch('/profile', [
                'nomor_telepon_siswa' => '+62 812-3456-7890',
                'alamat_siswa' => 'Alamat terbaru nomor 42.',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $data['siswa']->id_siswa,
            'nomor_telepon_siswa' => '+62 812-3456-7890',
            'alamat_siswa' => 'Alamat terbaru nomor 42.',
        ]);
    }

    public function test_student_profile_update_validates_contact_information(): void
    {
        $data = $this->createStudentProfile();

        $response = $this
            ->actingAs($data['user'])
            ->patch('/profile', [
                'nomor_telepon_siswa' => 'phone-number',
                'alamat_siswa' => '',
            ]);

        $response
            ->assertSessionHasErrors(['nomor_telepon_siswa', 'alamat_siswa'])
            ->assertRedirect();

        $this->assertDatabaseHas('siswa', [
            'id_siswa' => $data['siswa']->id_siswa,
            'nomor_telepon_siswa' => '081234567890',
            'alamat_siswa' => 'Alamat lama',
        ]);
    }

    public function test_profile_photo_s3_url_uses_browser_host_endpoint(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 29, 10, 0, 0));
        $this->app->instance('request', Request::create('http://epkl.test/profile'));

        config(['filesystems.disks.s3.endpoint' => 'http://minio:9000']);

        $disk = Mockery::mock();
        $disk->shouldReceive('temporaryUrl')
            ->once()
            ->with('photos/avatar.jpg', Mockery::on(fn ($expires) => $expires->equalTo(now()->addMinutes(120))))
            ->andReturn('http://epkl.test:9000/bucket/photos/avatar.jpg');

        Storage::shouldReceive('build')
            ->once()
            ->with(Mockery::on(fn ($config) => $config['endpoint'] === 'http://epkl.test:9000'))
            ->andReturn($disk);

        $foto = new File(['storage_disk' => 's3', 'path' => 'photos/avatar.jpg']);
        $method = new \ReflectionMethod(ProfileController::class, 'getProfilePhotoUrl');

        $this->assertSame(
            'http://epkl.test:9000/bucket/photos/avatar.jpg',
            $method->invoke(app(ProfileController::class), $foto)
        );
    }

    public function test_profile_photo_non_s3_url_uses_disk_url(): void
    {
        $disk = Mockery::mock();
        $disk->shouldReceive('url')->once()->with('photos/avatar.jpg')->andReturn('/storage/photos/avatar.jpg');
        Storage::shouldReceive('disk')->once()->with('public')->andReturn($disk);

        $foto = new File(['storage_disk' => 'public', 'path' => 'photos/avatar.jpg']);
        $method = new \ReflectionMethod(ProfileController::class, 'getProfilePhotoUrl');

        $this->assertSame(
            '/storage/photos/avatar.jpg',
            $method->invoke(app(ProfileController::class), $foto)
        );
    }
}
