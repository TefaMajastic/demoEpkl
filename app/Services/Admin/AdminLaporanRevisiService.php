<?php

namespace App\Services\Admin;

use App\Models\File;
use App\Models\Guru;
use App\Models\Pkl;
use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun data pemantauan berkas PDF Laporan PKL secara read-only pada Portal Admin.
 * Revisi naskah berlangsung langsung antara Guru Pembimbing dan Siswa via WhatsApp;
 * Admin tidak mengubah nilai_akhir.catatan (catatan rapat/yudisium) maupun status akademik.
 */
class AdminLaporanRevisiService
{
    /**
     * @return array<string, mixed>
     */
    public function buildIndexPayload(): array
    {
        $pkls = Pkl::with([
            'guru',
            'pengajuanPerusahaan.prapkl.siswa.jurusan',
            'pengajuanPerusahaan.perusahaan',
            'nilaiAkhir.files' => fn ($q) => $q->orderByDesc('id_file'),
        ])
            ->orderByDesc('id_pkl')
            ->get();

        $items = $pkls->map(function (Pkl $pkl) {
            $siswa = $pkl->pengajuanPerusahaan?->prapkl?->siswa;
            $perusahaan = $pkl->pengajuanPerusahaan?->perusahaan;
            $nilaiAkhir = $pkl->nilaiAkhir;
            $activeFile = $nilaiAkhir?->files?->first();
            $kelulusanRaw = strtolower(trim((string) ($nilaiAkhir?->kelulusan ?? '')));
            $isApprovedLulus = $nilaiAkhir?->approved_lulus_by_kaprodi !== null && $kelulusanRaw === 'lulus';

            $statusKelulusan = match (true) {
                $isApprovedLulus => 'Lulus',
                $kelulusanRaw === 'remedial' => 'Remedial',
                in_array($kelulusanRaw, ['tidak lulus', 'tidak_lulus'], true) => 'Tidak Lulus',
                default => 'Belum Disahkan',
            };

            return [
                'id_pkl' => (int) $pkl->id_pkl,
                'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'perusahaan' => $perusahaan?->nama_perusahaan ?? 'Belum ditetapkan',
                'id_guru' => $pkl->id_guru ? (int) $pkl->id_guru : null,
                'guru_pembimbing' => $pkl->guru?->nama_guru ?? 'Belum ditetapkan',
                'file_name' => $activeFile?->ori_name,
                'has_pdf' => $activeFile !== null,
                'status_berkas_code' => $activeFile !== null ? 'terunggah' : 'belum_diunggah',
                'status_berkas_label' => $activeFile !== null ? 'Terunggah' : 'Belum Diunggah',
                'status_kelulusan' => $statusKelulusan,
                'uploaded_at' => $activeFile?->created_at
                    ? Carbon::parse($activeFile->created_at)->timezone(AbsensiService::TIMEZONE)->locale('id')->translatedFormat('d M Y, H.i') . ' WIB'
                    : null,
            ];
        })->values();

        $guruOptions = Guru::query()
            ->orderBy('nama_guru')
            ->get(['id_guru', 'nama_guru'])
            ->map(fn (Guru $g) => [
                'id_guru' => (int) $g->id_guru,
                'nama_guru' => $g->nama_guru,
            ])
            ->values()
            ->all();

        return [
            'uploadedCount' => $items->where('has_pdf', true)->count(),
            'totalCount' => $items->count(),
            'items' => $items->all(),
            'guruOptions' => $guruOptions,
        ];
    }

    public function resolveActivePdf(Pkl $pkl): File
    {
        $pkl->loadMissing('nilaiAkhir.files');
        $file = ($pkl->nilaiAkhir?->files ?? collect())->sortByDesc('id_file')->first();

        if (! $file || empty($file->path)) {
            abort(404, 'Berkas PDF laporan belum diunggah oleh siswa.');
        }

        $disk = $file->storage_disk ?: 'public';
        if (! Storage::disk($disk)->exists($file->path)) {
            abort(404, 'Berkas PDF tidak ditemukan di penyimpanan.');
        }

        return $file;
    }
}
