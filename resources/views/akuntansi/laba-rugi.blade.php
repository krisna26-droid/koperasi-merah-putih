@php
    use App\Support\Format;
    $start = \Carbon\Carbon::parse($startDate);
    $end = \Carbon\Carbon::parse($endDate);
    $shu = $data['shu_bersih'];
@endphp

<x-layouts.app title="Laba rugi (SHU)" :breadcrumbs="['Akuntansi' => null, 'Laba rugi' => null]">
    <x-page-header class="print:hidden" title="Laporan laba rugi" description="Sisa Hasil Usaha dihitung dari akun pendapatan (4xx) dikurangi akun beban (5xx) dalam periode terpilih.">
        <x-slot:actions>
            <x-export-buttons report="laba-rugi" />
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="panel mb-6 flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-end sm:px-5 no-print">
        <div>
            <label for="start_date" class="form-label">Dari</label>
            <input id="start_date" type="date" name="start_date" value="{{ $startDate }}" class="form-control">
        </div>
        <div>
            <label for="end_date" class="form-label">Sampai</label>
            <input id="end_date" type="date" name="end_date" value="{{ $endDate }}" class="form-control">
        </div>
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
        <div class="flex flex-wrap gap-2 sm:ml-auto">
            <a href="{{ request()->fullUrlWithQuery(['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->toDateString()]) }}" class="btn btn-ghost btn-sm">Bulan ini</a>
            <a href="{{ request()->fullUrlWithQuery(['start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->toDateString()]) }}" class="btn btn-ghost btn-sm">Tahun berjalan</a>
            <a href="{{ request()->fullUrlWithQuery(['start_date' => now()->subYear()->startOfYear()->toDateString(), 'end_date' => now()->subYear()->endOfYear()->toDateString()]) }}" class="btn btn-ghost btn-sm">Tahun lalu</a>
        </div>
    </form>

    <article class="panel mx-auto max-w-3xl">
        <header class="border-b border-slate-200 px-5 py-5 text-center sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-slate-900">{{ $cooperativeSettings->name }}</p>
            <h2 class="mt-1 text-lg font-semibold text-slate-900">Laporan Laba Rugi / Sisa Hasil Usaha</h2>
            <p class="text-sm text-slate-500">{{ $start->translatedFormat('d F Y') }} sampai {{ $end->translatedFormat('d F Y') }}</p>
        </header>

        <div class="px-5 py-5 sm:px-8">
            <section>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pendapatan</h3>
                <dl class="mt-2 divide-y divide-slate-100 text-sm">
                    @forelse ($data['pendapatan'] as $row)
                        <div class="flex justify-between gap-4 py-2">
                            <dt><span class="font-mono text-xs text-slate-500">{{ $row['kode_akun'] }}</span> <span class="ml-1.5 text-slate-800">{{ $row['nama_akun'] }}</span></dt>
                            <dd class="num">{{ Format::rupiah($row['nominal']) }}</dd>
                        </div>
                    @empty
                        <p class="py-2 text-slate-500">Tidak ada pendapatan pada periode ini.</p>
                    @endforelse
                    <div class="flex justify-between py-2 font-semibold text-slate-900">
                        <dt>Total pendapatan</dt><dd class="num">{{ Format::rupiah($data['total_pendapatan']) }}</dd>
                    </div>
                </dl>
            </section>

            <section class="mt-6">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Beban</h3>
                <dl class="mt-2 divide-y divide-slate-100 text-sm">
                    @forelse ($data['beban'] as $row)
                        <div class="flex justify-between gap-4 py-2">
                            <dt><span class="font-mono text-xs text-slate-500">{{ $row['kode_akun'] }}</span> <span class="ml-1.5 text-slate-800">{{ $row['nama_akun'] }}</span></dt>
                            <dd class="num">{{ Format::rupiah($row['nominal']) }}</dd>
                        </div>
                    @empty
                        <p class="py-2 text-slate-500">Tidak ada beban tercatat. Beban operasional dicatat lewat Jurnal manual.</p>
                    @endforelse
                    <div class="flex justify-between py-2 font-semibold text-slate-900">
                        <dt>Total beban</dt><dd class="num">{{ Format::rupiah($data['total_beban']) }}</dd>
                    </div>
                </dl>
            </section>

            <div @class(['mt-6 flex items-center justify-between rounded-md px-4 py-3', 'bg-brand-50 text-brand-900' => $shu >= 0, 'bg-rose-50 text-rose-900' => $shu < 0])>
                <span class="font-semibold">{{ $shu >= 0 ? 'Sisa Hasil Usaha (SHU) bersih' : 'Defisit' }}</span>
                <span class="text-lg font-semibold num">{{ Format::rupiah($shu) }}</span>
            </div>
        </div>
    </article>
</x-layouts.app>
