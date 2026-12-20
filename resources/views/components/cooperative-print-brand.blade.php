@props(['title' => null, 'period' => null])

{{-- Kop dokumen yang hanya tampil saat dicetak. --}}
<div class="print-only mb-6 border-b-2 border-navy-900 pb-3">
    <div class="flex items-center gap-4">
        @if ($cooperativeSettings->logo_path)
            <img src="{{ route('cooperative.logo') }}?v={{ $cooperativeSettings->updated_at?->timestamp }}" alt="" class="h-14 w-14 object-contain">
        @endif
        <div>
            <p class="text-base font-bold uppercase tracking-wide text-slate-900">{{ $cooperativeSettings->name }}</p>
            <p class="text-xs text-slate-600">{{ $cooperativeSettings->address }}</p>
        </div>
    </div>
    @if ($title)
        <p class="mt-3 text-sm font-semibold text-slate-900">{{ $title }}</p>
    @endif
    @if ($period)
        <p class="text-xs text-slate-600">{{ $period }}</p>
    @endif
    <p class="mt-1 text-2xs text-slate-500">Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()?->name }}</p>
</div>
