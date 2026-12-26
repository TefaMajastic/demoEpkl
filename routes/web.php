<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Siswa\PraPklController;
use App\Http\Controllers\Siswa\DashboardController;
use App\Http\Controllers\Siswa\JurnalController;
use App\Http\Controllers\Siswa\AbsensiController;
use App\Http\Controllers\Guru\AbsensiController as GuruAbsensiController;
use App\Http\Controllers\Guru\DashboardController as GuruDashboardController;
use App\Http\Controllers\Guru\DemoResetController as GuruDemoResetController;
use App\Http\Controllers\Guru\JurnalController as GuruJurnalController;
use App\Http\Controllers\Guru\KoordinatController as GuruKoordinatController;
use App\Http\Controllers\Guru\LaporanController as GuruLaporanController;
use App\Http\Controllers\Guru\PenilaianController as GuruPenilaianController;
use App\Http\Controllers\Guru\PraPklController as GuruPraPklController;
use App\Http\Controllers\Guru\ProfilController as GuruProfilController;
use App\Http\Controllers\Guru\SiswaController as GuruSiswaController;
use App\Http\Controllers\Guru\VisitController as GuruVisitController;
use App\Http\Controllers\Siswa\VisitController as SiswaVisitController;
use App\Http\Controllers\Siswa\ProfilPerusahaanController;
use App\Http\Controllers\Siswa\PenilaianController;
use App\Http\Controllers\Siswa\SiswaBimbinganController;
use App\Http\Controllers\Siswa\JadwalController;
use App\Http\Controllers\Siswa\SetupPklController;
use App\Http\Controllers\Admin\AdminBulkUploadController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminGuruController;
use App\Http\Controllers\Admin\AdminJadwalTemplateController;
use App\Http\Controllers\Admin\AdminLaporanRevisiController;
use App\Http\Controllers\Admin\AdminMasterDataController;
use App\Http\Controllers\Admin\AdminPenempatanController;
use App\Http\Controllers\Admin\AdminPengalihanController;
use App\Http\Controllers\Admin\AdminPerusahaanController;
use App\Http\Controllers\Admin\AdminProfilController;
use App\Http\Controllers\Dudi\DudiPortalController;
use App\Http\Controllers\Dudi\MagicLinkAuthController;
use App\Http\Controllers\PklController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;

