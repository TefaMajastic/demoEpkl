<?php

namespace App\Services\Guru;

use App\Models\File;
use App\Models\Guru;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Pkl;
use App\Models\PraPkl;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Storage\S3UrlResolver;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Service terfokus untuk antrean verifikasi Pra-PKL Guru & Kaprodi per jurusan, pratinjau berkas S3,
 * pencatatan keputusan approval, serta pembungkusan arsip ZIP.
 */
class GuruPraPklService
{
    public function __construct(private readonly S3UrlResolver $s3UrlResolver)
    {
    }

    public function resolveGuruForUser(?User $user): ?Guru
    {
        return $user ? Guru::where('id_user', $user->id_user)->first() : null;
    }

    /**
     * Daftar guru pembimbing aktif yang tersedia untuk ditetapkan saat ACC Tahap 2.
     *
     * @return array<int, array{id_guru: int, nama_guru: string, nip: string, jurusan: string}>
     */
    public function getActiveGuruOptions(?int $scopeJurusanId): array
    {
        $baseQuery = Guru::with('jurusan')
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) = 'aktif'")
            ->orderBy('nama_guru');

        $gurus = $scopeJurusanId
            ? (clone $baseQuery)->where('id_jurusan', $scopeJurusanId)->get()
            : collect();

        if ($gurus->isEmpty()) {
            $gurus = $baseQuery->get();
        }

