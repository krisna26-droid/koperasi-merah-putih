@props(['value', 'signed' => false, 'muted' => false])

@php
    $amount = (float) $value;
    $tone = $signed
        ? ($amount < 0 ? 'text-rose-700' : ($amount > 0 ? 'text-emerald-700' : 'text-slate-500'))
        : ($muted && $amount == 0 ? 'text-slate-400' : '');
    $prefix = $signed && $amount > 0 ? '+' : '';
@endphp

<span {{ $attributes->merge(['class' => "num whitespace-nowrap {$tone}"]) }}>{{ $prefix }}{{ \App\Support\Format::rupiah($amount) }}</span>
