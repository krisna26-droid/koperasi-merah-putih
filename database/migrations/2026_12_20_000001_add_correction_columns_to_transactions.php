<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Koreksi transaksi tanpa menghapus jejak audit:
 * - kolom soft delete (deleted_at) beserta siapa dan alasan pembatalan
 *   untuk simpanan, pinjaman, dan angsuran;
 * - indeks unik (id_pinjam, angsuran_ke) diganti indeks biasa karena angsuran
 *   yang dibatalkan tetap tersimpan, sementara nomor urutnya dipakai ulang oleh
 *   pembayaran pengganti. Pencegahan pembayaran ganda tetap dijaga oleh
 *   penguncian baris pinjaman (lockForUpdate) di LoanService.
 */
return new class extends Migration
{
    private const TABLES = ['tb_simpanan', 'tb_pinjaman', 'tb_angsuran'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->softDeletes();
                $blueprint->string('deleted_by', 50)->nullable();
                $blueprint->string('delete_reason', 200)->nullable();
            });
        }

        if ($this->hasIndex('tb_angsuran', 'tb_angsuran_pinjam_ke_unique')) {
            Schema::table('tb_angsuran', fn (Blueprint $table) => $table->dropUnique('tb_angsuran_pinjam_ke_unique'));
        }

        if (! $this->hasIndex('tb_angsuran', 'tb_angsuran_pinjam_ke_index')) {
            Schema::table('tb_angsuran', fn (Blueprint $table) => $table->index(['id_pinjam', 'angsuran_ke'], 'tb_angsuran_pinjam_ke_index'));
        }
    }

    public function down(): void
    {
        if ($this->hasIndex('tb_angsuran', 'tb_angsuran_pinjam_ke_index')) {
            Schema::table('tb_angsuran', fn (Blueprint $table) => $table->dropIndex('tb_angsuran_pinjam_ke_index'));
        }

        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn(['deleted_at', 'deleted_by', 'delete_reason']));
            }
        }
        // Indeks unik sengaja tidak dipasang kembali: data angsuran yang pernah
        // dibatalkan bisa memiliki nomor urut yang sama dengan penggantinya.
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn (array $index) => $index['name'] === $name);
    }
};
