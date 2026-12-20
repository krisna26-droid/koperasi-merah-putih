@props(['title' => null])

<!DOCTYPE html>
<html lang="id" class="h-full bg-white">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $cooperativeSettings->name ?? config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-white">
<div class="flex min-h-full">
    <aside class="relative hidden w-[44%] max-w-xl flex-col justify-between overflow-hidden bg-navy-900 px-12 py-10 text-slate-300 lg:flex">
        {{-- Pola garis tipis sebagai tekstur latar, bukan dekorasi berwarna. --}}
        <svg class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.07]" aria-hidden="true">
            <defs>
                <pattern id="grid" width="32" height="32" patternUnits="userSpaceOnUse">
                    <path d="M32 0H0V32" fill="none" stroke="white" stroke-width="1" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#grid)" />
        </svg>

        <div class="relative flex items-center gap-3">
            @if ($cooperativeSettings->logo_path)
                <img src="{{ route('cooperative.logo') }}?v={{ $cooperativeSettings->updated_at?->timestamp }}" alt="" class="h-11 w-11 rounded-md bg-white object-contain p-1">
            @else
                <span class="flex h-11 w-11 items-center justify-center rounded-md bg-brand-600 text-white"><x-icon name="landmark" class="h-6 w-6" /></span>
            @endif
            <div>
                <p class="font-semibold text-white">{{ $cooperativeSettings->name }}</p>
                <p class="text-sm text-slate-400">{{ $cooperativeSettings->address }}</p>
            </div>
        </div>

        <div class="relative">
            <p class="text-2xl font-semibold leading-snug text-white">Sistem informasi simpan pinjam koperasi.</p>
            <ul class="mt-6 space-y-3 text-sm">
                <li class="flex gap-3"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-accent-400" /> Setoran, pinjaman, dan angsuran tercatat langsung ke jurnal umum.</li>
                <li class="flex gap-3"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-accent-400" /> Persetujuan pinjaman oleh Ketua dengan jejak audit lengkap.</li>
                <li class="flex gap-3"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-accent-400" /> Jurnal umum, buku besar, dan laporan transaksi siap dicetak.</li>
            </ul>
        </div>

        <p class="relative text-xs text-slate-500">&copy; {{ now()->year }} {{ $cooperativeSettings->name }}</p>
    </aside>

    <main class="flex flex-1 flex-col justify-center px-5 py-10 sm:px-10">
        <div class="mx-auto w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-md bg-navy-900 text-white"><x-icon name="landmark" class="h-5 w-5" /></span>
                <div>
                    <p class="font-semibold text-slate-900">{{ $cooperativeSettings->name }}</p>
                    <p class="text-xs text-slate-500">{{ $cooperativeSettings->address }}</p>
                </div>
            </div>
            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
