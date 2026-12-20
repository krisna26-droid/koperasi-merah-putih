<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Http\Requests\CorrectionReasonRequest;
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
            'status' => ['nullable', Rule::in(Pinjaman::STATUSES)],
        ]);

        // Urutan status dibuat dengan CASE agar berjalan di MySQL maupun SQLite.
        $statusOrder = 'CASE status '.collect(Pinjaman::STATUSES)
            ->map(fn (string $s, int $i) => "WHEN '{$s}' THEN {$i}")
            ->implode(' ').' ELSE 99 END';

        $pinjamanList = Pinjaman::query()
            ->with(['anggota', 'approver'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q
                    ->where('id_pinjam', 'like', "%{$search}%")
                    ->orWhere('id_anggota', 'like', "%{$search}%")
                    ->orWhereHas('anggota', fn ($a) => $a->where('nama', 'like', "%{$search}%")));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByRaw($statusOrder)
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('ketua.pinjaman.index', [
            'pinjamanList' => $pinjamanList,
            'pinjamanAktif' => Pinjaman::query()->where('status', 'Berjalan')->count(),
            'totalOutstanding' => (float) Pinjaman::query()->where('status', 'Berjalan')->sum('sisa_tagihan'),
            'pengajuanPending' => Pinjaman::query()->where('status', 'Pengajuan')->count(),
            'pinjamanLunas' => Pinjaman::query()->where('status', 'Lunas')->count(),
            'totalPenyaluran' => (float) Pinjaman::query()->whereIn('status', ['Berjalan', 'Lunas'])->sum('jumlah_pinjam'),
        ]);
    }

    public function show(string $id): View
    {
        $pinjaman = Pinjaman::query()
            ->with(['anggota', 'approver', 'creator', 'angsuran' => fn ($q) => $q->orderBy('angsuran_ke')])
            ->withCount('angsuran')
            ->findOrFail($id);

        // Jadwal angsuran: baris yang sudah dibayar diambil dari data angsuran,
        // sisanya proyeksi dari pokok dan bunga per bulan.
        $jadwal = [];
        $sisa = (float) $pinjaman->jumlah_pinjam;
        $dibayar = $pinjaman->angsuran->keyBy('angsuran_ke');
        for ($ke = 1; $ke <= (int) $pinjaman->tenor; $ke++) {
            $bayar = $dibayar->get($ke);
            $pokok = $bayar ? (float) $bayar->bayar_pokok : ($ke === (int) $pinjaman->tenor ? $sisa : min((float) $pinjaman->pokok_per_bulan, $sisa));
            $sisa = max(0, round($sisa - $pokok, 2));
            $jadwal[] = [
                'ke' => $ke,
                'jatuh_tempo' => $pinjaman->approved_at ? $pinjaman->dueDateFor($ke) : null,
                'pokok' => $pokok,
                'bunga' => $bayar ? (float) $bayar->bayar_bunga : (float) $pinjaman->bunga_per_bulan,
                'denda' => $bayar ? (float) $bayar->bayar_denda : 0.0,
                'sisa' => $sisa,
                'angsuran' => $bayar,
            ];
        }

        return view('ketua.pinjaman.show', [
            'pinjaman' => $pinjaman,
            'jadwal' => $jadwal,
            'riwayatPinjaman' => Pinjaman::query()
                ->where('id_anggota', $pinjaman->id_anggota)
                ->where('id_pinjam', '!=', $id)
                ->latest('created_at')
                ->take(5)
                ->get(),
            'totalSimpananAnggota' => (float) $pinjaman->anggota?->simpanan()->sum('nominal'),
        ]);
    }

    public function approve(string $id): RedirectResponse
    {
        return $this->decide($id, 'Approve', "Pinjaman {$id} disetujui dan dana tercatat cair.");
    }

    public function reject(string $id): RedirectResponse
    {
        return $this->decide($id, 'Reject', "Pengajuan {$id} ditolak.");
    }

    private function decide(string $id, string $action, string $message): RedirectResponse
    {
        try {
            $this->loanService->processApproval($id, $action);
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }

    /**
     * Membatalkan pencairan yang keliru (belum ada angsuran). Jurnal pencairan
     * dibalik; pengurus lalu dapat mengajukan ulang dengan data yang benar.
     */
    public function cancelDisbursement(CorrectionReasonRequest $request, string $id, TransactionCorrectionService $corrections): RedirectResponse
    {
        try {
            $corrections->cancelDisbursement($id, $request->validated('alasan'));
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('ketua.pinjaman.index')
            ->with('success', "Pencairan {$id} dibatalkan dan jurnalnya dibalik. Pengurus dapat mengajukan ulang dengan data yang benar.");
    }
}
