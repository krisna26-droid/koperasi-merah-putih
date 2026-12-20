@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-sm text-slate-500">
            @if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                Menampilkan <span class="font-medium text-slate-700">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
                dari <span class="font-medium text-slate-700">{{ number_format($paginator->total(), 0, ',', '.') }}</span> data
            @else
                Halaman {{ $paginator->currentPage() }}
            @endif
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm cursor-not-allowed opacity-50" aria-disabled="true"><x-icon name="chevron-left" class="h-4 w-4" /><span class="sr-only">Sebelumnya</span></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary btn-sm"><x-icon name="chevron-left" class="h-4 w-4" /><span class="sr-only">Sebelumnya</span></a>
            @endif

            @if (isset($elements))
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="hidden px-2 text-sm text-slate-400 sm:inline">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="btn btn-sm border-brand-600 bg-brand-600 text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="btn btn-secondary btn-sm hidden sm:inline-flex" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary btn-sm"><x-icon name="chevron-right" class="h-4 w-4" /><span class="sr-only">Berikutnya</span></a>
            @else
                <span class="btn btn-secondary btn-sm cursor-not-allowed opacity-50" aria-disabled="true"><x-icon name="chevron-right" class="h-4 w-4" /><span class="sr-only">Berikutnya</span></span>
            @endif
        </div>
    </nav>
@endif
