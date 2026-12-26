<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $password = Hash::make('password'); // Default password untuk semua akun uji coba

        // 1. Seeder Jurusan & Roles
        $this->call([
            JurusanSeeder::class,
        ]);

        $rplId = JurusanSeeder::resolveId('RPL');
        $tkjId = JurusanSeeder::resolveId('TKJ');
        $dkvId = JurusanSeeder::resolveId('DKV');
        $uiuxId = JurusanSeeder::resolveId('UIUX');

        $roles = [
            ['id_role' => 1, 'role_name' => 'siswa', 'created_at' => $now],
            ['id_role' => 2, 'role_name' => 'guru', 'created_at' => $now],
            ['id_role' => 3, 'role_name' => 'kaprodi', 'created_at' => $now],
            ['id_role' => 4, 'role_name' => 'pembimbing_dudi', 'created_at' => $now],
            ['id_role' => 5, 'role_name' => 'admin', 'created_at' => $now],
        ];
        DB::table('roles')->insert($roles);

        // 2. Seeder Users (Akun Login)
        $users = [
            ['id_user' => 1, 'username' => 'siswa_tefa', 'password' => $password, 'is_active' => true, 'created_at' => $now],
            ['id_user' => 2, 'username' => 'guru_pembimbing', 'password' => $password, 'is_active' => true, 'created_at' => $now],
            ['id_user' => 3, 'username' => 'kaprodi_rpl', 'password' => $password, 'is_active' => true, 'created_at' => $now],
            ['id_user' => 4, 'username' => 'dudi_majestic', 'password' => $password, 'is_active' => true, 'created_at' => $now],
            ['id_user' => 5, 'username' => 'siswa_penguji1', 'password' => Hash::make('qwerqwer123'), 'is_active' => true, 'created_at' => $now],
            ['id_user' => 6, 'username' => 'siswa_penguji2', 'password' => Hash::make('qwerqwer123'), 'is_active' => true, 'created_at' => $now],
            ['id_user' => 7, 'username' => 'siswa_penguji3', 'password' => Hash::make('qwerqwer123'), 'is_active' => true, 'created_at' => $now],
            ['id_user' => 8, 'username' => 'admin_tefa', 'password' => $password, 'is_active' => true, 'created_at' => $now],
        ];
        DB::table('users')->insert($users);

        // 3. Seeder User Roles (Menghubungkan Akun dengan Jabatannya)
        $userRoles = [
            ['id_role' => 1, 'id_user' => 1], // siswa_tefa -> siswa
            ['id_role' => 2, 'id_user' => 2], // guru_pembimbing -> guru
            ['id_role' => 3, 'id_user' => 3], // kaprodi_rpl -> kaprodi
            ['id_role' => 4, 'id_user' => 4], // dudi_majestic -> pembimbing_dudi
            ['id_role' => 1, 'id_user' => 5], // siswa_penguji1 -> siswa
            ['id_role' => 1, 'id_user' => 6], // siswa_penguji2 -> siswa
            ['id_role' => 1, 'id_user' => 7], // siswa_penguji3 -> siswa
            ['id_role' => 5, 'id_user' => 8], // admin_tefa -> admin
        ];
        DB::table('user_roles')->insert($userRoles);

        // 4. Seeder Periode PKL
        DB::table('periode_pkl')->insert([
            'id_periode' => 1,
            'nama_periode' => 'Gelombang 1 E-PKL',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'is_active' => true
        ]);

        // 5. Seeder Perusahaan
        DB::table('perusahaan')->insert([
            [
                'id_perusahaan' => 1,
                'nama_perusahaan' => 'Majastic Studio',
                'alamat_perusahaan' => 'Kawasan Inovasi Majalengka, Jawa Barat',
                'bidang_usaha' => 'UI/UX DESAINER',
                'status_kerjasama' => 'Aktif (TEFA)',
                'is_active' => true,
                'kuota_maksimal' => 5,
                'deskripsi' => 'Perusahaan yang berfokus pada desain antarmuka pengguna dan pengalaman pengguna yang inovatif. Kami menciptakan solusi digital yang memukau dan mudah digunakan.',
                'benefit' => json_encode(['Asuransi Kesehatan', 'Makan Siang', 'Sertifikat']),
                'keahlian' => json_encode(['Figma', 'Adobe XD', 'Prototyping']),
                'email' => 'hello@majastic.com',
                'nomor_telepon' => '+62 811 2233 4455',
                'latitude' => -6.8364,
                'longitude' => 108.2272,
                'created_at' => $now
            ],
            [
                'id_perusahaan' => 2,
                'nama_perusahaan' => 'PT. Teknologi Jaya Majalengka',
                'alamat_perusahaan' => 'Jl. K.H. Abdul Halim No. 123, Majalengka',
                'bidang_usaha' => 'Rekayasa Perangkat Lunak',
                'status_kerjasama' => 'Aktif',
                'is_active' => true,
                'kuota_maksimal' => 10,
                'deskripsi' => 'PT. Teknologi Jaya Majalengka adalah perusahaan software house terkemuka yang melayani pembuatan aplikasi web dan mobile untuk instansi pemerintah maupun swasta.',
                'benefit' => json_encode(['Uang Saku', 'BPJS Ketenagakerjaan']),
                'keahlian' => json_encode(['Laravel', 'Vue.js', 'MySQL']),
                'email' => 'karir@tekomajalengka.co.id',
                'nomor_telepon' => '+62 822 3344 5566',
                'latitude' => -6.8370,
                'longitude' => 108.2300,
                'created_at' => $now
            ],
            [
                'id_perusahaan' => 3,
                'nama_perusahaan' => 'Nusantara Jaringan Solusindo',
                'alamat_perusahaan' => 'Jl. Jend. Sudirman, Cirebon',
                'bidang_usaha' => 'Teknik Jaringan Komputer',
                'status_kerjasama' => 'Aktif',
                'is_active' => true,
                'kuota_maksimal' => 3,
                'deskripsi' => 'Penyedia layanan infrastruktur jaringan dan server terbesar di wilayah Ciayumajakuning. Kami membantu digitalisasi sekolah dan instansi.',
                'benefit' => json_encode(['Asuransi Sakit', 'Uang Transport']),
                'keahlian' => json_encode(['Mikrotik', 'Cisco', 'Linux Server']),
                'email' => 'info@nusantarajaringan.com',
                'nomor_telepon' => '+62 833 4455 6677',
                'latitude' => -6.7050,
                'longitude' => 108.5550,
                'created_at' => $now
            ],
            [
                'id_perusahaan' => 4,
                'nama_perusahaan' => 'Kreatif Visual ID',
                'alamat_perusahaan' => 'Jl. Pahlawan No. 45, Bandung',
                'bidang_usaha' => 'UI/UX DESAINER',
                'status_kerjasama' => 'Aktif',
                'is_active' => true,
                'kuota_maksimal' => 2,
                'deskripsi' => 'Agensi kreatif yang melayani pembuatan aset visual, branding, dan desain aplikasi untuk startup di seluruh Indonesia.',
                'benefit' => json_encode(['Flexible Hour', 'Free Snack']),
                'keahlian' => json_encode(['Adobe Illustrator', 'Photoshop', 'Creative Thinking']),
                'email' => 'hire@kreatifvisual.id',
                'nomor_telepon' => '+62 844 5566 7788',
                'latitude' => -6.9147,
                'longitude' => 107.6098,
                'created_at' => $now
            ],
            [
                'id_perusahaan' => 5,
                'nama_perusahaan' => 'Global Solusi Sistem',
                'alamat_perusahaan' => 'Gedung Sate Area, Bandung',
                'bidang_usaha' => 'Rekayasa Perangkat Lunak',
                'status_kerjasama' => 'Aktif',
                'is_active' => true,
                'kuota_maksimal' => 8,
                'deskripsi' => 'Kami membangun ERP dan sistem manajemen untuk skala perusahaan menengah ke atas. Memberikan kesempatan magang bagi siswa SMK berprestasi.',
                'benefit' => json_encode(['Sertifikasi', 'Uang Saku', 'Asrama']),
                'keahlian' => json_encode(['Java', 'Python', 'PostgreSQL']),
                'email' => 'admin@globalsolusi.com',
                'nomor_telepon' => '+62 855 6677 8899',
                'latitude' => -6.9025,
                'longitude' => 107.6186,
                'created_at' => $now
            ]
        ]);

        // 6. Seeder Guru & Kaprodi
        DB::table('guru')->insert([
            ['id_guru' => 1, 'id_user' => 2, 'nama_guru' => 'Bapak Guru TEFA', 'jabatan' => 'Guru Pembimbing', 'id_jurusan' => $rplId, 'created_at' => $now],
            ['id_guru' => 2, 'id_user' => 3, 'nama_guru' => 'Bapak Kaprodi RPL', 'jabatan' => 'Kepala Program Studi', 'id_jurusan' => $rplId, 'created_at' => $now],
        ]);

        // 7. Seeder Siswa & Dummy PraPkl Data
        $statuses = ['pending', 'approved', 'rejected'];

        // Map Jurusan ke Kelas-kelasnya
        $jurusanMap = [
            $rplId => ['XI RPL A', 'XI RPL B', 'XII RPL A', 'XII RPL B'],
            $tkjId => ['XI TKJ A', 'XI TKJ B', 'XII TKJ A'],
            $uiuxId => ['XI UIUX A', 'XII UIUX A'],
            $dkvId => ['XI DKV A', 'XI DKV B', 'XII DKV A'],
        ];
        $jurusans = array_keys($jurusanMap);

        $siswas = [];
        $users = [];
        $userRoles = [];
        $prapkls = [];
        $pengajuans = [];
        $files = [];

        // Default Siswa Pelopor TEFA
        $siswas[] = [
            'id_siswa' => 1,
            'id_user' => 1,
            'nis' => '105223046',
            'nama_lengkap' => 'Siswa Pelopor TEFA',
            'id_jurusan' => $rplId,
            'kelas_siswa' => 'XI RPL A',
            'status' => 'Aktif',
            'created_at' => $now
        ];
        // 3 Siswa Penguji
        $siswas[] = [
            'id_siswa' => 201,
            'id_user' => 5,
            'nis' => '105225001',
            'nama_lengkap' => 'Siswa Penguji 1',
            'id_jurusan' => $rplId,
            'kelas_siswa' => 'XI RPL A',
            'status' => 'Aktif',
            'created_at' => $now
        ];
        $siswas[] = [
            'id_siswa' => 202,
            'id_user' => 6,
            'nis' => '105225002',
            'nama_lengkap' => 'Siswa Penguji 2',
            'id_jurusan' => $rplId,
            'kelas_siswa' => 'XI RPL A',
            'status' => 'Aktif',
            'created_at' => $now
        ];
        $siswas[] = [
            'id_siswa' => 203,
            'id_user' => 7,
            'nis' => '105225003',
            'nama_lengkap' => 'Siswa Penguji 3',
            'id_jurusan' => $rplId,
            'kelas_siswa' => 'XI RPL A',
            'status' => 'Aktif',
            'created_at' => $now
        ];
        // 3 Siswa Baru (Fresh, tanpa antrean)
        for ($k = 1; $k <= 3; $k++) {
            $idSiswaBaru = 100 + $k;
            $idJurusan = $rplId;
            $kelas = $jurusanMap[$idJurusan][array_rand($jurusanMap[$idJurusan])];

            $users[] = [
                'id_user' => $idSiswaBaru,
                'username' => 'siswa_baru_' . $k,
                'password' => $password,
                'is_active' => true,
                'created_at' => $now
            ];
            $userRoles[] = [
                'id_role' => 1,
                'id_user' => $idSiswaBaru
            ];
            $siswas[] = [
                'id_siswa' => $idSiswaBaru,
                'id_user' => $idSiswaBaru,
                'nis' => '10522400' . $k,
                'nama_lengkap' => 'Siswa Baru ' . $k,
                'id_jurusan' => $idJurusan,
                'kelas_siswa' => $kelas,
                'status' => 'Aktif',
                'created_at' => $now
            ];
        }

        // 10 Dummy Siswa untuk Antrean
        for ($i = 2; $i <= 11; $i++) {
            $idUser = $i + 10; // offset id_user
            $idJurusan = $jurusans[($i - 2) % count($jurusans)];
            $kelas = $jurusanMap[$idJurusan][($i - 2) % count($jurusanMap[$idJurusan])];

            $users[] = [
                'id_user' => $idUser,
                'username' => 'siswa_dummy_' . $i,
                'password' => $password,
                'is_active' => true,
                'created_at' => $now
            ];

            $userRoles[] = [
                'id_role' => 1,
                'id_user' => $idUser
            ];

            $siswas[] = [
                'id_siswa' => $i,
                'id_user' => $idUser,
                'nis' => '1052230' . (46 + $i),
                'nama_lengkap' => 'Siswa Dummy ' . $i,
                'id_jurusan' => $idJurusan,
                'kelas_siswa' => $kelas,
                'status' => 'Aktif',
                'created_at' => $now
            ];

            // Dummy PraPkl (Tahap 1)
            $status1 = $statuses[array_rand($statuses)];
            $prapkls[] = [
                'id_prapkl' => $i,
                'id_siswa' => $i,
                'id_periode' => 1,
                'status_approval' => $status1,
                'catatan' => $status1 === 'rejected' ? 'Mohon perbaiki dokumen' : null,
                'created_at' => $now->copy()->subMinutes(rand(10, 1000)),
                'updated_at' => $now->copy()->subMinutes(rand(1, 9))
            ];

            // Files for PraPkl
            $files[] = [
                'reference_type' => 'App\Models\PraPkl',
                'reference_id' => $i,
                'uploaded_by' => $idUser,
                'ori_name' => 'Surat_Pernyataan.pdf',
                'stored_name' => 'dummy_surat.pdf',
                'path' => 'prapkl/dummy_surat.pdf',
                'mime_type' => 'application/pdf',
                'storage_disk' => 's3',
                'size' => 1024,
                'created_at' => $now,
                'updated_at' => $now
            ];

            // Dummy Pengajuan Perusahaan (Tahap 2) only if Tahap 1 is approved
            if ($status1 === 'approved') {
                $status2 = $statuses[array_rand($statuses)];
                $pengajuans[] = [
                    'id_pengajuan' => $i,
                    'id_prapkl' => $i,
                    'id_perusahaan' => rand(1, 5),
                    'status_approval' => $status2,
                    'catatan' => $status2 === 'rejected' ? 'Perusahaan penuh' : null,
                    'tanggal_pengajuan' => $now->toDateString(),
                    'created_at' => $now->copy()->subMinutes(rand(1, 100)),
                    'updated_at' => $now->copy()
                ];

                // Files for Pengajuan
                $files[] = [
                    'reference_type' => 'App\Models\PengajuanPerusahaan',
                    'reference_id' => $i,
                    'uploaded_by' => $idUser,
                    'ori_name' => 'Sertifikat_Ketarunaan.pdf',
                    'stored_name' => 'dummy_sertifikat.pdf',
                    'path' => 'pengajuan/dummy_sertifikat.pdf',
                    'mime_type' => 'application/pdf',
                    'storage_disk' => 's3',
                    'size' => 1024,
                    'created_at' => $now,
                    'updated_at' => $now
                ];
            }
        }
            // Samakan semua field siswa
        $siswas = array_map(function ($s) {
            return array_merge([
                'tempat_lahir_siswa' => 'Majalengka',
                'tanggal_lahir_siswa' => '2008-01-01',
                'agama_siswa' => 'Islam',
                'jenis_kelamin' => 'Laki-laki',
                'nomor_telepon_siswa' => '081234567890',
            ], $s);
        }, $siswas);
        DB::table('users')->insert($users);
        DB::table('user_roles')->insert($userRoles);
        DB::table('siswa')->insert($siswas);
        DB::table('prapkl')->insert($prapkls);
        DB::table('pengajuan_perusahaan')->insert($pengajuans);
        DB::table('files')->insert($files);

        // 8. Seeder Pembimbing Perusahaan (DUDI)
        DB::table('pembimbing_perusahaan')->insert([
            'id_pembimbing' => 1,
            'id_user' => 4,
            'id_perusahaan' => 1,
            'nama_pembimbing' => 'Mentor Goweb',
            'jabatan' => 'Lead Developer',
            'created_at' => $now
        ]);

        // 9. Seeder Kategori Penilaian
        DB::table('kategori_penilaian')->insert([
            ['id_kategori' => 1, 'nama_kategori' => 'Aspek Non-Teknis (Sikap)', 'bobot' => 30, 'nilai_minimal' => 75],
            ['id_kategori' => 2, 'nama_kategori' => 'Aspek Teknis (Keterampilan)', 'bobot' => 70, 'nilai_minimal' => 75],
        ]);

        // 10. Seeder Indikator Penilaian (disempurnakan ke 6 indikator Sikap resmi oleh PenilaianMasterSeeder)
        DB::table('indikator_penilaian')->insert([
            ['id_indikator' => 1, 'id_kategori' => 1, 'nama_indikator' => 'Etika Komunikasi'],
            ['id_indikator' => 2, 'id_kategori' => 1, 'nama_indikator' => 'Integritas'],
            ['id_indikator' => 3, 'id_kategori' => 2, 'nama_indikator' => 'Kemampuan Koding dan Problem Solving'],
        ]);

        // 11. Seeder Kategori & Indikator Penilaian (Sinkronisasi CP + Bobot Resmi 50/20/10/20)
        $this->call([
            SinkronisasiCpSeeder::class,
            PenilaianMasterSeeder::class,
        ]);

        // Fix PostgreSQL sequences after manual ID inserts
        if (DB::connection()->getDriverName() === 'pgsql') {
            $tables = [
                'users' => 'id_user',
                'roles' => 'id_role',
                'periode_pkl' => 'id_periode',
                'guru' => 'id_guru',
                'pembimbing_perusahaan' => 'id_pembimbing',
                'siswa' => 'id_siswa',
                'prapkl' => 'id_prapkl',
                'pengajuan_perusahaan' => 'id_pengajuan',
                'files' => 'id_file',
                'perusahaan' => 'id_perusahaan'
            ];
            foreach ($tables as $table => $pk) {
                DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', '{$pk}'), COALESCE((SELECT MAX({$pk}) FROM {$table}), 1))");
            }
        }
    }
}
