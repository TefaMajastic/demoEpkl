<?php

namespace App\Http\Requests\Siswa;

use Illuminate\Foundation\Http\FormRequest;

class StoreSinkronisasiCpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('siswa') ?? false;
    }

    public function rules(): array
    {
        return [
            'cp_items' => ['required', 'array', 'size:4'],
            'cp_items.*.id_indikator' => ['required', 'integer', 'in:4,5,6,7', 'distinct'],
            'cp_items.*.catatan' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
