<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PraPkl;
use App\Models\File;
use App\Models\Guru;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use ZipArchive;
use Illuminate\Support\Str;
use App\Models\PengajuanPerusahaan;

class PraPklController extends Controller
{
    /**
     * Endpoint GET: Menampilkan halaman daftar antrean
     */
    public function antrean(Request $request)
    {
        $status = $request->query('status');
        $kelas = $request->query('kelas');
        $angkatan = $request->query('angkatan');
        $tahap = (int) $request->query('tahap', 1);
        $perPage = $request->query('per_page', 10);

        $user = Auth::user();
        $guru = $user ? Guru::where('id_user', $user->id_user)->first() : null;
        $scopeJurusanId = ($user && !$user->hasRole('admin') && $guru?->id_jurusan)
            ? (int) $guru->id_jurusan
            : null;

        if ($tahap === 2) {
            $query = PengajuanPerusahaan::with(['prapkl.siswa.jurusan'])->whereNotNull('status_approval');
            if ($scopeJurusanId) {
                $query->whereHas('prapkl.siswa', fn ($q) => $q->where('id_jurusan', $scopeJurusanId));
            }
        } else {
            $query = PraPkl::with(['siswa.jurusan'])->whereNotNull('status_approval');
            if ($scopeJurusanId) {
                $query->whereHas('siswa', fn ($q) => $q->where('id_jurusan', $scopeJurusanId));
            }
        }

        if ($status) {
            $query->where('status_approval', $status);
        }

        if ($kelas) {
            if ($tahap === 2) {
                $query->whereHas('prapkl.siswa', function ($q) use ($kelas) {
                    $q->where('kelas_siswa', $kelas);
                });
            } else {
                $query->whereHas('siswa', function ($q) use ($kelas) {
                    $q->where('kelas_siswa', $kelas);
                });
            }
        }

        if ($angkatan) {
            if ($tahap === 2) {
                $query->whereHas('prapkl.siswa', function ($q) use ($angkatan) {
                    $q->whereYear('created_at', $angkatan);
                });
            } else {
                $query->whereHas('siswa', function ($q) use ($angkatan) {
                    $q->whereYear('created_at', $angkatan);
                });
            }
        }
        
        $search = $request->query('search');
        if ($search) {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            if ($tahap === 2) {
                $query->whereHas('prapkl.siswa', function ($q) use ($search, $likeOp) {
                    $q->where('nama_lengkap', $likeOp, '%' . $search . '%');
                });
            } else {
                $query->whereHas('siswa', function ($q) use ($search, $likeOp) {
                    $q->where('nama_lengkap', $likeOp, '%' . $search . '%');
                });
            }
        }

        $query->orderBy('updated_at', 'desc');

        $paginator = $query->paginate($perPage);

        $data = $paginator->map(function ($item) use ($tahap) {
            $siswa = $tahap === 2 ? ($item->prapkl->siswa ?? null) : ($item->siswa ?? null);
            return [
                'id' => $tahap === 2 ? $item->id_pengajuan : $item->id_prapkl,
                'id_prapkl' => $tahap === 2 ? $item->id_prapkl : $item->id_prapkl, // untuk url review
                'profil_siswa' => [
                    'id_siswa' => $siswa->id_siswa ?? null,
                    'nama_lengkap' => $siswa->nama_lengkap ?? 'Tanpa Nama',
                    'jurusan' => $siswa?->jurusan?->nama_jurusan ?? 'Tanpa Jurusan'
                ],
                'waktu_submit' => $item->updated_at ? $item->updated_at->diffForHumans() : ($item->created_at ? $item->created_at->diffForHumans() : 'Baru saja'),
                'status_approval' => $item->status_approval,
                'tahap' => $tahap
            ];
        });

        $kelasOptions = \App\Models\Siswa::select('kelas_siswa')
            ->when($scopeJurusanId, fn ($q) => $q->where('id_jurusan', $scopeJurusanId))
            ->whereNotNull('kelas_siswa')
            ->where('kelas_siswa', '!=', '')
            ->distinct()
            ->orderBy('kelas_siswa', 'asc')
            ->pluck('kelas_siswa')
            ->values();

        $angkatanOptions = \App\Models\Siswa::when($scopeJurusanId, fn ($q) => $q->where('id_jurusan', $scopeJurusanId))
            ->whereNotNull('created_at')
            ->pluck('created_at')
            ->map(fn ($dt) => \Carbon\Carbon::parse($dt)->year)
            ->unique()
            ->sortDesc()
            ->values();

        return Inertia::render('Guru/PraPkl/Antrean', [
            'filters' => [
                'status' => $status,
                'kelas' => $kelas,
                'angkatan' => $angkatan,
                'tahap' => $tahap,
                'per_page' => (int)$perPage,
                'search' => $search,
                'kelas_options' => $kelasOptions,
                'angkatan_options' => $angkatanOptions
            ],
            'daftar_antrean' => [
                'data' => $data,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total()
            ]
        ]);
    }

