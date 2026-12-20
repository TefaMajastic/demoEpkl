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
use App\Http\Controllers\PklController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;

/*
|--------------------------------------------------------------------------
| HALAMAN PUBLIK (GUEST)
|--------------------------------------------------------------------------
*/

Route::redirect('/', '/dashboard'); // sementara untuk web demo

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



    // 2. Modul Pra-PKL Siswa
    Route::prefix('prapkl')->name('prapkl.')->group(function () {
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

    // 3. Modul Pra-PKL Guru/Kaprodi/Admin (terlindungi role)
    Route::prefix('guru/')->name('guru.prapkl.')->middleware(['role:guru,kaprodi,admin'])->group(function () {
        Route::get('/antrean', [GuruPraPklController::class, 'antrean'])->name('antrean');
        Route::get('/antrean/download', [GuruPraPklController::class, 'downloadBerkas'])->name('antrean.download');
        Route::get('/berkas/{id}', [GuruPraPklController::class, 'berkas']);
        Route::get('/review/{id_prapkl}', [GuruPraPklController::class, 'review']);
        Route::post('/keputusan', [GuruPraPklController::class, 'keputusan']);
        Route::post('/unduh-berkas', [GuruPraPklController::class, 'unduhBerkas']);
    });

    // 3B. Portal Guru, Kaprodi & Admin Routes
    Route::prefix('guru')->name('guru.')->middleware(['role:guru,kaprodi,admin'])->group(function () {
        Route::get('/dashboard', [GuruDashboardController::class, 'index'])
            ->name('dashboard');
        Route::post('/demo-reset', [GuruDemoResetController::class, 'store'])
            ->name('demo-reset.store');

        Route::get('/siswa', [GuruSiswaController::class, 'index'])
            ->name('siswa.index');
        Route::get('/siswa/{id}', [GuruSiswaController::class, 'show'])
            ->name('siswa.show');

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

    // 4. Modul E-PKL Utama (Siswa) - Terlindungi ketat oleh EnsurePklReady
    Route::middleware(['pkl.ready'])->group(function () {

        // Halaman Antarmuka Dashboard Utama Siswa (Inertia Props DSH-01)
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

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

        Route::get('/jadwal-kegiatan', function () {
            return Inertia::render('Student/Jadwal/Jkegiatan');
        })->name('kegiatan');

        Route::get('/jadwal-pembekalan', function () {
            return Inertia::render('Student/Jadwal/Jpembekalan');
        })->name('pembekalan');

    });


    }); // End of pkl.ready group
}); // End of auth:sanctum group

require __DIR__.'/auth.php';
