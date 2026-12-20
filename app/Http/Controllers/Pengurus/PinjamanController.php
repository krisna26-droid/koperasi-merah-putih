<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorrectionReasonRequest;
use App\Http\Requests\StorePinjamanRequest;
use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Services\LoanService;
use App\Services\TransactionCorrectionService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PinjamanController extends Controller
{
    public function __construct(protected LoanService $loanService) {}

    public function index(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([...Pinjaman::STATUSES, 'Dibatalkan'])],
        ]);

        $showVoided = $request->input('status') === 'Dibatalkan';

        $pinjaman = Pinjaman::query()
            ->with(['anggota', 'approver', 'deleter'])
            ->withCount('angsuran')
            ->when($showVoided, fn ($q) => $q->onlyTrashed())
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q
                    ->where('id_pinjam', 'like', "%{$search}%")
                    ->orWhere('id_anggota', 'like', "%{$search}%")
                    ->orWhereHas('anggota', fn ($a) => $a->where('nama', 'like', "%{$search}%")));
            })
            ->when($request->filled('status') && ! $showVoided, fn ($q) => $q->where('status', $request->input('status')))
            ->latest('created_at')
            ->orderByDesc('id_pinjam')
            ->paginate(15)
            ->withQueryString();

        // Hanya anggota aktif tanpa pinjaman berjalan/menunggu yang bisa mengajukan.
        $anggotaList = Anggota::query()
            ->where('status', 'Aktif')
            ->whereDoesntHave('pinjaman', fn ($q) => $q->whereIn('status', ['Pengajuan', 'Berjalan']))
            ->orderBy('nama')
            ->get(['id_anggota', 'nama']);

        return view('pengurus.pinjaman.index', [
            'pinjaman' => $pinjaman,
            'anggotaList' => $anggotaList,
            'jumlahPerStatus' => Pinjaman::query()->selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status')
                ->put('Dibatalkan', Pinjaman::onlyTrashed()->count()),
        ]);
    }

    public function store(StorePinjamanRequest $request): RedirectResponse
    {
        try {
            $pinjaman = $this->loanService->createApplication(
                $request->validated('id_anggota'),
                (float) $request->validated('jumlah_pinjam'),
                (int) $request->validated('tenor'),
                $request->filled('bunga_rate') ? (float) $request->validated('bunga_rate') : null
            );
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pengurus.pinjaman.index')
            ->with('success', "Pengajuan {$pinjaman->id_pinjam} terkirim dan menunggu keputusan Ketua.")
            ->with('receipt', route('pengurus.pinjaman.receipt', $pinjaman->id_pinjam));
    }

    public function edit(string $id): View|RedirectResponse
    {
        $pinjaman = Pinjaman::query()->with('anggota')->findOrFail($id);

        if ($pinjaman->status !== 'Pengajuan') {
            return redirect()->route('pengurus.pinjaman.index')
                ->with('error', "Pinjaman {$id} sudah diputuskan Ketua sehingga tidak dapat diubah. Bila pencairan keliru, minta Ketua membatalkan pencairannya.");
        }

        return view('pengurus.pinjaman.edit', [
            'pinjaman' => $pinjaman,
            'anggotaList' => Anggota::query()
                ->where('status', 'Aktif')
                ->where(fn ($q) => $q
                    ->where('id_anggota', $pinjaman->id_anggota)
                    ->orWhereDoesntHave('pinjaman', fn ($p) => $p->whereIn('status', ['Pengajuan', 'Berjalan'])))
                ->orderBy('nama')
                ->get(['id_anggota', 'nama']),
        ]);
    }

    public function update(StorePinjamanRequest $request, string $id, TransactionCorrectionService $corrections): RedirectResponse
    {
        try {
            $corrections->updateApplication(
                $id,
                $request->validated('id_anggota'),
                (float) $request->validated('jumlah_pinjam'),
                (int) $request->validated('tenor'),
                (float) ($request->validated('bunga_rate') ?? $this->loanService->defaultRate())
            );
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pengurus.pinjaman.index')->with('success', "Pengajuan {$id} diperbarui.");
    }

    public function destroy(CorrectionReasonRequest $request, string $id, TransactionCorrectionService $corrections): RedirectResponse
    {
        try {
            $corrections->cancelApplication($id, $request->validated('alasan'));
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pengajuan {$id} dibatalkan.");
    }
}
