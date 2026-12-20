<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Support\DocumentNumber;
use Carbon\CarbonInterface;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoanService
{
    public function __construct(
        protected AccountingService $accountingService,
        protected CooperativeIdentity $identity,
    ) {}

    /**
     * Pengajuan pinjaman baru oleh pengurus.
     */
    public function createApplication(string $idAnggota, float $jumlahPinjam, int $tenor, ?float $rateBunga = null): Pinjaman
    {
        $rateBunga ??= $this->defaultRate();

        if ($jumlahPinjam <= 0 || $tenor <= 0 || $rateBunga < 0 || $rateBunga > 100) {
            throw new Exception('Jumlah pinjaman dan tenor harus lebih besar dari 0, sedangkan bunga harus di antara 0% dan 100% per bulan.');
        }

        return DB::transaction(function () use ($idAnggota, $jumlahPinjam, $tenor, $rateBunga) {
            $anggota = Anggota::query()->lockForUpdate()->findOrFail($idAnggota);

            if ($anggota->status !== 'Aktif') {
                throw new Exception("Pengajuan ditolak: Anggota [{$idAnggota}] tidak berstatus Aktif!");
            }

            $this->ensureNoOpenLoan($idAnggota);

            if (Pinjaman::query()->where('id_anggota', $idAnggota)->where('status', 'Pengajuan')->exists()) {
                throw new Exception("Pengajuan ditolak: Anggota [{$idAnggota}] masih memiliki pengajuan yang menunggu keputusan Ketua.");
            }

            return Pinjaman::create([
                'id_pinjam' => DocumentNumber::next(Pinjaman::class, 'id_pinjam', 'PNJ'),
                'id_anggota' => $idAnggota,
                'jumlah_pinjam' => $jumlahPinjam,
                'tenor' => $tenor,
                'bunga_rate' => $rateBunga,
                'pokok_per_bulan' => round($jumlahPinjam / $tenor, 2),
                'bunga_per_bulan' => round($jumlahPinjam * ($rateBunga / 100), 2),
                'sisa_tagihan' => $jumlahPinjam,
                'status' => 'Pengajuan',
                'is_jurnaled' => false,
                'created_by' => Auth::user()?->username,
            ]);
        });
    }

    public function defaultRate(): float
    {
        return (float) $this->identity->current()->default_loan_interest_rate;
    }

    /**
     * Persetujuan atau penolakan pinjaman oleh Ketua.
     */
    public function processApproval(string $idPinjam, string $action): Pinjaman
    {
        if (! in_array($action, ['Approve', 'Reject'], true)) {
            throw new Exception('Aksi persetujuan tidak valid.');
        }

        return DB::transaction(function () use ($idPinjam, $action) {
            $pinjaman = Pinjaman::query()->lockForUpdate()->with('anggota')->findOrFail($idPinjam);

            if ($pinjaman->status !== 'Pengajuan') {
                throw new Exception("Pinjaman [{$idPinjam}] sudah tidak berstatus 'Pengajuan'.");
            }

            $approver = Auth::user()?->username;

            if ($action === 'Reject') {
                $pinjaman->update([
                    'status' => 'Ditolak',
                    'approved_by' => $approver,
                    'approved_at' => now(),
                ]);

                return $pinjaman;
            }

            $this->ensureNoOpenLoan($pinjaman->id_anggota, $pinjaman->id_pinjam);

            $pinjaman->update([
                'status' => 'Berjalan',
                'approved_by' => $approver,
                'approved_at' => now(),
            ]);

            // Pencairan: Piutang Pinjaman (103) Debit, Kas (101) Kredit.
            $this->accountingService->createJournalEntry(
                now()->toDateString(),
                $pinjaman->id_pinjam,
                'Pinjaman',
                "Pencairan Pinjaman {$pinjaman->id_pinjam} a.n {$pinjaman->anggota->nama}",
                [
                    ['kode_akun' => '103', 'posisi' => 'Debit', 'nominal' => $pinjaman->jumlah_pinjam],
                    ['kode_akun' => '101', 'posisi' => 'Kredit', 'nominal' => $pinjaman->jumlah_pinjam],
                ],
                $approver
            );

            $pinjaman->update(['is_jurnaled' => true]);

            return $pinjaman;
        });
    }

    /**
     * Rincian tagihan angsuran berikutnya (dipakai untuk pratinjau dan pembayaran).
     *
     * @return array{angsuran_ke: int, jatuh_tempo: CarbonInterface, hari_terlambat: int, pokok: float, bunga: float, denda: float, total: float}
     */
    public function nextInstallmentQuote(Pinjaman $pinjaman, ?int $paidCount = null): array
    {
        $paidCount ??= $pinjaman->angsuran_count ?? $pinjaman->angsuran()->count();
        $angsuranKe = $paidCount + 1;
        $sisa = (float) $pinjaman->sisa_tagihan;

        // Angsuran terakhir melunasi seluruh sisa pokok agar selisih pembulatan
        // (misal 1.000.000 / 3) tidak menyisakan tagihan 1 sen di bulan berikutnya.
        $pokok = $angsuranKe >= (int) $pinjaman->tenor
            ? $sisa
            : min((float) $pinjaman->pokok_per_bulan, $sisa);
        $pokok = round($pokok, 2);
        $bunga = round((float) $pinjaman->bunga_per_bulan, 2);

        $jatuhTempo = $pinjaman->dueDateFor($angsuranKe);
        $hariTerlambat = today()->gt($jatuhTempo) ? (int) $jatuhTempo->diffInDays(today()) : 0;
        $denda = $hariTerlambat > 0 ? $this->lateFee($pokok + $bunga) : 0.0;

        return [
            'angsuran_ke' => $angsuranKe,
            'jatuh_tempo' => $jatuhTempo,
            'hari_terlambat' => $hariTerlambat,
            'pokok' => $pokok,
            'bunga' => $bunga,
            'denda' => $denda,
            'total' => round($pokok + $bunga + $denda, 2),
        ];
    }

    public function lateFee(float $tagihan): float
    {
        $settings = $this->identity->current();
        $nilai = (float) $settings->late_penalty_value;

        return $settings->late_penalty_mode === 'persentase'
            ? round($tagihan * ($nilai / 100), 2)
            : round($nilai, 2);
    }

    /**
     * Pembayaran angsuran dan jurnal otomatisnya.
     */
    public function processInstallmentPayment(string $idPinjam): Angsuran
    {
        return DB::transaction(function () use ($idPinjam) {
            $pinjaman = Pinjaman::query()->lockForUpdate()->with('anggota')->findOrFail($idPinjam);

            if ($pinjaman->status !== 'Berjalan') {
                throw new Exception("Transaksi angsuran ditolak: Pinjaman [{$idPinjam}] tidak berstatus 'Berjalan'.");
            }

            $quote = $this->nextInstallmentQuote($pinjaman, Angsuran::query()->where('id_pinjam', $idPinjam)->count());

            $angsuran = Angsuran::create([
                'id_angsuran' => DocumentNumber::next(Angsuran::class, 'id_angsuran', 'ANG'),
                'id_pinjam' => $idPinjam,
                'id_anggota' => $pinjaman->id_anggota,
                'angsuran_ke' => $quote['angsuran_ke'],
                'tanggal_jatuh_tempo' => $quote['jatuh_tempo']->toDateString(),
                'hari_terlambat' => $quote['hari_terlambat'],
                'bayar_pokok' => $quote['pokok'],
                'bayar_bunga' => $quote['bunga'],
                'bayar_denda' => $quote['denda'],
                'total_bayar' => $quote['total'],
                'is_jurnaled' => false,
                'created_by' => Auth::user()?->username,
            ]);

            $sisaBaru = max(0.0, round((float) $pinjaman->sisa_tagihan - $quote['pokok'], 2));
            $pinjaman->sisa_tagihan = $sisaBaru;
            if ($sisaBaru <= 0.0) {
                $pinjaman->status = 'Lunas';
            }
            $pinjaman->save();

            // Kas (101) Debit; Piutang (103), Pendapatan Bunga (401), Denda (403) Kredit.
            $details = [['kode_akun' => '101', 'posisi' => 'Debit', 'nominal' => $quote['total']]];
            if ($quote['pokok'] > 0) {
                $details[] = ['kode_akun' => '103', 'posisi' => 'Kredit', 'nominal' => $quote['pokok']];
            }
            if ($quote['bunga'] > 0) {
                $details[] = ['kode_akun' => '401', 'posisi' => 'Kredit', 'nominal' => $quote['bunga']];
            }
            if ($quote['denda'] > 0) {
                $details[] = ['kode_akun' => '403', 'posisi' => 'Kredit', 'nominal' => $quote['denda']];
            }

            $keterangan = "Angsuran ke-{$quote['angsuran_ke']} Pinjaman {$idPinjam} a.n {$pinjaman->anggota->nama}";
            if ($quote['denda'] > 0) {
                $keterangan .= " dengan denda keterlambatan {$quote['hari_terlambat']} hari";
            }

            $this->accountingService->createJournalEntry(
                now()->toDateString(),
                $angsuran->id_angsuran,
                'Angsuran',
                $keterangan,
                $details
            );

            $angsuran->update(['is_jurnaled' => true]);

            return $angsuran;
        });
    }

    /**
     * BR-002: satu anggota hanya boleh memiliki satu pinjaman berjalan.
     */
    private function ensureNoOpenLoan(string $idAnggota, ?string $exceptId = null): void
    {
        $hasActiveLoan = Pinjaman::query()
            ->where('id_anggota', $idAnggota)
            ->where('status', 'Berjalan')
            ->when($exceptId, fn ($q) => $q->where('id_pinjam', '!=', $exceptId))
            ->exists();

        if ($hasActiveLoan) {
            throw new Exception("Pengajuan ditolak: Anggota [{$idAnggota}] masih memiliki pinjaman yang berstatus 'Berjalan'!");
        }
    }
}
