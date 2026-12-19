<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\IndikatorPenilaian;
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
use Database\Seeders\SinkronisasiCpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SinkronisasiCpSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sinkronisasi_cp_seeder_is_idempotent_and_supports_nullable_score_notes(): void
    {
        $this->seed(SinkronisasiCpSeeder::class);
        $this->seed(SinkronisasiCpSeeder::class);

        $kategori = KategoriPenilaian::findOrFail(SinkronisasiCpSeeder::KATEGORI_ID);
        $this->assertSame('Sinkronisasi CP (Fase F)', $kategori->nama_kategori);
        $this->assertSame(0, $kategori->bobot);
        $this->assertSame(0, $kategori->nilai_minimal);

        $indicators = IndikatorPenilaian::where('id_kategori', SinkronisasiCpSeeder::KATEGORI_ID)
            ->orderBy('id_indikator')
            ->get();

        $this->assertCount(4, $indicators);
        foreach ($indicators as $indicator) {
            $this->assertLessThanOrEqual(150, strlen($indicator->nama_indikator));
        }

        $roleSiswa = Role::create(['role_name' => 'siswa']);
        $roleGuru = Role::create(['role_name' => 'guru']);
        $roleDudi = Role::create(['role_name' => 'dudi']);

        $userSiswa = User::create([
            'username' => 'siswa_cp_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userSiswa->roles()->attach($roleSiswa->id_role);
        $siswa = Siswa::create([
            'id_user' => $userSiswa->id_user,
            'nis' => '123456',
            'nama_lengkap' => 'Siswa CP',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => \Database\Seeders\JurusanSeeder::resolveId('RPL'),
            'status' => 'aktif',
        ]);

        $userGuru = User::create([
            'username' => 'guru_cp_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userGuru->roles()->attach($roleGuru->id_role);
        $guru = Guru::create([
            'id_user' => $userGuru->id_user,
            'nama_guru' => 'Guru CP',
            'jabatan' => 'Guru Pembimbing',
            'status' => 'aktif',
        ]);

        $perusahaan = Perusahaan::create([
            'nama_perusahaan' => 'PT CP Nusantara',
            'alamat_perusahaan' => 'Jl. Merdeka',
            'status_kerjasama' => 'aktif',
            'is_active' => true,
        ]);

        $userDudi = User::create([
            'username' => 'dudi_cp_test',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        $userDudi->roles()->attach($roleDudi->id_role);
        $dudi = PembimbingPerusahaan::create([
            'id_user' => $userDudi->id_user,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'nama_pembimbing' => 'Mentor CP',
            'jabatan' => 'Tech Lead',
        ]);

        $periode = PeriodePkl::create([
            'nama_periode' => 'Gelombang 1 2026/2027',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-11-30',
            'is_active' => true,
        ]);
        $prapkl = PraPkl::create([
            'id_siswa' => $siswa->id_siswa,
            'id_periode' => $periode->id_periode,
            'approved_by_kaprodi' => $guru->id_guru,
            'status_approval' => 'approved',
            'approved_at' => now(),
        ]);
        $pengajuan = PengajuanPerusahaan::create([
            'id_prapkl' => $prapkl->id_prapkl,
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'approved_by_kaprodi' => $guru->id_guru,
            'status_approval' => 'approved',
            'tanggal_pengajuan' => '2026-06-25',
            'tanggal_respon' => '2026-06-26',
        ]);
        $pkl = Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guru->id_guru,
            'id_pembimbing' => $dudi->id_pembimbing,
            'status' => 'aktif',
        ]);

        $detail = PenilaianDetail::create([
            'id_pkl' => $pkl->id_pkl,
            'id_indikator' => 4,
            'nilai' => null,
            'catatan' => 'Membuat API Laravel dan koordinasi tim harian sesuai SOP K3LH.',
            'tanggal_penilaian' => '2026-12-04',
        ]);

        $this->assertNull($detail->nilai);
        $this->assertSame('Sinkronisasi CP (Fase F)', $detail->indikator->kategori->nama_kategori);
    }
}
