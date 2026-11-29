<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cooperative_settings', function (Blueprint $table) {
            $table->string('late_penalty_mode', 12)->default('nominal');
            $table->decimal('late_penalty_value', 15, 2)->default(0);
        });

        Schema::table('tb_angsuran', function (Blueprint $table) {
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->unsignedInteger('hari_terlambat')->default(0);
            $table->decimal('bayar_denda', 15, 2)->default(0);
        });

        DB::table('tb_coa')->insertOrIgnore([
            'kode_akun' => '403',
            'nama_akun' => 'Pendapatan Denda Keterlambatan',
            'saldo_normal' => 'Kredit',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('tb_angsuran', function (Blueprint $table) {
            $table->dropColumn(['tanggal_jatuh_tempo', 'hari_terlambat', 'bayar_denda']);
        });

        Schema::table('cooperative_settings', function (Blueprint $table) {
            $table->dropColumn(['late_penalty_mode', 'late_penalty_value']);
        });

        DB::table('tb_coa')
            ->where('kode_akun', '403')
            ->where('nama_akun', 'Pendapatan Denda Keterlambatan')
            ->delete();
    }
};
