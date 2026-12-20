<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota {{ $type }} · {{ $id }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas py-8 print:bg-white print:py-0">
    <div class="mx-auto max-w-2xl px-4 print:max-w-none print:px-0">
        <div class="mb-4 flex justify-between gap-2 no-print">
            <button type="button" onclick="window.close()" class="btn btn-ghost"><x-icon name="x" class="h-4 w-4" /> Tutup</button>
            <button type="button" onclick="window.print()" class="btn btn-primary"><x-icon name="printer" class="h-4 w-4" /> Cetak nota</button>
        </div>

        <article class="panel px-6 py-6 sm:px-10 sm:py-8">
            <header class="flex items-center gap-4 border-b-2 border-navy-900 pb-4">
                @if ($cooperativeSettings->logo_path)
                    <img src="{{ route('cooperative.logo') }}?v={{ $cooperativeSettings->updated_at?->timestamp }}" alt="" class="h-14 w-14 object-contain">
                @endif
                <div>
                    <p class="text-base font-bold uppercase tracking-wide text-slate-900">{{ $cooperativeSettings->name }}</p>
                    <p class="text-sm text-slate-600">{{ $cooperativeSettings->address }}</p>
                </div>
            </header>

            @if ($voided ?? null)
                <div class="mt-6 rounded-md border-2 border-rose-600 px-4 py-3 text-center text-rose-700">
                    <p class="text-lg font-bold uppercase tracking-widest">Dibatalkan</p>
                    <p class="text-sm">{{ $voided->deleted_at?->translatedFormat('d F Y H:i') }} · {{ $voided->delete_reason }}</p>
                </div>
            @endif

            <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Nota</p>
                    <h1 class="text-lg font-semibold text-slate-900">{{ ucfirst($type) }}</h1>
                </div>
                <div class="text-sm sm:text-right">
                    <p class="font-mono text-slate-900">{{ $id }}</p>
                    <p class="text-slate-500">{{ $transactionDate?->translatedFormat('d F Y, H:i') ?? '-' }}</p>
                </div>
            </div>

            <dl class="mt-6 divide-y divide-slate-200 border-y border-slate-200 text-sm">
                @foreach ($details as $label => $value)
                    @php $isTotal = str_contains(strtolower($label), 'total'); @endphp
                    <div @class(['flex justify-between gap-6 py-2.5', 'text-base font-semibold text-slate-900' => $isTotal])>
                        <dt @class(['text-slate-500' => ! $isTotal])>{{ $label }}</dt>
                        <dd class="text-right num">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-10 grid grid-cols-2 gap-8 text-center text-sm text-slate-600">
                <div>
                    <p>Anggota</p>
                    <div class="mt-16 border-t border-slate-400 pt-1">{{ $details['Anggota'] ?? '' }}</div>
                </div>
                <div>
                    <p>Petugas</p>
                    <div class="mt-16 border-t border-slate-400 pt-1">{{ $printedBy }}</div>
                </div>
            </div>

            <p class="mt-8 text-center text-xs text-slate-400">Dicetak {{ $printedAt->translatedFormat('d F Y H:i') }} oleh {{ $printedBy }}. Simpan nota ini sebagai bukti transaksi yang sah.</p>
        </article>
    </div>
</body>
</html>
