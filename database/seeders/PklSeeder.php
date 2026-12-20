<?php

namespace Database\Seeders;

use App\Models\File;
use App\Models\Guru;
use App\Models\JurnalHarian;
use App\Models\NilaiAkhir;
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
use App\Services\AbsensiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Menyiapkan Master Data PKL siap pakai (bypass Pra-PKL sementara):
 * - Melengkapi NIP & kontak guru pembimbing / kaprodi yang masih kosong.
 * - Memastikan seluruh 5 perusahaan memiliki akun & pembimbing perusahaan (DUDI).
 * - Menempatkan ~10 siswa yang ada ke berbagai perusahaan di bawah 2 guru pembimbing
 *   dengan variasi status PKL (aktif & selesai) secara idempoten.
 */
class PklSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            JurusanSeeder::class,
            PenilaianMasterSeeder::class,
        ]);

        DB::transaction(function () {
            $this->syncPostgresSequences();

            $periode = PeriodePkl::where('is_active', true)->first()
                ?? PeriodePkl::orderBy('id_periode')->first();

            if (!$periode) {
                $periode = PeriodePkl::create([
                    'nama_periode' => 'Gelombang 1 E-PKL',
                    'tahun_ajaran' => '2026/2027',
                    'semester' => 'Ganjil',
                    'tanggal_mulai' => '2026-07-01',
                    'tanggal_selesai' => '2026-12-31',
                    'is_active' => true,
                ]);
            }

            $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);
            $roleAdmin = Role::firstOrCreate(['role_name' => 'admin']);
            $this->ensureAdminUser($roleAdmin);
            $rplId = JurusanSeeder::resolveId('RPL');
            $this->seedGeofencingTestCompanies();
            $guruMap = $this->seedGuruMetadata($rplId);
            $pembimbingByPerusahaan = $this->seedCompanyMentors($roleDudi);
            $approverGuruId = ($guruMap['kaprodi_rpl'] ?? reset($guruMap))?->id_guru;

            $placements = [
                // 7 siswa di bawah Bapak Guru TEFA (guru_pembimbing) lintas 5 perusahaan
                [
                    'username' => 'siswa_penguji1',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Majastic Studio',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                    'seed_starter_jurnal' => true,
                ],
                [
                    'username' => 'siswa_tefa',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Majastic Studio',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                    'seed_starter_jurnal' => true,
                ],
                [
                    'username' => 'siswa_penguji2',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'PT. Teknologi Jaya Majalengka',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
                [
                    'username' => 'siswa_penguji3',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Global Solusi Sistem',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
                [
                    'username' => 'siswa_baru_1',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Kreatif Visual ID',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-15',
                ],
                [
                    'username' => 'siswa_baru_2',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Nusantara Jaringan Solusindo',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
                [
                    'username' => 'siswa_baru_3',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Kreatif Visual ID',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-15',
                ],
                // 3 siswa di bawah Bapak Kaprodi RPL (kaprodi_rpl) untuk isolasi per guru
                [
                    'username' => 'siswa_dummy_2',
                    'guru' => 'kaprodi_rpl',
                    'perusahaan' => 'Nusantara Jaringan Solusindo',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
                [
                    'username' => 'siswa_dummy_3',
                    'guru' => 'kaprodi_rpl',
                    'perusahaan' => 'PT. Teknologi Jaya Majalengka',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
                [
                    'username' => 'siswa_dummy_6',
                    'guru' => 'kaprodi_rpl',
                    'perusahaan' => 'Global Solusi Sistem',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-15',
                ],
                // 3 siswa uji coba geofencing GPS di bawah Bapak Guru TEFA (password: password)
                [
                    'username' => 'siswa_dummy_4',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Kopi Kenangan Kebayoran Lama',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
                [
                    'username' => 'siswa_dummy_5',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'SMKN 1 Majalengka (TEFA Uji)',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
                [
                    'username' => 'siswa_dummy_7',
                    'guru' => 'guru_pembimbing',
                    'perusahaan' => 'Mitra Uji GPS Kebayoran Lama',
                    'status' => 'aktif',
                    'mulai' => '2026-07-06',
                    'selesai' => '2026-12-31',
                ],
            ];

            $placedCount = 0;

            foreach ($placements as $item) {
                $userSiswa = User::where('username', $item['username'])->first();
                $siswa = $userSiswa
                    ? Siswa::where('id_user', $userSiswa->id_user)->first()
                    : null;

                $guru = $guruMap[$item['guru']] ?? Guru::orderBy('id_guru')->first();
                $perusahaan = Perusahaan::where('nama_perusahaan', $item['perusahaan'])->first();
                $pembimbing = $perusahaan
                    ? ($pembimbingByPerusahaan[$perusahaan->id_perusahaan] ?? null)
                    : null;

                if (!$siswa || !$guru || !$perusahaan || !$pembimbing) {
                    continue;
                }

                if ($siswa->id_jurusan === null) {
                    $siswa->update(['id_jurusan' => $rplId]);
                }

                $pkl = $this->ensureStudentPlacement(
                    $siswa,
                    $periode->id_periode,
                    $guru,
                    $perusahaan,
                    $pembimbing,
                    $approverGuruId ?? $guru->id_guru,
                    $item['status'],
                    $item['mulai'],
                    $item['selesai']
                );

                if (!empty($item['seed_starter_jurnal']) && JurnalHarian::where('id_pkl', $pkl->id_pkl)->doesntExist()) {
                    $this->seedStarterJurnal($pkl);
                }

                $this->seedDemoPenilaian($item['username'], $pkl, $siswa);

                $placedCount++;
            }

            $this->syncPostgresSequences();

            if ($this->command) {
                $this->command->info("PklSeeder selesai: {$placedCount} penempatan PKL lintas 8 perusahaan berhasil disinkronkan.");
            }
        });
    }

    private function seedGeofencingTestCompanies(): void
    {
        $testCompanies = [
            [
                'nama_perusahaan' => 'Kopi Kenangan Kebayoran Lama',
                'alamat_perusahaan' => 'Jl. Raya Kebayoran Lama No. 86, Grogol Selatan, Kec. Kebayoran Lama, Jakarta Selatan',
                'bidang_usaha' => 'Food & Beverage / Operasional Ritel',
                'status_kerjasama' => 'Aktif (Uji GPS)',
                'is_active' => true,
                'kuota_maksimal' => 5,
                'deskripsi' => 'Mitra uji coba geofencing presensi di area Kopi Kenangan Kebayoran Lama, Jakarta Selatan.',
                'benefit' => ['Uang Saku'],
                'keahlian' => ['POS', 'Administrasi'],
                'email' => 'uji.koken@epkl.local',
                'nomor_telepon' => '+62 811-0000-0006',
                'latitude' => -6.23208,
                'longitude' => 106.78009,
                'radius_absensi' => 150,
            ],
            [
                'nama_perusahaan' => 'SMKN 1 Majalengka (TEFA Uji)',
                'alamat_perusahaan' => 'Jl. Raya Tonjong-Pinangraja No. 55, Cicenang, Kec. Cigasong, Majalengka',
                'bidang_usaha' => 'Teaching Factory / Rekayasa Perangkat Lunak',
                'status_kerjasama' => 'Aktif (TEFA Uji GPS)',
                'is_active' => true,
                'kuota_maksimal' => 10,
                'deskripsi' => 'Lokasi uji coba geofencing presensi di lingkungan SMKN 1 Majalengka.',
                'benefit' => ['Sertifikat'],
                'keahlian' => ['Laravel', 'Vue.js'],
                'email' => 'tefa.uji@smkn1majalengka.sch.id',
                'nomor_telepon' => '+62 811-0000-0007',
                'latitude' => -6.826216,
                'longitude' => 108.227005,
                'radius_absensi' => 150,
            ],
            [
                'nama_perusahaan' => 'Mitra Uji GPS Kebayoran Lama',
                'alamat_perusahaan' => 'Titik Koordinat Uji (-6.228237, 106.786019), Kebayoran Lama, Jakarta Selatan',
                'bidang_usaha' => 'Rekayasa Perangkat Lunak',
                'status_kerjasama' => 'Aktif (Uji GPS)',
                'is_active' => true,
                'kuota_maksimal' => 5,
                'deskripsi' => 'Mitra dummy khusus pengujian check-in dan check-out di koordinat -6.228237, 106.786019.',
                'benefit' => ['Sertifikat'],
                'keahlian' => ['Web Development'],
                'email' => 'uji.kebayoran@epkl.local',
                'nomor_telepon' => '+62 811-0000-0008',
                'latitude' => -6.228237,
                'longitude' => 106.786019,
                'radius_absensi' => 150,
            ],
        ];

        foreach ($testCompanies as $company) {
            Perusahaan::updateOrCreate(
                ['nama_perusahaan' => $company['nama_perusahaan']],
                $company
            );
        }
    }

    private function ensureAdminUser(Role $roleAdmin): void
    {
        $adminUser = User::firstOrCreate(
            ['username' => 'admin_tefa'],
            [
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $adminUser->roles()->syncWithoutDetaching([$roleAdmin->id_role]);
    }

    /**
     * @return array<string, Guru>
     */
    private function seedGuruMetadata(int $rplId): array
    {
        $defaults = [
            'guru_pembimbing' => [
                'nomor_induk_kepegawaian' => '198704122015021003',
                'nomor_telepon' => '+62 813-2244-5566',
                'jabatan' => 'Guru Pembimbing',
                'id_jurusan' => $rplId,
                'status' => 'aktif',
            ],
            'kaprodi_rpl' => [
                'nomor_induk_kepegawaian' => '198409212011011002',
                'nomor_telepon' => '+62 812-3355-7788',
                'jabatan' => 'Kepala Program Studi',
                'id_jurusan' => $rplId,
                'status' => 'aktif',
            ],
        ];

        $guruMap = [];

        foreach ($defaults as $username => $meta) {
            $user = User::where('username', $username)->first();
            $guru = $user ? Guru::where('id_user', $user->id_user)->first() : null;

            if (!$guru) {
                continue;
            }

            $dirty = false;
            foreach ($meta as $column => $fallback) {
                if (blank($guru->{$column})) {
                    $guru->{$column} = $fallback;
                    $dirty = true;
                }
            }

            if ($dirty) {
                $guru->save();
            }

            $guruMap[$username] = $guru;
        }

        return $guruMap;
    }

    /**
     * @return array<int, PembimbingPerusahaan>
     */
    private function seedCompanyMentors(Role $roleDudi): array
    {
        $mentorSpecs = [
            [
                'perusahaan' => 'Majastic Studio',
                'username' => 'dudi_majestic',
                'nama_pembimbing' => 'Mentor Goweb',
                'jabatan' => 'Lead Developer',
                'nomor_telepon' => '+62 811-2233-4401',
            ],
            [
                'perusahaan' => 'PT. Teknologi Jaya Majalengka',
                'username' => 'dudi_tekno_mjl',
                'nama_pembimbing' => 'Rizky Pratama, S.Kom',
                'jabatan' => 'Engineering Manager',
                'nomor_telepon' => '+62 812-2233-4402',
            ],
            [
                'perusahaan' => 'Nusantara Jaringan Solusindo',
                'username' => 'dudi_njs',
                'nama_pembimbing' => 'Hendra Wijaya',
                'jabatan' => 'Network Operations Lead',
                'nomor_telepon' => '+62 813-2233-4403',
            ],
            [
                'perusahaan' => 'Kreatif Visual ID',
                'username' => 'dudi_kreatif',
                'nama_pembimbing' => 'Nadia Kusuma',
                'jabatan' => 'Creative Director',
                'nomor_telepon' => '+62 815-2233-4404',
            ],
            [
                'perusahaan' => 'Global Solusi Sistem',
                'username' => 'dudi_global',
                'nama_pembimbing' => 'Arif Nugroho, M.T',
                'jabatan' => 'System Architect',
                'nomor_telepon' => '+62 817-2233-4405',
            ],
            [
                'perusahaan' => 'Kopi Kenangan Kebayoran Lama',
                'username' => 'dudi_koken_kbl',
                'nama_pembimbing' => 'Mentor Kopi Kenangan KBL',
                'jabatan' => 'Store Supervisor',
                'nomor_telepon' => '+62 818-2233-4406',
            ],
            [
                'perusahaan' => 'SMKN 1 Majalengka (TEFA Uji)',
                'username' => 'dudi_smkn1_mjl',
                'nama_pembimbing' => 'Koordinator TEFA SMKN 1',
                'jabatan' => 'Koordinator TEFA',
                'nomor_telepon' => '+62 818-2233-4407',
            ],
            [
                'perusahaan' => 'Mitra Uji GPS Kebayoran Lama',
                'username' => 'dudi_uji_kbl',
                'nama_pembimbing' => 'Mentor Uji Kebayoran',
                'jabatan' => 'Engineering Mentor',
                'nomor_telepon' => '+62 818-2233-4408',
            ],
        ];

        $result = [];

        foreach ($mentorSpecs as $spec) {
            $perusahaan = Perusahaan::where('nama_perusahaan', $spec['perusahaan'])->first();
            if (!$perusahaan) {
                continue;
            }

            $existingMentor = PembimbingPerusahaan::where('id_perusahaan', $perusahaan->id_perusahaan)
                ->orderBy('id_pembimbing')
                ->first();

            if ($existingMentor) {
                $dirty = false;
                if (blank($existingMentor->nomor_telepon)) {
                    $existingMentor->nomor_telepon = $spec['nomor_telepon'];
                    $dirty = true;
                }
                if (blank($existingMentor->jabatan)) {
                    $existingMentor->jabatan = $spec['jabatan'];
                    $dirty = true;
                }
                if ($dirty) {
                    $existingMentor->save();
                }

                $result[$perusahaan->id_perusahaan] = $existingMentor;
                continue;
            }

            $userDudi = User::firstOrCreate(
                ['username' => $spec['username']],
                [
                    'password' => Hash::make('password123'),
                    'is_active' => true,
                ]
            );
            $userDudi->roles()->syncWithoutDetaching([$roleDudi->id_role]);

            $result[$perusahaan->id_perusahaan] = PembimbingPerusahaan::firstOrCreate(
                [
                    'id_user' => $userDudi->id_user,
                    'id_perusahaan' => $perusahaan->id_perusahaan,
                ],
                [
                    'nama_pembimbing' => $spec['nama_pembimbing'],
                    'jabatan' => $spec['jabatan'],
                    'nomor_telepon' => $spec['nomor_telepon'],
                    'created_at' => now(),
                ]
            );
        }

        return $result;
    }

    private function ensureStudentPlacement(
        Siswa $siswa,
        int $idPeriode,
        Guru $guru,
        Perusahaan $perusahaan,
        PembimbingPerusahaan $pembimbing,
        int $approverGuruId,
        string $status,
        string $mulai,
        string $selesai
    ): Pkl {
        $existingPkl = Pkl::whereHas('pengajuanPerusahaan.prapkl', function ($q) use ($siswa, $idPeriode) {
            $q->where('id_siswa', $siswa->id_siswa)->where('id_periode', $idPeriode);
        })->orderBy('id_pkl')->first();

        if ($existingPkl) {
            // Pastikan Pra-PKL & Pengajuan yang tertaut tetap konsisten berstatus approved.
            $pengajuan = $existingPkl->pengajuanPerusahaan;
            if ($pengajuan && $pengajuan->status_approval !== 'approved') {
                $pengajuan->update([
                    'status_approval' => 'approved',
                    'approved_by_kaprodi' => $pengajuan->approved_by_kaprodi ?? $approverGuruId,
                    'tanggal_respon' => $pengajuan->tanggal_respon ?? now(),
                ]);
            }

            $praPkl = $pengajuan?->prapkl;
            if ($praPkl && $praPkl->status_approval !== 'approved') {
                $praPkl->update([
                    'status_approval' => 'approved',
                    'approved_by_kaprodi' => $praPkl->approved_by_kaprodi ?? $approverGuruId,
                    'approved_at' => $praPkl->approved_at ?? now(),
                ]);
            }

            return $existingPkl;
        }

        $praPkl = PraPkl::firstOrCreate(
            [
                'id_siswa' => $siswa->id_siswa,
                'id_periode' => $idPeriode,
            ],
            [
                'approved_by_kaprodi' => $approverGuruId,
                'status_approval' => 'approved',
                'catatan' => 'Sinkronisasi Master Data PKL oleh tim sekolah.',
                'approved_at' => now(),
            ]
        );

        if ($praPkl->status_approval !== 'approved') {
            $praPkl->update([
                'approved_by_kaprodi' => $approverGuruId,
                'status_approval' => 'approved',
                'catatan' => 'Sinkronisasi Master Data PKL oleh tim sekolah.',
                'approved_at' => $praPkl->approved_at ?? now(),
            ]);
        }

        $pengajuan = PengajuanPerusahaan::firstOrCreate(
            [
                'id_prapkl' => $praPkl->id_prapkl,
                'id_perusahaan' => $perusahaan->id_perusahaan,
            ],
            [
                'approved_by_kaprodi' => $approverGuruId,
                'status_approval' => 'approved',
                'catatan' => 'Penempatan PKL terverifikasi dari data sekolah.',
                'tanggal_pengajuan' => '2026-07-01',
                'tanggal_respon' => '2026-07-03',
            ]
        );

        if ($pengajuan->status_approval !== 'approved') {
            $pengajuan->update([
                'approved_by_kaprodi' => $approverGuruId,
                'status_approval' => 'approved',
                'catatan' => 'Penempatan PKL terverifikasi dari data sekolah.',
                'tanggal_respon' => $pengajuan->tanggal_respon ?? '2026-07-03',
            ]);
        }

        return Pkl::firstOrCreate(
            ['id_pengajuan' => $pengajuan->id_pengajuan],
            [
                'id_guru' => $guru->id_guru,
                'id_pembimbing' => $pembimbing->id_pembimbing,
                'status' => $status,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
            ]
        );
    }

    private function seedStarterJurnal(Pkl $pkl): void
    {
        JurnalHarian::firstOrCreate(
            [
                'id_pkl' => $pkl->id_pkl,
                'tanggal' => '2026-11-25',
            ],
            [
                'kegiatan' => 'Orientasi lingkungan kerja industri dan pengenalan standar K3LH serta budaya kerja di perusahaan.',
                'status' => 'diverifikasi',
                'catatan' => 'Kegiatan orientasi berjalan sangat baik.',
            ]
        );

        JurnalHarian::firstOrCreate(
            [
                'id_pkl' => $pkl->id_pkl,
                'tanggal' => '2026-11-26',
            ],
            [
                'kegiatan' => 'Mempelajari arsitektur sistem E-PKL, struktur basis data, serta setup repositori kerja tim.',
                'status' => 'diverifikasi',
                'catatan' => 'Progress cepat, terus pertahankan!',
            ]
        );
    }

    private function seedDemoPenilaian(string $username, Pkl $pkl, Siswa $siswa): void
    {
        $demoSpecs = [
            'siswa_baru_1' => [
                'pdf' => 'Laporan_PKL_Siswa_Baru_1.pdf',
                'dudi_scores' => [
                    1 => 88,
                    2 => 90,
                    3 => 86,
                    8 => 84,
                ],
                'laporan_scores' => [],
                'total_nilai' => null,
            ],
            'siswa_baru_3' => [
                'pdf' => 'Laporan_PKL_Siswa_Baru_3.pdf',
                'dudi_scores' => [
                    1 => 80,
                    2 => 78,
                    3 => 76,
                    8 => 70,
                ],
                'laporan_scores' => [],
                'total_nilai' => null,
            ],
            'siswa_dummy_6' => [
                'pdf' => 'Laporan_PKL_Siswa_Dummy_6.pdf',
                'dudi_scores' => [
                    1 => 88,
                    2 => 86,
                    3 => 85,
                    8 => 87,
                ],
                'laporan_scores' => [
                    9 => 86,
                    10 => 85,
                    11 => 87,
                    12 => 84,
                    13 => 86,
                    14 => 85,
                    15 => 88,
                    16 => 86,
                    17 => 85,
                ],
                'total_nilai' => 86,
            ],
        ];

        if (!isset($demoSpecs[$username])) {
            return;
        }

        $spec = $demoSpecs[$username];

        // Hanya tambahkan nilai contoh bila belum ada nilai angka agar tidak menimpa penilaian asli.
        $hasExistingScores = PenilaianDetail::where('id_pkl', $pkl->id_pkl)
            ->whereNotNull('nilai')
            ->exists();

        if (!$hasExistingScores) {
            $allScores = $spec['dudi_scores'] + $spec['laporan_scores'];
            foreach ($allScores as $indikatorId => $nilai) {
                PenilaianDetail::updateOrCreate(
                    [
                        'id_pkl' => $pkl->id_pkl,
                        'id_indikator' => $indikatorId,
                    ],
                    [
                        'nilai' => $nilai,
                        'catatan' => 'Data evaluasi awal (siap uji penilaian).',
                        'tanggal_penilaian' => '2026-12-16',
                        'created_at' => now(),
                    ]
                );
            }
        }

        $nilaiAkhir = NilaiAkhir::firstOrCreate(
            ['id_pkl' => $pkl->id_pkl],
            [
                'total_nilai' => $spec['total_nilai'],
                'updated_at' => now(),
            ]
        );

        if ($spec['total_nilai'] !== null && $nilaiAkhir->total_nilai === null) {
            $nilaiAkhir->update([
                'total_nilai' => $spec['total_nilai'],
                'updated_at' => now(),
            ]);
        }

        if ($nilaiAkhir->files()->doesntExist()) {
            $disk = app()->runningUnitTests()
                ? 'public'
                : app(AbsensiService::class)->resolveStorageDisk();

            $storedName = strtolower(str_replace(' ', '_', $spec['pdf']));
            $path = 'laporan-pkl/' . $pkl->id_pkl . '/' . $storedName;
            $pdfBytes = $this->buildMinimalPdf($siswa->nama_lengkap);

            try {
                Storage::disk($disk)->put($path, $pdfBytes);
            } catch (\Throwable) {
                $disk = 'public';
                Storage::disk($disk)->put($path, $pdfBytes);
            }

            File::create([
                'reference_type' => NilaiAkhir::class,
                'reference_id' => $nilaiAkhir->id_nilaiakhir,
                'uploaded_by' => $siswa->id_user,
                'ori_name' => $spec['pdf'],
                'stored_name' => $storedName,
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size' => strlen($pdfBytes),
                'storage_disk' => $disk,
            ]);
        }
    }

    private function buildMinimalPdf(string $studentName): string
    {
        $safeTitle = preg_replace('/[^A-Za-z0-9 \-]/', '', $studentName) ?: 'Siswa PKL';
        $stream = "BT /F1 14 Tf 50 740 Td (Laporan PKL - {$safeTitle}) Tj ET";
        $len = strlen($stream);

        return "%PDF-1.4\n"
            . "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            . "2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n"
            . "3 0 obj<</Type/Page/MediaBox[0 0 595 842]/Parent 2 0 R/Resources<</Font<</F1 4 0 R>>>>/Contents 5 0 R>>endobj\n"
            . "4 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n"
            . "5 0 obj<</Length {$len}>>stream\n{$stream}\nendstream\nendobj\n"
            . "xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000056 00000 n \n0000000111 00000 n \n0000000229 00000 n \n0000000297 00000 n \n"
            . "trailer<</Size 6/Root 1 0 R>>\nstartxref\n" . (347 + $len) . "\n%%EOF\n";
    }

    private function syncPostgresSequences(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $tables = [
            'users' => 'id_user',
            'roles' => 'id_role',
            'user_roles' => 'id_userrole',
            'guru' => 'id_guru',
            'siswa' => 'id_siswa',
            'perusahaan' => 'id_perusahaan',
            'pembimbing_perusahaan' => 'id_pembimbing',
            'periode_pkl' => 'id_periode',
            'prapkl' => 'id_prapkl',
            'pengajuan_perusahaan' => 'id_pengajuan',
            'pkl' => 'id_pkl',
            'jurnal_harian' => 'id_jurnal',
            'kategori_penilaian' => 'id_kategori',
            'indikator_penilaian' => 'id_indikator',
            'penilaian_detail' => 'id_penilaian',
            'nilai_akhir' => 'id_nilaiakhir',
            'files' => 'id_file',
        ];

        foreach ($tables as $table => $pk) {
            DB::statement(
                "SELECT setval(pg_get_serial_sequence('{$table}', '{$pk}'), COALESCE((SELECT MAX({$pk}) FROM {$table}), 1), (SELECT MAX({$pk}) FROM {$table}) IS NOT NULL)"
            );
        }
    }
}
