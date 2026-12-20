@php
    use App\Support\Format;
    $periode = 'Diajukan '.Format::date($startDate, 'd F Y').' sampai '.Format::date($endDate, 'd F Y');
@endphp

<x-layouts.app title="Laporan pinjaman" :breadcrumbs="['Laporan' => \App\Support\Navigation::route('laporan'), 'Pinjaman' => null]">
    <x-page-header class="print:hidden" title="Laporan pinjaman" :description="$periode" :back="\App\Support\Navigation::route('laporan')">
        <x-slot:actions><x-export-buttons report="pinjaman" /></x-slot:actions>
    </x-page-header>

    @include('laporan._period-filter', ['select' => [
        'name' => 'status', 'label' => 'Status', 'options' => ['Pengajuan' => 'Menunggu keputusan', 'Berjalan' => 'Berjalan', 'Lunas' => 'Lunas', 'Ditolak' => 'Ditolak', 'Disetujui' => 'Disetujui'],
    ]])

    <x-cooperative-print-brand title="Laporan Pinjaman" :period="$periode" />

    <x-stat-group cols="3" class="mb-6">
        <x-stat label="Pinjaman disalurkan" :value="Format::rupiah($report['total_penyaluran'])" tone="brand" hint="Status berjalan dan lunas" />
        <x-stat label="Sisa pokok berjalan" :value="Format::rupiah($report['total_sisa'])" />
        <x-stat label="Jumlah pinjaman" :value="$report['rows']->count()"
                :hint="collect($report['jumlah_per_status'])->map(fn ($n, $s) => $s.' '.$n)->implode(' · ')" />
    </x-stat-group>

    <x-panel :padded="false">
        @if ($report['rows']->isEmpty())
            <x-empty-state icon="banknote" title="Tidak ada pinjaman" description="Tidak ada pinjaman pada periode dan filter yang dipilih." />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>No. pinjaman</th><th>Anggota</th><th class="text-right">Pokok</th><th class="text-right">Tenor · bunga</th><th class="text-right">Angsuran/bln</th><th class="text-right">Sisa pokok</th><th>Status</th><th>Keputusan</th></tr></thead>
                    <tbody>
                        @foreach ($report['rows'] as $item)
                            <tr>
                                <td><p class="col-id">{{ $item->id_pinjam }}</p><p class="text-xs text-slate-500">{{ Format::date($item->created_at) }}</p></td>
                                <td><p class="font-medium text-slate-900">{{ $item->anggota->nama ?? '-' }}</p><p class="col-id">{{ $item->id_anggota }}</p></td>
                                <td class="col-num">{{ Format::rupiah($item->jumlah_pinjam) }}</td>
                                <td class="col-num">{{ $item->tenor }} bln · {{ Format::percent($item->bunga_rate) }}</td>
                                <td class="col-num">{{ Format::rupiah($item->monthlyInstallment()) }}</td>
                                <td class="col-num">{{ $item->status === 'Berjalan' ? Format::rupiah($item->sisa_tagihan) : '–' }}</td>
                                <td><x-status-badge :status="$item->status" /></td>
                                <td class="text-sm text-slate-500">
                                    @if ($item->approved_at)
                                        {{ $item->approver->name ?? $item->approved_by }}<br><span class="text-xs">{{ Format::date($item->approved_at) }}</span>
                                    @else
                                        –
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="2">Total disalurkan</td><td class="col-num">{{ Format::rupiah($report['total_penyaluran']) }}</td><td colspan="2"></td><td class="col-num">{{ Format::rupiah($report['total_sisa']) }}</td><td colspan="2"></td></tr></tfoot>
                </table>
            </div>
        @endif
    </x-panel>
</x-layouts.app>
