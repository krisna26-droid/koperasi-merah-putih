<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Pinjaman;
use App\Services\DashboardService;
use App\Services\ReportService;
use Illuminate\View\View;

/**
 * Laporan operasional. Route Pengurus dan Ketua memakai controller ini
 * agar angka di kedua peran selalu identik.
 */
class LaporanController extends Controller
{
    public function __construct(protected ReportService $reports)
    {
    }

    public function index(DashboardService $dashboard): View
    {
        return view('laporan.index', ['portfolio' => $dashboard->portfolio()]);
    }

    public function anggota(ReportFilterRequest $request): View
    {
        $status = in_array($request->input('status'), ['Aktif', 'Cuti'], true) ? $request->input('status') : null;

        return view('laporan.anggota', [
            'report' => $this->reports->members($status, $request->input('search')),
            'status' => $status,
        ]);
    }

    public function simpanan(ReportFilterRequest $request): View
    {
        [$start, $end] = $request->period();

        return view('laporan.simpanan', [
            'report' => $this->reports->savings($start, $end, $request->input('jenis_simpanan'), $request->input('search')),
            'startDate' => $start,
            'endDate' => $end,
        ]);
    }

    public function pinjaman(ReportFilterRequest $request): View
    {
        [$start, $end] = $request->period('year');
        $status = in_array($request->input('status'), Pinjaman::STATUSES, true) ? $request->input('status') : null;

        return view('laporan.pinjaman', [
            'report' => $this->reports->loans($start, $end, $status, $request->input('search')),
            'startDate' => $start,
            'endDate' => $end,
            'status' => $status,
        ]);
    }

    public function angsuran(ReportFilterRequest $request): View
    {
        [$start, $end] = $request->period();

        return view('laporan.angsuran', [
            'report' => $this->reports->installments($start, $end, $request->input('search')),
            'startDate' => $start,
            'endDate' => $end,
        ]);
    }
}
