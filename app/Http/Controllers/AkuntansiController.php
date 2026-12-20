<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Pengurus\JurnalController;
use App\Http\Requests\ReportFilterRequest;
use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Services\AccountingService;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Halaman akuntansi yang dapat dibuka Pengurus dan Ketua. Ketua hanya
 * membaca; aksi posting dan pembalikan jurnal ada di Pengurus\JurnalController.
 */
class AkuntansiController extends Controller
{
    public function __construct(
        protected AccountingService $accounting,
        protected ReportService $reports,
    ) {}

    public function jurnal(ReportFilterRequest $request): View
    {
        return view('akuntansi.jurnal', [
            'jurnal' => $this->reports->journals($request->validated()),
            'summary' => $this->reports->journalSummary(),
            'daftarAkun' => Coa::query()->orderBy('kode_akun')->get(),
            'tipeList' => JurnalUmum::query()->distinct()->orderBy('tipe_transaksi')->pluck('tipe_transaksi'),
            'canManage' => $request->user()->peran === 'Admin',
        ]);
    }

    public function jurnalDetail(string $id): JsonResponse
    {
        $jurnal = JurnalUmum::query()->with(['details.coa', 'creator'])->findOrFail($id);

        return response()->json(JurnalController::detailPayload($jurnal));
    }

    public function bukuBesar(ReportFilterRequest $request): View
    {
        $coaList = Coa::query()->orderBy('kode_akun')->get();
        $kodeAkun = $request->input('kode_akun') ?: ($coaList->firstWhere('kode_akun', '101')?->kode_akun ?? $coaList->first()?->kode_akun);
        $account = $kodeAkun ? $coaList->firstWhere('kode_akun', $kodeAkun) : null;
        abort_if($kodeAkun && ! $account, 404, 'Akun tidak ditemukan.');

        [$month, $year] = $request->monthYear();
        $start = Carbon::create($year, $month, 1)->startOfMonth();

        return view('akuntansi.buku-besar', [
            'coaList' => $coaList,
            'ledger' => $account
                ? $this->accounting->getLedger($account, $start->toDateString(), $start->copy()->endOfMonth()->toDateString())
                : null,
            'month' => $month,
            'year' => $year,
        ]);
    }

    public function neracaSaldo(ReportFilterRequest $request): View
    {
        $endDate = $request->input('end_date') ?: now()->toDateString();

        return view('akuntansi.neraca-saldo', [
            'data' => $this->accounting->getTrialBalance($endDate),
            'endDate' => $endDate,
        ]);
    }

    public function labaRugi(ReportFilterRequest $request): View
    {
        [$startDate, $endDate] = $request->period('year');

        return view('akuntansi.laba-rugi', [
            'data' => $this->accounting->getIncomeStatement($startDate, $endDate),
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }
}
