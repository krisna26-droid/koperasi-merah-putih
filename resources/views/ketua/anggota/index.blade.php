@php use App\Support\Format; @endphp

<x-layouts.app title="Anggota" :breadcrumbs="['Monitoring' => null, 'Anggota' => null]">
    <x-page-header title="Anggota koperasi" description="Data anggota dikelola pengurus. Buka anggota untuk melihat simpanan, pinjaman, dan riwayat transaksinya.">
        <x-slot:actions><x-export-buttons report="anggota" :print="false" /></x-slot:actions>
    </x-page-header>

    <x-stat-group cols="3" class="mb-6">
        <x-stat label="Total anggota" :value="number_format($totalAnggota, 0, ',', '.')" />
        <x-stat label="Aktif" :value="number_format($anggotaAktif, 0, ',', '.')" :hint="($totalAnggota - $anggotaAktif).' berstatus cuti'" />
        <x-stat label="Bergabung bulan ini" :value="number_format($bergabungBulanIni, 0, ',', '.')" :hint="now()->translatedFormat('F Y')" />
    </x-stat-group>

    <x-panel :padded="false">
        <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
            <x-search-filter placeholder="Nama, ID, alamat, atau telepon">
                <select name="status" class="form-control sm:w-36" aria-label="Status">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Anggota::STATUSES as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </x-search-filter>
        </div>

        @if ($anggotaList->isEmpty())
            <x-empty-state icon="users" title="Anggota tidak ditemukan" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Anggota</th><th>Telepon</th><th>Bergabung</th><th class="text-right">Simpanan</th><th class="text-right">Sisa pinjaman</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($anggotaList as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('ketua.anggota.show', $item->id_anggota) }}" class="font-medium text-slate-900 hover:underline">{{ $item->nama }}</a>
                                    <p class="col-id">{{ $item->id_anggota }}</p>
                                </td>
                                <td class="whitespace-nowrap">{{ $item->no_telepon }}</td>
                                <td class="whitespace-nowrap">{{ Format::date($item->created_at) }}</td>
                                <td class="col-num">{{ Format::rupiah($item->total_simpanan ?? 0) }}</td>
                                <td class="col-num">{{ $item->sisa_pinjaman ? Format::rupiah($item->sisa_pinjaman) : '–' }}</td>
                                <td><x-status-badge :status="$item->status" /></td>
                                <td class="text-right"><a href="{{ route('ketua.anggota.show', $item->id_anggota) }}" class="btn btn-ghost btn-sm">Detail <x-icon name="chevron-right" class="h-4 w-4" /></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $anggotaList->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
