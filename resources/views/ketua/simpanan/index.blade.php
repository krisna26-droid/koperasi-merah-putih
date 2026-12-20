@php use App\Support\Format; @endphp

<x-layouts.app title="Simpanan" :breadcrumbs="['Monitoring' => null, 'Simpanan' => null]">
    <x-page-header title="Simpanan anggota" description="Pemantauan seluruh setoran yang dicatat pengurus.">
        <x-slot:actions><x-export-buttons report="simpanan" :print="false" /></x-slot:actions>
    </x-page-header>

    <x-stat-group class="mb-6">
        <x-stat label="Total simpanan" :value="Format::rupiah($totalSimpanan)" tone="brand" />
        @foreach (array_keys(\App\Services\SavingsService::ACCOUNTS) as $jenis)
            <x-stat :label="'Simpanan '.strtolower($jenis)" :value="Format::rupiah($perJenis[$jenis] ?? 0)"
                    :hint="$totalSimpanan > 0 ? number_format(($perJenis[$jenis] ?? 0) / $totalSimpanan * 100, 1, ',', '.').'% dari total' : null" />
        @endforeach
    </x-stat-group>

    <x-panel :padded="false">
        <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
            <x-search-filter placeholder="No. setoran, ID atau nama anggota">
                <select name="jenis" class="form-control sm:w-40" aria-label="Jenis simpanan">
                    <option value="">Semua jenis</option>
                    @foreach (array_keys(\App\Services\SavingsService::ACCOUNTS) as $jenis)
                        <option value="{{ $jenis }}" @selected(request('jenis') === $jenis)>{{ $jenis }}</option>
                    @endforeach
                </select>
            </x-search-filter>
        </div>

        @if ($simpananList->isEmpty())
            <x-empty-state icon="wallet" title="Tidak ada setoran" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>No. setoran</th><th>Anggota</th><th>Jenis</th><th>Dicatat oleh</th><th class="text-right">Nominal</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($simpananList as $item)
                            <tr>
                                <td class="whitespace-nowrap">{{ Format::date($item->created_at, 'd M Y H:i') }}</td>
                                <td class="col-id">{{ $item->id_simpanan }}</td>
                                <td><a href="{{ route('ketua.anggota.show', $item->id_anggota) }}" class="font-medium text-slate-900 hover:underline">{{ $item->anggota->nama ?? '-' }}</a><p class="col-id">{{ $item->id_anggota }}</p></td>
                                <td><x-status-badge :status="$item->jenis_simpanan" /></td>
                                <td class="text-slate-500">{{ $item->creator->name ?? $item->created_by ?? '-' }}</td>
                                <td class="col-num font-medium text-slate-900">{{ Format::rupiah($item->nominal) }}</td>
                                <td class="text-right"><a href="{{ route('ketua.simpanan.receipt', $item->id_simpanan) }}" target="_blank" rel="noopener" class="btn-icon" title="Cetak nota"><x-icon name="printer" class="h-4 w-4" /><span class="sr-only">Cetak nota</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $simpananList->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
