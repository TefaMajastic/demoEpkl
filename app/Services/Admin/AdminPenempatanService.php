<?php

namespace App\Services\Admin;

use App\Models\Guru;
use App\Models\PengajuanPerusahaan;
use App\Models\Perusahaan;
use App\Models\Pkl;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengelola siswa terdampak pembatalan/penolakan perusahaan serta proses pengembalian
 * ke pemilihan perusahaan atau pembaruan penempatan PKL oleh Admin.
 */
class AdminPenempatanService
{
    public const STATUS_PERLU_ULANG = 'perlu_penempatan_ulang';

    public const STATUS_MENUNGGU_PEMILIHAN = 'menunggu_pemilihan';

    public const STATUS_DIPERBARUI = 'penempatan_diperbarui';

    public function __construct(private readonly AdminActivityLogger $activityLogger)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function buildIndexPayload(): array
    {
        $rejectedRows = PengajuanPerusahaan::with([
            'prapkl.siswa.jurusan',
            'prapkl.pengajuanPerusahaan.perusahaan',
            'perusahaan',
        ])
            ->where('status_approval', 'rejected')
            ->orderByDesc('tanggal_respon')
            ->orderByDesc('id_pengajuan')
            ->get();

        $items = $rejectedRows->map(function (PengajuanPerusahaan $row) {
            $siswa = $row->prapkl?->siswa;
            $perusahaan = $row->perusahaan;

            $newerApproved = $row->prapkl?->pengajuanPerusahaan
                ?->first(fn (PengajuanPerusahaan $other) => (int) $other->id_pengajuan > (int) $row->id_pengajuan && $other->status_approval === 'approved');

            $effectiveStatus = $this->resolveEffectiveStatus($row, $newerApproved !== null);
            $tglBatal = $row->tanggal_respon ?? $row->updated_at ?? $row->created_at;

            return [
                'id_pengajuan' => (int) $row->id_pengajuan,
                'id_prapkl' => (int) $row->id_prapkl,
                'nama_siswa' => $siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas_siswa ?? '-',
                'jurusan' => $siswa?->jurusan?->nama_jurusan ?? '-',
                'id_perusahaan_lama' => (int) $row->id_perusahaan,
                'perusahaan_sebelumnya' => $perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra',
                'kontak_perusahaan' => $perusahaan?->email ?: ($perusahaan?->nomor_telepon ?: '-'),
                'tanggal_pembatalan' => $tglBatal
                    ? Carbon::parse($tglBatal)->locale('id')->translatedFormat('d M Y')
                    : '-',
                'tanggal_pembatalan_panjang' => $tglBatal
                    ? Carbon::parse($tglBatal)->locale('id')->translatedFormat('d F Y')
                    : '-',
                'alasan_pembatalan' => $row->catatan ?: 'Penyesuaian kuota penerimaan PKL',
                'status_code' => $effectiveStatus,
                'status_label' => $this->statusLabel($effectiveStatus),
                'id_perusahaan_baru' => $newerApproved?->id_perusahaan ? (int) $newerApproved->id_perusahaan : null,
                'perusahaan_baru' => $newerApproved?->perusahaan?->nama_perusahaan,
            ];
        })->values();

        $companies = Perusahaan::query()
            ->where('is_active', true)
            ->orderBy('nama_perusahaan')
            ->get(['id_perusahaan', 'nama_perusahaan', 'kota'])
            ->map(fn (Perusahaan $p) => [
                'id_perusahaan' => (int) $p->id_perusahaan,
                'nama_perusahaan' => $p->nama_perusahaan,
                'kota' => $p->kota ?? '',
            ])
            ->values()
            ->all();

        $activeGurus = Guru::query()
            ->whereRaw("LOWER(COALESCE(status, 'aktif')) = 'aktif'")
            ->orderBy('nama_guru')
            ->get(['id_guru', 'nama_guru'])
            ->map(fn (Guru $g) => [
                'id_guru' => (int) $g->id_guru,
                'nama_guru' => $g->nama_guru,
            ])
            ->values()
            ->all();

        $approvedPlacements = PengajuanPerusahaan::with(['prapkl.siswa', 'perusahaan'])
            ->where('status_approval', 'approved')
            ->orderByDesc('id_pengajuan')
            ->get()
            ->map(fn (PengajuanPerusahaan $row) => [
                'id_pengajuan' => (int) $row->id_pengajuan,
                'nama_siswa' => $row->prapkl?->siswa?->nama_lengkap ?? 'Siswa',
                'nis' => $row->prapkl?->siswa?->nis ?? '-',
                'perusahaan' => $row->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra',
            ])
            ->values()
            ->all();

        return [
            'stats' => [
                'perluUlang' => $items->where('status_code', self::STATUS_PERLU_ULANG)->count(),
                'menungguPemilihan' => $items->where('status_code', self::STATUS_MENUNGGU_PEMILIHAN)->count(),
                'diperbarui' => $items->where('status_code', self::STATUS_DIPERBARUI)->count(),
            ],
            'items' => $items->all(),
            'approvedPlacements' => $approvedPlacements,
            'companies' => $companies,
            'activeGurus' => $activeGurus,
        ];
    }

