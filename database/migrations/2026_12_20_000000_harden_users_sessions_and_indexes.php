<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi non-destruktif:
 * - users.is_active untuk menonaktifkan akun tanpa menghapus jejak audit.
 * - sessions.user_id menjadi string karena primary key users adalah username
 *   (kolom bigint membuat SESSION_DRIVER=database gagal setelah login).
 * - email pengguna unik bila data yang ada memungkinkan.
 * - indeks untuk kolom yang dipakai filter laporan dan dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('peran');
            });
        }

        if (Schema::hasTable('sessions')) {
            Schema::table('sessions', function (Blueprint $table) {
                $table->string('user_id', 50)->nullable()->change();
            });
        }

        $duplicateEmails = DB::table('users')
            ->whereNotNull('email')
            ->select('email')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (! $duplicateEmails && ! $this->hasIndex('users', 'users_email_unique')) {
            Schema::table('users', fn (Blueprint $table) => $table->unique('email'));
        }

        $this->addIndex('tb_anggota', ['status'], 'tb_anggota_status_index');
        $this->addIndex('tb_anggota', ['created_at'], 'tb_anggota_created_at_index');
        $this->addIndex('tb_simpanan', ['created_at'], 'tb_simpanan_created_at_index');
        $this->addIndex('tb_simpanan', ['jenis_simpanan'], 'tb_simpanan_jenis_simpanan_index');
        $this->addIndex('tb_pinjaman', ['created_at'], 'tb_pinjaman_created_at_index');
        $this->addIndex('tb_pinjaman', ['id_anggota', 'status'], 'tb_pinjaman_anggota_status_index');
        $this->addIndex('tb_angsuran', ['created_at'], 'tb_angsuran_created_at_index');
        $this->addIndex('tb_jurnal_umum', ['tipe_transaksi'], 'tb_jurnal_umum_tipe_transaksi_index');
        $this->addIndex('activity_logs', ['created_at'], 'activity_logs_created_at_index');
    }

    public function down(): void
    {
        $this->dropIndex('tb_angsuran', 'tb_angsuran_pinjam_ke_unique', unique: true);
        $this->dropIndex('activity_logs', 'activity_logs_created_at_index');
        $this->dropIndex('tb_jurnal_umum', 'tb_jurnal_umum_tipe_transaksi_index');
        $this->dropIndex('tb_angsuran', 'tb_angsuran_created_at_index');
        $this->dropIndex('tb_pinjaman', 'tb_pinjaman_anggota_status_index');
        $this->dropIndex('tb_pinjaman', 'tb_pinjaman_created_at_index');
        $this->dropIndex('tb_simpanan', 'tb_simpanan_jenis_simpanan_index');
        $this->dropIndex('tb_simpanan', 'tb_simpanan_created_at_index');
        $this->dropIndex('tb_anggota', 'tb_anggota_created_at_index');
        $this->dropIndex('tb_anggota', 'tb_anggota_status_index');
        $this->dropIndex('users', 'users_email_unique', unique: true);

        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_active'));
        }
        // sessions.user_id sengaja tidak dikembalikan ke bigint karena username bukan angka.
    }

    /** @param list<string> $columns */
    private function addIndex(string $table, array $columns, string $name): void
    {
        if (Schema::hasTable($table) && ! $this->hasIndex($table, $name)) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->index($columns, $name));
        }
    }

    private function dropIndex(string $table, string $name, bool $unique = false): void
    {
        if (Schema::hasTable($table) && $this->hasIndex($table, $name)) {
            Schema::table($table, fn (Blueprint $blueprint) => $unique ? $blueprint->dropUnique($name) : $blueprint->dropIndex($name));
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn (array $index) => $index['name'] === $name);
    }
};
