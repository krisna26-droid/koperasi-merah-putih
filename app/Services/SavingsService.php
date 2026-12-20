<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Simpanan;
use App\Support\DocumentNumber;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SavingsService
{
    /** Akun kredit untuk setiap jenis simpanan. */
    public const ACCOUNTS = [
        'Pokok' => '301',
        'Wajib' => '302',
        'Sukarela' => '303',
    ];

    public function __construct(protected AccountingService $accountingService) {}

    /**
     * Memproses setoran simpanan dan mencatat jurnalnya (Kas debit, Simpanan kredit).
     */
    public function processDeposit(string $idAnggota, string $jenisSimpanan, float $nominal): Simpanan
    {
        if (! array_key_exists($jenisSimpanan, self::ACCOUNTS)) {
            throw new Exception('Jenis simpanan tidak valid.');
        }

        if ($nominal <= 0) {
            throw new Exception('Nominal setoran harus lebih besar dari 0.');
        }

        return DB::transaction(function () use ($idAnggota, $jenisSimpanan, $nominal) {
            $anggota = Anggota::query()->findOrFail($idAnggota);

            if ($anggota->status !== 'Aktif') {
                throw new Exception("Transaksi ditolak: Anggota [{$idAnggota}] tidak berstatus Aktif!");
            }

            $simpanan = Simpanan::create([
                'id_simpanan' => DocumentNumber::next(Simpanan::class, 'id_simpanan', 'SMP'),
                'id_anggota' => $idAnggota,
                'jenis_simpanan' => $jenisSimpanan,
                'nominal' => $nominal,
                'is_jurnaled' => false,
                'created_by' => Auth::user()?->username,
            ]);

            $this->accountingService->createJournalEntry(
                now()->toDateString(),
                $simpanan->id_simpanan,
                'Simpanan',
                "Setoran Simpanan {$jenisSimpanan} a.n {$anggota->nama} ({$anggota->id_anggota})",
                [
                    ['kode_akun' => '101', 'posisi' => 'Debit', 'nominal' => $nominal],
                    ['kode_akun' => self::ACCOUNTS[$jenisSimpanan], 'posisi' => 'Kredit', 'nominal' => $nominal],
                ]
            );

            $simpanan->update(['is_jurnaled' => true]);

            return $simpanan;
        });
    }
}
