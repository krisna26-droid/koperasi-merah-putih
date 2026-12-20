<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Models\Coa;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CoaController extends Controller
{
    /**
     * Akun yang dipakai jurnal otomatis (simpanan, pinjaman, angsuran, denda).
     * Akun ini tidak boleh dihapus agar transaksi berikutnya tidak gagal.
     */
    public const SYSTEM_ACCOUNTS = ['101', '103', '301', '302', '303', '401', '403'];

    public function index(): View
    {
        $accounts = Coa::query()->withCount('jurnalDetail')->orderBy('kode_akun')->get();

        return view('pengurus.coa.index', [
            'accounts' => $accounts,
            'grouped' => $accounts->groupBy(fn (Coa $coa) => AccountingService::accountGroup($coa->kode_akun)),
            'systemAccounts' => self::SYSTEM_ACCOUNTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('createAccount', [
            'kode_akun' => ['required', 'string', 'max:10', 'regex:/^[1-5][0-9A-Za-z.\-]*$/', 'unique:tb_coa,kode_akun'],
            'nama_akun' => ['required', 'string', 'max:100'],
            'saldo_normal' => ['required', Rule::in(['Debit', 'Kredit'])],
        ], [
            'kode_akun.regex' => 'Kode akun diawali angka 1 sampai 5 (1 Aset, 2 Kewajiban, 3 Ekuitas, 4 Pendapatan, 5 Beban).',
        ], [
            'kode_akun' => 'kode akun',
            'nama_akun' => 'nama akun',
            'saldo_normal' => 'saldo normal',
        ]);

        Coa::create($data);

        return back()->with('success', "Akun {$data['kode_akun']} {$data['nama_akun']} berhasil ditambahkan.");
    }

    public function update(Request $request, string $kodeAkun): RedirectResponse
    {
        $account = Coa::query()->withCount('jurnalDetail')->findOrFail($kodeAkun);
        $data = $request->validate([
            'nama_akun' => ['required', 'string', 'max:100'],
            'saldo_normal' => ['required', Rule::in(['Debit', 'Kredit'])],
        ], [], ['nama_akun' => 'nama akun', 'saldo_normal' => 'saldo normal']);

        if ($account->jurnal_detail_count > 0 && $data['saldo_normal'] !== $account->saldo_normal) {
            return back()->with('error', "Saldo normal akun {$kodeAkun} tidak dapat diubah karena sudah dipakai di jurnal.");
        }

        $account->update($data);

        return back()->with('success', "Akun {$kodeAkun} berhasil diperbarui.");
    }

    public function destroy(string $kodeAkun): RedirectResponse
    {
        $account = Coa::query()->findOrFail($kodeAkun);

        if (in_array($kodeAkun, self::SYSTEM_ACCOUNTS, true)) {
            return back()->with('error', "Akun {$kodeAkun} dipakai jurnal otomatis dan tidak dapat dihapus.");
        }

        if ($account->jurnalDetail()->exists()) {
            return back()->with('error', 'Akun yang sudah dipakai pada jurnal tidak dapat dihapus.');
        }

        try {
            $account->delete();
        } catch (\Throwable $exception) {
            Log::warning('Penghapusan akun gagal.', ['kode_akun' => $kodeAkun, 'error' => $exception->getMessage()]);

            return back()->with('error', 'Akun gagal dihapus. Periksa keterkaitan data akun tersebut.');
        }

        return back()->with('success', "Akun {$kodeAkun} berhasil dihapus.");
    }
}
