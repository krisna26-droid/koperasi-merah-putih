@props(['title' => null, 'subtitle' => null, 'padded' => true])

<section {{ $attributes->merge(['class' => 'panel']) }}>
    @if ($title || isset($actions))
        <header class="panel-header">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="panel-title">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="panel-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2 no-print">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    @if ($padded)
        <div class="panel-body">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif

    @isset($footer)
        <footer class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $footer }}</footer>
    @endisset
</section>
