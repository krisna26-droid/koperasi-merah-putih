@php use App\Support\Format; @endphp

<x-layouts.app title="Pinjaman" :breadcrumbs="['Monitoring' => null, 'Pinjaman' => null]">
    <x-page-header title="Pinjaman anggota" description="Seluruh pinjaman beserta status dan sisa pokoknya. Pengajuan baru tampil paling atas.">
        <x-slot:actions><x-export-buttons report="pinjaman" :print="false" /></x-slot:actions>
    </x-page-header>

    <x-stat-group class="mb-6">
        <x-stat label="Menunggu keputusan" :value="$pengajuanPending" :tone="$pengajuanPending > 0 ? 'warning' : 'default'" :href="route('ketua.approval.index')" hint="Buka antrean persetujuan" />
        <x-stat label="Pinjaman berjalan" :value="$pinjamanAktif" :hint="'Sisa pokok '.Format::rupiah($totalOutstanding)" />
        <x-stat label="Total disalurkan" :value="Format::rupiah($totalPenyaluran)" hint="Berjalan dan lunas" />
        <x-stat label="Pinjaman lunas" :value="$pinjamanLunas" />
    </x-stat-group>

    <x-panel :padded="false">
        <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
            <x-search-filter placeholder="No. pinjaman, ID atau nama anggota">
                <select name="status" class="form-control sm:w-48" aria-label="Status">
                    <option value="">Semua status</option>
                    @foreach (['Pengajuan' => 'Menunggu keputusan', 'Berjalan' => 'Berjalan', 'Lunas' => 'Lunas', 'Ditolak' => 'Ditolak', 'Disetujui' => 'Disetujui'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-search-filter>
        </div>

        @if ($pinjamanList->isEmpty())
            <x-empty-state icon="banknote" title="Tidak ada pinjaman" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>No. pinjaman</th><th>Anggota</th><th class="text-right">Pokok</th><th class="text-right">Angsuran/bln</th><th class="text-right">Sisa pokok</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($pinjamanList as $item)
                            <tr>
                                <td><a href="{{ route('ketua.pinjaman.show', $item->id_pinjam) }}" class="col-id hover:underline">{{ $item->id_pinjam }}</a><p class="text-xs text-slate-500">{{ Format::date($item->created_at) }}</p></td>
                                <td><p class="font-medium text-slate-900">{{ $item->anggota->nama ?? '-' }}</p><p class="col-id">{{ $item->id_anggota }}</p></td>
                                <td class="col-num">{{ Format::rupiah($item->jumlah_pinjam) }}<p class="text-xs text-slate-500">{{ $item->tenor }} bln · {{ Format::percent($item->bunga_rate) }}</p></td>
                                <td class="col-num">{{ Format::rupiah($item->monthlyInstallment()) }}</td>
                                <td class="col-num">{{ $item->status === 'Berjalan' ? Format::rupiah($item->sisa_tagihan) : '–' }}</td>
                                <td><x-status-badge :status="$item->status" />@if ($item->approver)<p class="mt-1 text-xs text-slate-500">{{ $item->approver->name }}</p>@endif</td>
                                <td class="text-right"><a href="{{ route('ketua.pinjaman.show', $item->id_pinjam) }}" class="btn btn-ghost btn-sm">{{ $item->status === 'Pengajuan' ? 'Tinjau' : 'Detail' }} <x-icon name="chevron-right" class="h-4 w-4" /></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $pinjamanList->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
