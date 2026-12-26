<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ValidateBulkRowsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'mode' => ['required', 'in:update,insert'],
            'rows' => ['required', 'array', 'min:1'],
        ];
    }
}
