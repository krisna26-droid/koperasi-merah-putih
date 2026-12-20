<?php

namespace App\Http\Requests;

use App\Models\Anggota;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnggotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'Admin';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'id_anggota' => $this->filled('id_anggota') ? strtoupper(trim((string) $this->input('id_anggota'))) : null,
            'nik' => $this->filled('nik') ? preg_replace('/\s+/', '', (string) $this->input('nik')) : null,
            'no_telepon' => $this->filled('no_telepon') ? preg_replace('/[\s\-]/', '', (string) $this->input('no_telepon')) : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $current = $this->route('anggotum') ?? $this->route('id');
        $isUpdate = $current !== null;

        return [
            'id_anggota' => $isUpdate
                ? ['prohibited']
                : ['required', 'string', 'max:20', 'regex:/^[A-Z0-9\-]+$/', 'unique:tb_anggota,id_anggota'],
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'digits:16', Rule::unique('tb_anggota', 'nik')->ignore($current, 'id_anggota')],
            'jenis_kelamin' => ['required', Rule::in(Anggota::GENDERS)],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:500'],
            'no_telepon' => ['required', 'regex:/^\+?[0-9]{8,15}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'status' => ['required', Rule::in(Anggota::STATUSES)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'id_anggota' => 'ID anggota',
            'nik' => 'NIK',
            'jenis_kelamin' => 'jenis kelamin',
            'no_telepon' => 'nomor telepon',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'id_anggota.regex' => 'ID anggota hanya boleh berisi huruf kapital, angka, dan tanda hubung.',
            'no_telepon.regex' => 'Nomor telepon harus 8 sampai 15 digit angka.',
        ];
    }
}
