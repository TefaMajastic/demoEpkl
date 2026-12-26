<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Http\Requests\Guru\KeputusanPraPklRequest;
use App\Models\File;
use App\Models\PengajuanPerusahaan;
use App\Models\PraPkl;
use App\Services\Guru\GuruPraPklService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PraPklController extends Controller
{
    public function __construct(private readonly GuruPraPklService $praPklService)
    {
    }

    /**
     * Endpoint GET: Menampilkan halaman daftar antrean Pra-PKL
     */
    public function antrean(Request $request)
    {
        $tahap = (int) $request->query('tahap', 1);
        $perPage = (int) $request->query('per_page', 10);
        $filters = [
            'status' => $request->query('status'),
            'kelas' => $request->query('kelas'),
            'angkatan' => $request->query('angkatan'),
            'search' => $request->query('search'),
            'tahap' => $tahap,
        ];

        $scopeJurusanId = $this->praPklService->resolveScopeJurusanId(Auth::user());
        $paginator = $this->praPklService
            ->buildFilteredQueueQuery($filters, $scopeJurusanId)
            ->orderBy('updated_at', 'desc')
            ->paginate($perPage);

        $data = $paginator->map(function ($item) use ($tahap) {
            $siswa = $tahap === 2 ? ($item->prapkl->siswa ?? null) : ($item->siswa ?? null);

            return [
                'id' => $tahap === 2 ? $item->id_pengajuan : $item->id_prapkl,
                'id_prapkl' => $item->id_prapkl,
                'profil_siswa' => [
                    'id_siswa' => $siswa->id_siswa ?? null,
                    'nama_lengkap' => $siswa->nama_lengkap ?? 'Tanpa Nama',
                    'jurusan' => $siswa?->jurusan?->nama_jurusan ?? 'Tanpa Jurusan',
                ],
                'waktu_submit' => $item->updated_at
                    ? $item->updated_at->copy()->locale('id')->diffForHumans()
                    : ($item->created_at ? $item->created_at->copy()->locale('id')->diffForHumans() : 'Baru saja'),
                'status_approval' => $item->status_approval,
                'tahap' => $tahap,
            ];
        });

        $user = Auth::user();
        $options = $this->praPklService->getFilterOptions($scopeJurusanId);
        $guruProfil = $this->praPklService->resolveGuruForUser($user);
        $defaultGuruId = ($user && ! $user->hasRole('kaprodi') && $guruProfil)
            ? (int) $guruProfil->id_guru
            : null;

        return Inertia::render('Guru/PraPkl/Antrean', [
            'filters' => [
                'status' => $filters['status'],
                'kelas' => $filters['kelas'],
                'angkatan' => $filters['angkatan'],
                'tahap' => $tahap,
                'per_page' => $perPage,
                'search' => $filters['search'],
                'kelas_options' => $options['kelas_options'],
                'angkatan_options' => $options['angkatan_options'],
            ],
            'guru_options' => $this->praPklService->getActiveGuruOptions($scopeJurusanId),
            'default_guru_id' => $defaultGuruId,
            'daftar_antrean' => [
                'data' => $data,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Endpoint GET: Memuat rincian berkas untuk accordion
     */
    public function berkas(Request $request, $id)
    {
        $tahap = (int) $request->query('tahap', 1);
        $this->praPklService->assertCanAccessItem((int) $id, $tahap, Auth::user());

        return response()->json([
            'berkas' => $this->praPklService->getBerkasForAccordion((int) $id, $tahap),
        ]);
    }

    /**
     * Endpoint GET: Mengambil payload pratinjau dokumen untuk panel split-screen review.
     * Jika diakses langsung melalui browser tanpa permintaan JSON, arahkan kembali ke halaman Antrean.
     */
    public function review(Request $request, $id)
    {
        $tahap = (int) $request->query('tahap', 1);
        $this->praPklService->assertCanAccessItem((int) $id, $tahap, Auth::user());

        if (! $request->expectsJson() && ! $request->header('X-Inertia')) {
            return redirect()->route('guru.prapkl.antrean', ['tahap' => $tahap]);
        }

        return response()->json(
            $this->praPklService->buildReviewPayload((int) $id, $tahap)
        );
    }

    /**
     * Endpoint POST: Aksi mengubah status (Disetujui/Ditolak) secara massal atau satuan
     */
    public function keputusan(KeputusanPraPklRequest $request)
    {
        $validated = $request->validated();
        $tahap = (int) $validated['tahap'];
        $user = Auth::user();
        foreach ($validated['id'] as $targetId) {
            $this->praPklService->assertCanAccessItem((int) $targetId, $tahap, $user);
        }

        $count = $this->praPklService->applyDecision(
            $validated['id'],
            $tahap,
            $validated['keputusan'],
            $validated['catatan'] ?? null,
            $user,
            isset($validated['id_guru']) ? (int) $validated['id_guru'] : null
        );

        return response()->json([
            'message' => 'Status keputusan berhasil diperbarui.',
            'berhasil_diupdate' => $count,
        ]);
    }

    /**
     * Endpoint POST: Unduh file terpilih sebagai arsip ZIP
     */
    public function unduhBerkas(Request $request)
    {
        $validated = $request->validate([
            'id_prapkl' => 'required|array',
            'id_prapkl.*' => 'integer|exists:prapkl,id_prapkl',
        ]);

        foreach ($validated['id_prapkl'] as $targetId) {
            $this->praPklService->assertCanAccessItem((int) $targetId, 1, Auth::user());
        }

        $files = File::where('reference_type', PraPkl::class)
            ->whereIn('reference_id', $validated['id_prapkl'])
            ->get();

        if ($files->isEmpty()) {
            return response()->json(['error' => 'Tidak ada berkas yang dapat diunduh.'], 404);
        }

        $praPkls = PraPkl::with('siswa')->whereIn('id_prapkl', $files->pluck('reference_id')->unique())->get()->keyBy('id_prapkl');
        $entries = $files->map(function (File $file) use ($praPkls) {
            $praPkl = $praPkls->get($file->reference_id);
            $namaSiswa = $praPkl?->siswa ? Str::slug($praPkl->siswa->nama_lengkap) : 'Siswa';

            return ['zipPath' => "{$namaSiswa}_{$file->ori_name}", 'file' => $file];
        });

        $archive = $this->praPklService->createZipArchive($entries);
        if (! $archive) {
            return response()->json(['error' => 'Gagal membuat arsip ZIP.'], 500);
        }

        return response()->streamDownload(function () use ($archive) {
            try {
                $stream = fopen($archive['path'], 'r');
                if ($stream !== false) {
                    fpassthru($stream);
                    fclose($stream);
                }
            } finally {
                @unlink($archive['path']);
            }
        }, $archive['name'], ['Content-Type' => 'application/zip']);
    }

    /**
     * Endpoint GET: Unduh berkas berdasarkan filter sebagai arsip ZIP
     */
    public function downloadBerkas(Request $request)
    {
        $status = $request->query('status');
        $kelas = $request->query('kelas');
        $angkatan = $request->query('angkatan');
        $tahap = (int) $request->query('tahap', 1);

        if (! $status && ! $kelas && ! $angkatan) {
            return abort(400, 'Minimal 1 filter harus aktif untuk mengunduh.');
        }

        $scopeJurusanId = $this->praPklService->resolveScopeJurusanId(Auth::user());
        $items = $this->praPklService->buildFilteredQueueQuery([
            'status' => $status,
            'kelas' => $kelas,
            'angkatan' => $angkatan,
            'search' => $request->query('search'),
            'tahap' => $tahap,
        ], $scopeJurusanId)->get();

        if ($items->isEmpty()) {
            return response()->json(['error' => 'Tidak ada berkas yang sesuai filter.'], 404);
        }

        $folderName = ($status ?: 'SemuaStatus') . '-' . ($kelas ?: 'SemuaKelas') . '-' . ($angkatan ?: 'SemuaAngkatan') . '-Fase' . $tahap;
        $referenceType = $tahap === 2 ? PengajuanPerusahaan::class : PraPkl::class;

        $entries = [];
        foreach ($items as $item) {
            $referenceId = $tahap === 2 ? $item->id_pengajuan : $item->id_prapkl;
            $siswa = $tahap === 2 ? ($item->prapkl->siswa ?? null) : ($item->siswa ?? null);
            $namaSiswa = $siswa ? Str::slug($siswa->nama_lengkap) : 'Siswa_Tanpa_Nama';

            $files = File::where('reference_type', $referenceType)
                ->where('reference_id', $referenceId)
                ->get();

            foreach ($files as $file) {
                $entries[] = [
                    'zipPath' => "{$folderName}/{$namaSiswa}/{$file->ori_name}",
                    'file' => $file,
                ];
            }
        }

        $archive = $this->praPklService->createZipArchive($entries);
        if (! $archive) {
            return response()->json(['error' => 'Gagal membuat arsip ZIP.'], 500);
        }

        return response()->streamDownload(function () use ($archive) {
            try {
                $stream = fopen($archive['path'], 'r');
                if ($stream !== false) {
                    fpassthru($stream);
                    fclose($stream);
                }
            } finally {
                @unlink($archive['path']);
            }
        }, $archive['name'], ['Content-Type' => 'application/zip']);
    }
}
