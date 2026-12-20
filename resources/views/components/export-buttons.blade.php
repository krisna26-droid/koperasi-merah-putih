@props(['report', 'print' => true])

@php
    $routeName = auth()->user()->routePrefix().'.export';
    $query = request()->except(['page']);
    $exportUrl = fn (string $format, ?string $orientation = null) => route($routeName, array_merge(
        $query,
        array_filter(['report' => $report, 'format' => $format, 'orientation' => $orientation], fn ($value) => $value !== null)
    ));
@endphp

<div class="flex items-center gap-2 no-print">
    @if ($print)
        <button type="button" onclick="window.print()" class="btn btn-secondary">
            <x-icon name="printer" class="h-4 w-4" /> Cetak
        </button>
    @endif
    <div x-data="{ open: false }" class="relative" @click.outside="open = false" @keydown.escape="open = false">
        <button type="button" class="btn btn-secondary" @click="open = !open" :aria-expanded="open" aria-haspopup="true">
            <x-icon name="download" class="h-4 w-4" /> Unduh
            <x-icon name="chevron-down" class="h-4 w-4 text-slate-400" />
        </button>
        <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-20 mt-1 w-52 overflow-hidden rounded-md border border-slate-200 bg-white py-1 shadow-overlay">
            <a href="{{ $exportUrl('xlsx') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="file-spreadsheet" class="h-4 w-4 text-slate-400" /> Excel (.xlsx)</a>
            <a href="{{ $exportUrl('csv') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="list" class="h-4 w-4 text-slate-400" /> CSV</a>
            <a href="{{ $exportUrl('pdf', 'portrait') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="file-text" class="h-4 w-4 text-slate-400" /> PDF potret</a>
            <a href="{{ $exportUrl('pdf', 'landscape') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="file-text" class="h-4 w-4 text-slate-400" /> PDF lanskap</a>
        </div>
    </div>
</div>
