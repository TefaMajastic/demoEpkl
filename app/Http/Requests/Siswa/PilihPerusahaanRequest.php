<?php

namespace App\Http\Requests\Siswa;

use Illuminate\Foundation\Http\FormRequest;

class PilihPerusahaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('siswa') ?? false;
    }

    public function rules(): array
    {
        return [
            'id_perusahaan' => ['required', 'integer', 'exists:perusahaan,id_perusahaan'],
        ];
    }
}
