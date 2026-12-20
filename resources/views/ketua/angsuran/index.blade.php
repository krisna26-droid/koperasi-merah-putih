@php use App\Support\Format; @endphp

<x-layouts.app title="Angsuran" :breadcrumbs="['Monitoring' => null, 'Angsuran' => null]">
    <x-page-header title="Angsuran pinjaman" description="Pembayaran angsuran yang dicatat pengurus dan pinjaman yang lewat jatuh tempo.">
        <x-slot:actions><x-export-buttons report="angsuran" :print="false" /></x-slot:actions>
    </x-page-header>

    <x-stat-group class="mb-6">
        <x-stat label="Pembayaran hari ini" :value="$angsuranHariIni" />
        <x-stat label="Total angsuran terkumpul" :value="Format::rupiah($totalTerkumpul)" />
        <x-stat label="Sisa pokok berjalan" :value="Format::rupiah($outstanding)" />
        <x-stat label="Pinjaman terlambat" :value="$terlambat->count()" :tone="$terlambat->isNotEmpty() ? 'danger' : 'default'" />
    </x-stat-group>

    @if ($terlambat->isNotEmpty())
        <x-panel title="Lewat jatuh tempo" subtitle="Belum ada pembayaran untuk angsuran yang sudah jatuh tempo." :padded="false" class="mb-6">
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Anggota</th><th>Pinjaman</th><th>Jatuh tempo</th><th class="text-right">Terlambat</th><th class="text-right">Angsuran/bln</th></tr></thead>
                    <tbody>
                        @foreach ($terlambat as $p)
                            <tr>
                                <td class="font-medium text-slate-900">{{ $p->anggota->nama ?? $p->id_anggota }}</td>
                                <td><a href="{{ route('ketua.pinjaman.show', $p->id_pinjam) }}" class="col-id hover:underline">{{ $p->id_pinjam }}</a></td>
                                <td class="whitespace-nowrap">{{ Format::date($p->jatuh_tempo_berikutnya) }} <span class="text-xs text-slate-500">(ke-{{ $p->angsuran_count + 1 }})</span></td>
                                <td class="col-num text-rose-700">{{ (int) $p->jatuh_tempo_berikutnya->diffInDays(today()) }} hari</td>
                                <td class="col-num">{{ Format::rupiah($p->monthlyInstallment()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    @endif

    <x-panel title="Riwayat pembayaran" :padded="false">
        <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
            <x-search-filter placeholder="No. angsuran, no. pinjaman, nama anggota" />
        </div>
        @if ($angsuranList->isEmpty())
            <x-empty-state icon="receipt" title="Tidak ada pembayaran" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>Anggota / pinjaman</th><th class="text-right">Ke</th><th class="text-right">Pokok</th><th class="text-right">Bunga</th><th class="text-right">Denda</th><th class="text-right">Total</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($angsuranList as $item)
                            <tr>
                                <td class="whitespace-nowrap">{{ Format::date($item->created_at) }}<p class="col-id">{{ $item->id_angsuran }}</p></td>
                                <td><p class="font-medium text-slate-900">{{ $item->anggota->nama ?? $item->id_anggota }}</p><a href="{{ route('ketua.pinjaman.show', $item->id_pinjam) }}" class="col-id hover:underline">{{ $item->id_pinjam }}</a></td>
                                <td class="col-num">{{ $item->angsuran_ke }}</td>
                                <td class="col-num">{{ Format::rupiah($item->bayar_pokok) }}</td>
                                <td class="col-num">{{ Format::rupiah($item->bayar_bunga) }}</td>
                                <td class="col-num {{ $item->bayar_denda > 0 ? 'text-rose-700' : 'text-slate-400' }}">{{ Format::rupiah($item->bayar_denda) }}</td>
                                <td class="col-num font-medium text-slate-900">{{ Format::rupiah($item->total_bayar) }}</td>
                                <td class="text-right"><a href="{{ route('ketua.angsuran.receipt', $item->id_angsuran) }}" target="_blank" rel="noopener" class="btn-icon" title="Cetak nota"><x-icon name="printer" class="h-4 w-4" /><span class="sr-only">Cetak nota</span></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $angsuranList->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