    public function recordCancellation(PengajuanPerusahaan $pengajuan, string $alasan, ?User $admin): void
    {
        if ($pengajuan->status_approval !== 'approved') {
            throw ValidationException::withMessages([
                'id_pengajuan' => 'Hanya penempatan yang sudah disetujui yang dapat dicatat pembatalannya.',
            ]);
        }

        $pengajuan->loadMissing(['prapkl.siswa', 'perusahaan', 'pkl']);
        $namaSiswa = $pengajuan->prapkl?->siswa?->nama_lengkap ?? 'Siswa';
        $namaPt = $pengajuan->perusahaan?->nama_perusahaan ?? 'Perusahaan';

        DB::transaction(function () use ($pengajuan, $alasan, $admin, $namaSiswa, $namaPt) {
            $pengajuan->update([
                'status_approval' => 'rejected',
                'status_penempatan_admin' => self::STATUS_PERLU_ULANG,
                'catatan' => trim($alasan),
                'tanggal_respon' => now()->toDateString(),
            ]);

            if ($pengajuan->pkl) {
                $pengajuan->pkl->update(['status' => 'dibatalkan']);
            }

            $this->activityLogger->log(
                $admin,
                "Pembatalan penerimaan dicatat dari {$namaPt}.",
                "{$namaSiswa} • Penempatan PKL"
            );
        });
    }

    public function returnToSelection(PengajuanPerusahaan $pengajuan, ?User $admin): void
    {
        $pengajuan->loadMissing(['prapkl.siswa', 'perusahaan']);
        $namaSiswa = $pengajuan->prapkl?->siswa?->nama_lengkap ?? 'Siswa';

        DB::transaction(function () use ($pengajuan, $admin, $namaSiswa) {
            $pengajuan->update([
                'status_penempatan_admin' => self::STATUS_MENUNGGU_PEMILIHAN,
            ]);

            if ($pengajuan->prapkl && $pengajuan->prapkl->status_approval !== 'approved') {
                $pengajuan->prapkl->update(['status_approval' => 'approved']);
            }

            $this->activityLogger->log(
                $admin,
                'Siswa dikembalikan ke tahap pemilihan perusahaan.',
                "{$namaSiswa} • Penempatan PKL"
            );
        });
    }

