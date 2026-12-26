<?php

namespace App\Services\Siswa;

use App\Models\File;
use App\Models\PengajuanPerusahaan;
use App\Models\PeriodePkl;
use App\Models\Perusahaan;
use App\Models\PraPkl;
use App\Models\Siswa;
use App\Models\User;
use App\Services\Storage\S3UrlResolver;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Service terfokus untuk alur 5 Fase Pra-PKL Siswa: status dokumen awal & lanjutan,
 * unggah/hapus berkas S3 dengan rollback aman, katalog perusahaan, dan status penempatan.
 */
class SiswaPraPklService
{
    public function __construct(private readonly S3UrlResolver $s3UrlResolver)
    {
    }

    public function getValidasiDataArray(?User $user): array
    {
        if (! $user) {
            return ['error' => 'Unauthorized'];
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return ['error' => 'Data profil siswa tidak ditemukan'];
        }

        $praPkl = $this->findActivePraPkl($siswa->id_siswa, ['dokumenSyarat']);

        $stepAktif = 1;
        $statusApproval = null;
        $catatanPenolakan = null;
        $riwayatUpload = [];
        $detailPenempatan = null;

        if ($praPkl) {
            $statusApproval = $praPkl->status_approval;
            $catatanPenolakan = $praPkl->catatan;
            $dokumenSumber = $praPkl->dokumenSyarat;

            if (in_array($statusApproval, ['pending', 'rejected'], true)) {
                $stepAktif = 2;
            } elseif ($statusApproval === 'approved') {
                $stepAktif = 3;
                $pengajuan = PengajuanPerusahaan::with(['dokumenSyarat', 'perusahaan.icon'])
                    ->where('id_prapkl', $praPkl->id_prapkl)
                    ->latest('id_pengajuan')
                    ->first();

                if ($pengajuan) {
                    $statusApproval = $pengajuan->status_approval;
                    $catatanPenolakan = $pengajuan->catatan;

                    if ($statusApproval === 'rejected') {
                        $stepAktif = 3;
                        $dokumenSumber = [];
                    } else {
                        $stepAktif = 4;
                        $dokumenSumber = $pengajuan->dokumenSyarat;
                        if ($statusApproval === 'approved') {
                            $stepAktif = 5;
                            $detailPenempatan = $this->buildFase5Summary($pengajuan);
                        }
                    }
                }
            }

            foreach ($dokumenSumber as $dokumen) {
                $riwayatUpload[] = [
                    'id_file' => $dokumen->id_file,
                    'nama_dokumen' => $dokumen->ori_name,
                    'tanggal_upload' => $dokumen->created_at->translatedFormat('d F Y'),
                    'status_file' => $statusApproval ?? 'pending',
                    'url_file' => $this->s3UrlResolver->resolveFileUrl($dokumen),
                    'can_delete' => $statusApproval === 'rejected' || $statusApproval === null,
                ];
            }
        }

        return [
            'step_aktif' => $stepAktif,
            'status_approval' => $statusApproval,
            'catatan_penolakan' => $catatanPenolakan,
            'riwayat_upload' => $riwayatUpload,
            'detail_penempatan' => $detailPenempatan,
            'url_template_izin' => $this->resolvePublicStorageAsset('templates/template-surat-izin-orang-tua.pdf'),
            'url_template_pengantar' => $this->resolvePublicStorageAsset('templates/template-surat-pengantar.pdf'),
            'url_panduan_pkl' => $this->resolvePublicStorageAsset('templates/panduan-awal-pkl.pdf'),
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function uploadBerkasAwal(User $user, array $files): array
    {
        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return ['status' => 404, 'payload' => ['error' => 'Data siswa tidak ditemukan.']];
        }

        $folderPath = $this->buildStudentFolderPath('prapkl', $siswa);
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($files, $siswa, $user, $folderPath, &$uploadedPaths) {
                $activePeriodeId = $this->resolveActivePeriodeId();
                $praPkl = PraPkl::where('id_siswa', $siswa->id_siswa)
                    ->where('id_periode', $activePeriodeId)
                    ->lockForUpdate()
                    ->first();
                if (! $praPkl) {
                    $praPkl = PraPkl::create([
                        'id_siswa' => $siswa->id_siswa,
                        'id_periode' => $activePeriodeId,
                        'status_approval' => null,
                    ]);
                }

                $jumlahFileMasuk = count($files);
                $fileSaatIni = File::where('reference_type', PraPkl::class)
                    ->where('reference_id', $praPkl->id_prapkl)
                    ->count();

                $kuotaTersisa = 2 - $fileSaatIni;
                if ($jumlahFileMasuk !== $kuotaTersisa) {
                    return [
                        'status' => 422,
                        'payload' => [
                            'message' => "Anda harus mengunggah tepat {$kuotaTersisa} berkas sekaligus.",
                            'errors' => ['dokumen_pendukung' => ["Harus mengunggah tepat {$kuotaTersisa} berkas."]],
                        ],
                    ];
                }

                $this->storeFilesToS3($files, $folderPath, PraPkl::class, $praPkl->id_prapkl, $user->id_user, $uploadedPaths);

                $totalAkhir = $fileSaatIni + $jumlahFileMasuk;
                $pesanResponse = 'Berkas berhasil diunggah.';
                if ($totalAkhir === 2) {
                    $praPkl->update(['status_approval' => 'pending']);
                    $pesanResponse = 'Semua berkas lengkap. Menunggu validasi.';
                }

                return [
                    'status' => 200,
                    'payload' => [
                        'message' => $pesanResponse,
                        'step_aktif' => ($totalAkhir === 2) ? 2 : 1,
                        'status_approval' => $praPkl->status_approval,
                    ],
                ];
            });
        } catch (\Throwable $e) {
            $this->rollbackS3Files($uploadedPaths);

            return [
                'status' => 500,
                'payload' => [
                    'error' => 'Gagal memproses unggahan. Sistem telah membatalkan seluruh operasi.',
                    'detail' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function hapusBerkas(User $user, int|string $idFile): array
    {
        try {
            DB::beginTransaction();

            $file = File::where('id_file', $idFile)->where('uploaded_by', $user->id_user)->first();
            if (! $file) {
                DB::rollBack();

                return ['status' => 404, 'payload' => ['error' => 'File tidak ditemukan atau Anda tidak memiliki akses.']];
            }

            if ($this->isAttachmentLocked($file)) {
                DB::rollBack();

                return ['status' => 403, 'payload' => ['error' => 'Berkas sedang dikunci. Hanya dapat diubah jika status ditolak.']];
            }

            $disk = $file->storage_disk ?: 'public';
            if (Storage::disk($disk)->exists($file->path)) {
                Storage::disk($disk)->delete($file->path);
            }

            $refId = $file->reference_id;
            $refType = $file->reference_type;
            $file->delete();

            $sisaFile = File::where('reference_type', $refType)->where('reference_id', $refId)->count();

            if ($refType === PengajuanPerusahaan::class) {
                $pengajuanReset = PengajuanPerusahaan::find($refId);
                if ($pengajuanReset && ($sisaFile === 0 || $pengajuanReset->status_approval === 'rejected')) {
                    $pengajuanReset->update(['status_approval' => null, 'catatan' => null]);
                }
                $stepAktif = $sisaFile === 0 ? 3 : 4;
            } else {
                $praPklReset = PraPkl::find($refId);
                if ($praPklReset && ($sisaFile < 2 || $praPklReset->status_approval === 'rejected')) {
                    $praPklReset->update(['status_approval' => null, 'catatan' => null]);
                }
                $stepAktif = $sisaFile === 0 ? 1 : 2;
            }

            DB::commit();

            return [
                'status' => 200,
                'payload' => [
                    'message' => 'Berkas fisik dan data berhasil dihapus.',
                    'sisa_file' => $sisaFile,
                    'step_aktif' => $stepAktif,
                ],
            ];
        } catch (\Throwable $e) {
            DB::rollBack();

            return ['status' => 500, 'payload' => ['error' => 'Gagal menghapus berkas: ' . $e->getMessage()]];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getDaftarPerusahaan(): array
    {
        $perusahaanData = Perusahaan::with([
            'pengajuan' => fn ($q) => $q->where('status_approval', 'approved'),
            'icon',
        ])->where('is_active', true)->get();

        $kategoriSet = [];
        $daftarPerusahaan = [];

        foreach ($perusahaanData as $p) {
            $bidangUsaha = $p->bidang_usaha ?? 'Lainnya';
            $kategoriSet[$bidangUsaha] = true;

            $slotTersisa = max(0, ($p->kuota_maksimal ?? 0) - $p->pengajuan->count());
            $lokasi = 'Tidak diketahui';
            if ($p->alamat_perusahaan) {
                $lokasi = trim(explode(',', $p->alamat_perusahaan)[0]);
            }

            $slug = Str::slug($bidangUsaha);
            $iconUrl = $this->s3UrlResolver->resolveFileUrl($p->icon)
                ?? $this->s3UrlResolver->resolvePathUrl('s3', "prapkl-perusahaan/{$slug}.png")
                ?? $this->resolvePublicStorageAsset("prapkl-perusahaan/{$slug}.png");

            $daftarPerusahaan[] = [
                'id_perusahaan' => $p->id_perusahaan,
                'nama_perusahaan' => $p->nama_perusahaan,
                'bidang_usaha' => $bidangUsaha,
                'lokasi' => $lokasi,
                'slot_tersisa' => $slotTersisa,
                'icon_url' => $iconUrl,
            ];
        }

        return [
            'step_aktif' => 3,
            'kategori_tersedia' => array_merge(['Semua Kategori'], array_keys($kategoriSet)),
            'daftar_perusahaan' => $daftarPerusahaan,
        ];
    }

    /**
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function pilihPerusahaan(User $user, int $idPerusahaan): array
    {
        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return ['status' => 404, 'payload' => ['error' => 'Siswa tidak ditemukan.']];
        }

        $praPkl = $this->findActivePraPkl($siswa->id_siswa, [], 'approved');
        if (! $praPkl) {
            return ['status' => 403, 'payload' => ['error' => 'Akses ditolak. Validasi berkas awal belum disetujui.']];
        }

        $pengajuan = PengajuanPerusahaan::where('id_prapkl', $praPkl->id_prapkl)
            ->latest('id_pengajuan')
            ->first();
        if ($pengajuan) {
            if (in_array($pengajuan->status_approval, ['pending', 'approved'], true)) {
                return ['status' => 400, 'payload' => ['error' => 'Anda sudah mengajukan perusahaan dan sedang diproses atau disetujui.']];
            }

            if ($pengajuan->status_approval === 'rejected') {
                // Pertahankan baris rejected sebagai riwayat pembatalan Admin; buat pengajuan baru.
                PengajuanPerusahaan::create([
                    'id_prapkl' => $praPkl->id_prapkl,
                    'id_perusahaan' => $idPerusahaan,
                    'status_approval' => null,
                    'catatan' => null,
                ]);

                return [
                    'status' => 200,
                    'payload' => [
                        'message' => 'Perusahaan berhasil dipilih.',
                        'step_aktif' => 4,
                    ],
                ];
            }

            $fileLama = File::where('reference_type', PengajuanPerusahaan::class)
                ->where('reference_id', $pengajuan->id_pengajuan)
                ->get();

            foreach ($fileLama as $f) {
                $disk = $f->storage_disk ?: 's3';
                if (Storage::disk($disk)->exists($f->path)) {
                    Storage::disk($disk)->delete($f->path);
                }
                $f->delete();
            }

            $pengajuan->update([
                'id_perusahaan' => $idPerusahaan,
                'status_approval' => null,
                'catatan' => null,
            ]);
        } else {
            PengajuanPerusahaan::create([
                'id_prapkl' => $praPkl->id_prapkl,
                'id_perusahaan' => $idPerusahaan,
                'status_approval' => null,
                'catatan' => null,
            ]);
        }

        return [
            'status' => 200,
            'payload' => [
                'message' => 'Perusahaan berhasil dipilih.',
                'step_aktif' => 4,
            ],
        ];
    }

    /**
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function getValidasiLanjutan(User $user): array
    {
        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return ['status' => 404, 'payload' => ['error' => 'Data siswa tidak ditemukan.']];
        }

        $praPkl = $this->findActivePraPkl($siswa->id_siswa);
        if (! $praPkl) {
            return ['status' => 404, 'payload' => ['error' => 'Data Pra-PKL tidak ditemukan.']];
        }

        $pengajuan = PengajuanPerusahaan::with('dokumenSyarat')
            ->where('id_prapkl', $praPkl->id_prapkl)
            ->latest('id_pengajuan')
            ->first();
        $stepAktif = 4;
        $statusApproval = null;
        $catatanPenolakan = null;
        $riwayatUpload = [];

        if ($pengajuan) {
            $statusApproval = $pengajuan->status_approval;
            $catatanPenolakan = $pengajuan->catatan;
            if ($statusApproval === 'approved') {
                $stepAktif = 5;
            }

            foreach ($pengajuan->dokumenSyarat as $dokumen) {
                $labelStatus = match ($statusApproval) {
                    'pending' => 'Menunggu',
                    'rejected' => 'Ditolak',
                    'approved' => 'Diterima',
                    default => 'Draft (Belum Lengkap)',
                };

                $riwayatUpload[] = [
                    'id_file' => $dokumen->id_file,
                    'nama_dokumen' => $dokumen->ori_name,
                    'tanggal_upload' => $dokumen->created_at->translatedFormat('d/m/Y'),
                    'status_file' => $labelStatus,
                    'url_file' => $this->s3UrlResolver->resolveFileUrl($dokumen),
                    'can_delete' => $statusApproval === 'rejected',
                ];
            }
        }

        return [
            'status' => 200,
            'payload' => [
                'step_aktif' => $stepAktif,
                'status_approval' => $statusApproval,
                'catatan_penolakan' => $catatanPenolakan,
                'url_template_izin' => $this->resolvePublicStorageAsset('templates/template-surat-izin-orang-tua.pdf'),
                'url_template_pengantar' => $this->resolvePublicStorageAsset('templates/template-surat-pengantar.pdf'),
                'batasan_upload' => [
                    'maksimal_file' => 2,
                    'maksimal_ukuran_mb' => 2,
                    'tipe_diizinkan' => ['application/pdf', 'image/jpeg', 'image/png'],
                ],
                'riwayat_upload' => $riwayatUpload,
            ],
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function uploadBerkasLanjutan(User $user, array $files): array
    {
        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return ['status' => 404, 'payload' => ['error' => 'Data siswa tidak ditemukan.']];
        }

        $praPkl = $this->findActivePraPkl($siswa->id_siswa);
        if (! $praPkl) {
            return ['status' => 404, 'payload' => ['error' => 'Data Pra-PKL tidak ditemukan.']];
        }

        $folderPath = $this->buildStudentFolderPath('prapkl_lanjutan', $siswa);
        $uploadedPaths = [];

        try {
            return DB::transaction(function () use ($files, $user, $folderPath, $praPkl, &$uploadedPaths) {
                $pengajuan = PengajuanPerusahaan::where('id_prapkl', $praPkl->id_prapkl)
                    ->latest('id_pengajuan')
                    ->lockForUpdate()
                    ->first();
                if (! $pengajuan) {
                    return ['status' => 403, 'payload' => ['error' => 'Anda belum memilih perusahaan.']];
                }

                if (in_array($pengajuan->status_approval, ['pending', 'approved'], true)) {
                    return ['status' => 403, 'payload' => ['error' => 'Status pengajuan Anda sedang diproses atau sudah disetujui, tidak dapat menambah file.']];
                }

                $jumlahFileMasuk = count($files);
                $fileSaatIni = File::where('reference_type', PengajuanPerusahaan::class)
                    ->where('reference_id', $pengajuan->id_pengajuan)
                    ->count();

                if (($fileSaatIni + $jumlahFileMasuk) > 2) {
                    return [
                        'status' => 422,
                        'payload' => ['error' => 'Jumlah maksimal dokumen adalah 2. Anda saat ini memiliki ' . $fileSaatIni . ' dokumen tersimpan.'],
                    ];
                }

                $this->storeFilesToS3($files, $folderPath, PengajuanPerusahaan::class, $pengajuan->id_pengajuan, $user->id_user, $uploadedPaths);

                if (($fileSaatIni + $jumlahFileMasuk) === 2) {
                    $pengajuan->update([
                        'status_approval' => 'pending',
                        'tanggal_pengajuan' => now(),
                    ]);
                }

                return [
                    'status' => 200,
                    'payload' => [
                        'message' => 'Berkas berhasil dikirim dan menunggu validasi.',
                        'status_approval' => $pengajuan->status_approval,
                    ],
                ];
            });
        } catch (\Throwable $e) {
            $this->rollbackS3Files($uploadedPaths);

            return ['status' => 500, 'payload' => ['error' => 'Terjadi kesalahan sistem: ' . $e->getMessage()]];
        }
    }

    /**
     * @return array{status: int, payload: array<string, mixed>}
     */
    public function getStatusPenempatan(User $user): array
    {
        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (! $siswa) {
            return ['status' => 404, 'payload' => ['error' => 'Data siswa tidak ditemukan.']];
        }

        $praPkl = $this->findActivePraPkl($siswa->id_siswa);
        if (! $praPkl) {
            return ['status' => 404, 'payload' => ['error' => 'Data Pra-PKL tidak ditemukan.']];
        }

        $pengajuan = PengajuanPerusahaan::with('dokumenSyarat')
            ->where('id_prapkl', $praPkl->id_prapkl)
            ->latest('id_pengajuan')
            ->first();
        if (! $pengajuan || $pengajuan->status_approval !== 'approved') {
            return ['status' => 403, 'payload' => ['error' => 'Validasi lanjutan belum disetujui.']];
        }

        $perusahaan = Perusahaan::with('icon')->find($pengajuan->id_perusahaan);
        $lokasi = $perusahaan && $perusahaan->alamat_perusahaan
            ? trim(explode(',', $perusahaan->alamat_perusahaan)[0])
            : 'Tidak diketahui';

        $durasiBulan = 6;
        $rentangWaktu = 'Menunggu Jadwal';
        if ($perusahaan && $perusahaan->tanggal_awal_pkl && $perusahaan->tanggal_akhir_pkl) {
            try {
                $start = Carbon::parse($perusahaan->tanggal_awal_pkl);
                $end = Carbon::parse($perusahaan->tanggal_akhir_pkl);
                $durasiBulan = $start->diffInMonths($end) ?: 1;
                $rentangWaktu = $start->translatedFormat('F Y') . ' - ' . $end->translatedFormat('F Y');
            } catch (\Throwable) {
            }
        }

        $namaMentor = $perusahaan->nama_pembimbing_perusahaan_1 ?? null;
        $inisialMentor = null;
        if ($namaMentor) {
            $words = explode(' ', trim($namaMentor));
            $inisialMentor = count($words) >= 2
                ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
                : strtoupper(substr($words[0], 0, 2));
        }

        return [
            'status' => 200,
            'payload' => [
                'step_aktif' => 5,
                'detail_penempatan' => [
                    'perusahaan' => [
                        'nama' => $perusahaan->nama_perusahaan ?? 'Perusahaan tidak ditemukan',
                        'lokasi' => $lokasi,
                        'logo_url' => $this->s3UrlResolver->resolveFileUrl($perusahaan?->icon),
                    ],
                    'mentor' => [
                        'nama' => $namaMentor,
                        'jabatan' => 'Pembimbing Industri',
                        'inisial' => $inisialMentor,
                    ],
                    'waktu_magang' => [
                        'durasi_bulan' => $durasiBulan,
                        'teks_durasi' => $durasiBulan . ' Bulan',
                        'rentang_waktu' => $rentangWaktu,
                    ],
                    'bidang_diperoleh' => [
                        'nama_bidang' => $perusahaan->bidang_usaha ?? 'Lainnya',
                        'keterangan' => 'Siswa PKL',
                    ],
                ],
                'url_panduan_pkl' => $this->resolvePublicStorageAsset('dokumen/Buku_Panduan_PKL.pdf'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildFase5Summary(PengajuanPerusahaan $pengajuan): ?array
    {
        if (! $pengajuan->perusahaan) {
            return null;
        }

        $periodeAktif = PeriodePkl::where('is_active', true)->first();
        $waktuMagang = 'Belum Diatur';
        $periodeStr = 'Belum Diatur';

        if ($periodeAktif && $periodeAktif->tanggal_mulai && $periodeAktif->tanggal_selesai) {
            $mulai = Carbon::parse($periodeAktif->tanggal_mulai);
            $selesai = Carbon::parse($periodeAktif->tanggal_selesai);
            $waktuMagang = $mulai->diffInMonths($selesai) . ' Bulan';
            $periodeStr = $mulai->translatedFormat('F Y') . ' - ' . $selesai->translatedFormat('F Y');
        }

        return [
            'nama_perusahaan' => $pengajuan->perusahaan->nama_perusahaan,
            'lokasi' => $pengajuan->perusahaan->alamat_perusahaan,
            'icon_url' => $this->s3UrlResolver->resolveFileUrl($pengajuan->perusahaan->icon),
            'bidang_diperoleh' => $pengajuan->perusahaan->bidang_usaha,
            'nama_mentor' => null,
            'posisi_mentor' => null,
            'waktu_magang' => $waktuMagang,
            'periode_magang' => $periodeStr,
        ];
    }

    private function resolveActivePeriodeId(): int
    {
        return (int) (
            PeriodePkl::query()->where('is_active', true)->orderByDesc('id_periode')->value('id_periode')
            ?? PeriodePkl::query()->orderByDesc('id_periode')->value('id_periode')
            ?? 1
        );
    }

    /**
     * @param  array<int, string>  $with
     */
    private function findActivePraPkl(int $idSiswa, array $with = [], ?string $statusApproval = null): ?PraPkl
    {
        $activePeriodeId = PeriodePkl::query()
            ->where('is_active', true)
            ->orderByDesc('id_periode')
            ->value('id_periode');

        $base = function (?int $periodeId) use ($idSiswa, $with, $statusApproval): ?PraPkl {
            $query = PraPkl::query()->where('id_siswa', $idSiswa);
            if (! empty($with)) {
                $query->with($with);
            }
            if ($periodeId !== null) {
                $query->where('id_periode', $periodeId);
            }
            if ($statusApproval !== null) {
                $query->where('status_approval', $statusApproval);
            }

            return $query->latest('id_prapkl')->first();
        };

        if ($activePeriodeId !== null) {
            $scoped = $base((int) $activePeriodeId);
            if ($scoped) {
                return $scoped;
            }
        }

        return $base(null);
    }

    private function resolvePublicStorageAsset(string $relativePath): ?string
    {
        $trimmed = ltrim($relativePath, '/');
        if (! file_exists(public_path('storage/' . $trimmed))) {
            return null;
        }

        return asset('storage/' . $trimmed);
    }

    private function buildStudentFolderPath(string $rootPrefix, Siswa $siswa): string
    {
        $tahun = date('Y');
        $jurusan = Str::slug($siswa->jurusan?->nama_jurusan ?? 'jurusan-default');
        $kelas = Str::slug($siswa->kelas_siswa ?? 'kelas-default');
        $nama = Str::slug($siswa->nama_lengkap ?? 'nama-siswa');

        return "{$rootPrefix}/{$tahun}/{$jurusan}/{$kelas}/{$nama}";
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<int, string>  $uploadedPaths
     */
    private function storeFilesToS3(
        array $files,
        string $folderPath,
        string $referenceType,
        int $referenceId,
        int $userId,
        array &$uploadedPaths
    ): void {
        foreach ($files as $uploadedFile) {
            $originalName = $uploadedFile->getClientOriginalName();
            $path = Storage::disk('s3')->put($folderPath, $uploadedFile);

            if (! $path) {
                throw new \RuntimeException("Gagal menyimpan file {$originalName} ke storage.");
            }

            $uploadedPaths[] = $path;

            File::create([
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'path' => $path,
                'storage_disk' => 's3',
                'ori_name' => $originalName,
                'stored_name' => basename($path),
                'uploaded_by' => $userId,
            ]);
        }
    }

    /**
     * @param  array<int, string>  $uploadedPaths
     */
    private function rollbackS3Files(array $uploadedPaths): void
    {
        foreach ($uploadedPaths as $path) {
            if (Storage::disk('s3')->exists($path)) {
                Storage::disk('s3')->delete($path);
            }
        }
    }

    private function isAttachmentLocked(File $file): bool
    {
        if ($file->reference_type === PengajuanPerusahaan::class) {
            $pengajuan = PengajuanPerusahaan::find($file->reference_id);
            if ($pengajuan && $pengajuan->status_approval !== 'rejected') {
                return File::where('reference_type', PengajuanPerusahaan::class)
                    ->where('reference_id', $pengajuan->id_pengajuan)
                    ->count() === 2;
            }

            return false;
        }

        $praPkl = PraPkl::find($file->reference_id);
        if ($praPkl && $praPkl->status_approval !== 'rejected') {
            return File::where('reference_type', PraPkl::class)
                ->where('reference_id', $praPkl->id_prapkl)
                ->count() === 2;
        }

        return false;
    }
}