    /**
     * Endpoint GET: Memuat rincian berkas untuk accordion
     */
    public function berkas(Request $request, $id)
    {
        $tahap = (int) $request->query('tahap', 1);
        $referenceType = $tahap === 2 ? 'App\Models\PengajuanPerusahaan' : 'App\Models\PraPkl';

        // Ambil status dari parent
        $statusLabel = 'Menunggu';
        if ($tahap === 2) {
            $parent = \App\Models\PengajuanPerusahaan::find($id);
            if ($parent) $statusLabel = $parent->status_approval === 'approved' ? 'Disetujui' : ($parent->status_approval === 'rejected' ? 'Ditolak' : 'Menunggu');
        } else {
            $parent = \App\Models\PraPkl::find($id);
            if ($parent) $statusLabel = $parent->status_approval === 'approved' ? 'Disetujui' : ($parent->status_approval === 'rejected' ? 'Ditolak' : 'Menunggu');
        }

        $files = File::where('reference_type', $referenceType)
                     ->where('reference_id', $id)
                     ->take(2)
                     ->get();

        $berkas = $files->map(function ($file) use ($statusLabel, $tahap) {
            $size = $file->size;
            $ukuran = $size >= 1048576 ? number_format($size / 1048576, 2) . ' MB' : number_format($size / 1024, 2) . ' KB';
            $tahapName = $tahap === 2 ? 'Tahap 2' : 'Tahap 1';

            $disk = $file->storage_disk ?? 'public';
            $urlFile = app(\App\Services\AbsensiService::class)->resolvePathUrl($disk, (string) $file->path);

            return [
                'id_file' => $file->id_file,
                'nama_dokumen' => $file->ori_name,
                'tanggal_upload' => $file->created_at ? $file->created_at->format('Y-m-d') : null,
                'ukuran_file' => $ukuran,
                'tahap' => $tahapName,
                'status' => $statusLabel,
                'url_file' => $urlFile
            ];
        });

        return response()->json([
            'berkas' => $berkas
        ]);
    }

    /**
     * Endpoint GET: Menampilkan halaman pratinjau dokumen (Review Fullscreen)
     */
    public function review(Request $request, $id)
    {
        $tahap = (int) $request->query('tahap', 1);

        if ($tahap === 2) {
            $model = PengajuanPerusahaan::with(['prapkl.siswa.jurusan', 'dokumenSyarat'])->findOrFail($id);
            $siswa = $model->prapkl->siswa ?? null;
            $catatan = $model->catatan;
        } else {
            $model = PraPkl::with(['siswa.jurusan', 'dokumenSyarat'])->findOrFail($id);
            $siswa = $model->siswa ?? null;
            $catatan = $model->catatan;
        }
        
        $berkas = $model->dokumenSyarat->take(2)->map(function ($file) {
            $size = $file->size;
            $ukuran = $size >= 1048576 ? number_format($size / 1048576, 2) . ' MB' : number_format($size / 1024, 2) . ' KB';
            
            $ext = pathinfo($file->ori_name, PATHINFO_EXTENSION);
            $filename = pathinfo($file->ori_name, PATHINFO_FILENAME);

            $disk = $file->storage_disk ?? 'public';
            $urlFile = app(\App\Services\AbsensiService::class)->resolvePathUrl($disk, (string) $file->path);

            return [
                'id_file' => $file->id_file,
                'nama_dokumen' => str_replace('_', ' ', $filename), // Buang underscore agar rapi di Tab
                'format' => ucfirst($ext),
                'ukuran_file' => $ukuran,
                'tanggal_upload' => $file->created_at ? $file->created_at->format('Y-m-d') : null,
                'url_file' => $urlFile
            ];
        });

        return Inertia::render('Guru/PraPkl/Review', [
            'id_prapkl' => $model->getKey(), // Mengembalikan primary key sesuai model (id_pengajuan atau id_prapkl)
            'profil_siswa' => [
                'nama_lengkap' => $siswa->nama_lengkap ?? 'Tanpa Nama',
                'jurusan' => $siswa?->jurusan?->nama_jurusan ?? 'Tanpa Jurusan',
                'waktu_submit' => $model->updated_at->diffForHumans()
            ],
            'catatan_sebelumnya' => $catatan,
            'berkas' => $berkas
        ]);
    }

