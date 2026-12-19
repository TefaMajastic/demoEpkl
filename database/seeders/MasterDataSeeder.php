<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(JurusanSeeder::class);
        $rplId = JurusanSeeder::resolveId('RPL');

        // ==========================================
        // 1. DATA PERIODE (Independen)
        // ==========================================
        DB::table('periode_pkl')->updateOrInsert(
            ['nama_periode' => 'Gelombang 1 2026/2027'],
            [
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Ganjil',
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2026-12-31',
                'is_active' => true,
            ]
        );

        // ==========================================
        // 2. DATA USERS (Independen)
        // ==========================================
        DB::table('users')->updateOrInsert(
            ['username' => 'kaprodi_tefa'],
            [
                'password' => Hash::make('password'),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $userKaprodi = DB::table('users')->where('username', 'kaprodi_tefa')->first();

        DB::table('users')->updateOrInsert(
            ['username' => 'siswa_tefa'],
            [
                'password' => Hash::make('password'),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $userSiswa = DB::table('users')->where('username', 'siswa_tefa')->first();

        // Tambahan 3 Siswa Penguji
        foreach (['siswa_penguji1', 'siswa_penguji2', 'siswa_penguji3'] as $idx => $username) {
            DB::table('users')->updateOrInsert(
                ['username' => $username],
                [
                    'password' => Hash::make('qwerqwer123'),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // ==========================================
        // 3. DATA ENTITAS (Tergantung pada Users)
        // ==========================================
        // Guru / Kaprodi
        DB::table('guru')->updateOrInsert(
            ['id_user' => $userKaprodi->id_user],
            [
                'nomor_induk_kepegawaian' => '198001012005011001',
                'nama_guru' => 'Bapak Kaprodi TEFA',
                'jabatan' => 'Kepala Program Keahlian',
                'id_jurusan' => $rplId,
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Siswa
        DB::table('siswa')->updateOrInsert(
            ['id_user' => $userSiswa->id_user],
            [
                'nis' => '105220001',
                'nama_lengkap' => 'Siswa Pelopor TEFA',
                'kelas_siswa' => 'XI RPL 1',
                'id_jurusan' => $rplId,
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        foreach (['siswa_penguji1', 'siswa_penguji2', 'siswa_penguji3'] as $idx => $username) {
            $userPenguji = DB::table('users')->where('username', $username)->first();
            DB::table('siswa')->updateOrInsert(
                ['id_user' => $userPenguji->id_user],
                [
                    'nis' => '10522000' . ($idx + 2),
                    'nama_lengkap' => 'Siswa Penguji ' . ($idx + 1),
                    'kelas_siswa' => 'XI RPL 1',
                    'id_jurusan' => $rplId,
                    'status' => 'aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // Perusahaan (Tabelnya sudah ada di migrasi)
        DB::table('perusahaan')->updateOrInsert(
            ['nama_perusahaan' => 'PT Majastic Teknologi'],
            [
                'alamat_perusahaan' => 'Kawasan Industri Majalengka',
                'email' => 'hr@majastic.co.id',
                'nomor_telepon' => '+62 897 8986 5789',
                'bidang_usaha' => 'Software Development',
                
                // --- Data Tambahan ---
                'kuota_maksimal' => 5,
                'deskripsi' => 'PT Majastic Teknologi adalah perusahaan yang berfokus pada pengembangan perangkat lunak, sistem informasi, dan solusi digital berbasis web. Kami mencari talenta muda yang siap belajar dan berkolaborasi dalam tim.',
                'benefit' => json_encode(['Asuransi Sakit', 'Uang Saku', 'Makan Siang']),
                'keahlian' => json_encode(['Laravel', 'Vue JS', 'PostgreSQL', 'UI/UX Design']),
                // ---------------------

                'status_kerjasama' => 'aktif',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}