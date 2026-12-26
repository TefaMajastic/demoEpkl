<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DeactivateGuruRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'alasan' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan penonaktifan guru wajib diisi.',
            'alasan.min' => 'Alasan penonaktifan minimal 3 karakter.',
            'alasan.max' => 'Alasan penonaktifan maksimal 255 karakter.',
        ];
    }
}
