<?php

namespace App\Services\Admin;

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
use App\Services\Admin\BulkUpload\BulkUploadPlacementCommitter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola Master Data Admin (Periode PKL, Jurusan) serta Manajemen Akun Satuan & Reset Password.
 */
class AdminMasterDataService
{
    public function __construct(private readonly AdminActivityLogger $activityLogger)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildIndexPayload(): array
    {
        $periodes = PeriodePkl::query()
            ->withCount('praPkl')
            ->orderByDesc('is_active')
            ->orderByDesc('id_periode')
            ->get()
            ->map(fn (PeriodePkl $p) => [
                'id_periode' => (int) $p->id_periode,
                'nama_periode' => $p->nama_periode,
                'tahun_ajaran' => $p->tahun_ajaran,
                'semester' => $p->semester,
                'tanggal_mulai' => $p->tanggal_mulai?->toDateString() ?? '',
                'tanggal_selesai' => $p->tanggal_selesai?->toDateString() ?? '',
                'is_active' => (bool) $p->is_active,
                'prapkl_count' => (int) ($p->pra_pkl_count ?? 0),
            ])
            ->values()
            ->all();

        $jurusans = Jurusan::query()
            ->withCount(['siswa', 'guru'])
            ->orderBy('kode_jurusan')
            ->get()
            ->map(fn (Jurusan $j) => [
                'id_jurusan' => (int) $j->id_jurusan,
                'kode_jurusan' => $j->kode_jurusan,
                'nama_jurusan' => $j->nama_jurusan,
                'bidang_keahlian' => $j->bidang_keahlian ?? '',
                'program_keahlian' => $j->program_keahlian ?? '',
                'siswa_count' => (int) $j->siswa_count,
                'guru_count' => (int) $j->guru_count,
            ])
            ->values()
            ->all();

        $accounts = User::with(['roles', 'siswa.jurusan', 'guru.jurusan'])
            ->whereHas('roles', fn ($q) => $q->whereIn('role_name', ['siswa', 'guru', 'kaprodi']))
            ->orderBy('username')
            ->get()
            ->map(function (User $u) {
                $roleNames = $u->roles->pluck('role_name')->all();
                $isKaprodi = in_array('kaprodi', $roleNames, true);
                $isGuru = in_array('guru', $roleNames, true) || $isKaprodi;

                $nama = $isGuru
                    ? ($u->guru?->nama_guru ?? $u->username)
                    : ($u->siswa?->nama_lengkap ?? $u->username);
                $identitas = $isGuru
                    ? ($u->guru?->nomor_induk_kepegawaian ?: '-')
                    : ($u->siswa?->nis ?: '-');
                $subInfo = $isGuru
                    ? ($u->guru?->jurusan?->kode_jurusan ?? '-')
                    : trim(($u->siswa?->kelas_siswa ?? '') . ' • ' . ($u->siswa?->jurusan?->kode_jurusan ?? '-'), ' •');

                return [
                    'id_user' => (int) $u->id_user,
                    'username' => $u->username,
                    'nama' => $nama,
                    'identitas' => $identitas,
                    'sub_info' => $subInfo ?: '-',
                    'role_key' => $isKaprodi ? 'kaprodi' : ($isGuru ? 'guru' : 'siswa'),
                    'role_label' => $isKaprodi ? 'Kaprodi' : ($isGuru ? 'Guru Pembimbing' : 'Siswa'),
                    'is_active' => $u->is_active !== false && $u->is_active !== 0,
                    'default_password_hint' => $isGuru
                        ? BulkUploadPlacementCommitter::DEFAULT_TEACHER_PASSWORD
                        : ($u->siswa?->nis ?: $u->username),
                ];
            })
            ->values()
            ->all();

        $companies = Perusahaan::query()
            ->where('is_active', true)
            ->orderBy('nama_perusahaan')
            ->get(['id_perusahaan', 'nama_perusahaan', 'kota'])
            ->map(fn (Perusahaan $p) => [
                'id_perusahaan' => (int) $p->id_perusahaan,
                'nama_perusahaan' => $p->nama_perusahaan,
                'kota' => $p->kota ?? '',
            ])
            ->values()
            ->all();

        $activeGurus = Guru::query()
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) = 'aktif'")
            ->orderBy('nama_guru')
            ->get(['id_guru', 'nama_guru'])
            ->map(fn (Guru $g) => [
                'id_guru' => (int) $g->id_guru,
                'nama_guru' => $g->nama_guru,
            ])
            ->values()
            ->all();

