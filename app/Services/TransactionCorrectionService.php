<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\JurnalUmum;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi transaksi yang sudah tercatat.
 *
 * Prinsip: data keuangan tidak pernah diubah atau dihapus diam-diam.
 * - Mengubah transaksi yang sudah dijurnal = membalik jurnal lama, lalu
 *   memposting jurnal baru dengan nilai yang benar.
 * - Menghapus = membatalkan (soft delete) dengan alasan, dan jurnalnya dibalik.
 * Semua langkah tercatat di jurnal umum dan log aktivitas.
 */
class TransactionCorrectionService
{
    public function __construct(
        protected AccountingService $accounting,
        protected LoanService $loans,
    ) {}

    /**
     * Mengoreksi anggota, jenis, atau nominal setoran simpanan.
     */
    public function updateSavings(string $idSimpanan, string $idAnggota, string $jenis, float $nominal, string $alasan): Simpanan
    {
        if (! array_key_exists($jenis, SavingsService::ACCOUNTS)) {
            throw new Exception('Jenis simpanan tidak valid.');
        }

        return DB::transaction(function () use ($idSimpanan, $idAnggota, $jenis, $nominal, $alasan) {
            $simpanan = Simpanan::query()->lockForUpdate()->findOrFail($idSimpanan);

            if ($simpanan->id_anggota === $idAnggota && $simpanan->jenis_simpanan === $jenis && round((float) $simpanan->nominal, 2) === round($nominal, 2)) {
                throw new Exception('Tidak ada perubahan pada setoran ini.');
            }

            $anggota = Anggota::query()->findOrFail($idAnggota);
            if ($anggota->status !== 'Aktif' && $anggota->id_anggota !== $simpanan->id_anggota) {
                throw new Exception("Anggota [{$idAnggota}] tidak berstatus Aktif.");
            }

            $this->reverseActiveJournal($simpanan->id_simpanan, 'Simpanan', "Koreksi setoran {$simpanan->id_simpanan}: {$alasan}");

            $simpanan->update([
                'id_anggota' => $idAnggota,
                'jenis_simpanan' => $jenis,
                'nominal' => $nominal,
            ]);

            $this->accounting->createJournalEntry(
                now()->toDateString(),
                $simpanan->id_simpanan,
                'Simpanan',
                "Setoran Simpanan {$jenis} a.n {$anggota->nama} ({$anggota->id_anggota}) — dikoreksi",
                [
                    ['kode_akun' => '101', 'posisi' => 'Debit', 'nominal' => $nominal],
                    ['kode_akun' => SavingsService::ACCOUNTS[$jenis], 'posisi' => 'Kredit', 'nominal' => $nominal],
                ]
            );

            $simpanan->update(['is_jurnaled' => true]);

            return $simpanan;
        });
    }

    /**
     * Membatalkan setoran simpanan (salah input atau tercatat ganda).
     */
    public function voidSavings(string $idSimpanan, string $alasan): Simpanan
    {
        return DB::transaction(function () use ($idSimpanan, $alasan) {
            $simpanan = Simpanan::query()->lockForUpdate()->findOrFail($idSimpanan);

            $this->reverseActiveJournal($simpanan->id_simpanan, 'Simpanan', "Pembatalan setoran {$simpanan->id_simpanan}: {$alasan}");
            $this->markDeleted($simpanan, $alasan);

            return $simpanan;
        });
    }

    /**
     * Mengubah pengajuan pinjaman yang belum diputuskan Ketua.
     */
    public function updateApplication(string $idPinjam, string $idAnggota, float $jumlah, int $tenor, float $rate): Pinjaman
    {
        if ($jumlah <= 0 || $tenor <= 0 || $rate < 0 || $rate > 100) {
            throw new Exception('Jumlah pinjaman dan tenor harus lebih besar dari 0, sedangkan bunga harus di antara 0% dan 100% per bulan.');
        }

        return DB::transaction(function () use ($idPinjam, $idAnggota, $jumlah, $tenor, $rate) {
            $pinjaman = Pinjaman::query()->lockForUpdate()->findOrFail($idPinjam);

            if ($pinjaman->status !== 'Pengajuan') {
                throw new Exception("Pinjaman [{$idPinjam}] sudah diputuskan Ketua sehingga tidak dapat diubah lagi.");
            }

            if ($idAnggota !== $pinjaman->id_anggota) {
                $anggota = Anggota::query()->findOrFail($idAnggota);
                if ($anggota->status !== 'Aktif') {
                    throw new Exception("Anggota [{$idAnggota}] tidak berstatus Aktif.");
                }

                $sibuk = Pinjaman::query()
                    ->where('id_anggota', $idAnggota)
                    ->whereIn('status', ['Pengajuan', 'Berjalan'])
                    ->exists();
                if ($sibuk) {
                    throw new Exception("Anggota [{$idAnggota}] masih memiliki pinjaman berjalan atau pengajuan lain.");
                }
            }

            $pinjaman->update([
                'id_anggota' => $idAnggota,
                'jumlah_pinjam' => $jumlah,
                'tenor' => $tenor,
                'bunga_rate' => $rate,
                'pokok_per_bulan' => round($jumlah / $tenor, 2),
                'bunga_per_bulan' => round($jumlah * ($rate / 100), 2),
                'sisa_tagihan' => $jumlah,
            ]);

            return $pinjaman;
        });
    }

