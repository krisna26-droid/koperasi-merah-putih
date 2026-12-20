<?php

namespace App\Http\Requests;

use App\Services\SavingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSimpananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'Admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_anggota' => ['required', 'string', 'exists:tb_anggota,id_anggota'],
            'jenis_simpanan' => ['required', Rule::in(array_keys(SavingsService::ACCOUNTS))],
            'nominal' => ['required', 'numeric', 'min:1000', 'max:9999999999999'],
            'alasan' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'id_anggota' => 'anggota',
            'jenis_simpanan' => 'jenis simpanan',
            'nominal' => 'nominal setoran',
            'alasan' => 'alasan koreksi',
        ];
    }
}
