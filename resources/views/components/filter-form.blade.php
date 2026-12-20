@props(['active' => false])

{{-- Form filter GET. Di layar kecil disembunyikan di balik tombol "Filter" agar daftar data langsung terlihat. --}}
<div x-data="{ open: @js((bool) $active) }" {{ $attributes->only('class')->merge(['class' => 'no-print']) }}>
    <button type="button" @click="open = !open" :aria-expanded="open"
            class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-slate-700 lg:hidden">
        <span class="flex items-center gap-2">
            <x-icon name="filter" class="h-4 w-4 text-slate-400" /> Filter
            @if ($active)<span class="badge badge-brand">aktif</span>@endif
        </span>
        <x-icon name="chevron-down" class="h-4 w-4 text-slate-400 transition" ::class="open && 'rotate-180'" />
    </button>
    <form method="GET" {{ $attributes->except('class') }} :class="open ? 'grid' : 'hidden lg:grid'" class="hidden lg:grid">
        {{ $slot }}
    </form>
</div>
