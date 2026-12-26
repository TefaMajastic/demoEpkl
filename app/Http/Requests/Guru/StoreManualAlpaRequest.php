<?php

namespace App\Http\Requests\Guru;

use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreManualAlpaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && ($user->hasRole('guru') || $user->hasRole('kaprodi'));
    }

    public function rules(): array
    {
        $todayStr = Carbon::now(AbsensiService::TIMEZONE)->toDateString();

        return [
            'id_pkl' => ['required', 'integer', 'exists:pkl,id_pkl'],
            'tanggal' => ['required', 'date', "before_or_equal:{$todayStr}"],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pkl.required' => 'Pilih siswa bimbingan terlebih dahulu.',
            'id_pkl.exists' => 'Data PKL siswa tidak ditemukan.',
            'tanggal.required' => 'Tanggal ketidakhadiran wajib diisi.',
            'tanggal.before_or_equal' => 'Penandaan Alpa manual tidak diperbolehkan untuk tanggal masa depan.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}
