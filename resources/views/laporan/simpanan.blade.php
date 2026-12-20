@php
    use App\Support\Format;
    $periode = Format::date($startDate, 'd F Y').' sampai '.Format::date($endDate, 'd F Y');
@endphp

<x-layouts.app title="Laporan simpanan" :breadcrumbs="['Laporan' => \App\Support\Navigation::route('laporan'), 'Simpanan' => null]">
    <x-page-header class="print:hidden" title="Laporan simpanan" :description="$periode" :back="\App\Support\Navigation::route('laporan')">
        <x-slot:actions><x-export-buttons report="simpanan" /></x-slot:actions>
    </x-page-header>

    @include('laporan._period-filter', ['select' => [
        'name' => 'jenis_simpanan', 'label' => 'Jenis', 'options' => array_combine(array_keys(\App\Services\SavingsService::ACCOUNTS), array_keys(\App\Services\SavingsService::ACCOUNTS)),
    ]])

    <x-cooperative-print-brand title="Laporan Simpanan" :period="$periode" />

    <x-stat-group class="mb-6">
        <x-stat label="Total setoran" :value="Format::rupiah($report['total'])" tone="brand" :hint="$report['rows']->count().' transaksi'" />
        @foreach ($report['per_jenis'] as $jenis => $total)
            <x-stat :label="'Simpanan '.strtolower($jenis)" :value="Format::rupiah($total)" />
        @endforeach
    </x-stat-group>

    <x-panel :padded="false">
        @if ($report['rows']->isEmpty())
            <x-empty-state icon="wallet" title="Tidak ada setoran" description="Tidak ada setoran pada periode dan filter yang dipilih." />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>No. setoran</th><th>Anggota</th><th>Jenis</th><th>Dicatat oleh</th><th class="text-right">Nominal</th></tr></thead>
                    <tbody>
                        @foreach ($report['rows'] as $item)
                            <tr>
                                <td class="whitespace-nowrap">{{ Format::date($item->created_at) }}</td>
                                <td class="col-id">{{ $item->id_simpanan }}</td>
                                <td><p class="font-medium text-slate-900">{{ $item->anggota->nama ?? '-' }}</p><p class="col-id">{{ $item->id_anggota }}</p></td>
                                <td><x-status-badge :status="$item->jenis_simpanan" /></td>
                                <td class="text-slate-500">{{ $item->creator->name ?? $item->created_by ?? '-' }}</td>
                                <td class="col-num">{{ Format::rupiah($item->nominal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="5">Total</td><td class="col-num">{{ Format::rupiah($report['total']) }}</td></tr></tfoot>
                </table>
            </div>
        @endif
    </x-panel>
</x-layouts.app>
