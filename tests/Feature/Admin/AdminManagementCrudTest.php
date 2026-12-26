<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use App\Services\JadwalStorageService;
use App\Services\TemplateLaporanStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminManagementCrudTest extends TestCase
{
    use RefreshDatabase;

    private function seedActors(): array
    {
        $roleAdmin = Role::firstOrCreate(['role_name' => 'admin']);
        $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);
        $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);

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

        $admin = User::create(['username' => 'admin_crud', 'password' => Hash::make('password'), 'is_active' => true]);
        $admin->roles()->attach($roleAdmin->id_role);

        $guruUser = User::create(['username' => 'guru_crud', 'password' => Hash::make('password'), 'is_active' => true]);
        $guruUser->roles()->attach($roleGuru->id_role);
        $guru = Guru::create([
            'id_user' => $guruUser->id_user,
            'nama_guru' => 'Ibu Pembimbing',
            'id_jurusan' => $jurusan->id_jurusan,
            'status' => 'aktif',
        ]);

        $siswaUser = User::create(['username' => '102429001', 'password' => Hash::make('oldpass123'), 'is_active' => true]);
        $siswaUser->roles()->attach($roleSiswa->id_role);
        $siswa = Siswa::create([
            'id_user' => $siswaUser->id_user,
            'nis' => '102429001',
            'nama_lengkap' => 'Siswa Reset Uji',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => $jurusan->id_jurusan,
        ]);

        return compact('admin', 'guruUser', 'guru', 'siswaUser', 'siswa', 'jurusan', 'periode');
    }

    public function test_admin_can_manage_jadwal_and_upload_delete_3_report_templates(): void
    {
        $ctx = $this->seedActors();
        config(['filesystems.disks.s3.key' => null, 'filesystems.default' => 'local']);
        Storage::fake('local');

        $this->actingAs($ctx['admin'])
            ->get('/admin/jadwal-template')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/JadwalTemplate/Index'));

        // Non-admin ditolak
        $this->actingAs($ctx['guruUser'])->get('/admin/jadwal-template')->assertStatus(403);
        $this->actingAs($ctx['siswaUser'])->get('/admin/jadwal-template')->assertStatus(403);

        // Simpan Jadwal Kegiatan
        $this->actingAs($ctx['admin'])
            ->put('/admin/jadwal-template/kegiatan', [
                'tahun_ajaran' => '2026/2027',
                'items' => [
                    ['no' => '01', 'kegiatan' => 'Sosialisasi PKL 2026', 'waktu' => 'Juni 2026', 'tempat' => 'Aula SMK'],
                ],
                'catatan' => ['Wajib hadir seluruh siswa kelas XI/XII.'],
            ])
            ->assertRedirect('/admin/jadwal-template');

        $kegiatan = app(JadwalStorageService::class)->getKegiatan();
        $this->assertSame('2026/2027', $kegiatan['tahun_ajaran']);
        $this->assertSame('Sosialisasi PKL 2026', $kegiatan['items'][0]['kegiatan']);

        // Simpan Jadwal Pembekalan (format 5 kolom baku sinkron ke portal siswa)
        $this->actingAs($ctx['admin'])
            ->put('/admin/jadwal-template/pembekalan', [
                'tahun_ajaran' => '2026/2027',
                'items' => [
                    [
                        'no' => '01',
                        'kegiatan' => 'Etika Industri',
                        'pemateri' => 'Humas',
                        'waktu' => '08.00 - 09.00',
                        'tempat' => 'Aula SMK',
                    ],
                ],
            ])
            ->assertRedirect('/admin/jadwal-template');

        $pembekalan = app(JadwalStorageService::class)->getPembekalan();
        $this->assertSame('01', $pembekalan['items'][0]['no']);
        $this->assertSame('Etika Industri', $pembekalan['items'][0]['kegiatan']);
        $this->assertSame('08.00 - 09.00', $pembekalan['items'][0]['waktu']);
        $this->assertSame('Aula SMK', $pembekalan['items'][0]['tempat']);

        // Pastikan normalisasi fallback format JSON lama tetap terbaca utuh di siswa
        Storage::disk('local')->put(JadwalStorageService::PEMBEKALAN_PATH, json_encode([
            'tahun_ajaran' => '2026/2027',
            'items' => [
                ['hari_tanggal' => '09.00 - 10.00', 'materi' => 'K3LH', 'pemateri' => 'Kaprodi', 'keterangan' => 'Bengkel'],
            ],
        ]));
        $legacyNormalized = app(JadwalStorageService::class)->getPembekalan();
        $this->assertSame('01', $legacyNormalized['items'][0]['no']);
        $this->assertSame('K3LH', $legacyNormalized['items'][0]['kegiatan']);
        $this->assertSame('09.00 - 10.00', $legacyNormalized['items'][0]['waktu']);
        $this->assertSame('Bengkel', $legacyNormalized['items'][0]['tempat']);

        // Upload & hapus template PDF (tolak non-PDF)
        $badFile = UploadedFile::fake()->create('bukan.txt', 10, 'text/plain');
        $this->actingAs($ctx['admin'])
            ->post('/admin/jadwal-template/template/aturan_penulisan', ['file' => $badFile])
            ->assertSessionHasErrors('file');

        $pdf = UploadedFile::fake()->create('Aturan_Penulisan_2026.pdf', 120, 'application/pdf');
        $this->actingAs($ctx['admin'])
            ->post('/admin/jadwal-template/template/aturan_penulisan', ['file' => $pdf])
            ->assertRedirect('/admin/jadwal-template');

        $templates = app(TemplateLaporanStorageService::class)->getAllTemplates();
        $this->assertNotNull($templates['aturan_penulisan']);
        $this->assertStringContainsString('.pdf', $templates['aturan_penulisan']['file_name']);

        $this->actingAs($ctx['admin'])
            ->delete('/admin/jadwal-template/template/aturan_penulisan')
            ->assertRedirect('/admin/jadwal-template');

        $afterDelete = app(TemplateLaporanStorageService::class)->getAllTemplates();
        $this->assertNull($afterDelete['aturan_penulisan']);
    }

    public function test_admin_can_crud_perusahaan_periode_jurusan_accounts_and_reset_password(): void
    {
        $ctx = $this->seedActors();

        // Email forgot-password Breeze sudah dinonaktifkan (404)
        $this->get('/forgot-password')->assertNotFound();

        $this->actingAs($ctx['admin'])
            ->get('/admin/master-data')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/MasterData/Index'));

        // CRUD Perusahaan (tanpa GPS awal -> siap diajukan siswa)
        $this->actingAs($ctx['admin'])
            ->post('/admin/perusahaan', [
                'nama_perusahaan' => 'PT Mitra Baru',
                'kota' => 'Majalengka',
                'bidang_usaha' => 'Software House',
                'radius_absensi' => 150,
            ])
            ->assertRedirect('/admin/perusahaan');

        $company = Perusahaan::where('nama_perusahaan', 'PT Mitra Baru')->firstOrFail();
        $this->assertNull($company->latitude);
        $this->assertSame(150, (int) $company->radius_absensi);

        $this->actingAs($ctx['admin'])
            ->patch("/admin/perusahaan/{$company->id_perusahaan}", [
                'nama_perusahaan' => 'PT Mitra Baru Nusantara',
                'kota' => 'Cirebon',
                'radius_absensi' => 120,
            ])
            ->assertRedirect('/admin/perusahaan');
        $this->assertSame('PT Mitra Baru Nusantara', $company->fresh()->nama_perusahaan);

        $this->actingAs($ctx['admin'])
            ->post("/admin/perusahaan/{$company->id_perusahaan}/toggle-active")
            ->assertRedirect('/admin/perusahaan');
        $this->assertFalse((bool) $company->fresh()->is_active);

        // CRUD Periode PKL + aktivasi tunggal
        $this->actingAs($ctx['admin'])
            ->post('/admin/master-data/periode', [
                'nama_periode' => 'PKL 2027/2028',
                'tahun_ajaran' => '2027/2028',
                'semester' => 'Genap',
                'tanggal_mulai' => '2027-01-05',
                'tanggal_selesai' => '2027-06-30',
                'is_active' => true,
            ])
            ->assertRedirect('/admin/master-data');

        $this->assertFalse((bool) $ctx['periode']->fresh()->is_active);
        $newPeriode = PeriodePkl::where('nama_periode', 'PKL 2027/2028')->firstOrFail();
        $this->assertTrue((bool) $newPeriode->is_active);

        // CRUD Jurusan (normalisasi uppercase mencegah duplikat case-insensitive seperti 'tkj' vs 'TKJ')
        $this->actingAs($ctx['admin'])
            ->post('/admin/master-data/jurusan', [
                'kode_jurusan' => 'tkj',
                'nama_jurusan' => 'Duplikat TKJ',
            ])
            ->assertSessionHasErrors('kode_jurusan');

        $this->actingAs($ctx['admin'])
            ->post('/admin/master-data/jurusan', [
                'kode_jurusan' => 'tpm',
                'nama_jurusan' => 'Teknik Pemesinan',
                'bidang_keahlian' => 'Teknologi Manufaktur dan Rekayasa',
                'program_keahlian' => 'Teknik Mesin',
            ])
            ->assertRedirect('/admin/master-data');
        $this->assertDatabaseHas('jurusan', ['kode_jurusan' => 'TPM']);

        // Tambah Guru & Siswa satuan (dengan penempatan langsung)
        $this->actingAs($ctx['admin'])
            ->post('/admin/master-data/guru', [
                'nama_guru' => 'Bapak Guru Satuan',
                'username' => 'guru.satuan',
                'id_jurusan' => $ctx['jurusan']->id_jurusan,
                'role' => 'guru',
            ])
            ->assertRedirect('/admin/master-data');

        $guruSatuan = Guru::where('nama_guru', 'Bapak Guru Satuan')->firstOrFail();
        $this->assertTrue(Hash::check('smkn1pkl', $guruSatuan->user->password));

        $this->actingAs($ctx['admin'])
            ->post('/admin/master-data/siswa', [
                'nis' => '102429999',
                'nama_lengkap' => 'Siswa Satuan Baru',
                'kelas_siswa' => 'XII RPL 2',
                'id_jurusan' => $ctx['jurusan']->id_jurusan,
                'id_perusahaan' => $company->id_perusahaan,
                'id_guru' => $guruSatuan->id_guru,
            ])
            ->assertRedirect('/admin/master-data');

        $this->assertDatabaseHas('siswa', ['nis' => '102429999']);
        $this->assertSame(1, Pkl::count());

        // Reset password siswa ke default (NIS)
        $this->actingAs($ctx['admin'])
            ->post("/admin/master-data/accounts/{$ctx['siswaUser']->id_user}/reset-password", ['password' => null])
            ->assertRedirect();
        $this->assertTrue(Hash::check('102429001', $ctx['siswaUser']->fresh()->password));

        // Reset password custom
        $this->actingAs($ctx['admin'])
            ->post("/admin/master-data/accounts/{$ctx['guruUser']->id_user}/reset-password", ['password' => 'Rahasia2026'])
            ->assertRedirect();
        $this->assertTrue(Hash::check('Rahasia2026', $ctx['guruUser']->fresh()->password));

        // Tidak boleh mereset akun Admin dari endpoint ini
        $this->actingAs($ctx['admin'])
            ->post("/admin/master-data/accounts/{$ctx['admin']->id_user}/reset-password", ['password' => 'CobaReset'])
            ->assertSessionHasErrors('user');

        // Anti-typo guards: kelas tidak cocok dengan jurusan terpilih, perusahaan duplikat, & koordinat [0, 0]
        $tkj = Jurusan::where('kode_jurusan', 'TKJ')->firstOrFail();
        $this->actingAs($ctx['admin'])
            ->post('/admin/master-data/siswa', [
                'nis' => '102429888',
                'nama_lengkap' => 'Siswa Salah Jurusan',
                'kelas_siswa' => '12 rpl 1',
                'id_jurusan' => $tkj->id_jurusan,
            ])
            ->assertSessionHasErrors('kelas_siswa');

        $this->actingAs($ctx['admin'])
            ->post('/admin/master-data/siswa', [
                'nis' => '102429888',
                'nama_lengkap' => '  Siswa   Dinormalisasi  ',
                'kelas_siswa' => '11 tkj 2',
                'id_jurusan' => $tkj->id_jurusan,
            ])
            ->assertRedirect('/admin/master-data');
        $this->assertDatabaseHas('siswa', ['nis' => '102429888', 'kelas_siswa' => 'XI TKJ 2', 'nama_lengkap' => 'Siswa Dinormalisasi']);

        $this->actingAs($ctx['admin'])
            ->post('/admin/perusahaan', [
                'nama_perusahaan' => 'PT. Mitra Baru Nusantara',
            ])
            ->assertSessionHasErrors('nama_perusahaan');

        $this->actingAs($ctx['admin'])
            ->post('/admin/perusahaan', [
                'nama_perusahaan' => 'PT Koordinat Nol',
                'latitude' => 0,
                'longitude' => 0,
            ])
            ->assertSessionHasErrors('latitude');
    }
}
