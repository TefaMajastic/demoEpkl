<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Siswa;
use App\Models\Guru;
use App\Models\Perusahaan;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    // use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
        {
            // $adminUser = User::create([
            //     'username'  => 'admin_tefa',
            //     'password'  => Hash::make('12345678'),
            //     'role'      => 'admin', 
            //     'is_active' => true,
            // ]);

            $guruUser = User::create([
                'username'  => 'guru_rpl',
                'password'  => Hash::make('12345678'),
                'role'      => 'guru',
                'is_active' => true,
            ]);

            $perusahaanUser = User::create([
                'username'  => 'hrd_majastic',
                'password'  => Hash::make('12345678'),
                'role'      => 'dudi',
                'is_active' => true,
            ]);

            $siswaUser = User::create([
                'username'  => 'siswa_damos',
                'password'  => Hash::make('12345678'),
                'role'      => 'siswa',
                'is_active' => true,
            ]);
            
            $perusahaan = Perusahaan::create([
                'id_user' => $perusahaanUser->id_user, 
                'nama_perusahaan' => 'PT Majastic Tekno',
                'alamat_perusahaan' => 'Jl. Digital No. 1',
                'bidang_usaha' => 'Software House',
                'nama_pimpinan_perusahaan' => 'CEO Majastic',
                'nama_pembimbing_perusahaan_1' => 'Kak Senior Dev',
                'tanggal_awal_pkl' => '2026-01-01',
                'tanggal_akhir_pkl' => '2026-06-01',
            ]);

            $guru = Guru::create([
                'id_user' => $guruUser->id_user,
                'nama_guru' => 'Budi Santoso, S.Kom',
                'jenis_kelamin' => 'L',
                'nomor_induk_kepegawaian' => 19800101202001,
                'jurusan' => 'RPL',
                'kaprodi' => false,
            ]);

            Siswa::create([
                'id_user' => $siswaUser->id_user,       
                'id_perusahaan' => $perusahaan->id_perusahaan, 
                'id_guru' => $guru->id_guru,             
                'nama_lengkap' => 'Damos Irdans',        
                'nomor_identitas_siswa' => '10203040',
                'tempat_lahir_siswa' => 'Majalengka',
                'tanggal_lahir_siswa' => '2005-08-17',
                'agama_siswa' => 'Islam',
                'kelas_siswa' => 'XII RPL 1',
                'jurusan_siswa' => 'RPL',
                'nomor_telepon_siswa' => '08123456789',
            ]);
        }
}