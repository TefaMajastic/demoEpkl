<?php

namespace App\Services\Dudi;

use App\Models\PembimbingPerusahaan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Mengelola penerbitan, validasi, pencabutan (revoke) Magic Link WA,
 * PIN pribadi 6 digit Pembimbing DUDI, serta auto-binding mentor pada PKL perusahaan.
 */
class DudiAccessService
{
    public const DEFAULT_VALID_DAYS = 180;

    /**
     * Memastikan perusahaan memiliki minimal 1 record akun PembimbingPerusahaan (role `pembimbing_dudi`)
     * agar Magic Link dapat langsung dibuat bahkan untuk perusahaan hasil Bulk Upload.
     */
    public function ensureMentorForCompany(Perusahaan $perusahaan): PembimbingPerusahaan
    {
        $existing = PembimbingPerusahaan::with('user')
            ->where('id_perusahaan', $perusahaan->id_perusahaan)
            ->orderBy('id_pembimbing')
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($perusahaan) {
            $roleDudi = Role::firstOrCreate(['role_name' => 'pembimbing_dudi']);

            $slug = Str::slug($perusahaan->nama_perusahaan, '_');
            $base = 'dudi_' . substr($slug ?: (string) $perusahaan->id_perusahaan, 0, 28);
            $username = $base;
            $suffix = 2;
            while (User::where('username', $username)->exists()) {
                $username = substr($base, 0, 24) . '_' . $suffix;
                $suffix++;
            }

            $user = User::create([
                'username' => $username,
                'password' => Hash::make(Str::random(24)),
                'is_active' => true,
            ]);
            $user->roles()->attach($roleDudi->id_role);

            return PembimbingPerusahaan::create([
                'id_user' => $user->id_user,
                'id_perusahaan' => $perusahaan->id_perusahaan,
                'nama_pembimbing' => 'Pembimbing ' . Str::limit($perusahaan->nama_perusahaan, 60, ''),
                'jabatan' => 'Pembimbing Industri',
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Menerbitkan Magic Link baru (otomatis menggantikan & mencabut link lama).
     *
     * @return array{url: string, token: string, expires_at: string, mentor: PembimbingPerusahaan}
     */
    public function issueMagicLink(Perusahaan $perusahaan, int $validDays = self::DEFAULT_VALID_DAYS): array
    {
        $mentor = $this->ensureMentorForCompany($perusahaan);
        $plainToken = bin2hex(random_bytes(32));
        $expiresAt = now()->addDays(max(1, $validDays));

        $mentor->update([
            'access_token_hash' => hash('sha256', $plainToken),
            'access_token_expires_at' => $expiresAt,
        ]);

        if ($mentor->user && ! $mentor->user->is_active) {
            $mentor->user->update(['is_active' => true]);
        }

        return [
            'url' => url("/dudi/masuk/{$plainToken}"),
            'token' => $plainToken,
            'expires_at' => $expiresAt->format('d M Y'),
            'mentor' => $mentor->fresh(['user', 'perusahaan']),
        ];
    }

    public function revokeMagicLink(PembimbingPerusahaan $mentor): void
    {
        $mentor->update([
            'access_token_hash' => null,
            'access_token_expires_at' => null,
        ]);
    }

    public function resetPin(PembimbingPerusahaan $mentor): void
    {
        $mentor->update([
            'pin_hash' => null,
        ]);
    }

    public function resolveByPlainToken(string $plainToken): ?PembimbingPerusahaan
    {
        $clean = trim($plainToken);
        if (strlen($clean) < 32) {
            return null;
        }

        $mentor = PembimbingPerusahaan::with(['user', 'perusahaan'])
            ->where('access_token_hash', hash('sha256', $clean))
            ->first();

        if (! $mentor || ! $mentor->user || $mentor->user->is_active === false || $mentor->user->is_active === 0) {
            return null;
        }

        if ($mentor->access_token_expires_at && $mentor->access_token_expires_at->isPast()) {
            return null;
        }

        return $mentor;
    }

    /**
     * Menautkan otomatis siswa PKL pada perusahaan ini yang id_pembimbing-nya masih kosong (mis. dari Bulk Upload).
     */
    public function bindUnassignedPkls(PembimbingPerusahaan $mentor): int
    {
        return Pkl::query()
            ->whereNull('id_pembimbing')
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $mentor->id_perusahaan))
            ->update(['id_pembimbing' => $mentor->id_pembimbing]);
    }

    /**
     * Ringkasan status akses Magic Link perusahaan untuk ditampilkan di Portal Admin & Guru.
     *
     * @return array<string, mixed>
     */
    public function buildAccessSummary(Perusahaan $perusahaan): array
    {
        $mentor = PembimbingPerusahaan::with('user')
            ->where('id_perusahaan', $perusahaan->id_perusahaan)
            ->orderBy('id_pembimbing')
            ->first();

        return [
            'id_perusahaan' => (int) $perusahaan->id_perusahaan,
            'id_pembimbing' => $mentor?->id_pembimbing ? (int) $mentor->id_pembimbing : null,
            'nama_pembimbing' => $mentor?->nama_pembimbing ?? 'Belum diisi',
            'jabatan' => $mentor?->jabatan ?? '-',
            'username' => $mentor?->user?->username ?? '-',
            'has_active_link' => $mentor ? $mentor->hasActiveMagicLink() : false,
            'has_pin' => $mentor ? $mentor->hasPin() : false,
            'expires_at' => $mentor?->access_token_expires_at?->timezone('Asia/Jakarta')->format('d M Y') ?? null,
            'last_accessed_at' => $mentor?->last_accessed_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ($mentor?->last_accessed_at ? ' WIB' : '') ?: null,
            'last_accessed_ip' => $mentor?->last_accessed_ip,
        ];
    }
}
