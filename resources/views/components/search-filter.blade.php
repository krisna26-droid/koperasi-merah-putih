@props(['placeholder' => 'Cari...', 'action' => null])

{{-- Bilah pencarian + filter tambahan (slot). Mengirim GET ke halaman yang sama. --}}
<form method="GET" action="{{ $action ?? url()->current() }}" {{ $attributes->merge(['class' => 'flex flex-col gap-2 sm:flex-row sm:items-center']) }} role="search">
    <div class="relative flex-1 sm:max-w-xs">
        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
        <input type="search" name="search" value="{{ request('search') }}" placeholder="{{ $placeholder }}" aria-label="Kata kunci pencarian" class="form-control pl-9">
    </div>
    {{ $slot }}
    <div class="flex gap-2">
        <button type="submit" class="btn btn-secondary">Terapkan</button>
        @if (collect(request()->except('page'))->filter(fn ($v) => filled($v))->isNotEmpty())
            <a href="{{ $action ?? url()->current() }}" class="btn btn-ghost">Reset</a>
        @endif
    </div>
</form>
