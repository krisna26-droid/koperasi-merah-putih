@php
    use App\Support\Format;
    $periode = Format::date($startDate, 'd F Y').' sampai '.Format::date($endDate, 'd F Y');
@endphp

<x-layouts.app title="Laporan angsuran" :breadcrumbs="['Laporan' => \App\Support\Navigation::route('laporan'), 'Angsuran' => null]">
    <x-page-header class="print:hidden" title="Laporan angsuran" :description="$periode" :back="\App\Support\Navigation::route('laporan')">
        <x-slot:actions><x-export-buttons report="angsuran" /></x-slot:actions>
    </x-page-header>

    @include('laporan._period-filter')

    <x-cooperative-print-brand title="Laporan Angsuran" :period="$periode" />

    <x-stat-group class="mb-6">
        <x-stat label="Total diterima" :value="Format::rupiah($report['total_bayar'])" tone="brand" :hint="$report['rows']->count().' pembayaran'" />
        <x-stat label="Pokok" :value="Format::rupiah($report['total_pokok'])" />
        <x-stat label="Bunga" :value="Format::rupiah($report['total_bunga'])" />
        <x-stat label="Denda keterlambatan" :value="Format::rupiah($report['total_denda'])" :hint="$report['jumlah_terlambat'].' pembayaran terlambat'" />
    </x-stat-group>

    <x-panel :padded="false">
        @if ($report['rows']->isEmpty())
            <x-empty-state icon="receipt" title="Tidak ada pembayaran" description="Tidak ada angsuran yang dibayar pada periode ini." />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>No. angsuran</th><th>Anggota / pinjaman</th><th class="text-right">Ke</th><th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Denda</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @foreach ($report['rows'] as $item)
                            <tr>
                                <td class="whitespace-nowrap">{{ Format::date($item->created_at) }}</td>
                                <td class="col-id">{{ $item->id_angsuran }}</td>
                                <td><p class="font-medium text-slate-900">{{ $item->pinjaman->anggota->nama ?? $item->id_anggota }}</p><p class="col-id">{{ $item->id_pinjam }}</p></td>
                                <td class="col-num">{{ $item->angsuran_ke }}</td>
                                <td class="col-num">{{ Format::rupiah($item->bayar_pokok) }}</td>
                                <td class="col-num">{{ Format::rupiah($item->bayar_bunga) }}</td>
                                <td class="col-num {{ $item->bayar_denda > 0 ? 'text-rose-700' : 'text-slate-400' }}">{{ Format::rupiah($item->bayar_denda) }}</td>
                                <td class="col-num font-medium text-slate-900">{{ Format::rupiah($item->total_bayar) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="4">Total</td><td class="col-num">{{ Format::rupiah($report['total_pokok']) }}</td><td class="col-num">{{ Format::rupiah($report['total_bunga']) }}</td><td class="col-num">{{ Format::rupiah($report['total_denda']) }}</td><td class="col-num">{{ Format::rupiah($report['total_bayar']) }}</td></tr></tfoot>
                </table>
            </div>
        @endif
    </x-panel>
</x-layouts.app>