        return $gurus->map(fn (Guru $g) => [
            'id_guru' => (int) $g->id_guru,
            'nama_guru' => $g->nama_guru,
            'nip' => $g->nip ?? '-',
            'jurusan' => $g->jurusan?->nama_jurusan ?? '-',
        ])->values()->all();
    }

    public function resolveScopeJurusanId(?User $user): ?int
    {
        $guru = $user ? Guru::where('id_user', $user->id_user)->first() : null;

        return $guru?->id_jurusan ? (int) $guru->id_jurusan : null;
    }

    public function assertCanAccessItem(int $id, int $tahap, ?User $user): void
    {
        $scopeJurusanId = $this->resolveScopeJurusanId($user);
        if ($scopeJurusanId === null) {
            return;
        }

        $siswaJurusanId = $tahap === 2
            ? PengajuanPerusahaan::with('prapkl.siswa')->find($id)?->prapkl?->siswa?->id_jurusan
            : PraPkl::with('siswa')->find($id)?->siswa?->id_jurusan;

        if ($siswaJurusanId !== null && (int) $siswaJurusanId !== $scopeJurusanId) {
            abort(403, 'Anda hanya berwenang memproses verifikasi Pra-PKL siswa pada jurusan Anda.');
        }
    }

    /**
     * Membangun query antrean Pra-PKL Tahap 1 atau Tahap 2 lengkap dengan filter status/kelas/angkatan/search.
     *
     * @param  array{status?: ?string, kelas?: ?string, angkatan?: ?string, search?: ?string, tahap?: int}  $filters
     */
    public function buildFilteredQueueQuery(array $filters, ?int $scopeJurusanId): Builder
    {
        $tahap = (int) ($filters['tahap'] ?? 1);
        $status = $filters['status'] ?? null;
        $kelas = $filters['kelas'] ?? null;
        $angkatan = $filters['angkatan'] ?? null;
        $search = $filters['search'] ?? null;

        $siswaRelation = $tahap === 2 ? 'prapkl.siswa' : 'siswa';

        $query = $tahap === 2
            ? PengajuanPerusahaan::with(['prapkl.siswa.jurusan'])->whereNotNull('status_approval')
            : PraPkl::with(['siswa.jurusan'])->whereNotNull('status_approval');

        if ($scopeJurusanId) {
            $query->whereHas($siswaRelation, fn (Builder $q) => $q->where('id_jurusan', $scopeJurusanId));
        }

        if ($status) {
            $query->where('status_approval', $status);
        }

        if ($kelas) {
            $query->whereHas($siswaRelation, fn (Builder $q) => $q->where('kelas_siswa', $kelas));
        }

        if ($angkatan) {
            $query->whereHas($siswaRelation, fn (Builder $q) => $q->whereYear('created_at', $angkatan));
        }

        if ($search) {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->whereHas($siswaRelation, fn (Builder $q) => $q->where('nama_lengkap', $likeOp, '%' . $search . '%'));
        }

        return $query;
    }

    /**
     * @return array{kelas_options: Collection<int, string>, angkatan_options: Collection<int, int>}
     */
    public function getFilterOptions(?int $scopeJurusanId): array
    {
        $kelasOptions = Siswa::select('kelas_siswa')
            ->when($scopeJurusanId, fn (Builder $q) => $q->where('id_jurusan', $scopeJurusanId))
            ->whereNotNull('kelas_siswa')
            ->where('kelas_siswa', '!=', '')
            ->distinct()
            ->orderBy('kelas_siswa', 'asc')
            ->pluck('kelas_siswa')
            ->values();

        $angkatanOptions = Siswa::when($scopeJurusanId, fn (Builder $q) => $q->where('id_jurusan', $scopeJurusanId))
            ->whereNotNull('created_at')
            ->pluck('created_at')
            ->map(fn ($dt) => Carbon::parse($dt)->year)
            ->unique()
            ->sortDesc()
            ->values();

        return [
            'kelas_options' => $kelasOptions,
            'angkatan_options' => $angkatanOptions,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getBerkasForAccordion(int $id, int $tahap): Collection
    {
        $referenceType = $tahap === 2 ? PengajuanPerusahaan::class : PraPkl::class;
        $parent = $tahap === 2 ? PengajuanPerusahaan::find($id) : PraPkl::find($id);

        $statusLabel = 'Menunggu';
        if ($parent) {
            $statusLabel = match ($parent->status_approval) {
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                default => 'Menunggu',
            };
        }

        $tahapName = $tahap === 2 ? 'Tahap 2' : 'Tahap 1';

        return File::where('reference_type', $referenceType)
            ->where('reference_id', $id)
            ->take(2)
            ->get()
            ->map(fn (File $file) => [
                'id_file' => $file->id_file,
                'nama_dokumen' => $file->ori_name,
                'tanggal_upload' => $file->created_at ? $file->created_at->format('Y-m-d') : null,
                'ukuran_file' => $this->formatFileSize((int) $file->size),
                'tahap' => $tahapName,
                'status' => $statusLabel,
                'url_file' => $this->s3UrlResolver->resolveFileUrl($file),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildReviewPayload(int $id, int $tahap): array
    {
        if ($tahap === 2) {
            $model = PengajuanPerusahaan::with(['prapkl.siswa.jurusan', 'dokumenSyarat', 'pkl', 'perusahaan'])->findOrFail($id);
            $siswa = $model->prapkl->siswa ?? null;
        } else {
            $model = PraPkl::with(['siswa.jurusan', 'dokumenSyarat'])->findOrFail($id);
            $siswa = $model->siswa ?? null;
        }

        $berkas = $model->dokumenSyarat->take(2)->map(function (File $file) {
            $ext = pathinfo($file->ori_name, PATHINFO_EXTENSION);
            $filename = pathinfo($file->ori_name, PATHINFO_FILENAME);

            return [
                'id_file' => $file->id_file,
                'nama_dokumen' => str_replace('_', ' ', $filename),
                'format' => ucfirst($ext),
                'ukuran_file' => $this->formatFileSize((int) $file->size),
                'tanggal_upload' => $file->created_at ? $file->created_at->format('Y-m-d') : null,
                'url_file' => $this->s3UrlResolver->resolveFileUrl($file),
            ];
        });

        return [
            'id_prapkl' => $model->getKey(),
            'tahap' => $tahap,
            'nama_perusahaan' => $tahap === 2 ? ($model->perusahaan?->nama_perusahaan ?? null) : null,
            'assigned_id_guru' => $tahap === 2 && $model->pkl?->id_guru ? (int) $model->pkl->id_guru : null,
            'profil_siswa' => [
                'nama_lengkap' => $siswa->nama_lengkap ?? 'Tanpa Nama',
                'jurusan' => $siswa?->jurusan?->nama_jurusan ?? 'Tanpa Jurusan',
                'waktu_submit' => $model->updated_at
                    ? $model->updated_at->copy()->locale('id')->diffForHumans()
                    : 'Baru saja',
            ],
            'catatan_sebelumnya' => $model->catatan,
            'berkas' => $berkas,
        ];
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function applyDecision(
        array $ids,
        int $tahap,
        string $keputusan,
        ?string $catatan,
        ?User $user,
        ?int $assignedGuruId = null
    ): int {
        $approverGuru = $this->resolveGuruForUser($user);
        $targetGuru = null;

        if ($tahap === 2 && $keputusan === 'approved') {
            $resolvedGuruId = $assignedGuruId;
            if ($resolvedGuruId === null && $user && ! $user->hasRole('kaprodi') && $approverGuru) {
                $resolvedGuruId = (int) $approverGuru->id_guru;
            }

            if ($resolvedGuruId === null) {
                throw ValidationException::withMessages([
                    'id_guru' => 'Pilih Guru Pembimbing Sekolah terlebih dahulu sebelum menyetujui penempatan PKL (Tahap 2).',
                ]);
            }

            $targetGuru = Guru::find($resolvedGuruId);
            if (! $targetGuru || strtolower(trim((string) ($targetGuru->status ?? 'aktif'))) !== 'aktif') {
                throw ValidationException::withMessages([
                    'id_guru' => 'Guru Pembimbing Sekolah yang dipilih harus berstatus aktif.',
                ]);
            }
        }

        return DB::transaction(function () use ($ids, $tahap, $keputusan, $catatan, $approverGuru, $targetGuru): int {
            foreach ($ids as $id) {
                $updateData = ['status_approval' => $keputusan];

                if ($keputusan === 'rejected') {
                    $updateData['catatan'] = $catatan;
                } elseif ($keputusan === 'approved') {
                    if ($approverGuru) {
                        $updateData['approved_by_kaprodi'] = $approverGuru->id_guru;
                    }
                    $updateData['catatan'] = null;
                }

                if ($tahap === 2) {
                    $updateData['tanggal_respon'] = now()->toDateString();
                    PengajuanPerusahaan::where('id_pengajuan', $id)->update($updateData);

                    if ($keputusan === 'approved' && $targetGuru) {
                        $pengajuan = PengajuanPerusahaan::with(['prapkl.periode', 'pkl'])->find($id);
                        if ($pengajuan) {
                            $periode = $pengajuan->prapkl?->periode
                                ?? PeriodePkl::query()->where('is_active', true)->orderByDesc('id_periode')->first();

                            if (! $pengajuan->pkl) {
                                Pkl::create([
                                    'id_pengajuan' => $pengajuan->id_pengajuan,
                                    'id_guru' => (int) $targetGuru->id_guru,
                                    'id_pembimbing' => null,
                                    'status' => 'aktif',
                                    'tanggal_mulai' => $periode?->tanggal_mulai ?? now()->toDateString(),
                                    'tanggal_selesai' => $periode?->tanggal_selesai ?? now()->addMonths(4)->toDateString(),
                                ]);
                            } elseif ((int) $pengajuan->pkl->id_guru !== (int) $targetGuru->id_guru) {
                                $pengajuan->pkl->update(['id_guru' => (int) $targetGuru->id_guru]);
                            }
                        }
                    }
                } else {
                    PraPkl::where('id_prapkl', $id)->update($updateData);
                }
            }

            return count($ids);
        });
    }

    /**
     * @param  iterable<int, array{zipPath: string, file: File}>  $entries
     */
    public function createZipArchive(iterable $entries): ?array
    {
        $zip = new ZipArchive;
        $zipFileName = 'berkas_prapkl_' . time() . '_' . Str::random(6) . '.zip';
        $zipFilePath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $zipFileName;

        if ($zip->open($zipFilePath, ZipArchive::CREATE) !== true) {
            return null;
        }

        foreach ($entries as $entry) {
            $file = $entry['file'];
            $disk = $file->storage_disk ?? 'public';
            $fileContents = Storage::disk($disk)->get($file->path);
            if ($fileContents !== null) {
                $zip->addFromString($entry['zipPath'], $fileContents);
            }
        }

        $zip->close();

        return [
            'name' => $zipFileName,
            'path' => $zipFilePath,
        ];
    }

    private function formatFileSize(int $size): string
    {
        return $size >= 1048576
            ? number_format($size / 1048576, 2) . ' MB'
            : number_format($size / 1024, 2) . ' KB';
    }
}
