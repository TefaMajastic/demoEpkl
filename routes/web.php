<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| HALAMAN PUBLIK (GUEST)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    if (Auth::check()){
        $role = Auth::user()->role;
        if ($role === 'siswa') return redirect()->route('dashboard'); 
        if ($role === 'guru') return redirect()->route('dashboard'); 
        if ($role === 'dudi') return redirect()->route('dashboard'); 
    }
    
    return Inertia::render('General/Welcome', [
        'canLogin' => Route::has('login'),
    ]);
});

/*
|--------------------------------------------------------------------------
| HALAMAN TER-AUTENTIKASI
|--------------------------------------------------------------------------
*/


// untuk DEMO
Route::get('/dashboard', function () {
        return Inertia::render('Student/Dashboard');
    })->name('dashboard');

    // --- BAGIAN PROFIL ---
    // Tampilan Profil Utama (Gunakan file Index.vue di folder Student/Profile)

    Route::get('/dashboard', function () {
        return Inertia::render('Student/Dashboard');
    })->name('dashboard');

    // --- BAGIAN PROFIL ---
    // Tampilan Profil Utama (Gunakan file Index.vue di folder Student/Profile)
    Route::get('/profile', function () {
        return Inertia::render('Student/Profile/Index');
    })->name('profile.index');
    
    // Halaman Edit Profil (Formulir)
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    
    // Profil Perusahaan
    Route::get('/profile/perusahaan', [ProfileController::class, 'editPerusahaan'])->name('profile.usaha');
    Route::patch('/profile/perusahaan', [ProfileController::class, 'updatePerusahaan'])->name('profile.usaha.update');
    // ----------------------

    Route::get('/journal', function () { 
        return Inertia::render('Student/Jurnal/Index'); 
    })->name('journal.index');

    Route::get('/kehadiran', function () { 
        return Inertia::render('Student/Absensi/Index'); 
    })->name('kehadiran.index');

    Route::get('/izin', function () {
        return Inertia::render('Student/Absensi/Izin');
    })->name('izin.index');


    Route::prefix('penilaian')->name('penilaian.')->group(function() {
        Route::get('/SinkronisasiCP', function () { 
            return Inertia::render('Student/Penilaian/SinkronisasiCP'); 
        })->name('sinkronisasi');

        Route::get('/SoftSkills', function () { 
            return Inertia::render('Student/Penilaian/SoftSkills'); 
        })->name('softskills');

        Route::get('/Keterampilan', function () { 
            return Inertia::render('Student/Penilaian/Keterampilan'); 
        })->name('keterampilan');
        
        Route::get('/KeterampilanBaru', function () { 
            return Inertia::render('Student/Penilaian/KeterampilanBaru'); 
        })->name('keterampilanbaru');

        Route::get('/Laporan', function () { 
            return Inertia::render('Student/Penilaian/Laporan'); 
        })->name('laporan');

        Route::get('/akhir', function () { 
            return Inertia::render('Student/Penilaian/NilaiAkhir'); 
        })->name('akhir');
    });

    Route::get('/bimbingan', function () {
        return redirect()->route('dashboard');
    })->name('bimbingan.index');
    
    Route::prefix('jadwal')->name('jadwal.')->group(function() {
        
        Route::get('/jadwal-kegiatan', function () {
            return Inertia::render('Student/Jadwal/Jkegiatan');
        })->name('kegiatan');

        Route::get('/jadwal-pembekalan', function () {
            return Inertia::render('Student/Jadwal/Jpembekalan');
        })->name('pembekalan');
        
    });

// untuk DEMO

// Route::middleware(['auth', 'verified'])->group(function () {
//     Route::get('/dashboard', function () {
//         return Inertia::render('Student/Dashboard');
//     })->name('dashboard');

//     // --- BAGIAN PROFIL ---
//     // Tampilan Profil Utama (Gunakan file Index.vue di folder Student/Profile)
//     Route::get('/profile', function () {
//         return Inertia::render('Student/Profile/Index');
//     })->name('profile.index');
    
//     // Halaman Edit Profil (Formulir)
//     Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
//     Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    
//     // Profil Perusahaan
//     Route::get('/profile/perusahaan', [ProfileController::class, 'editPerusahaan'])->name('profile.usaha');
//     Route::patch('/profile/perusahaan', [ProfileController::class, 'updatePerusahaan'])->name('profile.usaha.update');
//     // ----------------------

//     Route::get('/journal', function () { 
//         return Inertia::render('Student/Jurnal/Index'); 
//     })->name('journal.index');

//     Route::get('/kehadiran', function () { 
//         return Inertia::render('Student/Absensi/Index'); 
//     })->name('kehadiran.index');

//     Route::get('/izin', function () {
//         return Inertia::render('Student/Absensi/Izin');
//     })->name('izin.index');


//     Route::prefix('penilaian')->name('penilaian.')->group(function() {
//         Route::get('/SinkronisasiCP', function () { 
//             return Inertia::render('Student/Penilaian/SinkronisasiCP'); 
//         })->name('sinkronisasi');

//         Route::get('/SoftSkills', function () { 
//             return Inertia::render('Student/Penilaian/SoftSkills'); 
//         })->name('softskills');

//         Route::get('/Keterampilan', function () { 
//             return Inertia::render('Student/Penilaian/Keterampilan'); 
//         })->name('keterampilan');

//         Route::get('/Laporan', function () { 
//             return Inertia::render('Student/Penilaian/Laporan'); 
//         })->name('laporan');

//         Route::get('/akhir', function () { 
//             return Inertia::render('Student/Penilaian/NilaiAkhir'); 
//         })->name('akhir');
//     });

//     Route::get('/bimbingan', function () {
//         return redirect()->route('dashboard');
//     })->name('bimbingan.index');
    
//     Route::get('/jadwal-kegiatan', function () {
//         return redirect()->route('dashboard');
//     })->name('jadwal.index');

// });

require __DIR__.'/auth.php';