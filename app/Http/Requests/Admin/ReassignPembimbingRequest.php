<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReassignPembimbingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'id_pkl' => ['required', 'integer', 'exists:pkl,id_pkl'],
            'id_guru_baru' => ['required', 'integer', 'exists:guru,id_guru'],
            'alasan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pkl.required' => 'Pilih siswa terlebih dahulu.',
            'id_guru_baru.required' => 'Pilih Guru Pembimbing yang aktif untuk melanjutkan.',
            'id_guru_baru.exists' => 'Guru Pembimbing yang dipilih tidak ditemukan.',
        ];
    }
}
