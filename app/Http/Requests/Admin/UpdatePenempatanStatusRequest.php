<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\AdminPenempatanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePenempatanStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    AdminPenempatanService::STATUS_PERLU_ULANG,
                    AdminPenempatanService::STATUS_MENUNGGU_PEMILIHAN,
                    AdminPenempatanService::STATUS_DIPERBARUI,
                ]),
            ],
            'id_perusahaan_baru' => ['nullable', 'integer', 'exists:perusahaan,id_perusahaan'],
            'id_guru_baru' => ['nullable', 'integer', 'exists:guru,id_guru'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Pilih status penempatan terlebih dahulu.',
            'status.in' => 'Status penempatan tidak valid.',
            'id_perusahaan_baru.exists' => 'Perusahaan baru tidak ditemukan.',
        ];
    }
}
