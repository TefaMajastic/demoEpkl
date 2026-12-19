<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SiswaDummySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(JurusanSeeder::class);
        $rplId = JurusanSeeder::resolveId('RPL');

        // 1. Bersihkan jejak data sebelumnya agar aman dijalankan berulang-ulang
        $existingUser = DB::table('users')->where('username', 'budi_penguji')->first();

        if ($existingUser) {
            DB::table('siswa')->where('id_user', $existingUser->id_user)->delete();
            DB::table('users')->where('id_user', $existingUser->id_user)->delete();
        }

        // 2. Buat akun User
        $userId = DB::table('users')->insertGetId([
            'username' => 'budi_penguji',
            'password' => Hash::make('password123'),
            'is_active' => true, // Sesuaikan jika tipe datanya boolean
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');

        // 3. Masukkan profil Siswa dengan struktur kolom asli
        DB::table('siswa')->insert([
            'id_user' => $userId,
            'nis' => '10203040',
            'nama_lengkap' => 'Budi Penguji',
            'tempat_lahir_siswa' => 'Majalengka',
            'tanggal_lahir_siswa' => '2008-01-01',
            'agama_siswa' => 'Islam',
            'jenis_kelamin' => 'Laki-laki',
            'kelas_siswa' => 'XII RPL 1',
            'id_jurusan' => $rplId,
            'nomor_telepon_siswa' => '081234567890',
            'alamat_siswa' => 'Jl. K.H. Abdul Halim, Majalengka',
            'status' => 'Aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}