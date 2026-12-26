<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\PilihPerusahaanRequest;
use App\Http\Requests\Siswa\UploadBerkasAwalRequest;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Services\Siswa\SiswaPraPklService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class PraPklController extends Controller
{
    public function __construct(private readonly SiswaPraPklService $praPklService)
    {
    }

    public function index()
    {
        $data = $this->praPklService->getValidasiDataArray(Auth::user());
        if (isset($data['error'])) {
            return Inertia::render('PraPkl/Validasi', ['error' => $data['error']]);
        }

        if ($data['step_aktif'] === 5) {
            $periodeAktif = PeriodePkl::where('is_active', true)->first();
            if ($periodeAktif && $periodeAktif->tanggal_mulai) {
                $tanggalMulai = Carbon::parse($periodeAktif->tanggal_mulai);
                if (Carbon::now()->startOfDay()->gte($tanggalMulai->startOfDay())) {
                    return redirect()->route('dashboard');
                }
            }
        }

        $data['batasan_upload'] = [
            'maksimal_file' => 2,
            'maksimal_ukuran_mb' => 2,
            'tipe_diizinkan' => ['application/pdf', 'image/jpeg', 'image/png'],
        ];

        return Inertia::render('PraPkl/Validasi', $data);
    }

    public function getValidasiDokumen()
    {
        $data = $this->praPklService->getValidasiDataArray(Auth::user());
        if (isset($data['error'])) {
            return response()->json(['error' => $data['error']], 404);
        }

        return response()->json($data);
    }

    public function uploadBerkasAwal(UploadBerkasAwalRequest $request)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $result = $this->praPklService->uploadBerkasAwal($user, $request->file('dokumen_pendukung'));

        return response()->json($result['payload'], $result['status']);
    }

    public function hapusBerkas($id_file)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $result = $this->praPklService->hapusBerkas($user, $id_file);

        return response()->json($result['payload'], $result['status']);
    }

    public function getDaftarPerusahaan()
    {
        return response()->json($this->praPklService->getDaftarPerusahaan());
    }

    public function getDetailPerusahaan($id)
    {
        $perusahaan = Perusahaan::where('id_perusahaan', $id)->where('is_active', true)->first();
        if (! $perusahaan) {
            return response()->json(['error' => 'Perusahaan tidak ditemukan atau tidak aktif.'], 404);
        }

        $alamatLengkap = $perusahaan->alamat_perusahaan ?? 'Alamat tidak tersedia';
        if ($perusahaan->kode_pos) {
            $alamatLengkap .= ' ' . $perusahaan->kode_pos;
        }

        return response()->json([
            'id_perusahaan' => $perusahaan->id_perusahaan,
            'nama_perusahaan' => $perusahaan->nama_perusahaan,
            'bidang_usaha' => $perusahaan->bidang_usaha ?? 'Lainnya',
            'deskripsi' => $perusahaan->deskripsi,
            'alamat_lengkap' => $alamatLengkap,
            'lokasi_map' => [
                'latitude' => $perusahaan->latitude,
                'longitude' => $perusahaan->longitude,
            ],
            'benefit' => $perusahaan->benefit ?? [],
            'keahlian' => $perusahaan->keahlian ?? [],
            'kontak' => [
                'email' => $perusahaan->email,
                'telepon' => $perusahaan->nomor_telepon,
            ],
        ]);
    }

    public function pilihPerusahaan(PilihPerusahaanRequest $request)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $result = $this->praPklService->pilihPerusahaan($user, (int) $request->validated('id_perusahaan'));

        return response()->json($result['payload'], $result['status']);
    }

    public function getValidasiLanjutan()
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $result = $this->praPklService->getValidasiLanjutan($user);

        return response()->json($result['payload'], $result['status']);
    }

    public function uploadBerkasLanjutan(UploadBerkasAwalRequest $request)
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $result = $this->praPklService->uploadBerkasLanjutan($user, $request->file('dokumen_pendukung'));

        return response()->json($result['payload'], $result['status']);
    }

    public function getStatusPenempatan()
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $result = $this->praPklService->getStatusPenempatan($user);

        return response()->json($result['payload'], $result['status']);
    }
}
