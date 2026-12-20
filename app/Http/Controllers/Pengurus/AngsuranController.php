<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorrectionReasonRequest;
use App\Http\Requests\StoreAngsuranRequest;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Services\LoanService;
use App\Services\TransactionCorrectionService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AngsuranController extends Controller
{
    public function __construct(protected LoanService $loanService) {}

    public function index(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'tampil' => ['nullable', 'in:dibatalkan'],
        ]);

        $showVoided = $request->input('tampil') === 'dibatalkan';

        $angsuran = Angsuran::query()
            ->with(['pinjaman', 'anggota', 'deleter'])
            ->when($showVoided, fn ($q) => $q->onlyTrashed())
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

        $pinjamanBerjalan = Pinjaman::query()
            ->with('anggota')
            ->withCount('angsuran')
            ->where('status', 'Berjalan')
            ->orderBy('id_pinjam')
            ->get()
            ->map(function (Pinjaman $pinjaman) {
                $pinjaman->setAttribute('tagihan', $this->loanService->nextInstallmentQuote($pinjaman));

                return $pinjaman;
            });

        // Hanya angsuran terakhir tiap pinjaman yang boleh dibatalkan.
        $angsuranTerakhir = Angsuran::query()
            ->whereIn('id_pinjam', $angsuran->getCollection()->pluck('id_pinjam')->unique())
            ->groupBy('id_pinjam')
            ->selectRaw('id_pinjam, MAX(angsuran_ke) AS terakhir')
            ->pluck('terakhir', 'id_pinjam');

        return view('pengurus.angsuran.index', [
            'angsuran' => $angsuran,
            'pinjamanBerjalan' => $pinjamanBerjalan,
            'angsuranTerakhir' => $angsuranTerakhir,
            'showVoided' => $showVoided,
            'jumlahDibatalkan' => Angsuran::onlyTrashed()->count(),
        ]);
    }

    public function store(StoreAngsuranRequest $request): RedirectResponse
    {
        try {
            $angsuran = $this->loanService->processInstallmentPayment($request->validated('id_pinjam'));
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $pesan = "Angsuran ke-{$angsuran->angsuran_ke} untuk {$angsuran->id_pinjam} tercatat dan dijurnal.";
        if ($angsuran->pinjaman?->status === 'Lunas') {
            $pesan .= ' Pinjaman ini sekarang lunas.';
        }

        return redirect()->route('pengurus.angsuran.index')
            ->with('success', $pesan)
            ->with('receipt', route('pengurus.angsuran.receipt', $angsuran->id_angsuran));
    }

    public function destroy(CorrectionReasonRequest $request, string $id, TransactionCorrectionService $corrections): RedirectResponse
    {
        try {
            $angsuran = $corrections->voidInstallment($id, $request->validated('alasan'));
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Angsuran ke-{$angsuran->angsuran_ke} ({$id}) dibatalkan. Sisa pokok {$angsuran->id_pinjam} dikembalikan dan jurnalnya dibalik.");
    }
}
