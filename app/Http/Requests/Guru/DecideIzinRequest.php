<?php

namespace App\Http\Requests\Guru;

use Illuminate\Foundation\Http\FormRequest;

class DecideIzinRequest extends FormRequest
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
            'absensi_ids' => ['required', 'array', 'min:1'],
            'absensi_ids.*' => ['required', 'integer'],
            'decision' => ['required', 'in:approved,rejected'],
            'catatan_penolakan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'absensi_ids.required' => 'Data pengajuan izin/sakit tidak valid.',
            'decision.required' => 'Keputusan approval wajib dipilih.',
            'decision.in' => 'Keputusan tidak valid.',
            'catatan_penolakan.max' => 'Catatan penolakan maksimal 500 karakter.',
        ];
    }
}
