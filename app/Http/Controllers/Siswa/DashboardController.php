<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\PengajuanPerusahaan;
use App\Models\Siswa;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class DashboardController
 *
 * Mengelola fungsionalitas Dashboard Utama Siswa (Fitur DSH-01).
 * Menyediakan ringkasan penempatan PKL, profil siswa, mentor lapangan resmi
 * dari tabel pkl, serta koordinat peta kantor melalui Inertia props.
 */
class DashboardController extends Controller
{
    /**
     * Menampilkan halaman dashboard utama siswa melalui Inertia dengan props terisi langsung.
     * Rute ini dilindungi oleh middleware auth dan pkl.ready.
     */
    public function index(): Response
    {
        $user = Auth::user();
        $siswa = $user ? Siswa::with('jurusan')->where('id_user', $user->id_user)->first() : null;

        $dataSiswa = [
            'id_siswa' => $siswa?->id_siswa,
            'nama_lengkap' => $siswa?->nama_lengkap ?? $user?->username ?? 'Siswa',
            'nis' => $siswa?->nis ?? '-',
            'kelas' => $siswa?->kelas_siswa ?? '-',
            'jurusan' => $siswa?->jurusan?->nama_jurusan ?? '-',
        ];

        $pengajuan = null;
        if ($siswa) {
            $pengajuan = PengajuanPerusahaan::with([
                'perusahaan',
                'pkl.pembimbingPerusahaan',
                'pkl.guru',
            ])
                ->whereHas('prapkl', function ($query) use ($siswa) {
                    $query->where('id_siswa', $siswa->id_siswa);
                })
                ->where('status_approval', 'approved')
                ->latest('id_pengajuan')
                ->first();
        }

        if (!$pengajuan || !$pengajuan->perusahaan) {
            return Inertia::render('Student/Dashboard', [
                'dashboardData' => [
                    'has_penempatan' => false,
                    'siswa' => $dataSiswa,
                    'perusahaan' => null,
                    'mentor' => null,
                    'periode' => null,
                ],
            ]);
        }

        $perusahaan = $pengajuan->perusahaan;
        $latitude = $perusahaan->latitude !== null ? (float) $perusahaan->latitude : null;
        $longitude = $perusahaan->longitude !== null ? (float) $perusahaan->longitude : null;

        $googleMapsUrl = null;
        $mapEmbedUrl = null;
        if ($latitude !== null && $longitude !== null) {
            $googleMapsUrl = "https://www.google.com/maps?q={$latitude},{$longitude}";
            $mapEmbedUrl = "https://maps.google.com/maps?q={$latitude},{$longitude}&hl=id&z=15&output=embed";
        } elseif (!empty($perusahaan->nama_perusahaan)) {
            $query = urlencode($perusahaan->nama_perusahaan . ' ' . ($perusahaan->alamat_perusahaan ?? ''));
            $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . $query;
            $mapEmbedUrl = 'https://maps.google.com/maps?q=' . $query . '&hl=id&z=15&output=embed';
        }

        // Mentor diambil ketat dari penugasan resmi di tabel pkl (id_pembimbing),
        // tanpa fallback mengambil pembimbing pertama perusahaan agar tidak salah mentor.
        $pkl = $pengajuan->pkl;
        $pembimbing = $pkl?->pembimbingPerusahaan;

        return Inertia::render('Student/Dashboard', [
            'dashboardData' => [
                'has_penempatan' => true,
                'siswa' => $dataSiswa,
                'perusahaan' => [
                    'id_perusahaan' => $perusahaan->id_perusahaan,
                    'nama' => $perusahaan->nama_perusahaan,
                    'bidang_usaha' => $perusahaan->bidang_usaha ?? 'Industri Mitra',
                    'alamat' => $perusahaan->alamat_perusahaan ?? 'Alamat kantor belum tersedia',
                    'nomor_telepon' => $perusahaan->nomor_telepon ?? null,
                    'email' => $perusahaan->email ?? null,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'google_maps_url' => $googleMapsUrl,
                    'map_embed_url' => $mapEmbedUrl,
                    'koordinat_usulan' => [
                        'has_confirmed_coords' => $latitude !== null && $longitude !== null,
                        'status' => $perusahaan->usulan_koordinat_status,
                        'latitude' => $perusahaan->usulan_latitude !== null ? (float) $perusahaan->usulan_latitude : null,
                        'longitude' => $perusahaan->usulan_longitude !== null ? (float) $perusahaan->usulan_longitude : null,
                        'catatan' => $perusahaan->usulan_koordinat_catatan,
                    ],
                ],
                'jadwal_kerja' => [
                    'is_configured' => $pkl ? $pkl->hasConfiguredWorkSchedule() : false,
                    'hari_kerja' => $pkl ? $pkl->getEffectiveWorkDays() : \App\Models\Pkl::DEFAULT_WORK_DAYS,
                    'hari_kerja_label' => $pkl ? $pkl->formatWorkDaysLabel() : 'Senin–Jumat',
                    'jam_masuk' => $pkl?->jam_masuk_jadwal,
                    'jam_pulang' => $pkl?->jam_pulang_jadwal,
                ],
                'mentor' => [
                    'nama' => $pembimbing?->nama_pembimbing ?? 'Belum ditentukan',
                    'jabatan' => $pembimbing?->jabatan ?? null,
                    'nomor_telepon' => $pembimbing?->nomor_telepon ?? null,
                    'is_assigned' => $pembimbing !== null,
                ],
                'periode' => [
                    'tanggal_mulai' => $pkl?->tanggal_mulai?->format('d M Y') ?? null,
                    'tanggal_selesai' => $pkl?->tanggal_selesai?->format('d M Y') ?? null,
                    'status' => $pkl?->status ?? 'Aktif',
                ],
            ],
        ]);
    }
}
