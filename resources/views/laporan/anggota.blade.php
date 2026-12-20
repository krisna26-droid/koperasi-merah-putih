@php use App\Support\Format; @endphp

<x-layouts.app title="Laporan anggota" :breadcrumbs="['Laporan' => \App\Support\Navigation::route('laporan'), 'Anggota' => null]">
    <x-page-header class="print:hidden" title="Laporan data anggota" :description="'Per '.now()->translatedFormat('d F Y')" :back="\App\Support\Navigation::route('laporan')">
        <x-slot:actions><x-export-buttons report="anggota" /></x-slot:actions>
    </x-page-header>

    <form method="GET" class="panel mb-6 flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-end sm:px-5 no-print">
        @include('laporan._select', ['name' => 'status', 'label' => 'Status', 'options' => ['Aktif' => 'Aktif', 'Cuti' => 'Cuti']])
        <div class="flex-1 sm:max-w-xs">
            <label for="search" class="form-label">Cari</label>
            <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Nama, ID, alamat, telepon" class="form-control">
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-secondary">Tampilkan</button>
            <a href="{{ url()->current() }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    <x-cooperative-print-brand title="Laporan Data Anggota" :period="'Per '.now()->translatedFormat('d F Y')" />

    <x-stat-group class="mb-6">
        <x-stat label="Anggota aktif" :value="$report['total_aktif']" />
        <x-stat label="Anggota cuti" :value="$report['total_cuti']" />
        <x-stat label="Total simpanan (hasil filter)" :value="Format::rupiah($report['total_simpanan'])" />
        <x-stat label="Sisa pinjaman (hasil filter)" :value="Format::rupiah($report['total_sisa_pinjaman'])" />
    </x-stat-group>

    <x-panel :padded="false">
        @if ($report['rows']->isEmpty())
            <x-empty-state icon="users" title="Anggota tidak ditemukan" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>ID</th><th>Nama</th><th>L/P</th><th>Pekerjaan</th><th>Telepon</th><th>Alamat</th><th>Bergabung</th><th class="text-right">Simpanan</th><th class="text-right">Sisa pinjaman</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($report['rows'] as $item)
                            <tr>
                                <td class="col-id">{{ $item->id_anggota }}</td>
                                <td class="font-medium text-slate-900">{{ $item->nama }}</td>
                                <td>{{ $item->jenis_kelamin === 'Perempuan' ? 'P' : 'L' }}</td>
                                <td>{{ $item->pekerjaan ?: '–' }}</td>
                                <td class="whitespace-nowrap">{{ $item->no_telepon }}</td>
                                <td class="max-w-[14rem]"><p class="truncate" title="{{ $item->alamat }}">{{ $item->alamat }}</p></td>
                                <td class="whitespace-nowrap">{{ Format::date($item->created_at) }}</td>
                                <td class="col-num">{{ Format::rupiah($item->total_simpanan ?? 0) }}</td>
                                <td class="col-num">{{ $item->sisa_pinjaman ? Format::rupiah($item->sisa_pinjaman) : '–' }}</td>
                                <td><x-status-badge :status="$item->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="7">Total {{ $report['rows']->count() }} anggota</td><td class="col-num">{{ Format::rupiah($report['total_simpanan']) }}</td><td class="col-num">{{ Format::rupiah($report['total_sisa_pinjaman']) }}</td><td></td></tr></tfoot>
                </table>
            </div>
        @endif
    </x-panel>
</x-layouts.app>
