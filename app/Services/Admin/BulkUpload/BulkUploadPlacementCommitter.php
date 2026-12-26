<?php

namespace App\Services\Admin\BulkUpload;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\Role;
use App\Models\Siswa;
use App\Models\User;
use App\Support\InputSanitizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mengeksekusi penyimpanan transaksional baris valid Bulk Upload ke tabel master,
 * pembentukan akun login otomatis (`siswa` & `guru`), serta bypass rantai Pra-PKL -> PKL.
 */
class BulkUploadPlacementCommitter
{
    public const DEFAULT_TEACHER_PASSWORD = 'smkn1pkl';

    public function __construct(private readonly BulkUploadRowValidator $validator)
    {
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array<string, mixed>
     */
    public function commit(array $rawRows, string $mode, PeriodePkl $periode): array
    {
        $validatedRows = $this->validator->validate($rawRows, $mode, $periode);
        $rowsToSave = array_values(array_filter(
            $validatedRows,
            fn (array $row) => $row['is_valid'] === true
        ));

        if (empty($rowsToSave)) {
            throw ValidationException::withMessages([
                'rows' => 'Tidak ada baris valid yang dapat disimpan. Perbaiki baris bertanda Dikosongkan terlebih dahulu atau ubah mode ke Update Data.',
            ]);
        }

        $stats = [
            'processed_rows' => 0,
            'skipped_rows' => count($validatedRows) - count($rowsToSave),
            'companies_created' => 0,
            'teachers_created' => 0,
            'students_created' => 0,
            'students_updated' => 0,
            'placements_created' => 0,
            'placements_updated' => 0,
        ];

        $createdAccounts = [];

        DB::transaction(function () use ($rowsToSave, $periode, &$stats, &$createdAccounts) {
            $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);
            $roleGuru = Role::firstOrCreate(['role_name' => 'guru']);

            $companiesByKey = [];
            foreach (Perusahaan::query()->get() as $company) {
                $companiesByKey[$this->validator->normalizeMasterKey($company->nama_perusahaan)] = $company;
            }

            $gurusByKey = [];
            foreach (Guru::query()->get() as $guru) {
                $gurusByKey[$this->validator->normalizeMasterKey($guru->nama_guru)] = $guru;
            }

            $takenUsernames = User::query()->pluck('username')->flip()->all();

            foreach ($rowsToSave as $row) {
                $jurusan = Jurusan::resolveByNameOrCode($row['kelas']);

                $company = $this->resolveOrCreateCompany($row, $companiesByKey, $stats);
                $guru = $this->resolveOrCreateGuru($row, $jurusan, $roleGuru, $gurusByKey, $takenUsernames, $stats, $createdAccounts);
                $siswa = $this->resolveOrUpdateSiswa($row, $jurusan, $roleSiswa, $takenUsernames, $stats, $createdAccounts);

                $this->syncPlacementChain($siswa, $company, $guru, $periode, $stats);
                $stats['processed_rows']++;
            }
        });

        return [
            'periode' => [
                'id_periode' => $periode->id_periode,
                'nama_periode' => $periode->nama_periode,
                'tahun_ajaran' => $periode->tahun_ajaran,
            ],
            'stats' => $stats,
            'created_accounts' => $createdAccounts,
            'updated_preview' => $this->validator->validate($rawRows, $mode, $periode),
        ];
    }

