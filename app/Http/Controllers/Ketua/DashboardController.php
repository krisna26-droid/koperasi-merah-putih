<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Angsuran;
use App\Models\JurnalUmum;
use App\Models\Pinjaman;
use App\Services\AccountingService;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardService $dashboard, AccountingService $accounting): View
    {
        $pinjamanBerjalan = $dashboard->runningLoansByDueDate();

        return view('ketua.dashboard', [
            'portfolio' => $dashboard->portfolio(),
            'cashflow' => $dashboard->monthlyCashflow(),
            'shu' => config('koperasi.fitur.laba_rugi')
                ? $accounting->getIncomeStatement(now()->startOfYear()->toDateString(), now()->toDateString())
                : null,
            'angsuranBulanIni' => (float) Angsuran::query()->where('created_at', '>=', now()->startOfMonth())->sum('total_bayar'),
            'jumlahAngsuranBulanIni' => Angsuran::query()->where('created_at', '>=', now()->startOfMonth())->count(),
            'menungguPersetujuan' => Pinjaman::query()->with('anggota')->where('status', 'Pengajuan')->oldest()->take(6)->get(),
            'terlambat' => $pinjamanBerjalan->filter(fn (Pinjaman $p) => $p->jatuh_tempo_berikutnya->lt(today()))->values(),
            'transaksiTerbaru' => $dashboard->recentTransactions(6),
            // Pengawasan: setiap koreksi/pembatalan transaksi menghasilkan jurnal pembalik.
            'koreksiTerbaru' => JurnalUmum::query()->with('creator')->where('tipe_transaksi', 'Reversal')->latest('created_at')->orderByDesc('id_jurnal')->take(5)->get(),
            'jumlahKoreksi30Hari' => JurnalUmum::query()->where('tipe_transaksi', 'Reversal')->where('created_at', '>=', now()->subDays(30))->count(),
        ]);
    }
}
