<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Anggota;
use App\Services\ReportService;
use Illuminate\View\View;

/**
 * Rekening koran anggota: mutasi simpanan dengan saldo berjalan, ditambah
 * ringkasan pinjaman dan angsuran. Tersedia untuk Pengurus dan Ketua.
 */
class RekeningKoranController extends Controller
{
    public function __invoke(ReportFilterRequest $request, ReportService $reports): View
    {
        [$start, $end] = $request->period('year');
        $anggota = $request->filled('id_anggota') ? Anggota::query()->findOrFail($request->input('id_anggota')) : null;

        return view('akuntansi.rekening-koran', [
            'anggotaList' => Anggota::query()->orderBy('nama')->get(['id_anggota', 'nama', 'status']),
            'statement' => $anggota ? $reports->memberStatement($anggota, $start, $end) : null,
            'startDate' => $start,
            'endDate' => $end,
        ]);
    }
}
