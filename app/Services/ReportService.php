<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\JurnalDetail;
use App\Models\JurnalUmum;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Query laporan yang dipakai bersama oleh menu Pengurus dan Ketua,
 * sehingga angka di kedua peran selalu sama.
 */
class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function savings(string $start, string $end, ?string $jenis = null, ?string $search = null): array
    {
        $query = Simpanan::query()
            ->with(['anggota', 'creator'])
            ->whereBetween('created_at', $this->range($start, $end))
            ->when($jenis, fn (Builder $q) => $q->where('jenis_simpanan', $jenis))
            ->when($search, fn (Builder $q) => $this->searchMember($q, $search, 'id_simpanan'));

        $rows = $query->latest('created_at')->get();

        return [
            'rows' => $rows,
            'total' => (float) $rows->sum('nominal'),
            'per_jenis' => collect(array_keys(SavingsService::ACCOUNTS))
                ->mapWithKeys(fn (string $j) => [$j => (float) $rows->where('jenis_simpanan', $j)->sum('nominal')])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function loans(string $start, string $end, ?string $status = null, ?string $search = null): array
    {
        $rows = Pinjaman::query()
            ->with(['anggota', 'approver', 'creator'])
            ->whereBetween('created_at', $this->range($start, $end))
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($search, fn (Builder $q) => $this->searchMember($q, $search, 'id_pinjam'))
            ->latest('created_at')
            ->get();

        return [
            'rows' => $rows,
            'total_penyaluran' => (float) $rows->whereIn('status', ['Berjalan', 'Lunas'])->sum('jumlah_pinjam'),
            'total_sisa' => (float) $rows->where('status', 'Berjalan')->sum('sisa_tagihan'),
            'jumlah_per_status' => collect(Pinjaman::STATUSES)
                ->mapWithKeys(fn (string $s) => [$s => $rows->where('status', $s)->count()])
                ->filter()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function installments(string $start, string $end, ?string $search = null): array
    {
        $rows = Angsuran::query()
            ->with(['pinjaman.anggota', 'creator'])
            ->whereBetween('created_at', $this->range($start, $end))
            ->when($search, fn (Builder $q) => $this->searchMember($q, $search, 'id_angsuran', 'id_pinjam'))
            ->latest('created_at')
            ->get();

        return [
            'rows' => $rows,
            'total_pokok' => (float) $rows->sum('bayar_pokok'),
            'total_bunga' => (float) $rows->sum('bayar_bunga'),
            'total_denda' => (float) $rows->sum('bayar_denda'),
            'total_bayar' => (float) $rows->sum('total_bayar'),
            'jumlah_terlambat' => $rows->where('hari_terlambat', '>', 0)->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function members(?string $status = null, ?string $search = null): array
    {
        $rows = Anggota::query()
            ->with('creator')
            ->withSum('simpanan as total_simpanan', 'nominal')
            ->withSum(['pinjaman as sisa_pinjaman' => fn ($q) => $q->where('status', 'Berjalan')], 'sisa_tagihan')
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->where('id_anggota', 'like', "%{$search}%")
                ->orWhere('nama', 'like', "%{$search}%")
                ->orWhere('alamat', 'like', "%{$search}%")
                ->orWhere('no_telepon', 'like', "%{$search}%")))
            ->orderBy('id_anggota')
            ->get();

        return [
            'rows' => $rows,
            'total_aktif' => Anggota::query()->where('status', 'Aktif')->count(),
            'total_cuti' => Anggota::query()->where('status', 'Cuti')->count(),
            'total_simpanan' => (float) $rows->sum('total_simpanan'),
            'total_sisa_pinjaman' => (float) $rows->sum('sisa_pinjaman'),
        ];
    }

    /**
     * Daftar jurnal per header (bukan per baris detail) agar satu jurnal tidak
     * terpotong di dua halaman.
     *
     * @param  array<string, mixed>  $filters
     */
    public function journals(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        return $this->journalQuery($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function journalQuery(array $filters): Builder
    {
        $search = $filters['search'] ?? null;
        $kodeAkun = $filters['kode_akun'] ?? null;

        return JurnalUmum::query()
            ->with(['details' => fn ($q) => $q->orderByRaw("CASE WHEN posisi = 'Debit' THEN 0 ELSE 1 END")->orderBy('id_detail'), 'details.coa', 'creator'])
            ->when($search, fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->where('id_jurnal', 'like', "%{$search}%")
                ->orWhere('id_referensi', 'like', "%{$search}%")
                ->orWhere('keterangan', 'like', "%{$search}%")))
            ->when($kodeAkun, fn (Builder $q) => $q->whereHas('details', fn (Builder $d) => $d->where('kode_akun', $kodeAkun)))
            ->when($filters['tipe'] ?? null, fn (Builder $q, $tipe) => $q->where('tipe_transaksi', $tipe))
            ->when($filters['start_date'] ?? null, fn (Builder $q, $date) => $q->where('tanggal', '>=', $date))
            ->when($filters['end_date'] ?? null, fn (Builder $q, $date) => $q->where('tanggal', '<=', AccountingService::endOfDay($date)))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_jurnal');
    }

    /**
     * @return array{jurnal_bulan_ini: int, total_debit: float, total_kredit: float, seimbang: bool}
     */
    public function journalSummary(): array
    {
        $now = Carbon::now();
        $totals = JurnalDetail::query()
            ->selectRaw("SUM(CASE WHEN posisi = 'Debit' THEN nominal ELSE 0 END) AS debit, SUM(CASE WHEN posisi = 'Kredit' THEN nominal ELSE 0 END) AS kredit")
            ->first();

        $debit = (float) ($totals->debit ?? 0);
        $kredit = (float) ($totals->kredit ?? 0);

        return [
            'jurnal_bulan_ini' => JurnalUmum::query()
                ->whereBetween('tanggal', [$now->copy()->startOfMonth()->toDateString(), AccountingService::endOfDay($now->copy()->endOfMonth()->toDateString())])
                ->count(),
            'total_debit' => $debit,
            'total_kredit' => $kredit,
            'seimbang' => round($debit, 2) === round($kredit, 2),
        ];
    }

    /**
     * Rekening koran anggota: mutasi simpanan dengan saldo berjalan serta
     * riwayat pinjaman dan angsuran pada periode yang dipilih.
     *
     * @return array<string, mixed>
     */
    public function memberStatement(Anggota $anggota, string $start, string $end): array
    {
        [$from, $to] = $this->range($start, $end);

        $saldoAwal = (float) Simpanan::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->where('created_at', '<', $from)
            ->sum('nominal');

        $saldo = $saldoAwal;
        $mutasiSimpanan = Simpanan::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->orderBy('id_simpanan')
            ->get()
            ->map(function (Simpanan $item) use (&$saldo) {
                $saldo += (float) $item->nominal;

                return [
                    'tanggal' => $item->created_at,
                    'referensi' => $item->id_simpanan,
                    'keterangan' => 'Setoran simpanan '.strtolower($item->jenis_simpanan),
                    'jenis' => $item->jenis_simpanan,
                    'nominal' => (float) $item->nominal,
                    'saldo' => $saldo,
                ];
            });

        $pinjaman = Pinjaman::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->withCount('angsuran')
            ->orderByDesc('created_at')
            ->get();

        $angsuran = Angsuran::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->get();

        $saldoPerJenis = Simpanan::query()
            ->where('id_anggota', $anggota->id_anggota)
            ->where('created_at', '<=', $to)
            ->groupBy('jenis_simpanan')
            ->selectRaw('jenis_simpanan, SUM(nominal) AS total')
            ->pluck('total', 'jenis_simpanan')
            ->map(fn ($v) => (float) $v)
            ->all();

        return [
            'anggota' => $anggota,
            'saldo_awal' => $saldoAwal,
            'total_setoran' => (float) $mutasiSimpanan->sum('nominal'),
            'saldo_akhir' => $saldo,
            'mutasi' => $mutasiSimpanan,
            'saldo_per_jenis' => $saldoPerJenis,
            'pinjaman' => $pinjaman,
            'angsuran' => $angsuran,
            'total_angsuran' => (float) $angsuran->sum('total_bayar'),
            'start_date' => $start,
            'end_date' => $end,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(string $start, string $end): array
    {
        return [Carbon::parse($start)->startOfDay(), Carbon::parse($end)->endOfDay()];
    }

    private function searchMember(Builder $query, string $search, string ...$columns): void
    {
        $query->where(function (Builder $inner) use ($search, $columns) {
            foreach ($columns as $column) {
                $inner->orWhere($column, 'like', "%{$search}%");
            }
            $inner->orWhere('id_anggota', 'like', "%{$search}%")
                ->orWhereHas('anggota', fn (Builder $a) => $a->where('nama', 'like', "%{$search}%"));
        });
    }
}
