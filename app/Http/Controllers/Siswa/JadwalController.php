<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Services\JadwalStorageService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Menampilkan jadwal kegiatan PKL kepada siswa secara read-only.
 */
class JadwalController extends Controller
{
    public function kegiatan(JadwalStorageService $jadwalStorage): Response
    {
        $jadwal = $jadwalStorage->getKegiatan();

        return Inertia::render('Student/Jadwal/Jkegiatan', [
            'tahunAjaran' => (string) ($jadwal['tahun_ajaran'] ?? $jadwalStorage->resolveDefaultTahunAjaran()),
            'jadwalItems' => array_values($jadwal['items'] ?? []),
            'catatanItems' => array_values($jadwal['catatan'] ?? []),
        ]);
    }

    public function pembekalan(JadwalStorageService $jadwalStorage): Response
    {
        $jadwal = $jadwalStorage->getPembekalan();

        return Inertia::render('Student/Jadwal/Jpembekalan', [
            'tahunAjaran' => (string) ($jadwal['tahun_ajaran'] ?? $jadwalStorage->resolveDefaultTahunAjaran()),
            'jadwalPembekalan' => array_values($jadwal['items'] ?? []),
        ]);
    }
}
