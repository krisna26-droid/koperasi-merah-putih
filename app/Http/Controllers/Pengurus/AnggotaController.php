<?php

namespace App\Http\Controllers\Pengurus;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAnggotaRequest;
use App\Models\Anggota;
use App\Support\DocumentNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AnggotaController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Anggota::STATUSES)],
        ]);

        $anggota = Anggota::query()
            ->withSum('simpanan as total_simpanan', 'nominal')
            ->withCount(['pinjaman as pinjaman_berjalan' => fn ($q) => $q->where('status', 'Berjalan')])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q
                    ->where('id_anggota', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%"));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('created_at')
            ->orderByDesc('id_anggota')
            ->paginate(15)
            ->withQueryString();

        return view('pengurus.anggota.index', [
            'anggota' => $anggota,
            'jumlahAktif' => Anggota::query()->where('status', 'Aktif')->count(),
            'jumlahCuti' => Anggota::query()->where('status', 'Cuti')->count(),
        ]);
    }

    public function create(): View
    {
        return view('pengurus.anggota.form', [
            'anggota' => new Anggota(['status' => 'Aktif', 'jenis_kelamin' => 'Laki-laki']),
            'suggestedId' => DocumentNumber::nextMemberId(),
        ]);
    }

    public function store(StoreAnggotaRequest $request): RedirectResponse
    {
        $anggota = Anggota::create([
            ...$request->validated(),
            'created_by' => $request->user()->username,
        ]);

        return redirect()->route('pengurus.anggota.index')
            ->with('success', "Anggota {$anggota->nama} ({$anggota->id_anggota}) berhasil didaftarkan.");
    }

    public function edit(string $id): View
    {
        $anggota = Anggota::query()->findOrFail($id);

        return view('pengurus.anggota.form', [
            'anggota' => $anggota,
            'suggestedId' => null,
            'canDelete' => ! self::hasTransactions($anggota),
        ]);
    }

    public function update(StoreAnggotaRequest $request, string $id): RedirectResponse
    {
        $anggota = Anggota::query()->findOrFail($id);
        $anggota->update($request->safe()->except('id_anggota'));

        return redirect()->route('pengurus.anggota.index')
            ->with('success', "Data anggota {$anggota->nama} berhasil diperbarui.");
    }

    /**
     * Menghapus anggota yang terlanjur didaftarkan (salah input/ganda). Hanya
     * boleh bila belum ada transaksi sama sekali, termasuk yang dibatalkan.
     * Anggota yang sudah bertransaksi cukup diubah statusnya menjadi Cuti.
     */
    public function destroy(string $id): RedirectResponse
    {
        $anggota = Anggota::query()->findOrFail($id);

        if (self::hasTransactions($anggota)) {
            return back()->with('error', "Anggota {$anggota->nama} sudah memiliki transaksi sehingga tidak dapat dihapus. Ubah statusnya menjadi Cuti bila tidak aktif lagi.");
        }

        $anggota->delete();

        return redirect()->route('pengurus.anggota.index')->with('success', "Data anggota {$anggota->nama} ({$anggota->id_anggota}) dihapus.");
    }

    private static function hasTransactions(Anggota $anggota): bool
    {
        return $anggota->simpanan()->withTrashed()->exists()
            || $anggota->pinjaman()->withTrashed()->exists()
            || $anggota->angsuran()->withTrashed()->exists();
    }
}
