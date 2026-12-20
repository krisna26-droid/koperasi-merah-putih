<?php

namespace App\Http\Controllers\Ketua;

use App\Http\Controllers\Controller;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(protected PinjamanController $pinjaman) {}

    public function index(): View
    {
        $pengajuan = Pinjaman::query()
            ->with(['anggota', 'creator'])
            ->where('status', 'Pengajuan')
            ->oldest('created_at')
            ->paginate(10);

        $idAnggota = $pengajuan->getCollection()->pluck('id_anggota')->unique()->values();

        // Konteks keputusan: total simpanan dan riwayat pinjaman tiap pemohon.
        $simpanan = Simpanan::query()
            ->whereIn('id_anggota', $idAnggota)
            ->groupBy('id_anggota')
            ->selectRaw('id_anggota, SUM(nominal) AS total')
            ->pluck('total', 'id_anggota');

        $riwayat = Pinjaman::query()
            ->whereIn('id_anggota', $idAnggota)
            ->whereIn('status', ['Lunas', 'Ditolak'])
            ->groupBy('id_anggota', 'status')
            ->selectRaw('id_anggota, status, COUNT(*) AS jumlah')
            ->get()
            ->groupBy('id_anggota');

        return view('ketua.approval.index', [
            'pengajuan' => $pengajuan,
            'simpananAnggota' => $simpanan,
            'riwayatAnggota' => $riwayat,
        ]);
    }

    public function approve(string $id): RedirectResponse
    {
        return $this->pinjaman->approve($id);
    }

    public function reject(string $id): RedirectResponse
    {
        return $this->pinjaman->reject($id);
    }
}
