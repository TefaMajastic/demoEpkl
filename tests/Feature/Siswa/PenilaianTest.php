<?php

namespace Tests\Feature\Siswa;

use App\Models\Guru;
use App\Models\IndikatorPenilaian;
use App\Models\Jurusan;
use App\Models\KategoriPenilaian;
use App\Models\PembimbingPerusahaan;
use App\Models\PengajuanPerusahaan;
use App\Models\PenilaianDetail;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\JurusanSeeder;
use Database\Seeders\PenilaianMasterSeeder;
use Database\Seeders\SinkronisasiCpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PenilaianTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveStudentPkl(): array
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 10, 10, 0, 0, 'Asia/Jakarta'));

        $roleSiswa = Role::create(['role_name' => 'siswa']);
        $roleGuru = Role::create(['role_name' => 'guru']);
        $roleDudi = Role::create(['role_name' => 'dudi']);

        $userSiswa = User::create([
            'username' => 'siswa_penilaian_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userSiswa->roles()->attach($roleSiswa->id_role);

        $userGuru = User::create([
            'username' => 'guru_penilaian_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userGuru->roles()->attach($roleGuru->id_role);

        $userDudi = User::create([
            'username' => 'dudi_penilaian_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);

        $periode = PeriodePkl::create([
            'nama_periode' => 'Gelombang 1 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true,
        ]);

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT Majastic Teknologi',
            'alamat_perusahaan' => 'Majalengka',
            'status_kerjasama' => 'aktif',
            'is_active' => true,
        ]);

        $guru = Guru::create([
            'id_user' => $userGuru->id_user,
            'nama_guru' => 'Pembimbing Sekolah',
            'jabatan' => 'Guru Pembimbing',
            'status' => 'aktif',
        ]);

        $pembimbing = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'nama_pembimbing' => 'Mentor Industri',
            'jabatan' => 'Senior Engineer',
        ]);

        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '105227777',
            'nama_lengkap' => 'Siswa Penilaian Test',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId('RPL'),
            'status' => 'aktif',
        ]);

        $praPkl = PraPkl::create([
            'id_siswa' => $siswa->id_siswa,
            'id_periode' => $periode->id_periode,
            'approved_by_kaprodi' => $guru->id_guru,
            'status_approval' => 'approved',
            'approved_at' => now(),
        ]);

        $pengajuan = PengajuanPerusahaan::create([
            'id_prapkl' => $praPkl->id_prapkl,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'approved_by_kaprodi' => $guru->id_guru,
            'status_approval' => 'approved',
            'tanggal_pengajuan' => '2026-10-25',
            'tanggal_respon' => '2026-10-26',
        ]);

        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guru->id_guru,
            'id_pembimbing' => $pembimbing->id_pembimbing,
            'status' => 'aktif',
        ]);

        return [$userSiswa, $userGuru, $pkl];
    }

    public function test_guest_and_non_student_cannot_access_penilaian_routes(): void
    {
        [, $userGuru] = $this->createActiveStudentPkl();

        $uris = [
            '/penilaian/SinkronisasiCP',
            '/penilaian/SoftSkills',
            '/penilaian/Keterampilan',
            '/penilaian/KeterampilanBaru',
            '/penilaian/Laporan',
        ];

        foreach ($uris as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }

        foreach ($uris as $uri) {
            $this->actingAs($userGuru)->get($uri)->assertRedirect('/guru/dashboard');
        }
    }

    public function test_student_can_view_and_store_sinkronisasi_cp_with_distinct_validation(): void
    {
        $this->seed(SinkronisasiCpSeeder::class);
        [$userSiswa, , $pkl] = $this->createActiveStudentPkl();

        $this->actingAs($userSiswa)
            ->get('/penilaian/SinkronisasiCP')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/SinkronisasiCP')
                ->has('cpItems', 4)
            );

        $this->actingAs($userSiswa)
            ->post('/penilaian/SinkronisasiCP', [
                'cp_items' => [
                    ['id_indikator' => 4, 'catatan' => 'Pekerjaan CP 1'],
                    ['id_indikator' => 4, 'catatan' => 'Duplikat'],
                    ['id_indikator' => 6, 'catatan' => 'Pekerjaan CP 3'],
                    ['id_indikator' => 7, 'catatan' => 'Pekerjaan CP 4'],
                ],
            ])
            ->assertSessionHasErrors('cp_items.1.id_indikator');

        $this->actingAs($userSiswa)
            ->post('/penilaian/SinkronisasiCP', [
                'cp_items' => [
                    ['id_indikator' => 4, 'catatan' => 'Komunikasi & K3LH sesuai SOP'],
                    ['id_indikator' => 5, 'catatan' => 'Membuat REST API Laravel'],
                    ['id_indikator' => 6, 'catatan' => 'Integrasi MinIO Storage'],
                    ['id_indikator' => 7, 'catatan' => 'Analisis usaha fitur monitoring'],
                ],
            ])
            ->assertRedirect(route('penilaian.sinkronisasi'))
            ->assertSessionHas('success');

        $createdRow = PenilaianDetail::where('id_pkl', $pkl->id_pkl)
            ->where('id_indikator', 6)
            ->first();

        $this->assertNotNull($createdRow);
        $this->assertNull($createdRow->nilai);
        $this->assertSame('Integrasi MinIO Storage', $createdRow->catatan);
        $originalCreatedAt = $createdRow->created_at;

        Carbon::setTestNow(Carbon::create(2026, 12, 11, 12, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($userSiswa)
            ->post('/penilaian/SinkronisasiCP', [
                'cp_items' => [
                    ['id_indikator' => 4, 'catatan' => 'Komunikasi & K3LH sesuai SOP'],
                    ['id_indikator' => 5, 'catatan' => 'Membuat REST API Laravel'],
                    ['id_indikator' => 6, 'catatan' => 'Integrasi MinIO Storage v2'],
                    ['id_indikator' => 7, 'catatan' => 'Analisis usaha fitur monitoring'],
                ],
            ])
            ->assertRedirect(route('penilaian.sinkronisasi'));

        $updatedRow = $createdRow->fresh();
        $this->assertSame('Integrasi MinIO Storage v2', $updatedRow->catatan);
        $this->assertSame($originalCreatedAt->toDateTimeString(), $updatedRow->created_at->toDateTimeString());
    }

    public function test_student_read_only_penilaian_pages_render_scores_and_isolate_sinkronisasi_cp(): void
    {
        $this->seed(SinkronisasiCpSeeder::class);
        [$userSiswa, , $pkl] = $this->createActiveStudentPkl();

        $katSikap = KategoriPenilaian::create(['id_kategori' => 1, 'nama_kategori' => 'Aspek Non-Teknis (Sikap)', 'bobot' => 30, 'nilai_minimal' => 75]);
        $katTeknis = KategoriPenilaian::create(['id_kategori' => 2, 'nama_kategori' => 'Aspek Teknis (Keterampilan)', 'bobot' => 70, 'nilai_minimal' => 75]);
        $katLaporan = KategoriPenilaian::create(['id_kategori' => 4, 'nama_kategori' => 'Laporan & Presentasi PKL', 'bobot' => 0, 'nilai_minimal' => 78]);

        $indSikap = IndikatorPenilaian::create(['id_indikator' => 1, 'id_kategori' => $katSikap->id_kategori, 'nama_indikator' => 'Disiplin Waktu']);
        $indTeknis = IndikatorPenilaian::create(['id_indikator' => 3, 'id_kategori' => $katTeknis->id_kategori, 'nama_indikator' => 'Koding Backend']);
        $indKetBaru = IndikatorPenilaian::create(['id_indikator' => 8, 'id_kategori' => $katTeknis->id_kategori, 'nama_indikator' => 'Keterampilan Baru Docker']);
        $indBab1 = IndikatorPenilaian::create(['id_indikator' => 9, 'id_kategori' => $katLaporan->id_kategori, 'nama_indikator' => 'Bab I Pendahuluan']);

        // CP note yang harus terisolasi dari tabel nilai angka, tetapi CP 3 tampil sebagai cpCatatan di KeterampilanBaru
        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => 6,
            'nilai' => null,
            'catatan' => 'Catatan CP 3 Keterampilan Baru',
            'tanggal_penilaian' => '2026-12-10',
        ]);

        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => $indSikap->id_indikator,
            'nilai' => 88,
            'catatan' => 'Selalu tepat waktu',
            'tanggal_penilaian' => '2026-12-10',
        ]);

        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => $indTeknis->id_indikator,
            'nilai' => 91,
            'tanggal_penilaian' => '2026-12-10',
        ]);

        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => $indKetBaru->id_indikator,
            'nilai' => 84,
            'tanggal_penilaian' => '2026-12-10',
        ]);

        // Dua nilai Bab I berbeda tanggal untuk memastikan getSortedDetails() mengambil nilai terbaru (89)
        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => $indBab1->id_indikator,
            'nilai' => 70,
            'tanggal_penilaian' => '2026-12-08',
            'created_at' => '2026-12-08 08:00:00',
        ]);
        PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => $indBab1->id_indikator,
            'nilai' => 89,
            'tanggal_penilaian' => '2026-12-11',
            'created_at' => '2026-12-11 08:00:00',
        ]);

        $this->actingAs($userSiswa)
            ->get('/penilaian/SoftSkills')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/SoftSkills')
                ->where('kkm', 75)
                ->has('indikatorItems', 1)
                ->where('indikatorItems.0.nilai', 88)
            );

        $this->actingAs($userSiswa)
            ->get('/penilaian/Keterampilan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/Keterampilan')
                ->where('pembimbing.nama', 'Mentor Industri')
                ->where('indikatorItems.0.nilai', 91)
            );

        $this->actingAs($userSiswa)
            ->get('/penilaian/KeterampilanBaru')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/KeterampilanBaru')
                ->where('cpCatatan', 'Catatan CP 3 Keterampilan Baru')
                ->has('indikatorItems', 1)
                ->where('indikatorItems.0.nilai', 84)
            );

        $this->actingAs($userSiswa)
            ->get('/penilaian/Laporan')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/Laporan')
                ->where('kkm', 78)
                ->where('panduanItems.1.nilai', 89)
            );
    }

    public function test_official_sikap_indicators_and_nullable_pembimbing_behavior(): void
    {
        $this->seed(PenilaianMasterSeeder::class);
        [$userSiswa, , $pkl] = $this->createActiveStudentPkl();

        $officialSikap = [
            'Etika Komunikasi',
            'Integritas',
            'Etos Kerja',
            'Kerja Sama',
            'Kepedulian Sosial dan Lingkungan',
            'Ketaatan Norma, K3LH dan POS',
        ];

        $seededSikap = IndikatorPenilaian::where('id_kategori', 1)
            ->orderBy('id_indikator')
            ->pluck('nama_indikator')
            ->all();

        $this->assertSame($officialSikap, $seededSikap);

        // Hapus pembimbing DUDI -> pkl tidak ikut terhapus dan id_pembimbing menjadi null (nullOnDelete)
        $pembimbing = PembimbingPerusahaan::findOrFail($pkl->id_pembimbing);
        $pembimbing->delete();

        $this->assertDatabaseHas('pkl', [
            'id_pkl' => $pkl->id_pkl,
            'id_pembimbing' => null,
        ]);

        // Halaman Keterampilan harus mengembalikan pembimbing = null (tidak memakai nama Guru Pembimbing)
        $this->actingAs($userSiswa)
            ->get('/penilaian/Keterampilan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Penilaian/Keterampilan')
                ->where('pembimbing', null)
                ->where('kkm', 75)
            );
    }

    public function test_jurusan_curriculum_columns_and_indicator_jurusan_filtering(): void
    {
        $this->seed(JurusanSeeder::class);
        $this->seed(PenilaianMasterSeeder::class);

        $rpl = Jurusan::where('kode_jurusan', 'RPL')->firstOrFail();
        $tkj = Jurusan::where('kode_jurusan', 'TKJ')->firstOrFail();

        $this->assertSame('Teknologi Informasi', $rpl->bidang_keahlian);
        $this->assertSame('Pengembangan Perangkat Lunak dan Gim', $rpl->program_keahlian);
        $this->assertSame('Teknik Jaringan Komputer dan Telekomunikasi', $tkj->program_keahlian);

        [$userSiswa, $siswa] = $this->createActiveStudentPkl();
        $siswa->update(['id_jurusan' => $rpl->id_jurusan]);

        // Indikator khusus RPL tampil, khusus TKJ tersembunyi, umum (id_jurusan null) tetap tampil
        IndikatorPenilaian::create([
            'id_kategori' => 2,
            'id_jurusan' => $rpl->id_jurusan,
            'nama_indikator' => 'TP Khusus RPL Laravel',
        ]);
        IndikatorPenilaian::create([
            'id_kategori' => 2,
            'id_jurusan' => $tkj->id_jurusan,
            'nama_indikator' => 'TP Khusus TKJ Mikrotik',
        ]);

        $this->actingAs($userSiswa)
            ->get('/penilaian/Keterampilan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('indikatorItems', function ($items) {
                    $names = collect($items)->pluck('indikator')->all();
                    return in_array('Kemampuan Koding dan Problem Solving', $names, true)
                        && in_array('TP Khusus RPL Laravel', $names, true)
                        && !in_array('TP Khusus TKJ Mikrotik', $names, true);
                })
            );
    }
}