        return [
            'periodes' => $periodes,
            'jurusans' => $jurusans,
            'accounts' => $accounts,
            'companies' => $companies,
            'activeGurus' => $activeGurus,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storePeriode(array $data, ?User $admin): PeriodePkl
    {
        return DB::transaction(function () use ($data, $admin) {
            $activate = (bool) ($data['is_active'] ?? false);
            if ($activate) {
                PeriodePkl::query()->update(['is_active' => false]);
            }

            $periode = PeriodePkl::create([
                'nama_periode' => trim((string) $data['nama_periode']),
                'tahun_ajaran' => trim((string) $data['tahun_ajaran']),
                'semester' => trim((string) $data['semester']),
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'is_active' => $activate,
            ]);

            $this->activityLogger->log(
                $admin,
                "Periode PKL baru ditambahkan: {$periode->nama_periode}.",
                "{$periode->tahun_ajaran} • Master Periode"
            );

            return $periode;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePeriode(PeriodePkl $periode, array $data, ?User $admin): PeriodePkl
    {
        return DB::transaction(function () use ($periode, $data, $admin) {
            $activate = (bool) ($data['is_active'] ?? $periode->is_active);
            if ($activate) {
                PeriodePkl::query()->where('id_periode', '!=', $periode->id_periode)->update(['is_active' => false]);
            }

            $periode->update([
                'nama_periode' => trim((string) $data['nama_periode']),
                'tahun_ajaran' => trim((string) $data['tahun_ajaran']),
                'semester' => trim((string) $data['semester']),
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'is_active' => $activate,
            ]);

            $this->activityLogger->log(
                $admin,
                "Periode PKL diperbarui: {$periode->nama_periode}.",
                "{$periode->tahun_ajaran} • Master Periode"
            );

            return $periode;
        });
    }

    public function activatePeriode(PeriodePkl $periode, ?User $admin): void
    {
        DB::transaction(function () use ($periode, $admin) {
            PeriodePkl::query()->update(['is_active' => false]);
            $periode->update(['is_active' => true]);

            $this->activityLogger->log(
                $admin,
                "Periode PKL aktif dialihkan ke {$periode->nama_periode}.",
                "{$periode->tahun_ajaran} • Master Periode"
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeJurusan(array $data, ?User $admin): Jurusan
    {
        $jurusan = Jurusan::create([
            'kode_jurusan' => strtoupper(trim((string) $data['kode_jurusan'])),
            'nama_jurusan' => trim((string) $data['nama_jurusan']),
            'bidang_keahlian' => trim((string) ($data['bidang_keahlian'] ?? '')) ?: null,
            'program_keahlian' => trim((string) ($data['program_keahlian'] ?? '')) ?: null,
        ]);

        $this->activityLogger->log(
            $admin,
            "Jurusan baru ditambahkan: {$jurusan->kode_jurusan} — {$jurusan->nama_jurusan}.",
            'Master Jurusan'
        );

        return $jurusan;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateJurusan(Jurusan $jurusan, array $data, ?User $admin): Jurusan
    {
        $jurusan->update([
            'kode_jurusan' => strtoupper(trim((string) $data['kode_jurusan'])),
            'nama_jurusan' => trim((string) $data['nama_jurusan']),
            'bidang_keahlian' => trim((string) ($data['bidang_keahlian'] ?? '')) ?: null,
            'program_keahlian' => trim((string) ($data['program_keahlian'] ?? '')) ?: null,
        ]);

        $this->activityLogger->log(
            $admin,
            "Data jurusan diperbarui: {$jurusan->kode_jurusan}.",
            "{$jurusan->nama_jurusan} • Master Jurusan"
        );

        return $jurusan;
    }

    /**
     * Mereset password akun siswa/guru/kaprodi tanpa memerlukan email.
     *
     * @return array{username: string, nama: string, password_baru: string}
     */
    public function resetUserPassword(User $target, ?string $customPassword, ?User $admin): array
    {
        $target->loadMissing(['roles', 'siswa', 'guru']);

        if ($target->hasRole('admin')) {
            throw ValidationException::withMessages([
                'user' => 'Gunakan halaman Profil Admin untuk mengubah password akun Administrator.',
            ]);
        }

        $isGuru = $target->hasRole('guru') || $target->hasRole('kaprodi');
        $defaultPwd = $isGuru
            ? BulkUploadPlacementCommitter::DEFAULT_TEACHER_PASSWORD
            : ($target->siswa?->nis ?: $target->username);

        $newPassword = trim((string) ($customPassword ?? '')) !== ''
            ? trim((string) $customPassword)
            : $defaultPwd;

        $target->update([
            'password' => Hash::make($newPassword),
        ]);

        $nama = $isGuru
            ? ($target->guru?->nama_guru ?? $target->username)
            : ($target->siswa?->nama_lengkap ?? $target->username);

        $this->activityLogger->log(
            $admin,
            "Password akun {$target->username} direset oleh Admin.",
            "{$nama} • Reset Password"
        );

        return [
            'username' => $target->username,
            'nama' => $nama,
            'password_baru' => $newPassword,
        ];
    }

    /**
     * Menambahkan 1 akun Guru Pembimbing / Kaprodi secara manual.
     *
     * @param  array<string, mixed>  $data
     * @return array{username: string, password_baru: string, nama: string}
     */
    public function createSingleGuru(array $data, ?User $admin): array
    {
        $passwordPlain = trim((string) ($data['password'] ?? '')) ?: BulkUploadPlacementCommitter::DEFAULT_TEACHER_PASSWORD;
        $roleName = ($data['role'] ?? 'guru') === 'kaprodi' ? 'kaprodi' : 'guru';

        return DB::transaction(function () use ($data, $passwordPlain, $roleName, $admin) {
            $role = Role::firstOrCreate(['role_name' => $roleName]);

            $user = User::create([
                'username' => trim((string) $data['username']),
                'password' => Hash::make($passwordPlain),
                'is_active' => true,
            ]);
            $user->roles()->attach($role->id_role);

            $guru = Guru::create([
                'id_user' => $user->id_user,
                'nomor_induk_kepegawaian' => trim((string) ($data['nip'] ?? '')) ?: null,
                'nama_guru' => trim((string) $data['nama_guru']),
                'jabatan' => trim((string) ($data['jabatan'] ?? '')) ?: ($roleName === 'kaprodi' ? 'Kepala Program Studi' : 'Guru Pembimbing'),
                'nomor_telepon' => trim((string) ($data['nomor_telepon'] ?? '')) ?: null,
                'id_jurusan' => ! empty($data['id_jurusan']) ? (int) $data['id_jurusan'] : null,
                'status' => 'aktif',
            ]);

            $this->activityLogger->log(
                $admin,
                "Akun {$roleName} baru dibuat: {$guru->nama_guru}.",
                "{$user->username} • Master Akun"
            );

            return [
                'username' => $user->username,
                'password_baru' => $passwordPlain,
                'nama' => $guru->nama_guru,
            ];
        });
    }

    /**
     * Menambahkan 1 akun Siswa secara manual (opsional langsung tempatkan ke perusahaan + guru).
     *
     * @param  array<string, mixed>  $data
     * @return array{username: string, password_baru: string, nama: string}
     */
    public function createSingleSiswa(array $data, ?User $admin): array
    {
        $nis = trim((string) $data['nis']);
        $username = trim((string) ($data['username'] ?? '')) ?: $nis;
        $passwordPlain = trim((string) ($data['password'] ?? '')) ?: $nis;

        return DB::transaction(function () use ($data, $nis, $username, $passwordPlain, $admin) {
            $roleSiswa = Role::firstOrCreate(['role_name' => 'siswa']);

            $user = User::create([
                'username' => $username,
                'password' => Hash::make($passwordPlain),
                'is_active' => true,
            ]);
            $user->roles()->attach($roleSiswa->id_role);

            $siswa = Siswa::create([
                'id_user' => $user->id_user,
                'nis' => $nis,
                'nama_lengkap' => trim((string) $data['nama_lengkap']),
                'kelas_siswa' => trim((string) $data['kelas_siswa']),
                'id_jurusan' => (int) $data['id_jurusan'],
                'status' => 'Aktif',
            ]);

            // Opsional: langsung bentuk penempatan PKL aktif bila perusahaan & guru pembimbing diisi
            if (! empty($data['id_perusahaan']) && ! empty($data['id_guru'])) {
                $periode = PeriodePkl::query()->where('is_active', true)->orderByDesc('id_periode')->first()
                    ?? PeriodePkl::query()->orderByDesc('id_periode')->first();

                if ($periode) {
                    $praPkl = PraPkl::create([
                        'id_siswa' => $siswa->id_siswa,
                        'id_periode' => $periode->id_periode,
                        'status_approval' => 'approved',
                        'approved_at' => now(),
                        'catatan' => 'Penempatan manual melalui Master Akun Admin.',
                    ]);

                    $pengajuan = PengajuanPerusahaan::create([
                        'id_prapkl' => $praPkl->id_prapkl,
                        'id_perusahaan' => (int) $data['id_perusahaan'],
                        'status_approval' => 'approved',
                        'catatan' => 'Penempatan manual melalui Master Akun Admin.',
                        'tanggal_pengajuan' => now()->toDateString(),
                        'tanggal_respon' => now()->toDateString(),
                    ]);

                    Pkl::create([
                        'id_pengajuan' => $pengajuan->id_pengajuan,
                        'id_guru' => (int) $data['id_guru'],
                        'id_pembimbing' => null,
                        'status' => 'Aktif',
                        'tanggal_mulai' => $periode->tanggal_mulai,
                        'tanggal_selesai' => $periode->tanggal_selesai,
                    ]);
                }
            }

            $this->activityLogger->log(
                $admin,
                "Akun siswa baru dibuat: {$siswa->nama_lengkap} ({$siswa->nis}).",
                "{$user->username} • Master Akun"
            );

            return [
                'username' => $user->username,
                'password_baru' => $passwordPlain,
                'nama' => $siswa->nama_lengkap,
            ];
        });
    }
}
