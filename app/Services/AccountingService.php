<?php

namespace App\Services;

use App\Models\Coa;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Support\DocumentNumber;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    public const TYPE_MANUAL = 'Manual';

    public const TYPE_REVERSAL = 'Reversal';

    /**
     * Membuat header dan detail jurnal umum dengan validasi keseimbangan.
     *
     * @param  list<array{kode_akun: string, posisi: string, nominal: float|int|string}>  $details
     */
    public function createJournalEntry(
        string $tanggal,
        ?string $referensi,
        string $tipeTransaksi,
        string $keterangan,
        array $details,
        ?string $createdBy = null
    ): JurnalUmum {
        return DB::transaction(function () use ($tanggal, $referensi, $tipeTransaksi, $keterangan, $details, $createdBy) {
            if ($details === []) {
                throw new Exception('Jurnal harus memiliki sekurang-kurangnya satu baris debit dan satu baris kredit.');
            }

            $totalDebit = 0.0;
            $totalKredit = 0.0;

            foreach ($details as $row) {
                if (! in_array($row['posisi'] ?? null, ['Debit', 'Kredit'], true) || (float) ($row['nominal'] ?? 0) <= 0) {
                    throw new Exception('Setiap baris jurnal harus memiliki posisi Debit/Kredit dan nominal lebih besar dari 0.');
                }

                if ($row['posisi'] === 'Debit') {
                    $totalDebit += (float) $row['nominal'];
                } else {
                    $totalKredit += (float) $row['nominal'];
                }
            }

            if ($totalDebit <= 0 || $totalKredit <= 0) {
                throw new Exception('Jurnal harus memiliki sekurang-kurangnya satu baris debit dan satu baris kredit.');
            }

            if (round($totalDebit, 2) !== round($totalKredit, 2)) {
                throw new Exception(sprintf(
                    'Jurnal tidak seimbang: total debit Rp %s tidak sama dengan total kredit Rp %s.',
                    number_format($totalDebit, 2, ',', '.'),
                    number_format($totalKredit, 2, ',', '.')
                ));
            }

            $kodeAkun = array_values(array_unique(array_column($details, 'kode_akun')));
            $akunTersedia = Coa::query()->whereIn('kode_akun', $kodeAkun)->pluck('kode_akun')->all();
            $akunHilang = array_diff($kodeAkun, $akunTersedia);
            if ($akunHilang !== []) {
                throw new Exception('Akun berikut belum terdaftar di Master Akun: '.implode(', ', $akunHilang).'.');
            }

            $idJurnal = DocumentNumber::next(JurnalUmum::class, 'id_jurnal', 'JRN', $tanggal);

            $jurnal = JurnalUmum::create([
                'id_jurnal' => $idJurnal,
                'tanggal' => $tanggal,
                'id_referensi' => $referensi,
                'tipe_transaksi' => $tipeTransaksi,
                'keterangan' => $keterangan,
                'is_reversal' => false,
                'created_by' => $createdBy ?? auth()->user()?->username,
            ]);

            foreach ($details as $item) {
                JurnalDetail::create([
                    'id_jurnal' => $idJurnal,
                    'kode_akun' => $item['kode_akun'],
                    'posisi' => $item['posisi'],
                    'nominal' => round((float) $item['nominal'], 2),
                ]);
            }

            return $jurnal;
        });
    }

    /**
     * Membalik jurnal: jurnal asal ditandai sudah dibalik, lalu dibuat jurnal
     * baru dengan posisi debit/kredit yang ditukar. Tidak ada data yang dihapus.
     */
    public function reverseJournal(string $idJurnal, string $alasan = 'Koreksi transaksi', ?string $createdBy = null): JurnalUmum
    {
        return DB::transaction(function () use ($idJurnal, $alasan, $createdBy) {
            $originalJournal = JurnalUmum::query()->lockForUpdate()->with('details')->findOrFail($idJurnal);

            if ($originalJournal->is_reversal) {
                throw new Exception("Jurnal {$idJurnal} sudah pernah dibalik sebelumnya.");
            }

            if ($originalJournal->tipe_transaksi === self::TYPE_REVERSAL) {
                throw new Exception("Jurnal {$idJurnal} adalah jurnal pembalik dan tidak dapat dibalik lagi. Buat jurnal manual bila perlu koreksi lanjutan.");
            }

            $originalJournal->update(['is_reversal' => true]);

            $reversedDetails = $originalJournal->details->map(fn (JurnalDetail $item) => [
                'kode_akun' => $item->kode_akun,
                'posisi' => $item->posisi === 'Debit' ? 'Kredit' : 'Debit',
                'nominal' => $item->nominal,
            ])->all();

            $reversal = $this->createJournalEntry(
                Carbon::now()->toDateString(),
                $originalJournal->id_jurnal,
                self::TYPE_REVERSAL,
                "Pembalik {$originalJournal->id_jurnal}: {$alasan} ({$originalJournal->keterangan})",
                $reversedDetails,
                $createdBy ?? auth()->user()?->username
            );

            $reversal->update(['reversed_ref' => $originalJournal->id_jurnal]);

            return $reversal;
        });
    }

    /**
     * Neraca saldo per tanggal. Satu query agregat untuk seluruh akun.
     *
     * @return array{rows: list<array<string, mixed>>, total_debit: float, total_kredit: float, is_balanced: bool, end_date: string}
     */
    public function getTrialBalance(?string $endDate = null): array
    {
        $endDate ??= Carbon::now()->toDateString();

        $mutasi = JurnalDetail::query()
            ->join('tb_jurnal_umum', 'tb_jurnal_umum.id_jurnal', '=', 'tb_jurnal_detail.id_jurnal')
            ->where('tb_jurnal_umum.tanggal', '<=', self::endOfDay($endDate))
            ->groupBy('tb_jurnal_detail.kode_akun')
            ->selectRaw("tb_jurnal_detail.kode_akun,
                SUM(CASE WHEN tb_jurnal_detail.posisi = 'Debit' THEN tb_jurnal_detail.nominal ELSE 0 END) AS total_debit,
                SUM(CASE WHEN tb_jurnal_detail.posisi = 'Kredit' THEN tb_jurnal_detail.nominal ELSE 0 END) AS total_kredit")
            ->get()
            ->keyBy('kode_akun');

        $rows = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;

        foreach (Coa::query()->orderBy('kode_akun')->get() as $coa) {
            $sumDebit = (float) ($mutasi[$coa->kode_akun]->total_debit ?? 0);
            $sumKredit = (float) ($mutasi[$coa->kode_akun]->total_kredit ?? 0);

            $saldo = $coa->saldo_normal === 'Debit' ? $sumDebit - $sumKredit : $sumKredit - $sumDebit;
            $isNormalSide = $saldo >= 0;

            $debit = ($coa->saldo_normal === 'Debit') === $isNormalSide ? abs($saldo) : 0.0;
            $kredit = $debit === 0.0 ? abs($saldo) : 0.0;

            $totalDebit += $debit;
            $totalKredit += $kredit;

            $rows[] = [
                'kode_akun' => $coa->kode_akun,
                'nama_akun' => $coa->nama_akun,
                'kelompok' => self::accountGroup($coa->kode_akun),
                'saldo_normal' => $coa->saldo_normal,
                'mutasi_debit' => $sumDebit,
                'mutasi_kredit' => $sumKredit,
                'debit' => $debit,
                'kredit' => $kredit,
            ];
        }

        return [
            'rows' => $rows,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'is_balanced' => round($totalDebit, 2) === round($totalKredit, 2),
            'end_date' => $endDate,
        ];
    }

    /**
     * Laporan laba rugi / Sisa Hasil Usaha (akun 4xx pendapatan, 5xx beban).
     *
     * @return array<string, mixed>
     */
    public function getIncomeStatement(string $startDate, string $endDate): array
    {
        $rows = JurnalDetail::query()
            ->join('tb_jurnal_umum', 'tb_jurnal_umum.id_jurnal', '=', 'tb_jurnal_detail.id_jurnal')
            ->leftJoin('tb_coa', 'tb_coa.kode_akun', '=', 'tb_jurnal_detail.kode_akun')
            ->whereBetween('tb_jurnal_umum.tanggal', [$startDate, self::endOfDay($endDate)])
            ->where(fn ($q) => $q->where('tb_jurnal_detail.kode_akun', 'like', '4%')->orWhere('tb_jurnal_detail.kode_akun', 'like', '5%'))
            ->groupBy('tb_jurnal_detail.kode_akun', 'tb_coa.nama_akun')
            ->orderBy('tb_jurnal_detail.kode_akun')
            ->selectRaw("tb_jurnal_detail.kode_akun, tb_coa.nama_akun,
                SUM(CASE WHEN tb_jurnal_detail.posisi = 'Debit' THEN tb_jurnal_detail.nominal ELSE 0 END) AS total_debit,
                SUM(CASE WHEN tb_jurnal_detail.posisi = 'Kredit' THEN tb_jurnal_detail.nominal ELSE 0 END) AS total_kredit")
            ->get();

        $pendapatan = [];
        $beban = [];

        foreach ($rows as $row) {
            $isPendapatan = str_starts_with($row->kode_akun, '4');
            $nominal = $isPendapatan
                ? (float) $row->total_kredit - (float) $row->total_debit
                : (float) $row->total_debit - (float) $row->total_kredit;

            $item = [
                'kode_akun' => $row->kode_akun,
                'nama_akun' => $row->nama_akun ?? ($isPendapatan ? 'Pendapatan lain' : 'Beban lain'),
                'nominal' => $nominal,
            ];

            if ($isPendapatan) {
                $pendapatan[] = $item;
            } else {
                $beban[] = $item;
            }
        }

        $totalPendapatan = array_sum(array_column($pendapatan, 'nominal'));
        $totalBeban = array_sum(array_column($beban, 'nominal'));

        return [
            'pendapatan' => $pendapatan,
            'total_pendapatan' => $totalPendapatan,
            'beban' => $beban,
            'total_beban' => $totalBeban,
            'shu_bersih' => $totalPendapatan - $totalBeban,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    /**
     * Buku besar satu akun untuk rentang tanggal tertentu, lengkap dengan
     * saldo awal dan saldo berjalan.
     *
     * @return array<string, mixed>
     */
    public function getLedger(Coa $account, string $startDate, string $endDate): array
    {
        $isDebitNormal = $account->saldo_normal === 'Debit';

        $saldoAwalRow = JurnalDetail::query()
            ->join('tb_jurnal_umum', 'tb_jurnal_umum.id_jurnal', '=', 'tb_jurnal_detail.id_jurnal')
            ->where('tb_jurnal_detail.kode_akun', $account->kode_akun)
            ->where('tb_jurnal_umum.tanggal', '<', $startDate)
            ->selectRaw("SUM(CASE WHEN tb_jurnal_detail.posisi = 'Debit' THEN tb_jurnal_detail.nominal ELSE 0 END) AS total_debit,
                SUM(CASE WHEN tb_jurnal_detail.posisi = 'Kredit' THEN tb_jurnal_detail.nominal ELSE 0 END) AS total_kredit")
            ->first();

        $saldoAwal = $isDebitNormal
            ? (float) ($saldoAwalRow->total_debit ?? 0) - (float) ($saldoAwalRow->total_kredit ?? 0)
            : (float) ($saldoAwalRow->total_kredit ?? 0) - (float) ($saldoAwalRow->total_debit ?? 0);

        $mutasi = JurnalDetail::query()
            ->with('header.creator')
            ->join('tb_jurnal_umum', 'tb_jurnal_umum.id_jurnal', '=', 'tb_jurnal_detail.id_jurnal')
            ->where('tb_jurnal_detail.kode_akun', $account->kode_akun)
            ->whereBetween('tb_jurnal_umum.tanggal', [$startDate, self::endOfDay($endDate)])
            ->orderBy('tb_jurnal_umum.tanggal')
            ->orderBy('tb_jurnal_umum.id_jurnal')
            ->orderBy('tb_jurnal_detail.id_detail')
            ->select('tb_jurnal_detail.*')
            ->get();

        $running = $saldoAwal;
        $totalDebit = 0.0;
        $totalKredit = 0.0;
        $entries = [];

        foreach ($mutasi as $item) {
            $debit = $item->posisi === 'Debit' ? (float) $item->nominal : 0.0;
            $kredit = $item->posisi === 'Kredit' ? (float) $item->nominal : 0.0;
            $totalDebit += $debit;
            $totalKredit += $kredit;
            $running += $isDebitNormal ? $debit - $kredit : $kredit - $debit;

            $entries[] = [
                'tanggal' => $item->header->tanggal,
                'id_jurnal' => $item->id_jurnal,
                'referensi' => $item->header->id_referensi ?? $item->id_jurnal,
                'tipe' => $item->header->tipe_transaksi,
                'keterangan' => $item->header->keterangan,
                'dicatat_oleh' => $item->header->creator?->name ?? $item->header->created_by,
                'debit' => $debit,
                'kredit' => $kredit,
                'saldo' => $running,
            ];
        }

        return [
            'account' => $account,
            'saldo_awal' => $saldoAwal,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'saldo_akhir' => $running,
            'entries' => $entries,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];
    }

    /**
     * Batas akhir hari untuk kolom tanggal. Di MySQL kolomnya DATE, sedangkan
     * SQLite menyimpan "Y-m-d 00:00:00"; perbandingan dengan "23:59:59"
     * benar untuk keduanya dan tetap bisa memakai indeks.
     */
    public static function endOfDay(string $date): string
    {
        return substr($date, 0, 10).' 23:59:59';
    }

    public static function accountGroup(string $kodeAkun): string
    {
        return match (substr($kodeAkun, 0, 1)) {
            '1' => 'Aset',
            '2' => 'Kewajiban',
            '3' => 'Ekuitas',
            '4' => 'Pendapatan',
            '5' => 'Beban',
            default => 'Lainnya',
        };
    }
}
