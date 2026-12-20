@php
    $loans = $pinjamanBerjalan->map(fn ($p) => [
        'id' => $p->id_pinjam,
        'nama' => $p->anggota->nama ?? $p->id_anggota,
        'anggota' => $p->id_anggota,
        'ke' => $p->tagihan['angsuran_ke'],
        'tenor' => (int) $p->tenor,
        'jatuh_tempo' => $p->tagihan['jatuh_tempo']->translatedFormat('d M Y'),
        'terlambat' => $p->tagihan['hari_terlambat'],
        'pokok' => $p->tagihan['pokok'],
        'bunga' => $p->tagihan['bunga'],
        'denda' => $p->tagihan['denda'],
        'total' => $p->tagihan['total'],
        'sisa' => (float) $p->sisa_tagihan,
    ])->values();
@endphp

<x-layouts.app title="Angsuran" :breadcrumbs="['Operasional' => null, 'Angsuran' => null]">
    <x-page-header title="Pembayaran angsuran" description="Pilih pinjaman berjalan, periksa rincian tagihan, lalu catat pembayaran. Denda otomatis dihitung bila lewat jatuh tempo.">
        <x-slot:actions>
            <x-export-buttons report="angsuran" :print="false" />
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[340px_minmax(0,1fr)] 2xl:grid-cols-[380px_minmax(0,1fr)]">
        <div class="xl:sticky xl:top-20 xl:self-start">
            <x-panel title="Catat pembayaran" id="form-angsuran">
                @if ($loans->isEmpty())
                    <x-empty-state icon="receipt" title="Tidak ada pinjaman berjalan" description="Pembayaran angsuran tersedia setelah Ketua menyetujui pengajuan pinjaman." class="py-6" />
                @else
                    <form method="POST" action="{{ route('pengurus.angsuran.store') }}" class="space-y-4"
                          x-data="{ loans: @js($loans), selected: @js(old('id_pinjam', '')), loading: false, get loan() { return this.loans.find(l => l.id === this.selected) } }"
                          @submit="loading = true">
                        @csrf
                        <x-field label="Pinjaman berjalan" name="id_pinjam" required>
                            <select id="id_pinjam" name="id_pinjam" x-model="selected" required class="form-control @error('id_pinjam') is-invalid @enderror">
                                <option value="">Pilih pinjaman…</option>
                                @foreach ($loans as $loan)
                                    <option value="{{ $loan['id'] }}">{{ $loan['nama'] }} · {{ $loan['id'] }}{{ $loan['terlambat'] > 0 ? ' · terlambat' : '' }}</option>
                                @endforeach
                            </select>
                        </x-field>

                        <template x-if="loan">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between rounded-md border px-3 py-2 text-sm"
                                     :class="loan.terlambat > 0 ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-slate-200 bg-slate-50 text-slate-700'">
                                    <span>Angsuran ke-<span x-text="loan.ke"></span> dari <span x-text="loan.tenor"></span></span>
                                    <span>
                                        Jatuh tempo <span class="font-medium" x-text="loan.jatuh_tempo"></span>
                                        <template x-if="loan.terlambat > 0"><span class="font-semibold" x-text="' · ' + loan.terlambat + ' hari'"></span></template>
                                    </span>
                                </div>
                                <dl class="space-y-1.5 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-500">Pokok</dt><dd class="num" x-text="rupiah(loan.pokok)"></dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Bunga</dt><dd class="num" x-text="rupiah(loan.bunga)"></dd></div>
                                    <div class="flex justify-between" :class="loan.denda > 0 ? 'text-rose-700' : ''"><dt :class="loan.denda > 0 ? '' : 'text-slate-500'">Denda keterlambatan</dt><dd class="num" x-text="rupiah(loan.denda)"></dd></div>
                                    <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-semibold text-slate-900"><dt>Total dibayar</dt><dd class="num" x-text="rupiah(loan.total)"></dd></div>
                                    <div class="flex justify-between text-xs text-slate-500"><dt>Sisa pokok setelah bayar</dt><dd class="num" x-text="rupiah(Math.max(0, loan.sisa - loan.pokok))"></dd></div>
                                </dl>
                            </div>
                        </template>

                        <button type="submit" class="btn btn-primary w-full" :disabled="!loan || loading">
                            <x-icon name="check" class="h-4 w-4" />
                            <span x-text="loading ? 'Memproses…' : (loan ? 'Terima ' + rupiah(loan.total) : 'Terima pembayaran')">Terima pembayaran</span>
                        </button>
                    </form>
                @endif
            </x-panel>
        </div>

        <x-panel :title="$showVoided ? 'Angsuran dibatalkan' : 'Riwayat pembayaran'" :padded="false" x-data="{ target: null }">
            <x-slot:actions>
                @if ($showVoided)
                    <a href="{{ route('pengurus.angsuran.index') }}" class="link text-sm">Kembali ke pembayaran aktif</a>
                @elseif ($jumlahDibatalkan > 0)
                    <a href="{{ route('pengurus.angsuran.index', ['tampil' => 'dibatalkan']) }}" class="text-sm text-slate-500 hover:text-slate-800">Lihat yang dibatalkan ({{ $jumlahDibatalkan }})</a>
                @endif
            </x-slot:actions>
            <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
                <x-search-filter placeholder="No. angsuran, no. pinjaman, nama anggota">
                    @if ($showVoided)<input type="hidden" name="tampil" value="dibatalkan">@endif
                </x-search-filter>
            </div>

            @if ($angsuran->isEmpty())
                <x-empty-state icon="receipt" title="Belum ada pembayaran" description="Pembayaran angsuran yang dicatat akan tampil di sini." />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Anggota / pinjaman</th>
                                <th class="text-right">Pokok + bunga</th>
                                <th class="text-right">Denda</th>
                                <th class="text-right">Total</th>
                                <th class="text-right"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($angsuran as $item)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <p class="text-slate-700">{{ $item->created_at?->translatedFormat('d M Y') }}</p>
                                        <p class="col-id">{{ $item->id_angsuran }}</p>
                                    </td>
                                    <td class="min-w-[11rem]">
                                        <p class="font-medium text-slate-900">{{ $item->anggota->nama ?? $item->id_anggota }}</p>
                                        <p class="col-id">{{ $item->id_pinjam }} · ke-{{ $item->angsuran_ke }}</p>
                                    </td>
                                    <td class="col-num">
                                        <x-money :value="$item->bayar_pokok + $item->bayar_bunga" />
                                        <p class="text-xs text-slate-500">{{ \App\Support\Format::rupiah($item->bayar_pokok) }} + {{ \App\Support\Format::rupiah($item->bayar_bunga) }}</p>
                                    </td>
                                    <td class="col-num">
                                        <x-money :value="$item->bayar_denda" muted />
                                        @if ($item->hari_terlambat > 0)<p class="text-xs text-rose-600">{{ $item->hari_terlambat }} hari</p>@endif
                                    </td>
                                    <td class="col-num font-semibold {{ $showVoided ? 'text-slate-400 line-through' : 'text-slate-900' }}">
                                        <x-money :value="$item->total_bayar" />
                                        @if ($showVoided) <div class="no-underline">@include('partials.voided-note', ['item' => $item])</div> @endif
                                    </td>
                                    <td class="text-right">
                                        <div class="inline-flex items-center gap-0.5">
                                            <a href="{{ route('pengurus.angsuran.receipt', $item->id_angsuran) }}" target="_blank" rel="noopener" class="btn-icon" title="Cetak nota {{ $item->id_angsuran }}">
                                                <x-icon name="printer" class="h-4 w-4" /><span class="sr-only">Cetak nota</span>
                                            </a>
                                            @if (! $showVoided && (int) ($angsuranTerakhir[$item->id_pinjam] ?? 0) === (int) $item->angsuran_ke)
                                                <button type="button" class="btn-icon hover:bg-rose-50 hover:text-rose-700" title="Batalkan angsuran {{ $item->id_angsuran }}"
                                                        @click="target = @js(['id' => $item->id_angsuran, 'label' => 'ke-'.$item->angsuran_ke.' '.$item->id_pinjam.' · '.($item->anggota->nama ?? '').' · '.\App\Support\Format::rupiah($item->total_bayar)]); $dispatch('open-modal', 'batal-angsuran')">
                                                    <x-icon name="trash" class="h-4 w-4" /><span class="sr-only">Batalkan</span>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $angsuran->links() }}</div>
            @endif

            @unless ($showVoided)
                <p class="border-t border-slate-200 px-4 py-3 text-xs text-slate-500 sm:px-5">Angsuran dihitung otomatis. Bila salah pinjaman atau tercatat ganda, batalkan angsuran terakhir pinjaman tersebut lalu catat ulang. Tombol batal hanya muncul pada angsuran terakhir tiap pinjaman.</p>
            @endunless

            <x-reason-modal name="batal-angsuran" title="Batalkan angsuran" :action="route('pengurus.angsuran.destroy', '__ID__')" confirm="Batalkan angsuran">
                <p>Angsuran <span class="font-medium text-slate-900" x-text="target?.label"></span> akan dibatalkan. Sisa pokok pinjaman dikembalikan, status lunas dibuka kembali bila perlu, dan jurnalnya dibalik otomatis.</p>
            </x-reason-modal>
        </x-panel>
    </div>
</x-layouts.app>
