<?php

namespace App\Http\Controllers\Siswa;

use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Siswa\UploadBerkasAwalRequest;
use App\Models\PraPkl;
use App\Models\Siswa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\File;
use App\Models\Perusahaan;
use App\Models\PengajuanPerusahaan;

class PraPklController extends Controller
{

    public function index()
    {
        // Panggil helper untuk mendapatkan data (agar tidak duplikat dengan getValidasiDokumen)
        $data = $this->getValidasiDataArray();
        
        // Pastikan bukan error response (array dengan key 'error')
        if (isset($data['error'])) {
            // Bisa redirect atau throw exception, untuk sekarang kita pass error ke Vue
            return Inertia::render('PraPkl/Validasi', ['error' => $data['error']]);
        }
        
        // REDIRECT LOGIC: Jika siswa sudah di Fase 5 dan tanggal PKL sudah mulai
        if ($data['step_aktif'] === 5) {
            $periodeAktif = \App\Models\PeriodePkl::where('is_active', true)->first();
            if ($periodeAktif && $periodeAktif->tanggal_mulai) {
                $tanggalMulai = \Carbon\Carbon::parse($periodeAktif->tanggal_mulai);
                if (\Carbon\Carbon::now()->startOfDay()->gte($tanggalMulai->startOfDay())) {
                    return redirect()->route('dashboard'); 
                }
            }
        }

        // Tambahkan batasan upload statis
        $data['batasan_upload'] = [
            'maksimal_file' => 2,
            'maksimal_ukuran_mb' => 2,
            'tipe_diizinkan' => ['application/pdf', 'image/jpeg', 'image/png']
        ];

        return Inertia::render('PraPkl/Validasi', $data);
    }
    
    /**
     * Helper Method untuk mengambil data validasi dalam bentuk Array
     */
    private function getValidasiDataArray()
    {
        $user = Auth::user();
        if (!$user) return ['error' => 'Unauthorized'];

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) return ['error' => 'Data profil siswa tidak ditemukan'];

        $praPkl = PraPkl::with('dokumenSyarat')->where('id_siswa', $siswa->id_siswa)->first();

        $stepAktif = 1;
        $statusApproval = null;
        $catatanPenolakan = null;
        $riwayatUpload = [];

        if ($praPkl) {
            $statusApproval = $praPkl->status_approval;
            $catatanPenolakan = $praPkl->catatan;
            $dokumenSumber = $praPkl->dokumenSyarat;
            
            if (in_array($statusApproval, ['pending', 'rejected'])) {
                $stepAktif = 2;
            } elseif ($statusApproval === 'approved') {
                $stepAktif = 3; 
                
                // Cek Fase 4 / 5 dari PengajuanPerusahaan
                $pengajuan = PengajuanPerusahaan::with(['dokumenSyarat', 'perusahaan.icon'])->where('id_prapkl', $praPkl->id_prapkl)->first();
                if ($pengajuan) {
                    $statusApproval = $pengajuan->status_approval;
                    $catatanPenolakan = $pengajuan->catatan;
                    
                    if ($statusApproval === 'rejected') {
                        $stepAktif = 3; // Kembalikan ke Fase 3
                        $dokumenSumber = []; // Tidak memuat dokumen karena harus pilih baru
                    } else {
                        $stepAktif = 4;
                        $dokumenSumber = $pengajuan->dokumenSyarat;
                        if ($statusApproval === 'approved') {
                            $stepAktif = 5;
                            // Siapkan detail penempatan untuk Fase 5
                            if ($pengajuan->perusahaan) {
                                $periodeAktif = \App\Models\PeriodePkl::where('is_active', true)->first();
                                $waktuMagang = 'Belum Diatur';
                                $periodeStr = 'Belum Diatur';
                                
                                if ($periodeAktif && $periodeAktif->tanggal_mulai && $periodeAktif->tanggal_selesai) {
                                    $mulai = \Carbon\Carbon::parse($periodeAktif->tanggal_mulai);
                                    $selesai = \Carbon\Carbon::parse($periodeAktif->tanggal_selesai);
                                    
                                    $diffBulan = $mulai->diffInMonths($selesai);
                                    $waktuMagang = $diffBulan . ' Bulan';
                                    
                                    $mulaiStr = $mulai->translatedFormat('F Y');
                                    $selesaiStr = $selesai->translatedFormat('F Y');
                                    $periodeStr = $mulaiStr . ' - ' . $selesaiStr;
                                }

                                $detailPenempatan = [
                                    'nama_perusahaan' => $pengajuan->perusahaan->nama_perusahaan,
                                    'lokasi' => $pengajuan->perusahaan->alamat_perusahaan,
                                    'icon_url' => $pengajuan->perusahaan->icon ? asset('storage/' . $pengajuan->perusahaan->icon->path) : null,
                                    'bidang_diperoleh' => $pengajuan->perusahaan->bidang_usaha,
                                    'nama_mentor' => null, // Placeholder
                                    'posisi_mentor' => null, // Placeholder
                                    'waktu_magang' => $waktuMagang,
                                    'periode_magang' => $periodeStr
                                ];
                            }
                        }
                    }
                }
            }
            
            foreach ($dokumenSumber as $dokumen) {
                $disk = $dokumen->storage_disk ?? 'public';
                $urlFile = app(\App\Services\AbsensiService::class)->resolvePathUrl($disk, (string) $dokumen->path);

                $riwayatUpload[] = [
                    'id_file' => $dokumen->id_file,
                    'nama_dokumen' => $dokumen->ori_name,
                    'tanggal_upload' => $dokumen->created_at->translatedFormat('d F Y'),
                    'status_file' => $statusApproval ?? 'pending',
                    'url_file' => $urlFile,
                    'can_delete' => $statusApproval === 'rejected' || $statusApproval === null
                ];
            }
        }

