<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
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

        $anggotaList = Anggota::query()
            ->withSum('simpanan as total_simpanan', 'nominal')
            ->withSum(['pinjaman as sisa_pinjaman' => fn ($q) => $q->where('status', 'Berjalan')], 'sisa_tagihan')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->toString();
                $query->where(fn ($q) => $q
                    ->where('nama', 'like', "%{$search}%")
                    ->orWhere('id_anggota', 'like', "%{$search}%")
                    ->orWhere('alamat', 'like', "%{$search}%")
                    ->orWhere('no_telepon', 'like', "%{$search}%"));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('created_at')
            ->orderByDesc('id_anggota')
            ->paginate(15)
            ->withQueryString();

        return view('ketua.anggota.index', [
            'anggotaList' => $anggotaList,
            'totalAnggota' => Anggota::query()->count(),
            'anggotaAktif' => Anggota::query()->where('status', 'Aktif')->count(),
            'bergabungBulanIni' => Anggota::query()->where('created_at', '>=', now()->startOfMonth())->count(),
        ]);
    }

    public function show(string $id): View
    {
        $anggota = Anggota::query()->with('creator')->findOrFail($id);

        $simpananList = Simpanan::query()->where('id_anggota', $id)->latest('created_at')->get();
        $pinjamanList = Pinjaman::query()->with('approver')->withCount('angsuran')->where('id_anggota', $id)->latest('created_at')->get();
        $angsuranList = Angsuran::query()->where('id_anggota', $id)->latest('created_at')->get();

        $riwayat = $simpananList->map(fn (Simpanan $s) => [
            'tanggal' => $s->created_at,
            'kode' => $s->id_simpanan,
            'tipe' => 'Simpanan '.$s->jenis_simpanan,
            'nominal' => (float) $s->nominal,
            'arah' => 'masuk',
        ])->concat($angsuranList->map(fn (Angsuran $a) => [
            'tanggal' => $a->created_at,
            'kode' => $a->id_angsuran,
            'tipe' => 'Angsuran ke-'.$a->angsuran_ke.' '.$a->id_pinjam,
            'nominal' => (float) $a->total_bayar,
            'arah' => 'masuk',
        ]))->concat($pinjamanList->whereNotNull('approved_at')->whereIn('status', ['Berjalan', 'Lunas'])->map(fn (Pinjaman $p) => [
            'tanggal' => $p->approved_at,
            'kode' => $p->id_pinjam,
            'tipe' => 'Pencairan pinjaman',
            'nominal' => (float) $p->jumlah_pinjam,
            'arah' => 'keluar',
        ]))->sortByDesc(fn ($row) => $row['tanggal']?->timestamp ?? 0)->values();

        return view('ketua.anggota.show', [
            'anggota' => $anggota,
            'totalSimpanan' => (float) $simpananList->sum('nominal'),
            'simpananPerJenis' => $simpananList->groupBy('jenis_simpanan')->map(fn ($items) => (float) $items->sum('nominal')),
            'pinjamanAktif' => $pinjamanList->firstWhere('status', 'Berjalan'),
            'totalAngsuran' => (float) $angsuranList->sum('total_bayar'),
            'simpananList' => $simpananList,
            'pinjamanList' => $pinjamanList,
            'angsuranList' => $angsuranList,
            'riwayat' => $riwayat,
        ]);
    }
}
