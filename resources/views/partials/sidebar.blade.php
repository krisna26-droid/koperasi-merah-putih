@php
    $menu = \App\Support\Navigation::for($user);
@endphp

<aside class="flex h-full grow flex-col overflow-y-auto bg-navy-900 text-slate-300">
    <div class="flex items-center gap-3 border-b border-white/10 px-5 py-4">
        @if ($cooperativeSettings->logo_path)
            <img src="{{ route('cooperative.logo') }}?v={{ $cooperativeSettings->updated_at?->timestamp }}" alt="" class="h-10 w-10 shrink-0 rounded-md bg-white object-contain p-1">
        @else
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-brand-600 text-white">
                <x-icon name="landmark" class="h-5 w-5" />
            </span>
        @endif
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-white">{{ $cooperativeSettings->name }}</p>
            <p class="truncate text-xs text-slate-400" title="{{ $cooperativeSettings->address }}">{{ $cooperativeSettings->address }}</p>
        </div>
    </div>

    <nav class="flex-1 space-y-6 px-3 py-5" aria-label="Menu utama">
        @foreach ($menu as $group)
            <div>
                <p class="px-3 text-2xs font-semibold uppercase tracking-wider text-slate-500">{{ $group['label'] }}</p>
                <ul class="mt-2 space-y-0.5">
                    @foreach ($group['items'] as $item)
                        @php($active = request()->routeIs(...(array) $item['active']))
                        <li>
                            <a href="{{ route($item['route']) }}"
                               @if ($active) aria-current="page" @endif
                               @class([
                                   'group relative flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors',
                                   'bg-white/10 font-medium text-white' => $active,
                                   'text-slate-300 hover:bg-white/5 hover:text-white' => ! $active,
                               ])>
                                @if ($active)
                                    <span class="absolute inset-y-1.5 left-0 w-0.5 rounded-full bg-accent-400" aria-hidden="true"></span>
                                @endif
                                <x-icon :name="$item['icon']" :class="\Illuminate\Support\Arr::toCssClasses(['h-[18px] w-[18px] shrink-0', 'text-accent-400' => $active, 'text-slate-400 group-hover:text-slate-200' => ! $active])" />
                                <span class="truncate">{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <span class="ml-auto rounded bg-amber-400 px-1.5 py-0.5 text-2xs font-semibold text-navy-950">{{ $item['badge'] }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    <div class="border-t border-white/10 px-5 py-4 text-xs text-slate-500">
        Masuk sebagai <span class="font-medium text-slate-300">{{ $user->username }}</span>
        <span class="block">{{ $user->roleLabel() }}</span>
    </div>
</aside>