    /**
     * Membatalkan pengajuan pinjaman yang belum diputuskan (oleh Pengurus).
     */
    public function cancelApplication(string $idPinjam, string $alasan): Pinjaman
    {
        return DB::transaction(function () use ($idPinjam, $alasan) {
            $pinjaman = Pinjaman::query()->lockForUpdate()->findOrFail($idPinjam);

            if ($pinjaman->status !== 'Pengajuan') {
                throw new Exception("Hanya pengajuan yang belum diputuskan yang dapat dibatalkan pengurus. Pinjaman [{$idPinjam}] berstatus {$pinjaman->status}.");
            }

            $this->markDeleted($pinjaman, $alasan);

            return $pinjaman;
        });
    }

    /**
     * Membatalkan pencairan pinjaman yang sudah disetujui (oleh Ketua),
     * hanya bila belum ada angsuran yang dibayar.
     */
    public function cancelDisbursement(string $idPinjam, string $alasan): Pinjaman
    {
        return DB::transaction(function () use ($idPinjam, $alasan) {
            $pinjaman = Pinjaman::query()->lockForUpdate()->findOrFail($idPinjam);

            if ($pinjaman->status !== 'Berjalan') {
                throw new Exception("Hanya pinjaman berstatus Berjalan yang pencairannya dapat dibatalkan. Pinjaman [{$idPinjam}] berstatus {$pinjaman->status}.");
            }

            if (Angsuran::query()->where('id_pinjam', $idPinjam)->exists()) {
                throw new Exception('Pinjaman ini sudah memiliki pembayaran angsuran. Batalkan angsurannya terlebih dahulu, mulai dari yang terakhir.');
            }

            $this->reverseActiveJournal($pinjaman->id_pinjam, 'Pinjaman', "Pembatalan pencairan {$pinjaman->id_pinjam}: {$alasan}");
            $this->markDeleted($pinjaman, $alasan);

            return $pinjaman;
        });
    }

    /**
     * Membatalkan pembayaran angsuran. Hanya angsuran terakhir dari sebuah
     * pinjaman yang boleh dibatalkan agar urutan dan sisa pokok tetap benar.
     */
    public function voidInstallment(string $idAngsuran, string $alasan): Angsuran
    {
        return DB::transaction(function () use ($idAngsuran, $alasan) {
            $angsuran = Angsuran::query()->findOrFail($idAngsuran);
            $pinjaman = Pinjaman::query()->lockForUpdate()->findOrFail($angsuran->id_pinjam);

            $terakhir = Angsuran::query()->where('id_pinjam', $pinjaman->id_pinjam)->max('angsuran_ke');
            if ((int) $angsuran->angsuran_ke !== (int) $terakhir) {
                throw new Exception("Batalkan angsuran ke-{$terakhir} terlebih dahulu. Pembatalan harus dimulai dari angsuran terakhir.");
            }

            $this->reverseActiveJournal($angsuran->id_angsuran, 'Angsuran', "Pembatalan angsuran {$angsuran->id_angsuran}: {$alasan}");

            $pinjaman->sisa_tagihan = round((float) $pinjaman->sisa_tagihan + (float) $angsuran->bayar_pokok, 2);
            if ($pinjaman->status === 'Lunas') {
                $pinjaman->status = 'Berjalan';
            }
            $pinjaman->save();

            $this->markDeleted($angsuran, $alasan);

            return $angsuran;
        });
    }

    /**
     * Mengoreksi jurnal manual: jurnal lama dibalik lalu jurnal pengganti diposting.
     *
     * @param  list<array{kode_akun: string, posisi: string, nominal: float}>  $lines
     */
    public function updateManualJournal(string $idJurnal, string $tanggal, ?string $referensi, string $keterangan, array $lines, string $alasan): JurnalUmum
    {
        return DB::transaction(function () use ($idJurnal, $tanggal, $referensi, $keterangan, $lines, $alasan) {
            $jurnal = JurnalUmum::query()->lockForUpdate()->findOrFail($idJurnal);

            if ($jurnal->tipe_transaksi !== AccountingService::TYPE_MANUAL) {
                throw new Exception('Hanya jurnal manual yang dapat diubah di sini. Jurnal otomatis dikoreksi lewat menu transaksinya.');
            }

            if ($jurnal->is_reversal) {
                throw new Exception("Jurnal {$idJurnal} sudah dibalik sehingga tidak dapat diubah lagi.");
            }

            $this->accounting->reverseJournal($jurnal->id_jurnal, "Koreksi: {$alasan}", Auth::user()?->username);

            return $this->accounting->createJournalEntry(
                $tanggal,
                $referensi,
                AccountingService::TYPE_MANUAL,
                preg_replace('/\s*\(koreksi JRN-[^)]+\)$/', '', $keterangan)." (koreksi {$jurnal->id_jurnal})",
                $lines,
                Auth::user()?->username
            );
        });
    }

    /**
     * Membalik jurnal otomatis yang masih aktif untuk sebuah transaksi.
     * Bila jurnalnya sudah dibalik manual sebelumnya, tidak ada yang perlu dibalik.
     */
    private function reverseActiveJournal(string $referensi, string $tipe, string $alasan): void
    {
        $jurnal = JurnalUmum::query()
            ->where('id_referensi', $referensi)
            ->where('tipe_transaksi', $tipe)
            ->where('is_reversal', false)
            ->orderByDesc('created_at')
            ->orderByDesc('id_jurnal')
            ->first();

        if ($jurnal !== null) {
            $this->accounting->reverseJournal($jurnal->id_jurnal, $alasan, Auth::user()?->username);
        }
    }

    private function markDeleted(Simpanan|Pinjaman|Angsuran $model, string $alasan): void
    {
        $model->forceFill([
            'deleted_by' => Auth::user()?->username,
            'delete_reason' => mb_substr($alasan, 0, 200),
        ])->saveQuietly();

        $model->delete();
    }
}