    /**
     * @param  array<string, Perusahaan>  $companiesByKey
     * @param  array<string, int>  $stats
     */
    private function resolveOrCreateCompany(array $row, array &$companiesByKey, array &$stats): Perusahaan
    {
        $companyKey = $this->validator->normalizeMasterKey($row['perusahaan']);
        $company = $companiesByKey[$companyKey] ?? null;

        if (! $company) {
            $company = Perusahaan::create([
                'nama_perusahaan' => $row['perusahaan'],
                'alamat_perusahaan' => $row['alamat'] !== '' ? $row['alamat'] : null,
                'kota' => $row['kota'] !== '' ? $row['kota'] : null,
                'bidang_usaha' => 'Industri Mitra PKL',
                'status_kerjasama' => 'Aktif',
                'is_active' => true,
            ]);
            $companiesByKey[$companyKey] = $company;
            $stats['companies_created']++;

            return $company;
        }

        $dirty = false;
        if (empty($company->alamat_perusahaan) && $row['alamat'] !== '') {
            $company->alamat_perusahaan = $row['alamat'];
            $dirty = true;
        }
        if (empty($company->kota) && $row['kota'] !== '') {
            $company->kota = $row['kota'];
            $dirty = true;
        }
        if ($dirty) {
            $company->save();
        }

        return $company;
    }

    /**
     * @param  array<string, Guru>  $gurusByKey
     * @param  array<string, mixed>  $takenUsernames
     * @param  array<string, int>  $stats
     * @param  array<int, array<string, string>>  $createdAccounts
     */
    private function resolveOrCreateGuru(
        array $row,
        ?Jurusan $jurusan,
        Role $roleGuru,
        array &$gurusByKey,
        array &$takenUsernames,
        array &$stats,
        array &$createdAccounts
    ): Guru {
        $guruKey = $this->validator->normalizeMasterKey($row['pembimbing']);
        $guru = $gurusByKey[$guruKey] ?? null;

        if ($guru) {
            return $guru;
        }

        $username = $this->generateUniqueTeacherUsername($row['pembimbing'], $takenUsernames);
        $takenUsernames[$username] = true;

        $guruUser = User::create([
            'username' => $username,
            'password' => Hash::make(self::DEFAULT_TEACHER_PASSWORD),
            'is_active' => true,
        ]);
        $guruUser->roles()->syncWithoutDetaching([$roleGuru->id_role]);

        $guru = Guru::create([
            'id_user' => $guruUser->id_user,
            'nama_guru' => $this->cleanTeacherDisplayName($row['pembimbing']),
            'jabatan' => 'Guru Pembimbing',
            'id_jurusan' => $jurusan?->id_jurusan,
            'status' => 'Aktif',
        ]);
        $gurusByKey[$guruKey] = $guru;
        $stats['teachers_created']++;

        $createdAccounts[] = [
            'role' => 'Guru',
            'nama' => $guru->nama_guru,
            'nis_atau_kode' => '-',
            'username' => $username,
            'password_default' => self::DEFAULT_TEACHER_PASSWORD,
        ];

        return $guru;
    }

    /**
     * @param  array<string, mixed>  $takenUsernames
     * @param  array<string, int>  $stats
     * @param  array<int, array<string, string>>  $createdAccounts
     */
    private function resolveOrUpdateSiswa(
        array $row,
        ?Jurusan $jurusan,
        Role $roleSiswa,
        array &$takenUsernames,
        array &$stats,
        array &$createdAccounts
    ): Siswa {
        $siswa = Siswa::query()->where('nis', $row['nis'])->first();

        if (! $siswa) {
            $studentUsername = $row['nis'];
            if (isset($takenUsernames[$studentUsername])) {
                $studentUsername = $this->makeUniqueUsername($row['nis'], $takenUsernames);
            }
            $takenUsernames[$studentUsername] = true;

            $studentUser = User::create([
                'username' => $studentUsername,
                'password' => Hash::make($row['nis']),
                'is_active' => true,
            ]);
            $studentUser->roles()->syncWithoutDetaching([$roleSiswa->id_role]);

            $siswa = Siswa::create([
                'id_user' => $studentUser->id_user,
                'nis' => $row['nis'],
                'nama_lengkap' => $row['nama_siswa'],
                'kelas_siswa' => $row['kelas'],
                'id_jurusan' => $jurusan?->id_jurusan,
                'status' => 'Aktif',
            ]);
            $stats['students_created']++;

            $createdAccounts[] = [
                'role' => 'Siswa',
                'nama' => $siswa->nama_lengkap,
                'nis_atau_kode' => $siswa->nis,
                'username' => $studentUsername,
                'password_default' => $row['nis'],
            ];

            return $siswa;
        }

        $siswa->update([
            'nama_lengkap' => $row['nama_siswa'],
            'kelas_siswa' => $row['kelas'],
            'id_jurusan' => $jurusan?->id_jurusan ?? $siswa->id_jurusan,
        ]);
        $stats['students_updated']++;

        return $siswa;
    }

