<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Angka ringkasan untuk dashboard. Semua nilai dihitung dari data nyata;
 * tidak ada angka cadangan bila data kosong.
 */
class DashboardService
{
    /**
     * Arus kas operasional per bulan (simpanan masuk, angsuran masuk,
     * pinjaman dicairkan) untuk N bulan terakhir.
     *
     * @return array{labels: list<string>, simpanan: list<float>, angsuran: list<float>, pencairan: list<float>}
     */
    public function monthlyCashflow(int $months = 6): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths($months - 1);
        $end = Carbon::now()->endOfMonth();

        $buckets = collect(range(0, $months - 1))->mapWithKeys(fn (int $i) => [
            $start->copy()->addMonths($i)->format('Y-m') => $start->copy()->addMonths($i)->translatedFormat('M Y'),
        ]);

        $sumBy = function (Collection $rows, string $dateField, string $amountField) use ($buckets): array {
            $grouped = $rows->groupBy(fn ($row) => Carbon::parse($row->{$dateField})->format('Y-m'))
                ->map(fn (Collection $items) => (float) $items->sum($amountField));

            return $buckets->keys()->map(fn (string $key) => round($grouped[$key] ?? 0, 2))->all();
        };

        $simpanan = Simpanan::query()->whereBetween('created_at', [$start, $end])->get(['created_at', 'nominal']);
        $angsuran = Angsuran::query()->whereBetween('created_at', [$start, $end])->get(['created_at', 'total_bayar']);
        $pencairan = Pinjaman::query()
            ->whereIn('status', ['Berjalan', 'Lunas'])
            ->whereBetween('approved_at', [$start, $end])
            ->get(['approved_at', 'jumlah_pinjam']);

        return [
            'labels' => $buckets->values()->all(),
            'simpanan' => $sumBy($simpanan, 'created_at', 'nominal'),
            'angsuran' => $sumBy($angsuran, 'created_at', 'total_bayar'),
            'pencairan' => $sumBy($pencairan, 'approved_at', 'jumlah_pinjam'),
        ];
    }

    /**
     * Pinjaman berjalan beserta jatuh tempo berikutnya, diurutkan dari yang
     * paling mendesak.
     *
     * @return Collection<int, Pinjaman>
     */
    public function runningLoansByDueDate(): Collection
    {
        return Pinjaman::query()
            ->with('anggota')
            ->withCount('angsuran')
            ->where('status', 'Berjalan')
            ->get()
            ->each(fn (Pinjaman $p) => $p->setAttribute('jatuh_tempo_berikutnya', $p->nextDueDate()))
            ->sortBy(fn (Pinjaman $p) => $p->jatuh_tempo_berikutnya->timestamp)
            ->values();
    }

    /**
     * Gabungan transaksi terbaru dari simpanan, angsuran, dan pencairan pinjaman.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function recentTransactions(int $limit = 8): Collection
    {
        $simpanan = Simpanan::query()->with('anggota')->latest('created_at')->take($limit)->get()
            ->map(fn (Simpanan $s) => [
                'tanggal' => $s->created_at,
                'jenis' => 'Simpanan '.$s->jenis_simpanan,
                'kategori' => 'simpanan',
                'referensi' => $s->id_simpanan,
                'anggota' => $s->anggota?->nama ?? $s->id_anggota,
                'nominal' => (float) $s->nominal,
                'arah' => 'masuk',
            ]);

        $angsuran = Angsuran::query()->with('anggota')->latest('created_at')->take($limit)->get()
            ->map(fn (Angsuran $a) => [
                'tanggal' => $a->created_at,
                'jenis' => 'Angsuran ke-'.$a->angsuran_ke,
                'kategori' => 'angsuran',
                'referensi' => $a->id_angsuran,
                'anggota' => $a->anggota?->nama ?? $a->id_anggota,
                'nominal' => (float) $a->total_bayar,
                'arah' => 'masuk',
            ]);

        $pencairan = Pinjaman::query()->with('anggota')
            ->whereIn('status', ['Berjalan', 'Lunas'])
            ->whereNotNull('approved_at')
            ->latest('approved_at')->take($limit)->get()
            ->map(fn (Pinjaman $p) => [
                'tanggal' => $p->approved_at,
                'jenis' => 'Pencairan pinjaman',
                'kategori' => 'pinjaman',
                'referensi' => $p->id_pinjam,
                'anggota' => $p->anggota?->nama ?? $p->id_anggota,
                'nominal' => (float) $p->jumlah_pinjam,
                'arah' => 'keluar',
            ]);

        return $simpanan->concat($angsuran)->concat($pencairan)
            ->sortByDesc(fn (array $row) => $row['tanggal']?->timestamp ?? 0)
            ->take($limit)
            ->values();
    }

    /**
     * @return array<string, float|int>
     */
    public function portfolio(): array
    {
        return [
            'anggota_total' => Anggota::query()->count(),
            'anggota_aktif' => Anggota::query()->where('status', 'Aktif')->count(),
            'anggota_baru_bulan_ini' => Anggota::query()->where('created_at', '>=', Carbon::now()->startOfMonth())->count(),
            'saldo_simpanan' => (float) Simpanan::query()->sum('nominal'),
            'pinjaman_berjalan' => Pinjaman::query()->where('status', 'Berjalan')->count(),
            'outstanding' => (float) Pinjaman::query()->where('status', 'Berjalan')->sum('sisa_tagihan'),
            'pengajuan_menunggu' => Pinjaman::query()->where('status', 'Pengajuan')->count(),
            'pinjaman_lunas' => Pinjaman::query()->where('status', 'Lunas')->count(),
        ];
    }

    /**
     * @return array{simpanan: float, angsuran: float, transaksi: int}
     */
    public function today(): array
    {
        $range = [Carbon::today(), Carbon::today()->endOfDay()];

        return [
            'simpanan' => (float) Simpanan::query()->whereBetween('created_at', $range)->sum('nominal'),
            'angsuran' => (float) Angsuran::query()->whereBetween('created_at', $range)->sum('total_bayar'),
            'transaksi' => Simpanan::query()->whereBetween('created_at', $range)->count()
                + Angsuran::query()->whereBetween('created_at', $range)->count(),
        ];
    }
}