        return [
            'step_aktif' => $stepAktif,
            'status_approval' => $statusApproval,
            'catatan_penolakan' => $catatanPenolakan,
            'riwayat_upload' => $riwayatUpload,
            'detail_penempatan' => $detailPenempatan ?? null,
            'url_template_izin' => asset('storage/templates/template-surat-izin-orang-tua.pdf'),
            'url_template_pengantar' => asset('storage/templates/template-surat-pengantar.pdf'),
            'url_panduan_pkl' => asset('storage/templates/panduan-awal-pkl.pdf')
        ];
    }
    
    /**
     * Endpoint GET: Mengambil data untuk halaman Validasi Dokumen
     */
    public function getValidasiDokumen()
    {
        $data = $this->getValidasiDataArray();
        if (isset($data['error'])) {
            return response()->json(['error' => $data['error']], 404);
        }

        return response()->json($data);
    }
    /**
     * Endpoint POST: Memproses form upload file
     */
    public function uploadBerkasAwal(UploadBerkasAwalRequest $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        
        if (!$siswa) {
            return response()->json(['error' => 'Data siswa tidak ditemukan.'], 404);
        }

        $tahunAjaranStr = date('Y'); 
        $jurusanStr     = Str::slug($siswa->jurusan?->nama_jurusan ?? 'jurusan-default'); 
        $kelasStr       = Str::slug($siswa->kelas_siswa ?? 'kelas-default'); 
        $namaStr        = Str::slug($siswa->nama_lengkap ?? 'nama-siswa'); 

        // Membentuk path sesuai rancangan repositori Anda
        $folderPath = "prapkl/{$tahunAjaranStr}/{$jurusanStr}/{$kelasStr}/{$namaStr}";

        $uploadedPaths = []; 
        $disk = app(\App\Services\AbsensiService::class)->resolveStorageDisk();

        try {
            return DB::transaction(function () use ($request, $siswa, $user, $folderPath, $disk, &$uploadedPaths) {
                
                $praPkl = PraPkl::where('id_siswa', $siswa->id_siswa)->lockForUpdate()->first();

                if (!$praPkl) {
                    // Buat data PraPkl baru jika belum ada
                    $praPkl = PraPkl::create([
                        'id_siswa' => $siswa->id_siswa,
                        'id_periode' => 1, // Default periode aktif
                        'status_approval' => null,
                    ]);
                }

                // Cek Kuota & Wajib 2 File
                $jumlahFileMasuk = count($request->file('dokumen_pendukung'));
                $fileSaatIni = File::where('reference_type', 'App\Models\PraPkl')
                                   ->where('reference_id', $praPkl->id_prapkl) 
                                   ->count();
                
                $kuotaTersisa = 2 - $fileSaatIni;

                if ($jumlahFileMasuk !== $kuotaTersisa) {
                    return response()->json([
                        'message' => "Anda harus mengunggah tepat $kuotaTersisa berkas sekaligus.",
                        'errors' => ['dokumen_pendukung' => ["Harus mengunggah tepat $kuotaTersisa berkas."]]
                    ], 422);
                }

                // Proses Upload & Simpan Data
                foreach ($request->file('dokumen_pendukung') as $uploadedFile) {
                    
                    $path = Storage::disk($disk)->put($folderPath, $uploadedFile);                    
                    $uploadedPaths[] = $path;

                    // Catat di database
                    File::create([
                        'reference_type' => 'App\Models\PraPkl',
                        'reference_id'   => $praPkl->id_prapkl,
                        'path'           => $path,
                        'storage_disk'   => $disk,
                        'ori_name'       => $uploadedFile->getClientOriginalName(),
                        'stored_name'    => basename($path), 
                        'uploaded_by'    => $user->id_user
                    ]);
                }

                $totalAkhir = $fileSaatIni + $jumlahFileMasuk;
                $pesanResponse = "Berkas berhasil diunggah.";
                
                if ($totalAkhir == 2) {
                    $praPkl->update([
                        'status_approval' => 'pending'
                    ]);
                    $pesanResponse = "Semua berkas lengkap. Menunggu validasi.";
                }

                return response()->json([
                    'message' => $pesanResponse,
                    'step_aktif' => ($totalAkhir == 2) ? 2 : 1,
                    'status_approval' => $praPkl->status_approval
                ], 200);
            });

        } catch (\Exception $e) {
            // Garbage Collector: Menghapus fisik file jika pangkalan data gagal (menjaga MinIO tetap bersih)
            foreach ($uploadedPaths as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }

            return response()->json([
                'error' => 'Gagal memproses unggahan. Sistem telah membatalkan seluruh operasi.',
                'detail' => $e->getMessage() 
            ], 500);
        }
    }

    /**
     * Endpoint DELETE: Menghapus file dan membuang fisik file dari server
     * Kontrak API Poin 4: Aksi Hapus Berkas (Recovery Penolakan)
     */
    public function hapusBerkas($id_file)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }
        try {
            DB::beginTransaction();
            // 1. Cari file berdasarkan ID dan pastikan file ini milik user yang sedang login
            $file = File::where('id_file', $id_file)
                        ->where('uploaded_by', $user->id_user)
                        ->first();

            if (!$file) {
                return response()->json(['error' => 'File tidak ditemukan atau Anda tidak memiliki akses.'], 404);
            }

            // 2. Proteksi (Gatekeeper): Cek reference_type
            if ($file->reference_type === 'App\Models\PengajuanPerusahaan') {
                $pengajuan = PengajuanPerusahaan::find($file->reference_id);
                if ($pengajuan && $pengajuan->status_approval !== 'rejected') {
                    $jumlahFileSaatIni = File::where('reference_type', 'App\Models\PengajuanPerusahaan')->where('reference_id', $pengajuan->id_pengajuan)->count();
                    if ($jumlahFileSaatIni == 2) {
                        return response()->json(['error' => 'Berkas sedang dikunci. Hanya dapat diubah jika status ditolak.'], 403);
                    }
                }
            } else {
                $praPkl = PraPkl::find($file->reference_id);
                if ($praPkl && $praPkl->status_approval !== 'rejected') {
                    // Kecuali jika file baru 1 (belum di-submit sebagai pending), maka boleh dihapus
                    $jumlahFileSaatIni = File::where('reference_type', 'App\Models\PraPkl')->where('reference_id', $praPkl->id_prapkl)->count();
                    if ($jumlahFileSaatIni == 2) {
                        return response()->json(['error' => 'Berkas sedang dikunci. Hanya dapat diubah jika status ditolak.'], 403);
                    }
                }
            }

            // 3. Garbage Collection: Hapus file fisik dari Storage (Server)
            if (Storage::disk($file->storage_disk)->exists($file->path)) {
                Storage::disk($file->storage_disk)->delete($file->path);
            }
            // 4. Simpan info sebelum data file dihapus dari DB
            $refId = $file->reference_id;
            $refType = $file->reference_type;
            
            // 5. Hapus data dari database
            $file->delete();

            // 6. Cek sisa file
            $sisaFile = File::where('reference_type', $refType)
                            ->where('reference_id', $refId)
                            ->count();

            // 7. Logika Kontrak API: Reset status jika sisa file tidak lengkap (kurang dari kuota) atau jika sebelumnya rejected
            if ($refType === 'App\Models\PengajuanPerusahaan') {
                $pengajuanReset = PengajuanPerusahaan::find($refId);
                if ($pengajuanReset && ($sisaFile === 0 || $pengajuanReset->status_approval === 'rejected')) {
                    $pengajuanReset->update(['status_approval' => null, 'catatan' => null]);
                }
            } else {
                $praPklReset = PraPkl::find($refId);
                if ($praPklReset && ($sisaFile < 2 || $praPklReset->status_approval === 'rejected')) {
                    $praPklReset->update(['status_approval' => null, 'catatan' => null]);
                }
            }

            // 8. Tentukan step_aktif untuk respons
            $stepAktif = 1;
            if ($refType === 'App\Models\PengajuanPerusahaan') {
                $stepAktif = ($sisaFile === 0) ? 3 : 4;
            } else {
                $stepAktif = ($sisaFile === 0) ? 1 : 2;
            }

            DB::commit();
            return response()->json([
                'message' => 'Berkas fisik dan data berhasil dihapus.',
                'sisa_file' => $sisaFile,
                'step_aktif' => $stepAktif
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Gagal menghapus berkas: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint GET: Memuat daftar perusahaan beserta kategori dan ketersediaan kuota
     */
    public function getDaftarPerusahaan()
    {
        // 1. Ambil semua data perusahaan aktif beserta relasi pengajuan dan icon
        $perusahaanData = Perusahaan::with(['pengajuan' => function ($q) {
            $q->where('status_approval', 'approved'); // Hanya hitung yang sudah disetujui
        }, 'icon'])->where('is_active', true)->get();

        // 2. Format daftar perusahaan dan kumpulkan kategori
        $kategoriSet = [];
        $daftarPerusahaan = [];

        foreach ($perusahaanData as $p) {
            $bidangUsaha = $p->bidang_usaha ?? 'Lainnya';
            $kategoriSet[$bidangUsaha] = true;

            // Hitung sisa kuota (slot tersisa)
            $kuotaMaksimal = $p->kuota_maksimal ?? 0;
            $siswaApproved = $p->pengajuan->count();
            $slotTersisa = max(0, $kuotaMaksimal - $siswaApproved);

            // Tentukan lokasi singkat (misalnya ambil nama kota dari alamat)
            $lokasi = 'Tidak diketahui';
            if ($p->alamat_perusahaan) {
                $parts = explode(',', $p->alamat_perusahaan);
                $lokasi = trim($parts[0]); // Asumsi bagian pertama adalah nama daerah/kota
            }

            $iconUrl = null;
            if ($p->icon) {
                $iconUrl = app(\App\Services\AbsensiService::class)->resolveFileUrl($p->icon);
            } else {
                $slug = \Illuminate\Support\Str::slug($bidangUsaha);
                $iconDisk = app(\App\Services\AbsensiService::class)->resolveStorageDisk();
                $iconUrl = $iconDisk === 's3'
                    ? app(\App\Services\AbsensiService::class)->resolvePathUrl('s3', 'prapkl-perusahaan/' . $slug . '.png')
                    : null;
            }

            $daftarPerusahaan[] = [
                'id_perusahaan' => $p->id_perusahaan,
                'nama_perusahaan' => $p->nama_perusahaan,
                'bidang_usaha' => $bidangUsaha,
                'lokasi' => $lokasi,
                'slot_tersisa' => $slotTersisa,
                'icon_url' => $iconUrl
            ];
        }

        // 3. Susun daftar kategori (Semua Kategori di awal)
        $kategoriTersedia = ['Semua Kategori'];
        $kategoriTersedia = array_merge($kategoriTersedia, array_keys($kategoriSet));

        return response()->json([
            'step_aktif' => 3,
            'kategori_tersedia' => $kategoriTersedia,
            'daftar_perusahaan' => $daftarPerusahaan
        ]);
    }

    /**
     * Endpoint GET: Memuat detail perusahaan berdasarkan ID
     */
    public function getDetailPerusahaan($id)
    {
        $perusahaan = Perusahaan::where('id_perusahaan', $id)->where('is_active', true)->first();

        if (!$perusahaan) {
            return response()->json(['error' => 'Perusahaan tidak ditemukan atau tidak aktif.'], 404);
        }

        // Format alamat_lengkap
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
                'longitude' => $perusahaan->longitude
            ],
            'benefit' => $perusahaan->benefit ?? [],
            'keahlian' => $perusahaan->keahlian ?? [],
            'kontak' => [
                'email' => $perusahaan->email,
                'telepon' => $perusahaan->nomor_telepon // pastikan menggunakan nomor_telepon
            ]
        ]);
    }

    /**
     * Endpoint POST: Siswa memilih perusahaan
     */
    public function pilihPerusahaan(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $request->validate([
            'id_perusahaan' => 'required|integer|exists:perusahaan,id_perusahaan'
        ]);

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return response()->json(['error' => 'Siswa tidak ditemukan.'], 404);
        }

        $praPkl = PraPkl::where('id_siswa', $siswa->id_siswa)
            ->where('status_approval', 'approved')
            ->first();

        if (!$praPkl) {
            return response()->json(['error' => 'Akses ditolak. Validasi berkas awal belum disetujui.'], 403);
        }

        // Cek pengajuan yang ada
        $pengajuan = PengajuanPerusahaan::where('id_prapkl', $praPkl->id_prapkl)->first();

        if ($pengajuan) {
            if (in_array($pengajuan->status_approval, ['pending', 'approved'])) {
                return response()->json(['error' => 'Anda sudah mengajukan perusahaan dan sedang diproses atau disetujui.'], 400);
            }
            
            // Hapus file fisik dan record dari DB jika ada (untuk membersihkan sisa penolakan)
            $fileLama = File::where('reference_type', 'App\Models\PengajuanPerusahaan')
                            ->where('reference_id', $pengajuan->id_pengajuan)->get();
            foreach ($fileLama as $f) {
                if (\Illuminate\Support\Facades\Storage::disk('s3')->exists($f->path)) {
                    \Illuminate\Support\Facades\Storage::disk('s3')->delete($f->path);
                }
                $f->delete();
            }
        }

        // UpdateOrCreate (Update jika belum di-pending/approved, Create jika null)
        PengajuanPerusahaan::updateOrCreate(
            ['id_prapkl' => $praPkl->id_prapkl],
            [
                'id_perusahaan' => $request->id_perusahaan,
                'status_approval' => null, // Reset status agar bisa mulai unggah berkas
                'catatan' => null
            ]
        );

        return response()->json([
            'message' => 'Perusahaan berhasil dipilih.',
            'step_aktif' => 4
        ]);
    }
    /**
     * Endpoint GET: Memuat status Fase 4 (Validasi Dokumen Lanjutan)
     */
    public function getValidasiLanjutan()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return response()->json(['error' => 'Data siswa tidak ditemukan.'], 404);
        }

        $praPkl = PraPkl::where('id_siswa', $siswa->id_siswa)->first();
        if (!$praPkl) {
            return response()->json(['error' => 'Data Pra-PKL tidak ditemukan.'], 404);
        }

        // Cari pengajuan perusahaan terbaru
        $pengajuan = PengajuanPerusahaan::with('dokumenSyarat')->where('id_prapkl', $praPkl->id_prapkl)->first();

        $stepAktif = 4; // Default Fase 4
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
                $labelStatus = 'Draft (Belum Lengkap)';
                if ($statusApproval === 'pending') $labelStatus = 'Menunggu';
                if ($statusApproval === 'rejected') $labelStatus = 'Ditolak';
                if ($statusApproval === 'approved') $labelStatus = 'Diterima';

                $disk = $dokumen->storage_disk ?? 'public';
                $urlFile = app(\App\Services\AbsensiService::class)->resolvePathUrl($disk, (string) $dokumen->path);

                $riwayatUpload[] = [
                    'id_file' => $dokumen->id_file,
                    'nama_dokumen' => $dokumen->ori_name,
                    'tanggal_upload' => $dokumen->created_at->translatedFormat('d/m/Y'),
                    'status_file' => $labelStatus,
                    'url_file' => $urlFile,
                    'can_delete' => $statusApproval === 'rejected'
                ];
            }
        }

        return response()->json([
            'step_aktif' => $stepAktif,
            'status_approval' => $statusApproval,
            'catatan_penolakan' => $catatanPenolakan,
            'url_template_izin' => asset('storage/templates/template-surat-izin-orang-tua.pdf'),
            'url_template_pengantar' => asset('storage/templates/template-surat-pengantar.pdf'),
            'batasan_upload' => [
                'maksimal_file' => 2,
                'maksimal_ukuran_mb' => 2,
                'tipe_diizinkan' => ['application/pdf', 'image/jpeg', 'image/png']
            ],
            'riwayat_upload' => $riwayatUpload
        ]);
    }

    /**
     * Endpoint POST: Upload berkas lanjutan (Fase 4)
     */
    public function uploadBerkasLanjutan(UploadBerkasAwalRequest $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return response()->json(['error' => 'Data siswa tidak ditemukan.'], 404);
        }

        $praPkl = PraPkl::where('id_siswa', $siswa->id_siswa)->first();
        if (!$praPkl) {
            return response()->json(['error' => 'Data Pra-PKL tidak ditemukan.'], 404);
        }

        $tahunAjaranStr = date('Y'); 
        $jurusanStr     = Str::slug($siswa->jurusan?->nama_jurusan ?? 'jurusan-default'); 
        $kelasStr       = Str::slug($siswa->kelas_siswa ?? 'kelas-default'); 
        $namaStr        = Str::slug($siswa->nama_lengkap ?? 'nama-siswa'); 

        // Path folder khusus untuk file lanjutan
        $folderPath = "prapkl_lanjutan/{$tahunAjaranStr}/{$jurusanStr}/{$kelasStr}/{$namaStr}";

        $uploadedPaths = []; 
        $disk = app(\App\Services\AbsensiService::class)->resolveStorageDisk();

        try {
            return DB::transaction(function () use ($request, $siswa, $user, $folderPath, $praPkl, $disk, &$uploadedPaths) {
                
                // Cari pengajuan perusahaan terbaru
                $pengajuan = PengajuanPerusahaan::where('id_prapkl', $praPkl->id_prapkl)->lockForUpdate()->first();

                if (!$pengajuan) {
                    return response()->json(['error' => 'Anda belum memilih perusahaan.'], 403);
                }

                if (in_array($pengajuan->status_approval, ['pending', 'approved'])) {
                    return response()->json(['error' => 'Status pengajuan Anda sedang diproses atau sudah disetujui, tidak dapat menambah file.'], 403);
                }

                $jumlahFileMasuk = count($request->file('dokumen_pendukung'));
                $fileSaatIni = File::where('reference_type', 'App\Models\PengajuanPerusahaan')
                                   ->where('reference_id', $pengajuan->id_pengajuan) 
                                   ->count();
                
                if (($fileSaatIni + $jumlahFileMasuk) > 2) {
                    return response()->json([
                        'error' => 'Jumlah maksimal dokumen adalah 2. Anda saat ini memiliki ' . $fileSaatIni . ' dokumen tersimpan.'
                    ], 422);
                }

                foreach ($request->file('dokumen_pendukung') as $fileUpload) {
                    $originalName = $fileUpload->getClientOriginalName();
                    
                    // Simpan file ke storage
                    $path = \Illuminate\Support\Facades\Storage::disk($disk)->put($folderPath, $fileUpload);
                    if (!$path) {
                        throw new \Exception("Gagal menyimpan file {$originalName} ke storage.");
                    }
                    $uploadedPaths[] = $path; // Catat path jika sewaktu-waktu harus rollback fisik

                    // Simpan data file di database (relasi ke PengajuanPerusahaan)
                    File::create([
                        'reference_type' => 'App\Models\PengajuanPerusahaan',
                        'reference_id'   => $pengajuan->id_pengajuan,
                        'path'           => $path,
                        'storage_disk'   => $disk,
                        'ori_name'       => $originalName,
                        'stored_name'    => basename($path),
                        'uploaded_by'    => $user->id_user
                    ]);
                }

                $totalAkhir = $fileSaatIni + $jumlahFileMasuk;

                // Jika sudah genap 2, ganti status jadi pending (terkunci)
                if ($totalAkhir == 2) {
                    $pengajuan->update([
                        'status_approval' => 'pending',
                        'tanggal_pengajuan' => now()
                    ]);
                }
                
                return response()->json([
                    'message' => 'Berkas berhasil dikirim dan menunggu validasi.',
                    'status_approval' => $pengajuan->status_approval
                ]);
            });
        } catch (\Exception $e) {
            // Hapus file fisik jika terjadi kegagalan (rollback manual)
            foreach ($uploadedPaths as $p) {
                if (\Illuminate\Support\Facades\Storage::disk($disk)->exists($p)) {
                    \Illuminate\Support\Facades\Storage::disk($disk)->delete($p);
                }
            }
            return response()->json(['error' => 'Terjadi kesalahan sistem: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint GET: Memuat status Fase 5 (Siap PKL / Ringkasan Penempatan)
     */
    public function getStatusPenempatan()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }

        $siswa = Siswa::where('id_user', $user->id_user)->first();
        if (!$siswa) {
            return response()->json(['error' => 'Data siswa tidak ditemukan.'], 404);
        }

        $praPkl = PraPkl::where('id_siswa', $siswa->id_siswa)->first();
        if (!$praPkl) {
            return response()->json(['error' => 'Data Pra-PKL tidak ditemukan.'], 404);
        }

        $pengajuan = PengajuanPerusahaan::with('dokumenSyarat')->where('id_prapkl', $praPkl->id_prapkl)->first();
        
        // Pastikan sudah disetujui
        if (!$pengajuan || $pengajuan->status_approval !== 'approved') {
            return response()->json(['error' => 'Validasi lanjutan belum disetujui.'], 403);
        }

        // Ambil data perusahaan terkait pengajuan ini
        $perusahaan = Perusahaan::with('icon')->find($pengajuan->id_perusahaan);
        
        $lokasi = 'Tidak diketahui';
        if ($perusahaan && $perusahaan->alamat_perusahaan) {
            $parts = explode(',', $perusahaan->alamat_perusahaan);
            $lokasi = trim($parts[0]);
        }
        
        $iconUrl = null;
        if ($perusahaan && $perusahaan->icon) {
            $iconUrl = asset('storage/' . $perusahaan->icon->path);
        }

        // Hitung durasi secara kasar (dalam bulan) berdasarkan tanggal
        $durasiBulan = 6;
        $rentangWaktu = 'Menunggu Jadwal';
        if ($perusahaan && $perusahaan->tanggal_awal_pkl && $perusahaan->tanggal_akhir_pkl) {
            try {
                $start = \Carbon\Carbon::parse($perusahaan->tanggal_awal_pkl);
                $end = \Carbon\Carbon::parse($perusahaan->tanggal_akhir_pkl);
                $durasiBulan = $start->diffInMonths($end) ?: 1;
                
                $rentangWaktu = $start->translatedFormat('F Y') . ' - ' . $end->translatedFormat('F Y');
            } catch (\Exception $e) {
                // Abaikan jika parsing gagal
            }
        }

        // Ambil pembimbing perusahaan jika ada
        $namaMentor = $perusahaan->nama_pembimbing_perusahaan_1 ?? null;
        $inisialMentor = null;
        if ($namaMentor) {
            $words = explode(' ', trim($namaMentor));
            if (count($words) >= 2) {
                $inisialMentor = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
            } else {
                $inisialMentor = strtoupper(substr($words[0], 0, 2));
            }
        }

        return response()->json([
            'step_aktif' => 5,
            'detail_penempatan' => [
                'perusahaan' => [
                    'nama' => $perusahaan->nama_perusahaan ?? 'Perusahaan tidak ditemukan',
                    'lokasi' => $lokasi,
                    'logo_url' => $iconUrl
                ],
                'mentor' => [
                    'nama' => $namaMentor,
                    'jabatan' => 'Pembimbing Industri', // Bisa diambil dari kolom database jika ada
                    'inisial' => $inisialMentor
                ],
                'waktu_magang' => [
                    'durasi_bulan' => $durasiBulan,
                    'teks_durasi' => $durasiBulan . ' Bulan',
                    'rentang_waktu' => $rentangWaktu
                ],
                'bidang_diperoleh' => [
                    'nama_bidang' => $perusahaan->bidang_usaha ?? 'Lainnya',
                    'keterangan' => 'Siswa PKL'
                ]
            ],
            'url_panduan_pkl' => asset('storage/dokumen/Buku_Panduan_PKL.pdf')
        ]);
    }
}