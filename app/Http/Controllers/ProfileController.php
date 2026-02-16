<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        // catatan untuk BE (bisa dipelajari sendiri)
        // Karena data 'Nama Lengkap' ada di tabel anak (siswa/guru),
        // kita harus memuat relasi menggunakan namanya eagerloading biar bisa kebaca oleh vue.
        
        if ($user->role === 'siswa') {
            $user->load('siswa'); // ambil data dari tabel
        } elseif ($user->role === 'guru') {
            $user->load('guru');
        } elseif ($user->role === 'dudi' || $user->role === 'perusahaan') {
            $user->load('perusahaan');
        }

        return Inertia::render('General/Profile/Edit', [
            'mustVerifyEmail' => false, 
            'status' => session('status'),
            'auth' => [
                'user' => $user
            ]
        ]);
    }


    public function update(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:users,username,'.$user->id_user.',id_user'],
        ]);

        $user->fill($validated);

        if ($user->isDirty('username')) {}

        $user->save();

        return Redirect::route('profile.edit');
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