    /**
     * Endpoint POST: Aksi mengubah status (Disetujui/Ditolak/Diperiksa) - Massal atau Satuan
     */
    public function keputusan(Request $request)
    {
        $request->validate([
            'id' => 'required|array',
            'id.*' => 'integer',
            'tahap' => 'required|integer',
            'keputusan' => 'required|in:approved,rejected',
            'catatan' => 'required_if:keputusan,rejected|nullable|string'
        ]);

        $user = Auth::user();
        $guru = $user ? Guru::where('id_user', $user->id_user)->first() : null;

        // Loop dan update massal
        foreach ($request->id as $id) {
            $updateData = [
                'status_approval' => $request->keputusan,
            ];

            if ($request->keputusan === 'rejected') {
                $updateData['catatan'] = $request->catatan;
            } elseif ($request->keputusan === 'approved') {
                if ($guru) {
                    $updateData['approved_by_kaprodi'] = $guru->id_guru;
                }
                $updateData['catatan'] = null;
            }

            if ($request->tahap == 2) {
                PengajuanPerusahaan::where('id_pengajuan', $id)->update($updateData);
            } else {
                PraPkl::where('id_prapkl', $id)->update($updateData);
            }
        }

        return response()->json([
            'message' => 'Status keputusan berhasil diperbarui.',
            'berhasil_diupdate' => count($request->id)
        ]);
    }

