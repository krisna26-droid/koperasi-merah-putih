<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    /** Transaksi yang dibatalkan tetap bisa dicetak ulang dengan tanda DIBATALKAN. */
    private ?Model $voided = null;

    public function simpanan(string $id): View
    {
        $transaction = Simpanan::withTrashed()->with('anggota')->findOrFail($id);
        $this->voided = $transaction->trashed() ? $transaction : null;

        return $this->render('Simpanan ' . $transaction->jenis_simpanan, $transaction->id_simpanan, $transaction->created_at, [
            'Anggota' => $transaction->anggota?->nama ?? $transaction->id_anggota,
            'ID anggota' => $transaction->id_anggota,
            'Jenis simpanan' => $transaction->jenis_simpanan,
            'Nominal' => 'Rp ' . number_format((float) $transaction->nominal, 0, ',', '.'),
            'Status jurnal' => $transaction->is_jurnaled ? 'Terposting' : 'Menunggu posting',
        ]);
    }

    public function pinjaman(string $id): View
    {
        $transaction = Pinjaman::withTrashed()->with('anggota')->findOrFail($id);
        $this->voided = $transaction->trashed() ? $transaction : null;

        return $this->render('Pengajuan pinjaman', $transaction->id_pinjam, $transaction->created_at, [
            'Anggota' => $transaction->anggota?->nama ?? $transaction->id_anggota,
            'ID anggota' => $transaction->id_anggota,
            'Pokok pinjaman' => 'Rp ' . number_format((float) $transaction->jumlah_pinjam, 0, ',', '.'),
            'Tenor' => $transaction->tenor . ' bulan',
            'Bunga' => number_format((float) $transaction->bunga_rate, 2, ',', '.') . '% per bulan',
            'Estimasi angsuran bulanan' => 'Rp ' . number_format((float) ($transaction->pokok_per_bulan + $transaction->bunga_per_bulan), 0, ',', '.'),
            'Status' => $transaction->status,
        ]);
    }

    public function angsuran(string $id): View
    {
        $transaction = Angsuran::withTrashed()->with(['pinjaman' => fn ($q) => $q->withTrashed(), 'pinjaman.anggota'])->findOrFail($id);
        $this->voided = $transaction->trashed() ? $transaction : null;

        return $this->render('Pembayaran angsuran', $transaction->id_angsuran, $transaction->created_at, [
            'Anggota' => $transaction->pinjaman?->anggota?->nama ?? $transaction->id_anggota,
            'ID anggota' => $transaction->id_anggota,
            'ID pinjaman' => $transaction->id_pinjam,
            'Angsuran ke' => $transaction->angsuran_ke,
            'Pokok' => 'Rp ' . number_format((float) $transaction->bayar_pokok, 0, ',', '.'),
            'Bunga' => 'Rp ' . number_format((float) $transaction->bayar_bunga, 0, ',', '.'),
            'Denda' => 'Rp ' . number_format((float) $transaction->bayar_denda, 0, ',', '.'),
            'Total dibayar' => 'Rp ' . number_format((float) $transaction->total_bayar, 0, ',', '.'),
        ]);
    }

    private function render(string $type, string $id, mixed $transactionDate, array $details): View
    {
        $actor = request()->user();
        if (Schema::hasTable('activity_logs')) {
            ActivityLog::create([
                'actor_username' => $actor?->username,
                'actor_name' => $actor?->name,
                'action' => 'printed',
                'subject_type' => 'Nota ' . $type,
                'subject_id' => $id,
                'changed_fields' => ['tanggal_transaksi' => $transactionDate?->toDateTimeString()],
            ]);
        }

        return view('receipts.transaction', [
            'type' => $type,
            'id' => $id,
            'transactionDate' => $transactionDate,
            'details' => $details,
            'printedBy' => $actor?->name ?? $actor?->username ?? 'Tidak teridentifikasi',
            'printedAt' => now(),
            'voided' => $this->voided,
        ]);
    }
}
