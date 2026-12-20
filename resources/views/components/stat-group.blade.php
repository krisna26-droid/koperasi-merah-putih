@props(['cols' => 4])

@php
    $grid = match ((int) $cols) {
        2 => 'sm:grid-cols-2',
        3 => 'sm:grid-cols-3',
        5 => 'sm:grid-cols-2 lg:grid-cols-5',
        6 => 'sm:grid-cols-3 xl:grid-cols-6',
        default => 'sm:grid-cols-2 xl:grid-cols-4',
    };
@endphp

{{-- gap-px di atas latar abu-abu menghasilkan garis pemisah rapi di semua ukuran layar. --}}
<div {{ $attributes->merge(['class' => "grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-slate-200 bg-slate-200 shadow-panel {$grid} [&>*]:bg-white"]) }}>
    {{ $slot }}
</div>