    /**
     * Endpoint POST: Unduh file-file terpilih sebagai arsip ZIP
     */
    public function unduhBerkas(Request $request)
    {
        $request->validate([
            'id_prapkl' => 'required|array',
            'id_prapkl.*' => 'integer|exists:prapkl,id_prapkl',
        ]);

        $files = File::where('reference_type', 'App\Models\PraPkl')
                     ->whereIn('reference_id', $request->id_prapkl)
                     ->get();

        if ($files->isEmpty()) {
            return response()->json(['error' => 'Tidak ada berkas yang dapat diunduh.'], 404);
        }

        $zip = new ZipArchive;
        $zipFileName = 'berkas_prapkl_' . time() . '.zip';
        // Buat zip di folder storage lokal
        $zipFilePath = storage_path('app/public/' . $zipFileName);

        if ($zip->open($zipFilePath, ZipArchive::CREATE) === TRUE) {
            foreach ($files as $file) {
                $disk = $file->storage_disk ?? 'public';
                $fileContents = Storage::disk($disk)->get($file->path);
                
                if ($fileContents !== null) {
                    // Cari nama siswa untuk menyusun nama file di dalam ZIP
                    $praPkl = PraPkl::with('siswa')->find($file->reference_id);
                    $namaSiswa = $praPkl && $praPkl->siswa ? Str::slug($praPkl->siswa->nama_lengkap) : 'Siswa';
                    
                    $namaDiZip = $namaSiswa . '_' . $file->ori_name;
                    $zip->addFromString($namaDiZip, $fileContents);
                }
            }
            $zip->close();
        } else {
            return response()->json(['error' => 'Gagal membuat arsip ZIP.'], 500);
        }

        // Return file .zip ke client menggunakan streamDownload untuk menghindari bug sendfile pada Nginx/Docker
        // yang sering menyebabkan unduhan menjadi 0 byte (file kosong).
        return response()->streamDownload(function () use ($zipFilePath) {
            $stream = fopen($zipFilePath, 'r');
            fpassthru($stream);
            fclose($stream);
        }, $zipFileName, ['Content-Type' => 'application/zip']);
    }
    /**
     * Endpoint GET: Unduh file-file berdasarkan filter sebagai arsip ZIP
     */
    public function downloadBerkas(Request $request)
    {
        $status = $request->query('status');
        $kelas = $request->query('kelas');
        $angkatan = $request->query('angkatan');
        $tahap = (int) $request->query('tahap', 1);

        if (!$status && !$kelas && !$angkatan) {
            return abort(400, 'Minimal 1 filter harus aktif untuk mengunduh.');
        }

        $user = Auth::user();
        $guru = $user ? Guru::where('id_user', $user->id_user)->first() : null;
        $scopeJurusanId = ($user && !$user->hasRole('admin') && $guru?->id_jurusan)
            ? (int) $guru->id_jurusan
            : null;

        if ($tahap === 2) {
            $query = PengajuanPerusahaan::with(['prapkl.siswa.jurusan'])->whereNotNull('status_approval');
            if ($scopeJurusanId) {
                $query->whereHas('prapkl.siswa', fn ($q) => $q->where('id_jurusan', $scopeJurusanId));
            }
        } else {
            $query = PraPkl::with(['siswa.jurusan'])->whereNotNull('status_approval');
            if ($scopeJurusanId) {
                $query->whereHas('siswa', fn ($q) => $q->where('id_jurusan', $scopeJurusanId));
            }
        }

        if ($status) {
            $query->where('status_approval', $status);
        }

        if ($kelas) {
            if ($tahap === 2) {
                $query->whereHas('prapkl.siswa', function ($q) use ($kelas) {
                    $q->where('kelas_siswa', $kelas);
                });
            } else {
                $query->whereHas('siswa', function ($q) use ($kelas) {
                    $q->where('kelas_siswa', $kelas);
                });
            }
        }

        if ($angkatan) {
            if ($tahap === 2) {
                $query->whereHas('prapkl.siswa', function ($q) use ($angkatan) {
                    $q->whereYear('created_at', $angkatan);
                });
            } else {
                $query->whereHas('siswa', function ($q) use ($angkatan) {
                    $q->whereYear('created_at', $angkatan);
                });
            }
        }
        
        $search = $request->query('search');
        if ($search) {
            $likeOp = DB::getDriverName() === 'pgsql' ? 'ilike' : 'like';
            if ($tahap === 2) {
                $query->whereHas('prapkl.siswa', function ($q) use ($search, $likeOp) {
                    $q->where('nama_lengkap', $likeOp, '%' . $search . '%');
                });
            } else {
                $query->whereHas('siswa', function ($q) use ($search, $likeOp) {
                    $q->where('nama_lengkap', $likeOp, '%' . $search . '%');
                });
            }
        }
        
        $items = $query->get();
        if ($items->isEmpty()) {
            return response()->json(['error' => 'Tidak ada berkas yang sesuai filter.'], 404);
        }

        $zip = new ZipArchive;
        $zipFileName = 'berkas_prapkl_' . time() . '.zip';
        $zipFilePath = storage_path('app/public/' . $zipFileName);
        
        // Buat nama root folder berdasarkan filter
        $folderName = ($status ?: 'SemuaStatus') . '-' . ($kelas ?: 'SemuaKelas') . '-' . ($angkatan ?: 'SemuaAngkatan') . '-Fase' . $tahap;

        if ($zip->open($zipFilePath, ZipArchive::CREATE) === TRUE) {
            foreach ($items as $item) {
                $referenceId = $tahap === 2 ? $item->id_pengajuan : $item->id_prapkl;
                $referenceType = $tahap === 2 ? 'App\Models\PengajuanPerusahaan' : 'App\Models\PraPkl';
                $siswa = $tahap === 2 ? ($item->prapkl->siswa ?? null) : ($item->siswa ?? null);
                
                $namaSiswa = $siswa ? Str::slug($siswa->nama_lengkap) : 'Siswa_Tanpa_Nama';

                $files = File::where('reference_type', $referenceType)
                             ->where('reference_id', $referenceId)
                             ->get();
                             
                foreach ($files as $file) {
                    $disk = $file->storage_disk ?? 'public';
                    $fileContents = Storage::disk($disk)->get($file->path);
                    if ($fileContents !== null) {
                        $pathInZip = $folderName . '/' . $namaSiswa . '/' . $file->ori_name;
                        $zip->addFromString($pathInZip, $fileContents);
                    }
                }
            }
            $zip->close();
        } else {
            return response()->json(['error' => 'Gagal membuat arsip ZIP.'], 500);
        }

        return response()->streamDownload(function () use ($zipFilePath) {
            $stream = fopen($zipFilePath, 'r');
            fpassthru($stream);
            fclose($stream);
        }, $zipFileName, ['Content-Type' => 'application/zip']);
    }
}
