<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\PraPkl;
use App\Models\PengajuanPerusahaan;
use Carbon\Carbon;

class EnsurePklReady
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // 1. Pastikan yang login adalah siswa
        if (!$user || !$user->hasRole('siswa')) {
            // Jika role lain mencoba masuk ke area PKL siswa, tendang ke login atau dashboard masing-masing
            if ($user && $user->hasRole('admin')) {
                return redirect()->route('admin.dashboard');
            }
            if ($user && ($user->hasRole('guru') || $user->hasRole('kaprodi'))) {
                return redirect('/guru/dashboard');
            }
            if ($user && $user->hasRole('pembimbing_dudi')) {
                return redirect('/dudi/dashboard');
            }
            if ($user) {
                abort(403, 'Akses ditolak. Halaman ini khusus untuk siswa.');
            }
            return redirect('/login');
        }

        $siswa = $user->siswa;
        if (!$siswa) {
            return redirect('/prapkl/validasi');
        }

        // 2. Cek Periode PKL yang aktif
        $periodeAktif = DB::table('periode_pkl')->where('is_active', true)->first();
        if (!$periodeAktif) {
            return redirect('/prapkl/validasi');
        }

        // Cek apakah tanggal mulai sudah tiba
        $hariIni = Carbon::now()->startOfDay();
        $tanggalMulai = Carbon::parse($periodeAktif->tanggal_mulai)->startOfDay();

        if ($hariIni->lt($tanggalMulai)) {
            // Belum waktunya PKL
            return redirect('/prapkl/validasi')->with('error', 'Masa PKL belum dimulai.');
        }

        // 3. Cek Status Pra-PKL (Tahap 1 & 2)
        $praPkl = PraPkl::where('id_siswa', $siswa->id_siswa)
                        ->where('id_periode', $periodeAktif->id_periode)
                        ->first();

        if (!$praPkl || $praPkl->status_approval !== 'approved') {
            return redirect('/prapkl/validasi');
        }

        // 4. Cek Status Pengajuan Perusahaan (Tahap 4)
        // Kita cek apakah ada minimal 1 pengajuan yang disetujui
        $pengajuan = PengajuanPerusahaan::where('id_prapkl', $praPkl->id_prapkl)
                                        ->where('status_approval', 'approved')
                                        ->first();

        if (!$pengajuan) {
            return redirect('/prapkl/validasi');
        }

        // Jika semua syarat terpenuhi, izinkan akses ke halaman E-PKL
        return $next($request);
    }
}
