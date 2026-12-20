<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJurnalRequest;
use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Services\AccountingService;
use App\Services\TransactionCorrectionService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JurnalController extends Controller
{
    public function __construct(protected AccountingService $accountingService) {}

    public function create(): View
    {
        return view('akuntansi.jurnal-create', [
            'daftarAkun' => Coa::query()->orderBy('kode_akun')->get(),
        ]);
    }

    public function store(StoreJurnalRequest $request): RedirectResponse
    {
        try {
            $jurnal = $this->accountingService->createJournalEntry(
                $request->validated('tanggal'),
                $request->validated('id_referensi'),
                AccountingService::TYPE_MANUAL,
                $request->validated('keterangan'),
                $request->journalLines(),
                $request->user()->username
            );
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pengurus.jurnal.index')->with('success', "Jurnal {$jurnal->id_jurnal} berhasil diposting.");
    }

    public function reversal(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:200'],
        ], [], ['alasan' => 'alasan pembalikan']);

        $jurnal = JurnalUmum::query()->findOrFail($id);
        if (in_array($jurnal->tipe_transaksi, ['Simpanan', 'Pinjaman', 'Angsuran'], true)) {
            // Jurnal otomatis dikoreksi lewat transaksinya agar data simpanan/pinjaman/angsuran ikut benar.
            return back()->with('error', "Jurnal {$id} berasal dari transaksi {$jurnal->tipe_transaksi} {$jurnal->id_referensi}. Koreksi atau batalkan lewat menu {$jurnal->tipe_transaksi} agar data transaksinya ikut terkoreksi.");
        }

        try {
            $reversal = $this->accountingService->reverseJournal($id, $data['alasan'], $request->user()->username);
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Jurnal {$id} sudah dibalik dengan jurnal {$reversal->id_jurnal}.");
    }

    public function edit(string $id): View|RedirectResponse
    {
        $jurnal = JurnalUmum::query()->with('details')->findOrFail($id);

        if ($jurnal->tipe_transaksi !== AccountingService::TYPE_MANUAL || $jurnal->is_reversal) {
            return redirect()->route('pengurus.jurnal.index')
                ->with('error', "Jurnal {$id} tidak dapat diubah. Hanya jurnal manual yang belum dibalik yang dapat dikoreksi di sini.");
        }

        return view('akuntansi.jurnal-create', [
            'daftarAkun' => Coa::query()->orderBy('kode_akun')->get(),
            'jurnal' => $jurnal,
        ]);
    }

    public function update(StoreJurnalRequest $request, string $id, TransactionCorrectionService $corrections): RedirectResponse
    {
        $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:200']], [], ['alasan' => 'alasan koreksi']);

        try {
            $baru = $corrections->updateManualJournal(
                $id,
                $request->validated('tanggal'),
                $request->validated('id_referensi'),
                $request->validated('keterangan'),
                $request->journalLines(),
                $request->input('alasan')
            );
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('pengurus.jurnal.index')
            ->with('success', "Jurnal {$id} dibalik dan diganti dengan jurnal {$baru->id_jurnal}.");
    }

    /**
     * @return array<string, mixed>
     */
    public static function detailPayload(JurnalUmum $jurnal): array
    {
        $totalDebit = (float) $jurnal->details->where('posisi', 'Debit')->sum('nominal');
        $totalKredit = (float) $jurnal->details->where('posisi', 'Kredit')->sum('nominal');

        return [
            'id_jurnal' => $jurnal->id_jurnal,
            'tanggal' => $jurnal->tanggal?->translatedFormat('d F Y'),
            'tipe_transaksi' => $jurnal->tipe_transaksi,
            'keterangan' => $jurnal->keterangan,
            'id_referensi' => $jurnal->id_referensi,
            'is_reversal' => $jurnal->is_reversal,
            'created_by' => $jurnal->created_by,
            'creator_name' => $jurnal->creator?->name,
            'total_debit' => $totalDebit,
            'total_kredit' => $totalKredit,
            'is_balanced' => round($totalDebit, 2) === round($totalKredit, 2),
            'details' => $jurnal->details->map(fn ($d) => [
                'kode_akun' => $d->kode_akun,
                'nama_akun' => $d->coa->nama_akun ?? $d->kode_akun,
                'posisi' => $d->posisi,
                'nominal' => (float) $d->nominal,
            ])->values(),
        ];
    }
}
