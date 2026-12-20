<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Simpanan;
use App\Services\SavingsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SimpananController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', Rule::in(array_keys(SavingsService::ACCOUNTS))],
        ]);

        $simpananList = Simpanan::query()
            ->with(['anggota', 'creator'])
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

        $perJenis = Simpanan::query()
            ->selectRaw('jenis_simpanan, SUM(nominal) AS total')
            ->groupBy('jenis_simpanan')
            ->pluck('total', 'jenis_simpanan')
            ->map(fn ($v) => (float) $v);

        return view('ketua.simpanan.index', [
            'simpananList' => $simpananList,
            'perJenis' => $perJenis,
            'totalSimpanan' => (float) $perJenis->sum(),
        ]);
    }
}