/*
|--------------------------------------------------------------------------
| HALAMAN PUBLIK (GUEST)
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/dashboard'); // sementara untuk web demo

// Akses Cepat Portal DUDI via Magic Link WA + PIN 6 Digit (Guest/Publik dengan Token Hash)
Route::get('/dudi/masuk/{token}', [MagicLinkAuthController::class, 'show'])
    ->name('dudi.magic.show');
Route::post('/dudi/masuk/{token}', [MagicLinkAuthController::class, 'authenticate'])
    ->name('dudi.magic.auth');

// Route::get('/', function () {
//     if (Auth::check()){
//         $role = Auth::user()->role;
//         if ($role === 'siswa') return redirect()->route('dashboard');
//         if ($role === 'guru') return redirect()->route('dashboard');
//         if ($role === 'dudi') return redirect()->route('dashboard');
//     }

//     return Inertia::render('General/Welcome', [
//         'canLogin' => Route::has('login'),
//     ]);
// });

/*
|--------------------------------------------------------------------------
| HALAMAN TER-AUTENTIKASI (INERTIA WEB)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum'])->group(function () {



    // 2. Modul Pra-PKL Siswa (terlindungi ketat role:siswa)
    Route::prefix('prapkl')->name('prapkl.')->middleware(['role:siswa'])->group(function () {
        // Halaman antarmuka utama
        Route::get('/validasi', [PraPklController::class, 'index'])->name('validasi');

        // Endpoint API untuk memuat data status validasi dan riwayat file
        Route::get('/validasi/data', [PraPklController::class, 'getValidasiDokumen'])->name('validasi.data');

        // Endpoint untuk aksi form
        Route::post('/upload-awal', [PraPklController::class, 'uploadBerkasAwal'])->name('upload');
        Route::delete('/file/{id_file}', [PraPklController::class, 'hapusBerkas'])->name('hapus');
        // FASE 3: Pilih Perusahaan
        Route::get('/perusahaan', [PraPklController::class, 'getDaftarPerusahaan']);
        Route::get('/perusahaan/{id}', [PraPklController::class, 'getDetailPerusahaan']);
        Route::post('/pilih-perusahaan', [PraPklController::class, 'pilihPerusahaan']);

        // FASE 4: Validasi Lanjutan
        Route::get('/validasi-lanjutan', [PraPklController::class, 'getValidasiLanjutan']);
        Route::post('/upload-lanjutan', [PraPklController::class, 'uploadBerkasLanjutan']);

        // FASE 5: Siap PKL
        Route::get('/status-penempatan', [PraPklController::class, 'getStatusPenempatan']);
    });

    // 3. Modul Pra-PKL Guru & Kaprodi (terlindungi ketat role:guru,kaprodi sesuai jurusan)
    Route::prefix('guru/')->name('guru.prapkl.')->middleware(['role:guru,kaprodi'])->group(function () {
        Route::get('/antrean', [GuruPraPklController::class, 'antrean'])->name('antrean');
        Route::get('/antrean/download', [GuruPraPklController::class, 'downloadBerkas'])->name('antrean.download');
        Route::get('/berkas/{id}', [GuruPraPklController::class, 'berkas']);
        Route::get('/review/{id_prapkl}', [GuruPraPklController::class, 'review']);
        Route::post('/keputusan', [GuruPraPklController::class, 'keputusan']);
        Route::post('/unduh-berkas', [GuruPraPklController::class, 'unduhBerkas']);
    });

    // 3B. Portal Guru & Kaprodi Routes (terpisah total dari Portal Admin)
    Route::prefix('guru')->name('guru.')->middleware(['role:guru,kaprodi'])->group(function () {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])
            ->name('dashboard');
        Route::post('/demo-reset', [GuruDemoResetController::class, 'store'])
            ->name('demo-reset.store');

        Route::get('/siswa', [GuruSiswaController::class, 'index'])
            ->name('siswa.index');
        Route::get('/siswa/{id}', [GuruSiswaController::class, 'show'])
            ->name('siswa.show');
        Route::patch('/siswa/{id}/jadwal-kerja', [GuruKoordinatController::class, 'updateJadwalSiswa'])
            ->name('siswa.jadwal-kerja');
        Route::post('/koordinat/{perusahaanId}/keputusan', [GuruKoordinatController::class, 'decide'])
            ->name('koordinat.keputusan');
        Route::post('/perusahaan/{perusahaanId}/dudi-link', [GuruKoordinatController::class, 'issueDudiLink'])
            ->name('perusahaan.dudi-link.issue');
        Route::delete('/perusahaan/{perusahaanId}/dudi-link', [GuruKoordinatController::class, 'revokeDudiLink'])
            ->name('perusahaan.dudi-link.revoke');
        Route::post('/perusahaan/{perusahaanId}/dudi-pin-reset', [GuruKoordinatController::class, 'resetDudiPin'])
            ->name('perusahaan.dudi-pin.reset');

        Route::redirect('/pra-pkl', '/guru/antrean')
            ->name('prapkl.index');
        Route::redirect('/pra-pkl/{id}', '/guru/antrean')
            ->name('prapkl.show');

        Route::get('/presensi', [GuruAbsensiController::class, 'index'])
            ->name('presensi.index');
        Route::post('/presensi/izin/keputusan', [GuruAbsensiController::class, 'decideIzin'])
            ->name('presensi.izin.keputusan');
        Route::post('/presensi/alpa', [GuruAbsensiController::class, 'storeManualAlpa'])
            ->name('presensi.alpa.store');
        Route::delete('/presensi/alpa/{id}', [GuruAbsensiController::class, 'destroyManualAlpa'])
            ->name('presensi.alpa.destroy');
        Route::get('/presensi/{id}', [GuruAbsensiController::class, 'show'])
            ->name('presensi.show');

        Route::get('/jurnal', [GuruJurnalController::class, 'index'])
            ->name('jurnal.index');
        Route::get('/jurnal/{id}', [GuruJurnalController::class, 'show'])
            ->name('jurnal.show');

        Route::get('/visit', [GuruVisitController::class, 'index'])
            ->name('visit.index');
        Route::get('/visit/create', [GuruVisitController::class, 'create'])
            ->name('visit.create');
        Route::post('/visit', [GuruVisitController::class, 'store'])
            ->name('visit.store');
        Route::get('/visit/{id}', [GuruVisitController::class, 'show'])
            ->name('visit.show');

        Route::get('/laporan', [GuruLaporanController::class, 'index'])
            ->name('laporan.index');
        Route::get('/laporan/{id}', [GuruLaporanController::class, 'show'])
            ->name('laporan.show');
        Route::get('/laporan/{id}/preview', [GuruLaporanController::class, 'preview'])
            ->name('laporan.preview');
        Route::get('/laporan/{id}/download', [GuruLaporanController::class, 'download'])
            ->name('laporan.download');

        Route::get('/penilaian', [GuruPenilaianController::class, 'index'])
            ->name('penilaian.index');
        Route::get('/penilaian/{id}/edit', [GuruPenilaianController::class, 'edit'])
            ->name('penilaian.edit');
        Route::post('/penilaian/{id}', [GuruPenilaianController::class, 'store'])
            ->name('penilaian.store');
        Route::post('/penilaian/{id}/pengesahan', [GuruPenilaianController::class, 'pengesahan'])
            ->name('penilaian.pengesahan');
        Route::get('/penilaian/{id}', [GuruPenilaianController::class, 'show'])
            ->name('penilaian.show');

        Route::get('/profil', [GuruProfilController::class, 'index'])
            ->name('profil.index');
        Route::patch('/profil', [GuruProfilController::class, 'update'])
            ->name('profil.update');
    });

    // 3C. Portal Admin Routes (terlindungi ketat role:admin)
    Route::prefix('admin')->name('admin.')->middleware(['role:admin'])->group(function () {
        Route::redirect('/', '/admin/dashboard')->name('index');

        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/guru', [AdminGuruController::class, 'index'])
            ->name('guru.index');
        Route::get('/guru/export', [AdminGuruController::class, 'export'])
            ->name('guru.export');
        Route::post('/guru/{id}/deactivate', [AdminGuruController::class, 'deactivate'])
            ->name('guru.deactivate');
        Route::post('/guru/{id}/activate', [AdminGuruController::class, 'activate'])
            ->name('guru.activate');
        Route::delete('/guru/{id}', [AdminGuruController::class, 'destroy'])
            ->name('guru.destroy');

        Route::get('/pengalihan-pembimbing', [AdminPengalihanController::class, 'index'])
            ->name('pengalihan.index');
        Route::post('/pengalihan-pembimbing', [AdminPengalihanController::class, 'store'])
            ->name('pengalihan.store');

        Route::get('/penempatan-siswa', [AdminPenempatanController::class, 'index'])
            ->name('penempatan.index');
        Route::post('/penempatan-siswa/pembatalan', [AdminPenempatanController::class, 'recordCancellation'])
            ->name('penempatan.pembatalan');
        Route::post('/penempatan-siswa/{id}/kembalikan', [AdminPenempatanController::class, 'kembalikan'])
            ->name('penempatan.kembalikan');
        Route::patch('/penempatan-siswa/{id}/status', [AdminPenempatanController::class, 'updateStatus'])
            ->name('penempatan.status');

        Route::get('/catatan-revisi', [AdminLaporanRevisiController::class, 'index'])
            ->name('revisi.index');
        Route::get('/catatan-revisi/{id}/preview', [AdminLaporanRevisiController::class, 'preview'])
            ->name('revisi.preview');
        Route::get('/catatan-revisi/{id}/download', [AdminLaporanRevisiController::class, 'download'])
            ->name('revisi.download');

        Route::get('/perusahaan', [AdminPerusahaanController::class, 'index'])
            ->name('perusahaan.index');
        Route::post('/perusahaan', [AdminPerusahaanController::class, 'store'])
            ->name('perusahaan.store');
        Route::patch('/perusahaan/{id}', [AdminPerusahaanController::class, 'update'])
            ->name('perusahaan.update');
        Route::post('/perusahaan/{id}/toggle-active', [AdminPerusahaanController::class, 'toggleActive'])
            ->name('perusahaan.toggle-active');
        Route::get('/perusahaan/{id}', [AdminPerusahaanController::class, 'show'])
            ->name('perusahaan.show');
        Route::post('/perusahaan/{id}/dudi-link', [AdminPerusahaanController::class, 'issueDudiLink'])
            ->name('perusahaan.dudi-link.issue');
        Route::delete('/perusahaan/{id}/dudi-link', [AdminPerusahaanController::class, 'revokeDudiLink'])
            ->name('perusahaan.dudi-link.revoke');
        Route::post('/perusahaan/{id}/dudi-pin-reset', [AdminPerusahaanController::class, 'resetDudiPin'])
            ->name('perusahaan.dudi-pin.reset');

        Route::get('/jadwal-template', [AdminJadwalTemplateController::class, 'index'])
            ->name('jadwal-template.index');
        Route::put('/jadwal-template/kegiatan', [AdminJadwalTemplateController::class, 'updateKegiatan'])
            ->name('jadwal-template.kegiatan');
        Route::put('/jadwal-template/pembekalan', [AdminJadwalTemplateController::class, 'updatePembekalan'])
            ->name('jadwal-template.pembekalan');
        Route::post('/jadwal-template/template/{slot}', [AdminJadwalTemplateController::class, 'uploadTemplate'])
            ->name('jadwal-template.template.upload');
        Route::delete('/jadwal-template/template/{slot}', [AdminJadwalTemplateController::class, 'deleteTemplate'])
            ->name('jadwal-template.template.delete');

        Route::get('/master-data', [AdminMasterDataController::class, 'index'])
            ->name('master-data.index');
        Route::post('/master-data/periode', [AdminMasterDataController::class, 'storePeriode'])
            ->name('master-data.periode.store');
        Route::patch('/master-data/periode/{id}', [AdminMasterDataController::class, 'updatePeriode'])
            ->name('master-data.periode.update');
        Route::post('/master-data/periode/{id}/activate', [AdminMasterDataController::class, 'activatePeriode'])
            ->name('master-data.periode.activate');
        Route::post('/master-data/jurusan', [AdminMasterDataController::class, 'storeJurusan'])
            ->name('master-data.jurusan.store');
        Route::patch('/master-data/jurusan/{id}', [AdminMasterDataController::class, 'updateJurusan'])
            ->name('master-data.jurusan.update');
        Route::post('/master-data/accounts/{userId}/reset-password', [AdminMasterDataController::class, 'resetPassword'])
            ->name('master-data.accounts.reset-password');
        Route::post('/master-data/guru', [AdminMasterDataController::class, 'storeGuru'])
            ->name('master-data.guru.store');
        Route::post('/master-data/siswa', [AdminMasterDataController::class, 'storeSiswa'])
            ->name('master-data.siswa.store');

        Route::get('/profil', [AdminProfilController::class, 'index'])
            ->name('profil.index');
        Route::patch('/profil/password', [AdminProfilController::class, 'updatePassword'])
            ->name('profil.password');

        Route::get('/bulk-upload', [AdminBulkUploadController::class, 'index'])
            ->name('bulk-upload.index');
        Route::get('/bulk-upload/template', [AdminBulkUploadController::class, 'template'])
            ->name('bulk-upload.template');
        Route::post('/bulk-upload/preview', [AdminBulkUploadController::class, 'preview'])
            ->name('bulk-upload.preview');
        Route::post('/bulk-upload/validate-rows', [AdminBulkUploadController::class, 'validateRows'])
            ->name('bulk-upload.validate-rows');
        Route::post('/bulk-upload/commit', [AdminBulkUploadController::class, 'commit'])
            ->name('bulk-upload.commit');
        Route::get('/bulk-upload/accounts-csv', [AdminBulkUploadController::class, 'downloadCreatedAccounts'])
            ->name('bulk-upload.accounts-csv');
    });

    // 3D. Portal DUDI Minimalis Routes (terlindungi ketat role:pembimbing_dudi)
    Route::prefix('dudi')->name('dudi.')->middleware(['role:pembimbing_dudi'])->group(function () {
        Route::redirect('/', '/dudi/dashboard')->name('index');
        Route::get('/dashboard', [DudiPortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/jadwal/{id}/konfirmasi', [DudiPortalController::class, 'confirmSchedule'])->name('jadwal.konfirmasi');
        Route::post('/gps/konfirmasi', [DudiPortalController::class, 'confirmGps'])->name('gps.konfirmasi');

        Route::get('/jurnal', [DudiPortalController::class, 'jurnal'])->name('jurnal.index');
        Route::post('/jurnal/paraf-massal', [DudiPortalController::class, 'parafBatch'])->name('jurnal.paraf-batch');
        Route::post('/jurnal/{id}/paraf', [DudiPortalController::class, 'parafJurnal'])->name('jurnal.paraf');
        Route::post('/jurnal/{id}/revisi', [DudiPortalController::class, 'revisiJurnal'])->name('jurnal.revisi');

        Route::get('/penilaian', [DudiPortalController::class, 'penilaian'])->name('penilaian.index');
        Route::get('/penilaian/{id}', [DudiPortalController::class, 'editPenilaian'])->name('penilaian.edit');
        Route::post('/penilaian/{id}', [DudiPortalController::class, 'storePenilaian'])->name('penilaian.store');

        Route::get('/presensi', [DudiPortalController::class, 'presensi'])->name('presensi.index');
        Route::post('/presensi/{id}/anomali', [DudiPortalController::class, 'recordAnomaly'])->name('presensi.anomali');

        Route::get('/profil', [DudiPortalController::class, 'profil'])->name('profil.index');
        Route::patch('/profil', [DudiPortalController::class, 'updateProfil'])->name('profil.update');
    });

    // 4. Modul E-PKL Utama (Siswa) - Terlindungi ketat oleh EnsurePklReady
    Route::middleware(['pkl.ready'])->group(function () {

        // Halaman Antarmuka Dashboard Utama Siswa (Inertia Props DSH-01)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/setup-pkl/jadwal-kerja', [SetupPklController::class, 'storeJadwalKerja'])
            ->name('setup-pkl.jadwal-kerja');
        Route::post('/setup-pkl/koordinat', [SetupPklController::class, 'proposeKoordinat'])
            ->name('setup-pkl.koordinat');

    // --- BAGIAN PROFIL ---
    // Tampilan Profil Utama (Gunakan file Index.vue di folder Student/Profile)
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');

    // Halaman Edit Profil (Formulir)
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Profil Perusahaan (READ-ONLY: data diambil dari relasi pkl & perusahaan; route create dinonaktifkan untuk siswa)
    Route::prefix('profile/perusahaan')->name('profile.usaha.')->group(function() {
        Route::get('/', [ProfilPerusahaanController::class, 'index'])->name('index');
        Route::get('/show', [ProfilPerusahaanController::class, 'show'])->name('show');
    });
    Route::prefix('kehadiran')->name('kehadiran.')->group(function() {
        Route::post('/check-in', [AbsensiController::class, 'checkIn'])->name('check-in');
        Route::post('/check-out', [AbsensiController::class, 'checkOut'])->name('check-out');
        Route::get('/izin', [AbsensiController::class, 'createIzin'])->name('izin');
        Route::get('/sakit', [AbsensiController::class, 'createSakit'])->name('sakit');
        Route::post('/pengajuan-izin', [AbsensiController::class, 'storeIzinSakit'])->name('pengajuan-izin');
    });
    // ----------------------

    Route::get('/journal', [JurnalController::class, 'index'])->name('journal.index');
    Route::get('/journal/print', [JurnalController::class, 'print'])->name('journal.print');
    Route::post('/journal', [JurnalController::class, 'store'])->name('journal.store');
    Route::put('/journal/{id_jurnal}', [JurnalController::class, 'update'])->name('journal.update');

    Route::get('/kehadiran', [AbsensiController::class, 'index'])->name('kehadiran.index');

    // Modul Monitoring Visit Guru (Siswa Read-Only - UC-VST-02)
    Route::get('/visit', [SiswaVisitController::class, 'index'])->name('visit.index');
    Route::get('/visit/{id}', [SiswaVisitController::class, 'show'])->name('visit.show');


    Route::prefix('penilaian')->name('penilaian.')->group(function() {
        // Sinkronisasi CP (UC-NIL-01: Siswa mengisi teks bentuk pekerjaan DU/DI pada 4 CP Fase F -> penilaian_detail.catatan)
        Route::get('/SinkronisasiCP', [PenilaianController::class, 'sinkronisasiCp'])->name('sinkronisasi');
        Route::post('/SinkronisasiCP', [PenilaianController::class, 'storeSinkronisasiCp'])->name('sinkronisasi.store');

        // Pemantauan Nilai Sikap / Soft Skills Siswa (READ-ONLY: UC-NIL-02)
        Route::get('/SoftSkills', [PenilaianController::class, 'softSkills'])->name('softskills');

        // Pemantauan Nilai Keterampilan & Keterampilan Baru Siswa (READ-ONLY: UC-NIL-03)
        Route::get('/Keterampilan', [PenilaianController::class, 'keterampilan'])->name('keterampilan');

        Route::get('/KeterampilanBaru', [PenilaianController::class, 'keterampilanBaru'])->name('keterampilanbaru');

        // Pemantauan Nilai Laporan & Presentasi Siswa (READ-ONLY: UC-NIL-04; upload file dilakukan di /bimbingan UC-BMB-01)
        Route::get('/Laporan', [PenilaianController::class, 'laporan'])->name('laporan');

        Route::get('/akhir', [PenilaianController::class, 'nilaiAkhir'])
            ->name('akhir');
    });

    // Bimbingan Laporan PKL (UC-BMB-01: Upload/Replace 1 PDF aktif ke nilai_akhir + files & template cloud MinIO)
    Route::prefix('bimbingan')->name('bimbingan.')->group(function() {
        Route::get('/', [SiswaBimbinganController::class, 'index'])->name('index');
        Route::post('/', [SiswaBimbinganController::class, 'upload'])->name('laporan.upload');
    });

    Route::prefix('jadwal')->name('jadwal.')->group(function() {

        Route::get('/jadwal-kegiatan', [JadwalController::class, 'kegiatan'])->name('kegiatan');

        Route::get('/jadwal-pembekalan', [JadwalController::class, 'pembekalan'])->name('pembekalan');

    });


    }); // End of pkl.ready group
}); // End of auth:sanctum group

require __DIR__.'/auth.php';
