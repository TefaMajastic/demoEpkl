<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\StoreAbsensiFotoRequest;
use App\Http\Requests\Siswa\StoreIzinSakitRequest;
use App\Models\Absensi;
use App\Services\AbsensiService;
use App\Services\Siswa\SiswaAbsensiMutationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mengelola Presensi Check-In (UC-ABS-01), Check-Out (UC-ABS-02),
 * Pengajuan & Pengajuan Ulang Izin/Sakit (UC-ABS-03), dan Rekapitulasi Kehadiran (UC-ABS-04).
 */
class AbsensiController extends Controller
{
    public function __construct(
        private readonly AbsensiService $absensiService,
        private readonly SiswaAbsensiMutationService $mutationService,
    ) {
    }

    public function index(Request $request): Response
    {
        $pkl = $this->absensiService->resolveStudentActivePkl(Auth::user());
        $riwayatAbsensi = [];
        $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulanIndo = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if ($pkl) {
            $records = Absensi::with(['files'])
                ->where('id_pkl', $pkl->id_pkl)
                ->orderBy('tanggal', 'desc')
                ->orderBy('id_absensi', 'desc')
                ->get();

            $riwayatAbsensi = $records->map(function (Absensi $item) use ($hariIndo, $bulanIndo) {
                $tanggalFormatted = '-';
                $tanggalRaw = null;

                if ($item->tanggal) {
                    $c = Carbon::parse($item->tanggal);
                    $tanggalRaw = $c->toDateString();
                    $tanggalFormatted = ($hariIndo[$c->dayOfWeek] ?? '') . ", {$c->day} " . ($bulanIndo[$c->month] ?? '') . " {$c->year}";
                }

                $split = $this->absensiService->splitAbsensiFiles($item->files);
                $fotoDatangUrl = $this->absensiService->resolveFileUrl($split['foto_datang']);
                $fotoPulangUrl = $this->absensiService->resolveFileUrl($split['foto_pulang']);
                $dokumenIzinUrl = $this->absensiService->resolveFileUrl($split['surat_izin']->first());

                return [
                    'id_absensi' => $item->id_absensi,
                    'tanggal' => $tanggalFormatted,
                    'tanggal_raw' => $tanggalRaw,
                    'jam_datang' => $item->jam_datang ? substr($item->jam_datang, 0, 5) : '-',
                    'jam_pulang' => $item->jam_pulang ? substr($item->jam_pulang, 0, 5) : '-',
                    'paraf_datang' => 'Otomatis',
                    'paraf_pulang' => 'Otomatis',
                    'foto' => $fotoDatangUrl ?? $dokumenIzinUrl,
                    'foto_datang' => $fotoDatangUrl,
                    'foto_pulang' => $fotoPulangUrl,
                    'dokumen_izin' => $dokumenIzinUrl,
                    'paraf_pembimbing' => null,
                    'status' => trim((string) ($item->status ?? 'Masuk')),
                    'keterangan' => $item->keterangan,
                    'status_approval' => $item->status_approval_izin_sakit,
                ];
            })->toArray();
        }

        return Inertia::render('Student/Absensi/Index', [
            'riwayatAbsensi' => $riwayatAbsensi,
        ]);
    }

    public function checkIn(StoreAbsensiFotoRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $message = $this->mutationService->recordCheckIn(
                Auth::user(),
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                $request->file('foto')
            );

            return redirect()->route('kehadiran.index')->with('success', $message);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal mencatat Check-In: ' . $e->getMessage()]);
        }
    }

    public function checkOut(StoreAbsensiFotoRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $message = $this->mutationService->recordCheckOut(
                Auth::user(),
                (float) $validated['latitude'],
                (float) $validated['longitude'],
                $request->file('foto')
            );

            return redirect()->route('kehadiran.index')->with('success', $message);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal mencatat Check-Out: ' . $e->getMessage()]);
        }
    }

    public function createIzin(): Response
    {
        $this->ensureStudentRole();

        return Inertia::render('Student/Kehadiran/FormPengajuan', ['type' => 'izin']);
    }

    public function createSakit(): Response
    {
        $this->ensureStudentRole();

        return Inertia::render('Student/Kehadiran/FormPengajuan', ['type' => 'sakit']);
    }

    public function storeIzinSakit(StoreIzinSakitRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $message = $this->mutationService->submitIzinSakit(
                Auth::user(),
                $validated['type'],
                $validated['tanggal_mulai'],
                $validated['tanggal_selesai'],
                $validated['deskripsi'],
                $request->file('dokumen', [])
            );

            return redirect()->route('kehadiran.index')->with('success', $message);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => 'Gagal memproses pengajuan: ' . $e->getMessage()]);
        }
    }

    private function ensureStudentRole(): void
    {
        $user = Auth::user();
        if (! $user || ! $user->hasRole('siswa')) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
        }
    }
}
