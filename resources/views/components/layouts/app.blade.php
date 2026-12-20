@props([
    'title' => null,
    'breadcrumbs' => [],
])

@php
    $user = auth()->user();
    $appName = $cooperativeSettings->name ?? config('app.name');
@endphp

<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $appName }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="h-full">
<div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="min-h-full">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-md focus:bg-white focus:px-3 focus:py-2 focus:text-sm focus:shadow">Lewati ke konten</a>

    {{-- Navigasi mobile --}}
    <div x-show="sidebarOpen" x-cloak class="relative z-40 lg:hidden no-print" role="dialog" aria-modal="true" aria-label="Menu navigasi">
        <div x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60" @click="sidebarOpen = false"></div>
        <div x-show="sidebarOpen"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
             class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col">
            <button type="button" class="absolute right-2 top-3 z-10 rounded-md p-2 text-slate-300 hover:bg-white/10 hover:text-white" @click="sidebarOpen = false">
                <span class="sr-only">Tutup menu</span>
                <x-icon name="x" class="h-5 w-5" />
            </button>
            @include('partials.sidebar', ['user' => $user])
        </div>
    </div>

    {{-- Sidebar desktop --}}
    <div class="hidden lg:fixed lg:inset-y-0 lg:z-30 lg:flex lg:w-64 lg:flex-col no-print">
        @include('partials.sidebar', ['user' => $user])
    </div>

    <div class="lg:pl-64 print:pl-0">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8 no-print">
            <button type="button" class="-ml-1 rounded-md p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="sidebarOpen = true">
                <span class="sr-only">Buka menu</span>
                <x-icon name="menu" class="h-5 w-5" />
            </button>

            <nav aria-label="Breadcrumb" class="flex min-w-0 flex-1 items-center gap-1.5 text-sm">
                <a href="{{ route('dashboard') }}" class="hidden shrink-0 text-slate-500 hover:text-slate-800 sm:inline">Beranda</a>
                @foreach ($breadcrumbs as $label => $url)
                    <x-icon name="chevron-right" class="hidden h-3.5 w-3.5 shrink-0 text-slate-300 sm:block" />
                    @if ($url && ! $loop->last)
                        <a href="{{ $url }}" class="hidden truncate text-slate-500 hover:text-slate-800 sm:inline">{{ $label }}</a>
                    @else
                        <span @class(['truncate', 'font-medium text-slate-900' => $loop->last, 'hidden text-slate-500 sm:inline' => ! $loop->last])>{{ $label }}</span>
                    @endif
                @endforeach
            </nav>

            <span class="hidden text-sm text-slate-500 md:inline">{{ now()->translatedFormat('l, d F Y') }}</span>

            @if ($user)
                <div x-data="{ open: false }" class="relative" @click.outside="open = false">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-md py-1 pl-1 pr-2 hover:bg-slate-100" :aria-expanded="open">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-600 text-xs font-semibold text-white">{{ \App\Support\Format::initials($user->name ?? $user->username) }}</span>
                        <span class="hidden text-left leading-tight sm:block">
                            <span class="block max-w-[10rem] truncate text-sm font-medium text-slate-900">{{ $user->name ?? $user->username }}</span>
                            <span class="block text-xs text-slate-500">{{ $user->roleLabel() }}</span>
                        </span>
                        <x-icon name="chevron-down" class="hidden h-4 w-4 text-slate-400 sm:block" />
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right
                         class="absolute right-0 mt-2 w-56 overflow-hidden rounded-md border border-slate-200 bg-white py-1 shadow-overlay">
                        <div class="border-b border-slate-100 px-3 py-2 sm:hidden">
                            <p class="truncate text-sm font-medium text-slate-900">{{ $user->name ?? $user->username }}</p>
                            <p class="text-xs text-slate-500">{{ $user->roleLabel() }}</p>
                        </div>
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                            <x-icon name="user" class="h-4 w-4 text-slate-400" /> Profil &amp; kata sandi
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50">
                                <x-icon name="logout" class="h-4 w-4 text-slate-400" /> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </header>

        <main id="konten" class="mx-auto w-full max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8 print:max-w-none print:p-0">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
