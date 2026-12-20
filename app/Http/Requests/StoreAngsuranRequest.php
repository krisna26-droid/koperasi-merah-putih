<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAngsuranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'Admin';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'id_pinjam' => ['required', 'string', 'exists:tb_pinjaman,id_pinjam'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['id_pinjam' => 'pinjaman'];
    }
}
