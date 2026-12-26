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
use Illuminate\Http\UploadedFile;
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

    public function test_profile_photo_cloud_s3_endpoint_is_not_forced_to_port_9000(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 29, 10, 0, 0));
        $this->app->instance('request', Request::create('https://epkl.example.com/profile'));

        config([
            'filesystems.disks.s3.endpoint' => 'https://account.r2.cloudflarestorage.com',
            'filesystems.disks.s3.url' => null,
        ]);

        $disk = Mockery::mock();
        $disk->shouldReceive('temporaryUrl')
            ->once()
            ->with('profil-siswa/1/avatar.jpg', Mockery::on(fn ($expires) => $expires->equalTo(now()->addMinutes(120))))
            ->andReturn('https://account.r2.cloudflarestorage.com/bucket/profil-siswa/1/avatar.jpg');

        Storage::shouldReceive('build')
            ->once()
            ->with(Mockery::on(fn ($config) => $config['endpoint'] === 'https://account.r2.cloudflarestorage.com'))
            ->andReturn($disk);

        $foto = new File(['storage_disk' => 's3', 'path' => 'profil-siswa/1/avatar.jpg']);
        $method = new \ReflectionMethod(ProfileController::class, 'getProfilePhotoUrl');

        $this->assertSame(
            'https://account.r2.cloudflarestorage.com/bucket/profil-siswa/1/avatar.jpg',
            $method->invoke(app(ProfileController::class), $foto)
        );
    }

    public function test_student_can_upload_replace_and_remove_profile_photo_atomically(): void
    {
        Storage::fake('public');
        config(['filesystems.disks.s3.key' => null, 'filesystems.disks.s3.secret' => null, 'filesystems.disks.s3.bucket' => null]);

        $data = $this->createStudentProfile();

        // 1. Upload foto pertama
        $firstPhoto = UploadedFile::fake()->image('pasfoto-1.png', 300, 400);
        $this->actingAs($data['user'])
            ->post('/profile', [
                '_method' => 'patch',
                'nomor_telepon_siswa' => '081234567890',
                'alamat_siswa' => 'Alamat lama',
                'foto_profil' => $firstPhoto,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $firstRecord = File::where('reference_type', Siswa::class)
            ->where('reference_id', $data['siswa']->id_siswa)
            ->firstOrFail();

        $this->assertStringStartsWith('profil-siswa/' . $data['siswa']->id_siswa . '/', $firstRecord->path);
        Storage::disk('public')->assertExists($firstRecord->path);

        // 2. Ganti foto -> record & file lama wajib terhapus otomatis
        $secondPhoto = UploadedFile::fake()->image('pasfoto-2.png', 300, 400);
        $this->actingAs($data['user'])
            ->post('/profile', [
                '_method' => 'patch',
                'nomor_telepon_siswa' => '081234567890',
                'alamat_siswa' => 'Alamat lama',
                'foto_profil' => $secondPhoto,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame(1, File::where('reference_type', Siswa::class)->where('reference_id', $data['siswa']->id_siswa)->count());
        $this->assertDatabaseMissing('files', ['id_file' => $firstRecord->id_file]);
        Storage::disk('public')->assertMissing($firstRecord->path);

        $secondRecord = File::where('reference_type', Siswa::class)
            ->where('reference_id', $data['siswa']->id_siswa)
            ->firstOrFail();
        Storage::disk('public')->assertExists($secondRecord->path);

        // 3. Hapus foto -> record & file fisik terhapus
        $this->actingAs($data['user'])
            ->post('/profile', [
                '_method' => 'patch',
                'nomor_telepon_siswa' => '081234567890',
                'alamat_siswa' => 'Alamat lama',
                'hapus_foto' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame(0, File::where('reference_type', Siswa::class)->where('reference_id', $data['siswa']->id_siswa)->count());
        Storage::disk('public')->assertMissing($secondRecord->path);
    }

    public function test_student_can_fill_empty_biodata_once_and_cannot_overwrite_locked_values(): void
    {
        $data = $this->createStudentProfile();

        // Pengisian pertama saat biodata masih kosong di DB
        $this->actingAs($data['user'])
            ->patch('/profile', [
                'nomor_telepon_siswa' => '081234567890',
                'alamat_siswa' => 'Jl. Merdeka 10',
                'tempat_lahir_siswa' => 'Majalengka',
                'tanggal_lahir_siswa' => '2008-05-14',
                'jenis_kelamin' => 'Laki-laki',
                'agama_siswa' => 'Islam',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $siswa = $data['siswa']->fresh();
        $this->assertSame('Majalengka', $siswa->tempat_lahir_siswa);
        $this->assertSame('2008-05-14', $siswa->tanggal_lahir_siswa->format('Y-m-d'));
        $this->assertSame('Laki-laki', $siswa->jenis_kelamin);
        $this->assertSame('Islam', $siswa->agama_siswa);

        // Upaya menimpa biodata yang sudah terkunci wajib diabaikan server (kontak tetap bisa diupdate)
        $this->actingAs($data['user'])
            ->patch('/profile', [
                'nomor_telepon_siswa' => '089999999999',
                'alamat_siswa' => 'Jl. Baru 99',
                'tempat_lahir_siswa' => 'Jakarta',
                'tanggal_lahir_siswa' => '2007-01-01',
                'jenis_kelamin' => 'Perempuan',
                'agama_siswa' => 'Lainnya',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $siswaLocked = $data['siswa']->fresh();
        $this->assertSame('089999999999', $siswaLocked->nomor_telepon_siswa);
        $this->assertSame('Jl. Baru 99', $siswaLocked->alamat_siswa);
        $this->assertSame('Majalengka', $siswaLocked->tempat_lahir_siswa);
        $this->assertSame('2008-05-14', $siswaLocked->tanggal_lahir_siswa->format('Y-m-d'));
        $this->assertSame('Laki-laki', $siswaLocked->jenis_kelamin);
        $this->assertSame('Islam', $siswaLocked->agama_siswa);
    }
}
