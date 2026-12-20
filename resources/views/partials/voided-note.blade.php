{{-- Keterangan pembatalan untuk baris transaksi yang dibatalkan. $item: model ber-SoftDeletes --}}
<p class="text-xs text-rose-700">Dibatalkan {{ $item->deleted_at?->translatedFormat('d M Y H:i') }} oleh {{ $item->deleter->name ?? $item->deleted_by ?? 'sistem' }}</p>
@if ($item->delete_reason)
    <p class="text-xs text-slate-500">Alasan: {{ $item->delete_reason }}</p>
@endif
