@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'default', 'href' => null])

@php
    $valueTone = match ($tone) {
        'danger' => 'text-rose-700',
        'warning' => 'text-amber-700',
        'brand' => 'text-brand-700',
        default => 'text-slate-900',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'block px-4 py-4 sm:px-5'.($href ? ' transition-colors hover:bg-slate-50' : '')]) }}>
    <div class="flex items-center gap-2 text-sm text-slate-500">
        @if ($icon)
            <x-icon :name="$icon" class="h-4 w-4 text-slate-400" />
        @endif
        <span>{{ $label }}</span>
    </div>
    <p class="mt-1.5 text-xl font-semibold tracking-tight num {{ $valueTone }}">{{ $value }}</p>
    @if ($hint || isset($footnote))
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}{{ $footnote ?? '' }}</p>
    @endif
</{{ $tag }}>
