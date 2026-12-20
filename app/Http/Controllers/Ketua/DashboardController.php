<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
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
            'shu' => $accounting->getIncomeStatement(now()->startOfYear()->toDateString(), now()->toDateString()),
            'menungguPersetujuan' => Pinjaman::query()->with('anggota')->where('status', 'Pengajuan')->oldest()->take(6)->get(),
            'terlambat' => $pinjamanBerjalan->filter(fn (Pinjaman $p) => $p->jatuh_tempo_berikutnya->lt(today()))->values(),
            'transaksiTerbaru' => $dashboard->recentTransactions(6),
            // Pengawasan: setiap koreksi/pembatalan transaksi menghasilkan jurnal pembalik.
            'koreksiTerbaru' => JurnalUmum::query()->with('creator')->where('tipe_transaksi', 'Reversal')->latest('created_at')->orderByDesc('id_jurnal')->take(5)->get(),
            'jumlahKoreksi30Hari' => JurnalUmum::query()->where('tipe_transaksi', 'Reversal')->where('created_at', '>=', now()->subDays(30))->count(),
        ]);
    }
}
