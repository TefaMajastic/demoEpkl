<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PembimbingPerusahaan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Services\Dudi\DudiAccessService;
use App\Services\GuruBimbinganService;
use App\Support\InputSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mengelola konfirmasi titik GPS perusahaan yang diajukan siswa oleh Guru Pembimbing,
 * penyesuaian jadwal hari kerja siswa, serta penerbitan Magic Link akses cepat DUDI.
 */
class KoordinatController extends Controller
{
    public function __construct(
        private readonly GuruBimbinganService $bimbinganService,
        private readonly DudiAccessService $dudiAccessService,
    ) {
    }

    public function decide(Request $request, string $perusahaanId): RedirectResponse
    {
        if (! ctype_digit($perusahaanId)) {
            abort(404);
        }

        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $perusahaan = Perusahaan::findOrFail((int) $perusahaanId);

        $isAssignedGuru = Pkl::query()
            ->where('id_guru', $guru->id_guru)
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $perusahaan->id_perusahaan))
            ->exists();

        if (! $isAssignedGuru) {
            abort(403, 'Anda hanya dapat mengonfirmasi lokasi perusahaan tempat siswa bimbingan Anda.');
        }

        $validated = $request->validate([
            'keputusan' => ['required', 'in:approved,rejected'],
            'catatan' => ['nullable', 'string', 'max:300'],
        ]);

        if ($validated['keputusan'] === 'approved') {
            if ($perusahaan->usulan_latitude === null || $perusahaan->usulan_longitude === null) {
                return redirect()->route('guru.dashboard')
                    ->with('error', 'Usulan koordinat tidak ditemukan untuk perusahaan ini.');
            }

            $perusahaan->update([
                'latitude' => $perusahaan->usulan_latitude,
                'longitude' => $perusahaan->usulan_longitude,
                'usulan_koordinat_status' => 'approved',
                'usulan_koordinat_catatan' => null,
                'koordinat_confirmed_by_guru' => $guru->id_guru,
                'koordinat_confirmed_at' => now(),
            ]);

            return redirect()->route('guru.dashboard')
                ->with('success', "Titik GPS {$perusahaan->nama_perusahaan} berhasil dikonfirmasi dan aktif untuk geofencing presensi.");
        }

        $perusahaan->update([
            'usulan_koordinat_status' => 'rejected',
            'usulan_koordinat_catatan' => trim((string) ($validated['catatan'] ?? '')) ?: 'Titik koordinat tidak sesuai alamat kantor. Silakan ajukan ulang di lokasi.',
        ]);

        return redirect()->route('guru.dashboard')
            ->with('success', "Usulan GPS {$perusahaan->nama_perusahaan} ditolak agar siswa mengajukan ulang lokasi yang benar.");
    }

    public function updateJadwalSiswa(Request $request, string $id): RedirectResponse
    {
        if (! ctype_digit($id)) {
            abort(404);
        }

        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $pkl = $this->bimbinganService->getPklByIdWithRelations((int) $id);
        if (! $pkl) {
            abort(404);
        }

        if (! $this->bimbinganService->canAccessPkl($guru, $user, $pkl, true)) {
            abort(403, 'Hanya Guru Pembimbing siswa ini yang dapat memperbarui jadwal hari kerja.');
        }

        $validated = $request->validate([
            'hari_kerja' => ['required', 'array', 'min:1', 'max:7'],
            'hari_kerja.*' => ['integer', 'between:1,7'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i'],
        ]);

        InputSanitizer::assertValidWorkHours($validated['jam_masuk'] ?? null, $validated['jam_pulang'] ?? null);

        $days = array_values(array_unique(array_map('intval', $validated['hari_kerja'])));
        sort($days);

        $pkl->update([
            'hari_kerja' => $days,
            'jam_masuk_jadwal' => $validated['jam_masuk'] ?? null,
            'jam_pulang_jadwal' => $validated['jam_pulang'] ?? null,
            'jadwal_kerja_set_at' => now(),
        ]);

        return redirect()->route('guru.siswa.show', ['id' => $pkl->id_pkl])
            ->with('success', "Jadwal hari kerja siswa diperbarui menjadi {$pkl->fresh()->formatWorkDaysLabel()}.");
    }

    public function issueDudiLink(string $perusahaanId): JsonResponse
    {
        $perusahaan = $this->requireAssignedPerusahaan($perusahaanId);
        $issued = $this->dudiAccessService->issueMagicLink($perusahaan);

        return response()->json([
            'url' => $issued['url'],
            'expires_at' => $issued['expires_at'],
            'dudiAccess' => $this->dudiAccessService->buildAccessSummary($perusahaan),
        ]);
    }

    public function revokeDudiLink(string $perusahaanId): RedirectResponse
    {
        $perusahaan = $this->requireAssignedPerusahaan($perusahaanId);
        $mentor = PembimbingPerusahaan::where('id_perusahaan', $perusahaan->id_perusahaan)->orderBy('id_pembimbing')->first();
        if ($mentor) {
            $this->dudiAccessService->revokeMagicLink($mentor);
        }

        return redirect()->back()->with('success', 'Link akses DUDI berhasil dicabut.');
    }

    public function resetDudiPin(string $perusahaanId): RedirectResponse
    {
        $perusahaan = $this->requireAssignedPerusahaan($perusahaanId);
        $mentor = PembimbingPerusahaan::where('id_perusahaan', $perusahaan->id_perusahaan)->orderBy('id_pembimbing')->first();
        if ($mentor) {
            $this->dudiAccessService->resetPin($mentor);
        }

        return redirect()->back()->with('success', 'PIN Pembimbing DUDI berhasil direset.');
    }

    private function requireAssignedPerusahaan(string $perusahaanId): Perusahaan
    {
        if (! ctype_digit($perusahaanId)) {
            abort(404);
        }

        $user = Auth::user();
        $guru = $this->bimbinganService->resolveCurrentGuru($user);
        if (! $guru) {
            abort(403, 'Profil guru pembimbing tidak ditemukan.');
        }

        $perusahaan = Perusahaan::findOrFail((int) $perusahaanId);
        $isAssigned = Pkl::query()
            ->where('id_guru', $guru->id_guru)
            ->whereHas('pengajuanPerusahaan', fn ($q) => $q->where('id_perusahaan', $perusahaan->id_perusahaan))
            ->exists();

        if (! $isAssigned) {
            abort(403, 'Anda hanya dapat menerbitkan akses DUDI untuk perusahaan siswa bimbingan Anda.');
        }

        return $perusahaan;
    }
}
