@props(['name', 'title' => null, 'maxWidth' => 'lg', 'show' => false])

@php
    $width = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ][$maxWidth] ?? 'sm:max-w-lg';
@endphp

<div x-data="{ show: @js((bool) $show) }"
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') { show = true; $nextTick(() => $refs.panel?.querySelector('[autofocus], input:not([type=hidden]), textarea, select, button')?.focus()) }"
     x-on:close-modal.window="if ($event.detail === '{{ $name }}') show = false"
     x-on:keydown.escape.window="show = false"
     x-show="show" x-cloak
     class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" @if ($title) aria-label="{{ $title }}" @endif>
    <div x-show="show" x-transition.opacity class="fixed inset-0 bg-slate-900/50" @click="show = false"></div>

    <div class="flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
        <div x-ref="panel" x-show="show"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="relative w-full {{ $width }} max-h-[92vh] overflow-y-auto rounded-t-lg bg-white shadow-overlay sm:rounded-lg">
            @if ($title)
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-900">{{ $title }}</h2>
                    <button type="button" class="-m-1 rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700" @click="show = false">
                        <span class="sr-only">Tutup</span>
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>
            @endif
            {{ $slot }}
        </div>
    </div>
</div>
