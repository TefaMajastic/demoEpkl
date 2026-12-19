<?php

namespace App\Http\Requests\Siswa;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreAbsensiFotoRequest extends FormRequest
{
    /**
     * Pastikan pengguna terautentikasi dan memiliki peran siswa.
     */
    public function authorize(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->hasRole('siswa');
    }

    /**
     * Aturan validasi presensi Check-In / Check-Out (UC-ABS-01 & UC-ABS-02).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'foto' => ['required', 'file', 'mimes:webp,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * Pesan kesalahan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'latitude.required' => 'Koordinat GPS (latitude) wajib terdeteksi sebelum konfirmasi presensi.',
            'latitude.numeric' => 'Format latitude tidak valid.',
            'latitude.between' => 'Nilai latitude harus di antara -90 sampai 90.',
            'longitude.required' => 'Koordinat GPS (longitude) wajib terdeteksi sebelum konfirmasi presensi.',
            'longitude.numeric' => 'Format longitude tidak valid.',
            'longitude.between' => 'Nilai longitude harus di antara -180 sampai 180.',
            'foto.required' => 'Foto bukti presensi wajib diambil dari kamera.',
            'foto.file' => 'Berkas foto presensi tidak valid.',
            'foto.mimes' => 'Format foto presensi harus berupa WebP, JPG, JPEG, atau PNG.',
            'foto.max' => 'Ukuran foto presensi maksimal 2 MB.',
        ];
    }
}
