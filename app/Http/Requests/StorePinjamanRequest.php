<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePinjamanRequest extends FormRequest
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
            'jumlah_pinjam' => ['required', 'numeric', 'min:100000', 'max:9999999999999'],
            'tenor' => ['required', 'integer', 'min:1', 'max:60'],
            // Opsional: bila kosong memakai bunga default dari Pengaturan Sistem.
            'bunga_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'id_anggota' => 'anggota',
            'jumlah_pinjam' => 'jumlah pinjaman',
            'bunga_rate' => 'bunga',
        ];
    }
}
