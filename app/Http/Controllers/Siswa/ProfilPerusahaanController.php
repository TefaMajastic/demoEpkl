<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\PengajuanPerusahaan;
use App\Models\Pkl;
use App\Models\Siswa;
use App\Services\Storage\S3UrlResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Class ProfilPerusahaanController
 *
 * Menampilkan profil perusahaan tempat PKL siswa secara Read-Only (UC-PRF-02).
 * Seluruh data diambil langsung dari relasi pkl, perusahaan, guru, & pembimbing_perusahaan.
 */
class ProfilPerusahaanController extends Controller
{
    public function __construct(private readonly S3UrlResolver $s3UrlResolver)
    {
    }

    /**
     * Mengambil konteks penempatan PKL aktif dan perusahaan siswa secara null-safe.
     *
     * @return array{pkl: ?Pkl, perusahaan: mixed, pengajuan: ?PengajuanPerusahaan}
     */
    private function getStudentPlacementContext(): array
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('siswa')) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return ['pkl' => null, 'perusahaan' => null, 'pengajuan' => null];
        }

        $pengajuan = PengajuanPerusahaan::with([
            'perusahaan.icon',
            'prapkl.periode',
            'pkl.guru',
            'pkl.pembimbingPerusahaan',
        ])
            ->whereHas('prapkl', function ($query) use ($siswa) {
                $query->where('id_siswa', $siswa->id_siswa);
            })
            ->where('status_approval', 'approved')
            ->latest('id_pengajuan')
            ->first();

        $pkl = $pengajuan?->pkl;
        $perusahaan = $pengajuan?->perusahaan;

        if (!$pkl || !$perusahaan) {
            $fallbackPkl = Pkl::with([
                'pengajuanPerusahaan.perusahaan.icon',
                'pengajuanPerusahaan.prapkl.periode',
                'guru',
                'pembimbingPerusahaan',
            ])
                ->whereHas('pengajuanPerusahaan.prapkl', function ($query) use ($siswa) {
                    $query->where('id_siswa', $siswa->id_siswa);
                })
                ->latest('id_pkl')
                ->first();

            $pkl = $pkl ?? $fallbackPkl;
            $perusahaan = $perusahaan ?? $fallbackPkl?->pengajuanPerusahaan?->perusahaan;
            $pengajuan = $pengajuan ?? $fallbackPkl?->pengajuanPerusahaan;
        }

        return [
            'pkl' => $pkl,
            'perusahaan' => $perusahaan,
            'pengajuan' => $pengajuan,
        ];
    }

    /**
     * Menghasilkan URL icon perusahaan yang kompatibel untuk disk 's3' (MinIO) maupun 'public'.
     */
    private function resolveFileUrl(?File $file): ?string
    {
        return $this->s3UrlResolver->resolveFileUrl($file);
    }

    /**
     * Memformat rentang waktu pelaksanaan PKL secara null-safe.
     */
    private function formatWaktuPkl(?Pkl $pkl, ?PengajuanPerusahaan $pengajuan): string
    {
        $mulai = $pkl?->tanggal_mulai ?? $pengajuan?->prapkl?->periode?->tanggal_mulai;
        $selesai = $pkl?->tanggal_selesai ?? $pengajuan?->prapkl?->periode?->tanggal_selesai;

        if ($mulai && $selesai) {
            return Carbon::parse($mulai)->format('d M Y') . ' - ' . Carbon::parse($selesai)->format('d M Y');
        }

        if ($mulai) {
            return 'Mulai ' . Carbon::parse($mulai)->format('d M Y');
        }

        return '-';
    }

    /**
     * Menyusun payload profil perusahaan Read-Only dari relasi resmi database.
     *
     * @return array<string, mixed>|null
     */
    private function formatPerusahaanPayload(array $context): ?array
    {
        $perusahaan = $context['perusahaan'];
        if (!$perusahaan) {
            return null;
        }

        $pkl = $context['pkl'];
        $pengajuan = $context['pengajuan'];

        return [
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'nama_industri' => $perusahaan->nama_perusahaan ?: '-',
            'bidang_usaha' => $perusahaan->bidang_usaha ?: '-',
            'alamat' => $perusahaan->alamat_perusahaan ?: '-',
            'kode_post' => $perusahaan->kode_pos ?: '-',
            'no_telp' => $perusahaan->nomor_telepon ?: '-',
            'waktu_pkl' => $this->formatWaktuPkl($pkl, $pengajuan),
            'nama_pemimpin' => $perusahaan->nama_pimpinan_perusahaan ?: '-',
            'nama_pembimbing_1' => $pkl?->pembimbingPerusahaan?->nama_pembimbing ?: 'Belum ditentukan',
            'nama_pembimbing_2' => $pkl?->guru?->nama_guru ?: 'Belum ditentukan',
            'email' => $perusahaan->email ?: '-',
            'website' => $perusahaan->website ?: '-',
            'icon_url' => $this->resolveFileUrl($perusahaan->icon),
        ];
    }

    /**
     * Menampilkan daftar profil perusahaan tempat PKL siswa (Read-Only).
     * Endpoint: GET /profile/perusahaan (name: profile.usaha.index)
     */
    public function index(): Response
    {
        $context = $this->getStudentPlacementContext();
        $formatted = $this->formatPerusahaanPayload($context);

        return Inertia::render('Student/Profile/Perusahaan/Index', [
            'perusahaanList' => $formatted ? [$formatted] : [],
        ]);
    }

    /**
     * Menampilkan rincian detail profil usaha/industri tempat PKL siswa (Read-Only).
     * Endpoint: GET /profile/perusahaan/show (name: profile.usaha.show)
     */
    public function show(): Response
    {
        $context = $this->getStudentPlacementContext();

        return Inertia::render('Student/Profile/Perusahaan/Show', [
            'perusahaan' => $this->formatPerusahaanPayload($context),
        ]);
    }
}
