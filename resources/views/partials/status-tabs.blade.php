{{-- Tab filter status. $statuses: [value => label], $counts: [value => jumlah], $param: nama query string --}}
@php
    $param ??= 'status';
    $current = request($param);
    $total = collect($counts)->sum();
@endphp
<nav class="-mb-px flex gap-1 overflow-x-auto px-4 sm:px-5" aria-label="Filter status">
    <a href="{{ request()->fullUrlWithQuery([$param => null, 'page' => null]) }}"
       @class(['whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand-600 font-medium text-brand-700' => ! $current, 'border-transparent text-slate-500 hover:text-slate-800' => $current])>
        Semua <span class="ml-1 text-xs text-slate-400">{{ $total }}</span>
    </a>
    @foreach ($statuses as $value => $label)
        <a href="{{ request()->fullUrlWithQuery([$param => $value, 'page' => null]) }}"
           @class(['whitespace-nowrap border-b-2 px-3 py-2.5 text-sm', 'border-brand-600 font-medium text-brand-700' => $current === $value, 'border-transparent text-slate-500 hover:text-slate-800' => $current !== $value])>
            {{ $label }} <span class="ml-1 text-xs text-slate-400">{{ $counts[$value] ?? 0 }}</span>
        </a>
    @endforeach
</nav>