    /**
     * @param  array{status: string, id_perusahaan_baru?: ?int, id_guru_baru?: ?int, catatan?: ?string}  $payload
     */
    public function updateStatus(PengajuanPerusahaan $pengajuan, array $payload, ?User $admin): void
    {
        $pengajuan->loadMissing(['prapkl.siswa', 'prapkl.periode']);
        $status = $payload['status'];
        $namaSiswa = $pengajuan->prapkl?->siswa?->nama_lengkap ?? 'Siswa';

        if ($status === self::STATUS_DIPERBARUI && empty($payload['id_perusahaan_baru'])) {
            throw ValidationException::withMessages([
                'id_perusahaan_baru' => 'Status "Penempatan Diperbarui" memerlukan data perusahaan baru.',
            ]);
        }

        if ($status === self::STATUS_DIPERBARUI && empty($payload['id_guru_baru'])) {
            throw ValidationException::withMessages([
                'id_guru_baru' => 'Status "Penempatan Diperbarui" memerlukan Guru Pembimbing Sekolah agar penempatan PKL langsung aktif.',
            ]);
        }

        $guruBaru = null;
        if ($status === self::STATUS_DIPERBARUI) {
            $guruBaru = Guru::find((int) $payload['id_guru_baru']);
            if (! $guruBaru || strtolower(trim((string) ($guruBaru->status ?? 'aktif'))) !== 'aktif') {
                throw ValidationException::withMessages([
                    'id_guru_baru' => 'Pilih Guru Pembimbing Sekolah yang berstatus aktif.',
                ]);
            }
        }

        DB::transaction(function () use ($pengajuan, $payload, $status, $admin, $namaSiswa, $guruBaru) {
            if ($status === self::STATUS_DIPERBARUI) {
                $company = Perusahaan::findOrFail((int) $payload['id_perusahaan_baru']);
                $periode = $pengajuan->prapkl?->periode;

                $newPengajuan = PengajuanPerusahaan::create([
                    'id_prapkl' => $pengajuan->id_prapkl,
                    'id_perusahaan' => $company->id_perusahaan,
                    'status_approval' => 'approved',
                    'status_penempatan_admin' => self::STATUS_DIPERBARUI,
                    'catatan' => ! empty($payload['catatan']) ? trim($payload['catatan']) : 'Penempatan ulang oleh Admin sekolah.',
                    'tanggal_pengajuan' => now()->toDateString(),
                    'tanggal_respon' => now()->toDateString(),
                ]);

                Pkl::create([
                    'id_pengajuan' => $newPengajuan->id_pengajuan,
                    'id_guru' => (int) $guruBaru->id_guru,
                    'id_pembimbing' => null,
                    'status' => 'aktif',
                    'tanggal_mulai' => $periode?->tanggal_mulai ?? now()->toDateString(),
                    'tanggal_selesai' => $periode?->tanggal_selesai ?? now()->addMonths(4)->toDateString(),
                ]);

                $pengajuan->update([
                    'status_penempatan_admin' => self::STATUS_DIPERBARUI,
                ]);

                $this->activityLogger->log(
                    $admin,
                    "Penempatan siswa diperbarui ke {$company->nama_perusahaan}.",
                    "{$namaSiswa} • Penempatan PKL"
                );
            } else {
                $pengajuan->update([
                    'status_penempatan_admin' => $status,
                ]);

                if ($status === self::STATUS_MENUNGGU_PEMILIHAN && $pengajuan->prapkl && $pengajuan->prapkl->status_approval !== 'approved') {
                    $pengajuan->prapkl->update(['status_approval' => 'approved']);
                }

                $this->activityLogger->log(
                    $admin,
                    'Status penempatan diubah menjadi ' . $this->statusLabel($status) . '.',
                    "{$namaSiswa} • Penempatan PKL"
                );
            }
        });
    }

    private function resolveEffectiveStatus(PengajuanPerusahaan $row, bool $hasNewerApproved): string
    {
        if ($hasNewerApproved || $row->status_penempatan_admin === self::STATUS_DIPERBARUI) {
            return self::STATUS_DIPERBARUI;
        }

        if ($row->status_penempatan_admin === self::STATUS_MENUNGGU_PEMILIHAN) {
            return self::STATUS_MENUNGGU_PEMILIHAN;
        }

        return self::STATUS_PERLU_ULANG;
    }

    private function statusLabel(string $code): string
    {
        return match ($code) {
            self::STATUS_MENUNGGU_PEMILIHAN => 'Menunggu Pemilihan Perusahaan',
            self::STATUS_DIPERBARUI => 'Penempatan Diperbarui',
            default => 'Perlu Penempatan Ulang',
        };
    }
}
