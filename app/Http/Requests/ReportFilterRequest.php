<?php

namespace App\Http\Requests;

use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Services\SavingsService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi filter yang dipakai bersama oleh halaman laporan, jurnal, dan buku besar
 * agar input tanggal/bulan yang tidak valid tidak berujung error 500.
 */
class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'jenis_simpanan' => ['nullable', Rule::in(array_keys(SavingsService::ACCOUNTS))],
            'status' => ['nullable', Rule::in([...Pinjaman::STATUSES, ...Anggota::STATUSES])],
            'search' => ['nullable', 'string', 'max:100'],
            'kode_akun' => ['nullable', 'string', 'max:10'],
            'tipe' => ['nullable', 'string', 'max:50'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'id_anggota' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'start_date' => 'tanggal mulai',
            'end_date' => 'tanggal akhir',
            'jenis_simpanan' => 'jenis simpanan',
            'kode_akun' => 'akun',
            'month' => 'bulan',
            'year' => 'tahun',
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function period(string $defaultStart = 'month'): array
    {
        $start = $this->input('start_date') ?: match ($defaultStart) {
            'year' => Carbon::now()->startOfYear()->toDateString(),
            default => Carbon::now()->startOfMonth()->toDateString(),
        };
        $end = $this->input('end_date') ?: Carbon::now()->toDateString();

        if ($start > $end) {
            $start = $end;
        }

        return [$start, $end];
    }

    /**
     * @return array{0: int, 1: int}
     */
    public function monthYear(): array
    {
        return [
            (int) ($this->input('month') ?: Carbon::now()->month),
            (int) ($this->input('year') ?: Carbon::now()->year),
        ];
    }
}
