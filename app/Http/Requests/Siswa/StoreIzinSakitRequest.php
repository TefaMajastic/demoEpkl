<?php

namespace App\Http\Requests\Siswa;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreIzinSakitRequest extends FormRequest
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
     * Aturan validasi pengajuan izin dan sakit siswa (UC-ABS-03).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'in:izin,sakit'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => [
                'required',
                'date',
                'after_or_equal:tanggal_mulai',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (empty($this->tanggal_mulai) || empty($value)) {
                        return;
                    }

                    try {
                        $start = Carbon::parse($this->tanggal_mulai)->startOfDay();
                        $end = Carbon::parse($value)->startOfDay();

                        if ($end->gte($start) && ($start->diffInDays($end) + 1) > 7) {
                            $fail('Rentang tanggal pengajuan izin atau sakit maksimal 7 hari dalam satu pengajuan.');
                        }
                    } catch (\Throwable) {
                        // Ditangani oleh rule 'date'
                    }
                },
            ],
            'deskripsi' => ['required', 'string', 'max:1000'],
            'dokumen' => ['required', 'array', 'min:1'],
            'dokumen.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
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
            'type.required' => 'Jenis pengajuan (izin atau sakit) wajib ditentukan.',
            'type.in' => 'Jenis pengajuan harus berupa izin atau sakit.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date' => 'Format tanggal mulai tidak valid.',
            'tanggal_selesai.required' => 'Tanggal selesai wajib diisi.',
            'tanggal_selesai.date' => 'Format tanggal selesai tidak valid.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'deskripsi.required' => 'Deskripsi / alasan pengajuan wajib diisi.',
            'deskripsi.max' => 'Deskripsi maksimal 1000 karakter.',
            'dokumen.required' => 'Lampiran surat bukti wajib diunggah minimal 1 file.',
            'dokumen.array' => 'Format lampiran dokumen tidak valid.',
            'dokumen.min' => 'Lampiran surat bukti wajib diunggah minimal 1 file.',
            'dokumen.*.required' => 'File lampiran tidak boleh kosong.',
            'dokumen.*.file' => 'Lampiran harus berupa berkas yang valid.',
            'dokumen.*.mimes' => 'Format file dokumen harus berupa PDF, JPG, JPEG, atau PNG.',
            'dokumen.*.max' => 'Ukuran setiap file dokumen maksimal 2 MB.',
        ];
    }
}

