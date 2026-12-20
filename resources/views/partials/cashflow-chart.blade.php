{{-- $cashflow: hasil DashboardService::monthlyCashflow() --}}
@php
    $hasData = array_sum($cashflow['simpanan']) + array_sum($cashflow['angsuran']) + array_sum($cashflow['pencairan']) > 0;
    $chart = [
        'labels' => $cashflow['labels'],
        'series' => [
            ['label' => 'Simpanan masuk', 'data' => $cashflow['simpanan'], 'color' => 'brand'],
            ['label' => 'Angsuran masuk', 'data' => $cashflow['angsuran'], 'color' => 'accent'],
            ['label' => 'Pinjaman dicairkan', 'data' => $cashflow['pencairan'], 'color' => 'navy'],
        ],
    ];
@endphp

@if ($hasData)
    <div class="h-72">
        <canvas data-chart='@json($chart)' role="img" aria-label="Grafik arus kas enam bulan terakhir"></canvas>
    </div>
    <details class="mt-3 text-sm">
        <summary class="cursor-pointer text-slate-500 hover:text-slate-700">Lihat angka per bulan</summary>
        <div class="table-wrap mt-2">
            <table class="data-table">
                <thead><tr><th>Bulan</th><th class="text-right">Simpanan</th><th class="text-right">Angsuran</th><th class="text-right">Pencairan</th></tr></thead>
                <tbody>
                    @foreach ($cashflow['labels'] as $i => $label)
                        <tr>
                            <td>{{ $label }}</td>
                            <td class="col-num"><x-money :value="$cashflow['simpanan'][$i]" muted /></td>
                            <td class="col-num"><x-money :value="$cashflow['angsuran'][$i]" muted /></td>
                            <td class="col-num"><x-money :value="$cashflow['pencairan'][$i]" muted /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
@else
    <x-empty-state icon="chart" title="Belum ada arus kas" description="Grafik terisi setelah ada setoran, angsuran, atau pencairan pinjaman dalam enam bulan terakhir." />
@endif
