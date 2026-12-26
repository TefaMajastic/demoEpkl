<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Pkl;
use App\Models\Siswa;
use App\Services\AbsensiService;
use App\Support\InputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Menangani pengaturan awal PKL oleh siswa: penetapan jadwal hari kerja (1x terkunci)
 * serta pengajuan titik koordinat GPS perusahaan untuk dikonfirmasi Guru Pembimbing/DUDI.
 */
class SetupPklController extends Controller
{
    public function __construct(private readonly AbsensiService $absensiService)
    {
    }

    public function storeJadwalKerja(Request $request): RedirectResponse
    {
        $pkl = $this->resolveActivePklOrFail();

        if ($pkl->hasConfiguredWorkSchedule()) {
            throw ValidationException::withMessages([
                'hari_kerja' => 'Jadwal hari kerja awal sudah terkunci. Hubungi Guru Pembimbing atau Admin jika terjadi perubahan shift resmi.',
            ]);
        }

        $validated = $request->validate([
            'hari_kerja' => ['required', 'array', 'min:1', 'max:7'],
            'hari_kerja.*' => ['integer', 'between:1,7'],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_pulang' => ['nullable', 'date_format:H:i'],
        ], [
            'hari_kerja.required' => 'Pilih minimal satu hari kerja PKL.',
            'hari_kerja.min' => 'Pilih minimal satu hari kerja PKL.',
            'jam_masuk.date_format' => 'Format jam masuk harus HH:MM (mis. 08:00).',
            'jam_pulang.date_format' => 'Format jam pulang harus HH:MM (mis. 17:00).',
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

        return redirect()->route('dashboard')
            ->with('success', "Jadwal hari kerja ({$pkl->fresh()->formatWorkDaysLabel()}) berhasil disimpan dan dikunci.");
    }

    public function proposeKoordinat(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $siswa = $user ? Siswa::where('id_user', $user->id_user)->first() : null;
        $pkl = $this->resolveActivePklOrFail();
        $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;

        if (! $perusahaan) {
            throw ValidationException::withMessages([
                'koordinat' => 'Data perusahaan penempatan Anda belum ditemukan.',
            ]);
        }

        if ($perusahaan->latitude !== null && $perusahaan->longitude !== null) {
            throw ValidationException::withMessages([
                'koordinat' => 'Titik koordinat perusahaan ini sudah terkonfirmasi aktif. Hubungi Guru Pembimbing/Admin bila lokasi berpindah.',
            ]);
        }

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ], [
            'latitude.required' => 'Latitude lokasi wajib diisi atau diambil dari GPS.',
            'longitude.required' => 'Longitude lokasi wajib diisi atau diambil dari GPS.',
        ]);

        InputSanitizer::assertNonZeroCoordinates($validated['latitude'], $validated['longitude']);

        $perusahaan->update([
            'usulan_latitude' => round((float) $validated['latitude'], 8),
            'usulan_longitude' => round((float) $validated['longitude'], 8),
            'usulan_koordinat_status' => 'pending',
            'usulan_koordinat_by_siswa' => $siswa?->id_siswa,
            'usulan_koordinat_catatan' => null,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Usulan titik GPS perusahaan berhasil dikirim dan menunggu konfirmasi Guru Pembimbing.');
    }

    private function resolveActivePklOrFail(): Pkl
    {
        $pkl = $this->absensiService->resolveStudentActivePkl(Auth::user());
        if (! $pkl) {
            throw ValidationException::withMessages([
                'pkl' => 'Penempatan PKL aktif Anda tidak ditemukan.',
            ]);
        }

        return $pkl;
    }
}
