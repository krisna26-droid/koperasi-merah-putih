<x-layouts.app title="Anggota" :breadcrumbs="['Operasional' => null, 'Anggota' => null]">
    <x-page-header title="Anggota koperasi" :description="number_format($jumlahAktif, 0, ',', '.').' aktif · '.number_format($jumlahCuti, 0, ',', '.').' cuti. Anggota berstatus Cuti tidak dapat menyetor atau mengajukan pinjaman baru.'">
        <x-slot:actions>
            <x-export-buttons report="anggota" :print="false" />
            <a href="{{ route('pengurus.anggota.create') }}" class="btn btn-primary"><x-icon name="user-plus" class="h-4 w-4" /> Daftarkan anggota</a>
        </x-slot:actions>
    </x-page-header>

    <x-panel :padded="false">
        <div class="border-b border-slate-200 pt-1">
            @include('partials.status-tabs', ['statuses' => ['Aktif' => 'Aktif', 'Cuti' => 'Cuti'], 'counts' => ['Aktif' => $jumlahAktif, 'Cuti' => $jumlahCuti]])
        </div>
        <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
            <x-search-filter placeholder="Nama, ID, NIK, telepon, atau alamat">
                @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            </x-search-filter>
        </div>

        @if ($anggota->isEmpty())
            <x-empty-state icon="users" title="Anggota tidak ditemukan" :description="request()->hasAny(['search', 'status']) ? 'Coba kata kunci lain atau reset filter.' : 'Daftarkan anggota pertama koperasi.'">
                @unless (request()->hasAny(['search', 'status']))
                    <a href="{{ route('pengurus.anggota.create') }}" class="btn btn-primary"><x-icon name="user-plus" class="h-4 w-4" /> Daftarkan anggota</a>
                @endunless
            </x-empty-state>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>Kontak</th>
                            <th>Alamat</th>
                            <th class="text-right">Total simpanan</th>
                            <th>Status</th>
                            <th class="text-right"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($anggota as $item)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">{{ \App\Support\Format::initials($item->nama) }}</span>
                                        <div class="min-w-0">
                                            <p class="font-medium text-slate-900">{{ $item->nama }}</p>
                                            <p class="col-id">{{ $item->id_anggota }}{{ $item->nik ? ' · NIK '.$item->nik : '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <p>{{ $item->no_telepon }}</p>
                                    @if ($item->email)<p class="text-xs text-slate-500">{{ $item->email }}</p>@endif
                                </td>
                                <td class="max-w-[16rem]"><p class="truncate" title="{{ $item->alamat }}">{{ $item->alamat }}</p></td>
                                <td class="col-num">
                                    <x-money :value="$item->total_simpanan ?? 0" muted />
                                    @if ($item->pinjaman_berjalan > 0)<p class="text-xs text-brand-700">Ada pinjaman berjalan</p>@endif
                                </td>
                                <td><x-status-badge :status="$item->status" /></td>
                                <td class="text-right">
                                    <a href="{{ route('pengurus.anggota.edit', $item->id_anggota) }}" class="btn btn-ghost btn-sm" title="Ubah data {{ $item->nama }}">
                                        <x-icon name="pencil" class="h-4 w-4" /> Ubah
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $anggota->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
