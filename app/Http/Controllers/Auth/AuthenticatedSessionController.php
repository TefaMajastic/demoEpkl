<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\PraPkl;

class AuthenticatedSessionController extends Controller
{
    /**
     * Tampilkan halaman login untuk siswa.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
        ]);
    }

    /**
     * Handle proses autentikasi.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // 1. Validasi username & password
        $request->authenticate();
        $request->session()->regenerate();

        $user = Auth::user();

        // 2. CEK STATUS AKTIF AKUN (Berdasarkan ERD tabel users: is_active)
        if (!$user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'username' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin.',
            ]);
        }



        /** @var \App\Models\User $user */
        $user = $request->user();
        // 3. LOGIKA ROLE SISWA (Menggunakan helper dari User.php)
        if ($user->hasRole('siswa')) {
            // Ambil data siswa dari relasi
            $siswa = $user->siswa;

            // Edge Case A: Role-nya siswa, tapi datanya belum di-insert ke tabel 'siswa'
            if (!$siswa) {
                Auth::guard('web')->logout();
                return back()->withErrors([
                    'username' => 'Profil siswa Anda belum lengkap di database. Hubungi Admin.',
                ]);
            }

            // Edge Case B: Cek Periode PKL yang aktif (Berdasarkan ERD tabel periode_pkl)
            $periodeAktif = DB::table('periode_pkl')->where('is_active', true)->first();

            if (!$periodeAktif) {
                Auth::guard('web')->logout();
                return back()->withErrors([
                    'username' => 'Belum ada Periode PKL yang diaktifkan oleh sistem.',
                ]);
            }

            // Redirect langsung ke dashboard.
            // Jika syarat Pra-PKL atau tanggal mulai PKL belum terpenuhi,
            // middleware EnsurePklReady akan otomatis mengarahkan ke /prapkl/validasi.
            return redirect()->route('dashboard');
        }
        // 5. LOGIKA ROLE ADMIN
        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        // 6. LOGIKA ROLE GURU / KAPRODI
        if ($user->hasRole('guru') || $user->hasRole('kaprodi')) {
            return redirect('/guru/dashboard');
        }

        // 6. LOGIKA ROLE PEMBIMBING DUDI
        if ($user->hasRole('pembimbing_dudi')) {
            return redirect('/dudi/dashboard');
        }

        // JIKA YANG LOGIN TIDAK DIKENALI
        Auth::guard('web')->logout();
        return back()->withErrors([
            'username' => 'Akses ditolak. Anda belum memiliki hak akses sistem yang sesuai.',
        ]);
    }

    /**
     * Hancurkan sesi autentikasi (Logout).
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}