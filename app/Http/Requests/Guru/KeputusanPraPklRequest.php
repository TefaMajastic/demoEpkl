<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;

class KeputusanPraPklRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->hasRole('guru') || $user->hasRole('kaprodi'));
    }

    public function rules(): array
    {
        return [
            'id' => ['required', 'array'],
            'id.*' => ['integer'],
            'tahap' => ['required', 'integer', 'in:1,2'],
            'keputusan' => ['required', 'in:approved,rejected'],
            'catatan' => ['required_if:keputusan,rejected', 'nullable', 'string'],
            'id_guru' => ['nullable', 'integer', 'exists:guru,id_guru'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required_if' => 'Catatan penolakan wajib diisi.',
            'id_guru.exists' => 'Guru Pembimbing Sekolah yang dipilih tidak ditemukan.',
        ];
    }
}
