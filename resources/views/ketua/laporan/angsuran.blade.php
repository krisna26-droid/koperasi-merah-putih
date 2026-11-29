<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Angsuran · {{ $cooperativeSettings->name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.1.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        @media print { .no-print { display: none !important; } body { background: white !important; } }
    </style>
</head>
<body class="bg-slate-50/60 antialiased">
    <div class="flex min-h-screen">
        <div class="no-print">@include('layouts.sidebar-ketua')</div>
        <div class="flex min-w-0 flex-1 flex-col">
            <x-page-header title="Laporan Angsuran" section="Laporan" print-hidden="true" />
            <main class="space-y-6 p-6 lg:p-8">
                <div class="no-print flex flex-col justify-between gap-4 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm md:flex-row md:items-end">
                    <form action="{{ route('ketua.laporan.angsuran') }}" method="GET" class="flex flex-wrap items-end gap-3 text-xs">
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Dari tanggal</label>
                            <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                        </div>
                        <div>
                            <label class="mb-1 block font-bold text-slate-700">Sampai tanggal</label>
                            <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                        </div>
                        <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 font-bold text-white hover:bg-slate-800">Filter</button>
                    </form>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('ketua.laporan.index') }}" class="rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200">Kembali</a>
                        <x-export-buttons report="angsuran" />
                    </div>
                </div>

                <div class="space-y-4 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm">
                    <div class="border-b border-slate-100 pb-4 text-center">
                        <x-cooperative-print-brand />
                        <h2 class="text-lg font-extrabold text-slate-900">{{ strtoupper($cooperativeSettings->name) }} · {{ $cooperativeSettings->address }}</h2>
                        <h3 class="mt-0.5 text-sm font-bold text-slate-700">LAPORAN PENERIMAAN ANGSURAN PINJAMAN</h3>
                        <p class="mt-1 text-xs text-slate-400">Periode: {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase text-slate-600">
                                    <th class="p-3">ID Angsuran</th><th class="p-3">Tanggal bayar / jatuh tempo</th><th class="p-3">ID Pinjam</th><th class="p-3">Anggota</th>
                                    <th class="p-3 text-right">Pokok (Rp)</th><th class="p-3 text-right">Bunga (Rp)</th><th class="p-3 text-right">Denda (Rp)</th><th class="p-3 text-right">Total bayar (Rp)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($angsuran as $item)
                                    <tr>
                                        <td class="p-3 font-mono font-bold text-slate-700">{{ $item->id_angsuran }}</td>
                                        <td class="p-3">
                                            {{ $item->created_at->format('d/m/Y') }}
                                            <span class="block text-[10px] text-slate-400">Jatuh tempo {{ $item->tanggal_jatuh_tempo?->format('d/m/Y') ?? '-' }}</span>
                                            @if($item->hari_terlambat > 0)<span class="block text-[10px] font-bold text-rose-600">Terlambat {{ $item->hari_terlambat }} hari</span>@endif
                                        </td>
                                        <td class="p-3 font-mono">{{ $item->id_pinjam }}</td>
                                        <td class="p-3 font-bold text-slate-800">{{ $item->pinjaman->anggota->nama ?? '-' }}</td>
                                        <td class="p-3 text-right font-mono">{{ number_format($item->bayar_pokok, 0, ',', '.') }}</td>
                                        <td class="p-3 text-right font-mono">
                                            {{ number_format($item->bayar_bunga, 0, ',', '.') }}
                                            <span class="block text-[10px] text-slate-400">{{ number_format((float) ($item->pinjaman->bunga_rate ?? 0), 2, ',', '.') }}% / bulan</span>
                                        </td>
                                        <td class="p-3 text-right font-mono {{ $item->bayar_denda > 0 ? 'font-bold text-rose-600' : '' }}">{{ number_format($item->bayar_denda, 0, ',', '.') }}</td>
                                        <td class="p-3 text-right font-mono font-bold text-emerald-700">{{ number_format($item->total_bayar, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="p-4 text-center text-slate-400">Tidak ada pembayaran angsuran pada periode ini.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-slate-200 bg-slate-50 font-bold text-slate-800">
                                    <td colspan="4" class="p-3 text-right">TOTAL PENERIMAAN</td>
                                    <td class="p-3 text-right font-mono">Rp {{ number_format($totalPokok, 0, ',', '.') }}</td>
                                    <td class="p-3 text-right font-mono">Rp {{ number_format($totalBunga, 0, ',', '.') }}</td>
                                    <td class="p-3 text-right font-mono text-rose-700">Rp {{ number_format($totalDenda, 0, ',', '.') }}</td>
                                    <td class="p-3 text-right font-mono text-emerald-700">Rp {{ number_format($totalBayar, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
