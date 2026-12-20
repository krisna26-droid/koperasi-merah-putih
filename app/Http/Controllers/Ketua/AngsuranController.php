<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AngsuranController extends Controller
{
    public function index(Request $request, DashboardService $dashboard): View
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $angsuranList = Angsuran::query()
            ->with(['anggota', 'pinjaman'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q
                    ->where('id_angsuran', 'like', "%{$search}%")
                    ->orWhere('id_pinjam', 'like', "%{$search}%")
                    ->orWhereHas('anggota', fn ($a) => $a->where('nama', 'like', "%{$search}%")));
            })
            ->latest('created_at')
            ->orderByDesc('id_angsuran')
            ->paginate(15)
            ->withQueryString();

        $berjalan = $dashboard->runningLoansByDueDate();

        return view('ketua.angsuran.index', [
            'angsuranList' => $angsuranList,
            'angsuranHariIni' => Angsuran::query()->where('created_at', '>=', today())->count(),
            'totalTerkumpul' => (float) Angsuran::query()->sum('total_bayar'),
            'outstanding' => (float) Pinjaman::query()->where('status', 'Berjalan')->sum('sisa_tagihan'),
            'terlambat' => $berjalan->filter(fn (Pinjaman $p) => $p->jatuh_tempo_berikutnya->lt(today()))->values(),
        ]);
    }
}
