<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreJurnalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->peran === 'Admin';
    }

    protected function prepareForValidation(): void
    {
        // Baris kosong dari formulir dinamis diabaikan.
        $rows = collect($this->input('details', []))
            ->filter(fn ($row) => is_array($row) && (filled($row['kode_akun'] ?? null) || filled($row['debit'] ?? null) || filled($row['kredit'] ?? null)))
            ->values()
            ->all();

        $this->merge(['details' => $rows]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'keterangan' => ['required', 'string', 'min:5', 'max:500'],
            'id_referensi' => ['nullable', 'string', 'max:20'],
            'details' => ['required', 'array', 'min:2', 'max:20'],
            'details.*.kode_akun' => ['required', 'string', 'exists:tb_coa,kode_akun'],
            'details.*.debit' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'details.*.kredit' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $rows = $this->input('details', []);
                $debit = 0.0;
                $kredit = 0.0;

                foreach ($rows as $index => $row) {
                    $d = (float) ($row['debit'] ?? 0);
                    $k = (float) ($row['kredit'] ?? 0);

                    if (($d > 0) === ($k > 0)) {
                        $validator->errors()->add("details.{$index}.debit", 'Isi salah satu kolom debit atau kredit pada baris '.($index + 1).'.');
                    }

                    $debit += $d;
                    $kredit += $k;
                }

                if ($rows !== [] && round($debit, 2) !== round($kredit, 2)) {
                    $validator->errors()->add('details', 'Total debit dan total kredit harus sama.');
                }
            },
        ];
    }

    /**
     * @return list<array{kode_akun: string, posisi: string, nominal: float}>
     */
    public function journalLines(): array
    {
        return collect($this->validated('details'))
            ->map(function (array $row) {
                $debit = (float) ($row['debit'] ?? 0);

                return [
                    'kode_akun' => $row['kode_akun'],
                    'posisi' => $debit > 0 ? 'Debit' : 'Kredit',
                    'nominal' => $debit > 0 ? $debit : (float) $row['kredit'],
                ];
            })
            ->all();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'details' => 'baris jurnal',
            'details.*.kode_akun' => 'akun',
            'details.*.debit' => 'debit',
            'details.*.kredit' => 'kredit',
            'id_referensi' => 'nomor bukti',
        ];
    }
}
