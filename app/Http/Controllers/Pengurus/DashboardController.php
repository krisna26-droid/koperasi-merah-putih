<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Pinjaman;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardService $dashboard): View
    {
        $pinjamanBerjalan = $dashboard->runningLoansByDueDate();
        $today = today();

        return view('pengurus.dashboard', [
            'portfolio' => $dashboard->portfolio(),
            'hariIni' => $dashboard->today(),
            'cashflow' => $dashboard->monthlyCashflow(),
            'transaksiTerbaru' => $dashboard->recentTransactions(8),
            'terlambat' => $pinjamanBerjalan->filter(fn (Pinjaman $p) => $p->jatuh_tempo_berikutnya->lt($today))->values(),
            'jatuhTempoDekat' => $pinjamanBerjalan
                ->filter(fn (Pinjaman $p) => $p->jatuh_tempo_berikutnya->between($today, $today->copy()->addDays(7)))
                ->values(),
            'pengajuanMenunggu' => Pinjaman::query()->with('anggota')->where('status', 'Pengajuan')->latest()->take(5)->get(),
        ]);
    }
}
