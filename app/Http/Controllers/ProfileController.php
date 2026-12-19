<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Models\PengajuanPerusahaan;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Ambil data profil siswa beserta perusahaan dan foto profil.
     */
    private function getStudentProfileData(User $user, bool $includeMentor = true): array
    {
        $siswa = Siswa::with('jurusan')->where('id_user', $user->id_user)->first();

        $relations = ['perusahaan'];
        if ($includeMentor) {
            $relations[] = 'pkl.pembimbingPerusahaan';
        }

        $pengajuan = $siswa
            ? PengajuanPerusahaan::with($relations)
                ->whereHas('prapkl', fn ($query) => $query->where('id_siswa', $siswa->id_siswa))
                ->where('status_approval', 'approved')
                ->latest('id_pengajuan')
                ->first()
            : null;

        $foto = $siswa
            ? $siswa->files()
                ->where('mime_type', 'like', 'image/%')
                ->latest()
                ->first()
            : null;

        $fotoUrl = null;
        if ($foto) {
            $fotoUrl = $this->getProfilePhotoUrl($foto);
        }

        $data = [
            'siswa' => $siswa,
            'foto_profil' => $fotoUrl,
            'bidang_usaha' => $pengajuan?->perusahaan?->bidang_usaha,
        ];

        if ($includeMentor) {
            $pembimbing = $pengajuan?->pkl?->pembimbingPerusahaan;
            $data['mentor'] = [
                'nama' => $pembimbing?->nama_pembimbing ?? 'Belum ditentukan',
                'jabatan' => $pembimbing?->jabatan,
                'nomor_telepon' => $pembimbing?->nomor_telepon,
                'is_assigned' => $pembimbing !== null,
            ];
        }

        return $data;
    }

    private function getProfilePhotoUrl(File $foto): ?string
    {
        $disk = $foto->storage_disk ?? 'public';

        return app(\App\Services\AbsensiService::class)->resolvePathUrl($disk, (string) $foto->path);
    }

    public function index(): Response
    {
        /** @var User $user */
        $user = Auth::user();

        return Inertia::render('Student/Profile/Index', [
            ...$this->getStudentProfileData($user, true),
            'flash_success' => session('success'),
        ]);
    }

    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render(
            'Student/Profile/Edit',
            $this->getStudentProfileData($user, false)
        );
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $siswa = Siswa::where('id_user', $user->id_user)->firstOrFail();

        $validated = $request->validate([
            'nomor_telepon_siswa' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'alamat_siswa' => ['required', 'string', 'max:500'],
        ], [
            'nomor_telepon_siswa.required' => 'Nomor telepon wajib diisi.',
            'nomor_telepon_siswa.max' => 'Nomor telepon maksimal 30 karakter.',
            'nomor_telepon_siswa.regex' => 'Format nomor telepon tidak valid.',
            'alamat_siswa.required' => 'Alamat tempat tinggal wajib diisi.',
            'alamat_siswa.max' => 'Alamat tempat tinggal maksimal 500 karakter.',
        ]);

        $siswa->update([
            'nomor_telepon_siswa' => trim($validated['nomor_telepon_siswa']),
            'alamat_siswa' => trim($validated['alamat_siswa']),
        ]);

        return Redirect::route('profile.index')->with('success', 'Data kontak profil berhasil diperbarui.');
    }

    // hapus aku n sementara di hold dulu ya
    // public function destroy(Request $request)
    // {
    //     $request->validate([
    //         'password' => ['required', 'current_password'],
    //     ]);

    //     $user = $request->user();

    //     Auth::logout();

    //     // Hapus data user (Data siswa/guru akan ikut terhapus atau tertinggal tergantung setting onDelete di migrasi)
    //     $user->delete();

    //     $request->session()->invalidate();
    //     $request->session()->regenerateToken();

    //     return Redirect::to('/');
    // }
}
