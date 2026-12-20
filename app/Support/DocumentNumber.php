<?php

namespace App\Support;

use App\Models\Anggota;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Penomoran dokumen berurutan per tanggal, contoh: SMP-20261220-0001.
 *
 * Wajib dipanggil di dalam DB::transaction() agar lockForUpdate menahan baris
 * terakhir sampai transaksi selesai, sehingga dua request bersamaan tidak
 * menghasilkan nomor yang sama.
 */
final class DocumentNumber
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public static function next(
        string $modelClass,
        string $column,
        string $prefix,
        CarbonInterface|string|null $date = null,
        int $pad = 4
    ): string {
        $datePart = ($date === null ? Carbon::now() : Carbon::parse($date))->format('Ymd');
        $base = "{$prefix}-{$datePart}-";

        $query = $modelClass::query();
        // Nomor milik transaksi yang dibatalkan (soft delete) tidak boleh dipakai ulang.
        if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $query->withTrashed();
        }

        $numbers = $query
            ->where($column, 'like', $base.'%')
            ->lockForUpdate()
            ->pluck($column);

        $last = $numbers
            ->map(fn (string $value): int => (int) substr($value, strlen($base)))
            ->max() ?? 0;

        return $base.str_pad((string) ($last + 1), $pad, '0', STR_PAD_LEFT);
    }

    /**
     * Nomor anggota berikutnya dengan format AG-00001.
     */
    public static function nextMemberId(): string
    {
        $last = Anggota::query()
            ->where('id_anggota', 'like', 'AG-%')
            ->pluck('id_anggota')
            ->map(fn (string $id): int => (int) preg_replace('/\D/', '', $id))
            ->max() ?? 0;

        return sprintf('AG-%05d', $last + 1);
    }
}