    /**
     * @param  array<string, int>  $stats
     */
    private function syncPlacementChain(
        Siswa $siswa,
        Perusahaan $company,
        Guru $guru,
        PeriodePkl $periode,
        array &$stats
    ): void {
        $praPkl = PraPkl::query()->firstOrCreate(
            [
                'id_siswa' => $siswa->id_siswa,
                'id_periode' => $periode->id_periode,
            ],
            [
                'status_approval' => 'approved',
                'approved_at' => now(),
                'catatan' => 'Penempatan kolektif melalui Bulk Upload Admin.',
            ]
        );

        if ($praPkl->status_approval !== 'approved') {
            $praPkl->update([
                'status_approval' => 'approved',
                'approved_at' => now(),
            ]);
        }

        $pengajuan = PengajuanPerusahaan::query()
            ->where('id_prapkl', $praPkl->id_prapkl)
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        if ($pengajuan && $pengajuan->pkl) {
            $pengajuan->update([
                'id_perusahaan' => $company->id_perusahaan,
                'tanggal_respon' => now()->toDateString(),
            ]);
            $pengajuan->pkl->update([
                'id_guru' => $guru->id_guru,
                'status' => 'Aktif',
            ]);
            $stats['placements_updated']++;

            return;
        }

        if (! $pengajuan) {
            $pengajuan = PengajuanPerusahaan::create([
                'id_prapkl' => $praPkl->id_prapkl,
                'id_perusahaan' => $company->id_perusahaan,
                'status_approval' => 'approved',
                'catatan' => 'Penempatan kolektif melalui Bulk Upload Admin.',
                'tanggal_pengajuan' => now()->toDateString(),
                'tanggal_respon' => now()->toDateString(),
            ]);
        } else {
            $pengajuan->update([
                'id_perusahaan' => $company->id_perusahaan,
                'status_approval' => 'approved',
                'tanggal_respon' => now()->toDateString(),
            ]);
        }

        Pkl::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_guru' => $guru->id_guru,
            'id_pembimbing' => null,
            'status' => 'Aktif',
            'tanggal_mulai' => $periode->tanggal_mulai,
            'tanggal_selesai' => $periode->tanggal_selesai,
        ]);
        $stats['placements_created']++;
    }

    private function cleanTeacherDisplayName(string $name): string
    {
        return InputSanitizer::cleanWhitespace($name);
    }

    /**
     * @param  array<string, mixed>  $takenUsernames
     */
    private function generateUniqueTeacherUsername(string $namaGuru, array $takenUsernames): string
    {
        $baseName = explode(',', $namaGuru)[0] ?? $namaGuru;
        $tokens = array_values(array_filter(
            preg_split('/[^a-z0-9]+/i', strtolower($baseName)) ?: [],
            fn (string $part) => strlen($part) >= 2
        ));

        if (empty($tokens)) {
            $slug = Str::slug($baseName, '.') ?: 'guru';
        } elseif (count($tokens) === 1) {
            $slug = $tokens[0];
        } else {
            $slug = $tokens[0].'.'.$tokens[1];
        }

        return $this->makeUniqueUsername($slug, $takenUsernames);
    }

    /**
     * @param  array<string, mixed>  $takenUsernames
     */
    private function makeUniqueUsername(string $base, array $takenUsernames): string
    {
        $candidate = substr($base, 0, 45);
        $suffix = 2;

        while (isset($takenUsernames[$candidate]) || User::query()->where('username', $candidate)->exists()) {
            $candidate = substr($base, 0, 40).$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
