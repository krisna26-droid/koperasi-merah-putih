<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorrectionReasonRequest;
use App\Http\Requests\StoreSimpananRequest;
use App\Http\Requests\UpdateSimpananRequest;
use App\Models\Anggota;
use App\Models\Simpanan;
use App\Services\SavingsService;
use App\Services\TransactionCorrectionService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SimpananController extends Controller
{
    public function __construct(protected SavingsService $savingsService) {}

    public function index(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(array_keys(SavingsService::ACCOUNTS))],
            'tampil' => ['nullable', Rule::in(['dibatalkan'])],
        ]);

        $showVoided = $request->input('tampil') === 'dibatalkan';

        $simpanan = Simpanan::query()
            ->with(['anggota', 'deleter'])
            ->when($showVoided, fn ($q) => $q->onlyTrashed())
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q
                    ->where('id_simpanan', 'like', "%{$search}%")
                    ->orWhere('id_anggota', 'like', "%{$search}%")
                    ->orWhereHas('anggota', fn ($a) => $a->where('nama', 'like', "%{$search}%")));
            })
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis_simpanan', $request->input('jenis')))
            ->latest('created_at')
            ->orderByDesc('id_simpanan')
            ->paginate(15)
            ->withQueryString();

        return view('pengurus.simpanan.index', [
            'simpanan' => $simpanan,
            'anggotaList' => Anggota::query()->where('status', 'Aktif')->orderBy('nama')->get(['id_anggota', 'nama']),
            'setoranHariIni' => (float) Simpanan::query()->where('created_at', '>=', today())->sum('nominal'),
            'jumlahHariIni' => Simpanan::query()->where('created_at', '>=', today())->count(),
            'jumlahDibatalkan' => Simpanan::onlyTrashed()->count(),
            'showVoided' => $showVoided,
        ]);
    }

    public function store(StoreSimpananRequest $request): RedirectResponse
    {
        try {
            $simpanan = $this->savingsService->processDeposit(
                $request->validated('id_anggota'),
                $request->validated('jenis_simpanan'),
                (float) $request->validated('nominal')
            );
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pengurus.simpanan.index')
            ->with('success', "Setoran {$simpanan->id_simpanan} tersimpan dan sudah dijurnal otomatis.")
            ->with('receipt', route('pengurus.simpanan.receipt', $simpanan->id_simpanan));
    }

    public function edit(string $id): View
    {
        $simpanan = Simpanan::query()->with('anggota')->findOrFail($id);

        return view('pengurus.simpanan.edit', [
            'simpanan' => $simpanan,
            'anggotaList' => Anggota::query()
                ->where(fn ($q) => $q->where('status', 'Aktif')->orWhere('id_anggota', $simpanan->id_anggota))
                ->orderBy('nama')
                ->get(['id_anggota', 'nama']),
        ]);
    }

    public function update(UpdateSimpananRequest $request, string $id, TransactionCorrectionService $corrections): RedirectResponse
    {
        try {
            $corrections->updateSavings(
                $id,
                $request->validated('id_anggota'),
                $request->validated('jenis_simpanan'),
                (float) $request->validated('nominal'),
                $request->validated('alasan')
            );
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pengurus.simpanan.index')
            ->with('success', "Setoran {$id} dikoreksi. Jurnal lama sudah dibalik dan jurnal baru diposting.");
    }

    public function destroy(CorrectionReasonRequest $request, string $id, TransactionCorrectionService $corrections): RedirectResponse
    {
        try {
            $corrections->voidSavings($id, $request->validated('alasan'));
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Setoran {$id} dibatalkan dan jurnalnya sudah dibalik.");
    }
}
