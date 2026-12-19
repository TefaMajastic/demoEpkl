<?php

namespace App\Http\Requests\Siswa;

use Illuminate\Foundation\Http\FormRequest;

class UploadBerkasAwalRequest extends FormRequest
{
    /**
     * Tentukan apakah user diizinkan melakukan request ini.
     */
    public function authorize(): bool
    {
        // Untuk tahap pengujian awal, kita buka aksesnya
        return true; 
    }

    /**
     * Aturan validasi yang harus dipenuhi.
     */
    public function rules(): array
    {
        return [
            // Memaksa input berupa array, minimal 1, maksimal 2 file
            'dokumen_pendukung' => ['required', 'array', 'min:1', 'max:2'],
            
            // Validasi format dan ukuran untuk setiap file di dalam array
            'dokumen_pendukung.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'dokumen_pendukung.required' => 'Minimal satu dokumen pendukung wajib diunggah.',
            'dokumen_pendukung.max' => 'Maksimal dokumen yang diizinkan adalah 2 file.',
            'dokumen_pendukung.*.mimes' => 'Setiap dokumen harus berupa PDF atau Gambar (JPG/PNG).',
            'dokumen_pendukung.*.max' => 'Ukuran setiap dokumen tidak boleh lebih dari 2MB.',
        ];
    }
}