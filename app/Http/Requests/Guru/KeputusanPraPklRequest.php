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
            'tahap' => ['required', 'integer'],
            'keputusan' => ['required', 'in:approved,rejected'],
            'catatan' => ['required_if:keputusan,rejected', 'nullable', 'string'],
        ];
    }
}
