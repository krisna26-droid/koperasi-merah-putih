@php
    use App\Support\Format;
    use App\Support\Navigation;
    $isKetua = auth()->user()->isKetua();
    $hasFilter = collect(request()->only(['search', 'kode_akun', 'tipe', 'start_date', 'end_date']))->filter()->isNotEmpty();
@endphp

<x-layouts.app title="Jurnal umum" :breadcrumbs="['Akuntansi' => null, 'Jurnal umum' => null]">
    <x-page-header class="print:hidden" title="Jurnal umum" description="Semua transaksi tercatat berpasangan. Jurnal manual dikoreksi di sini; jurnal otomatis dikoreksi lewat menu transaksinya. Koreksi selalu membuat jurnal pembalik, tidak menghapus data.">
        <x-slot:actions>
            <x-export-buttons report="jurnal" />
            @if ($canManage)
                <a href="{{ route('pengurus.jurnal.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Jurnal manual</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-cooperative-print-brand title="Jurnal Umum" />

    <x-stat-group cols="3" class="mb-6 no-print">
        <x-stat label="Jurnal bulan ini" icon="book-open" :value="number_format($summary['jurnal_bulan_ini'], 0, ',', '.').' entri'" :hint="now()->translatedFormat('F Y')" />
        <x-stat label="Total debit seluruh periode" icon="arrow-in" :value="Format::rupiah($summary['total_debit'])" />
        <x-stat label="Total kredit seluruh periode" icon="arrow-out" :value="Format::rupiah($summary['total_kredit'])"
                :tone="$summary['seimbang'] ? 'default' : 'danger'"
                :hint="$summary['seimbang'] ? 'Debit dan kredit seimbang' : 'Tidak seimbang, periksa jurnal'" />
    </x-stat-group>

    <x-panel :padded="false" x-data="{ target: null }">
        <x-filter-form :active="$hasFilter" class="border-b border-slate-200">
        <div class="grid w-full grid-cols-1 gap-3 px-4 pb-3 sm:grid-cols-2 sm:px-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1.2fr)_minmax(0,0.8fr)_auto_auto_auto] lg:items-end lg:pt-3">
            <div>
                <label for="search" class="form-label">Cari</label>
                <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="No. jurnal, referensi, keterangan" class="form-control">
            </div>
            <div>
                <label for="kode_akun" class="form-label">Akun</label>
                <select id="kode_akun" name="kode_akun" class="form-control">
                    <option value="">Semua akun</option>
                    @foreach ($daftarAkun as $akun)
                        <option value="{{ $akun->kode_akun }}" @selected(request('kode_akun') === $akun->kode_akun)>{{ $akun->kode_akun }} · {{ $akun->nama_akun }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tipe" class="form-label">Sumber</label>
                <select id="tipe" name="tipe" class="form-control">
                    <option value="">Semua</option>
                    @foreach ($tipeList ?? [] as $tipe)
                        <option value="{{ $tipe }}" @selected(request('tipe') === $tipe)>{{ $tipe === 'Reversal' ? 'Pembalik' : $tipe }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="start_date" class="form-label">Dari</label>
                <input id="start_date" type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
            </div>
            <div>
                <label for="end_date" class="form-label">Sampai</label>
                <input id="end_date" type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-secondary">Terapkan</button>
                @if ($hasFilter)<a href="{{ url()->current() }}" class="btn btn-ghost">Reset</a>@endif
            </div>
        </div>
        </x-filter-form>

        @if ($jurnal->isEmpty())
            <x-empty-state icon="book-open" title="Tidak ada jurnal" :description="$hasFilter ? 'Tidak ada jurnal yang cocok dengan filter.' : 'Jurnal terbentuk otomatis dari transaksi simpanan, pinjaman, dan angsuran.'" />
        @else
            <div class="table-wrap">
                <table class="data-table min-w-[760px]">
                    <thead>
                        <tr>
                            <th class="w-28">Tanggal</th>
                            <th>Akun / keterangan</th>
                            <th class="text-right">Debit</th>
                            <th class="text-right">Kredit</th>
                            @if ($canManage)<th class="w-12 no-print"><span class="sr-only">Aksi</span></th>@endif
                        </tr>
                    </thead>
                    @foreach ($jurnal as $entry)
                        @php
                            $isManual = $entry->tipe_transaksi === 'Manual';
                            $canReverse = $canManage && $isManual && ! $entry->is_reversal;
                            $sourceRoute = ['Simpanan' => 'pengurus.simpanan.index', 'Pinjaman' => 'pengurus.pinjaman.index', 'Angsuran' => 'pengurus.angsuran.index'][$entry->tipe_transaksi] ?? null;
                        @endphp
                        <tbody class="border-t-2 border-slate-200 first-of-type:border-t-0">
                            <tr class="bg-slate-50/70 hover:bg-slate-50/70">
                                <td class="whitespace-nowrap">
                                    <p class="font-medium text-slate-900">{{ $entry->tanggal?->translatedFormat('d M Y') }}</p>
                                    <p class="col-id">{{ $entry->id_jurnal }}</p>
                                </td>
                                <td colspan="3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge :status="$entry->tipe_transaksi" />
                                        @if ($entry->is_reversal)<span class="badge badge-danger">Sudah dibalik</span>@endif
                                        @if ($entry->id_referensi)<span class="col-id">Ref {{ $entry->id_referensi }}</span>@endif
                                    </div>
                                    <p class="mt-1 text-slate-700">{{ $entry->keterangan }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">Dicatat oleh {{ $entry->creator?->name ?? $entry->created_by ?? 'sistem' }}</p>
                                </td>
                                @if ($canManage)
                                    <td class="text-right no-print">
                                        <div class="inline-flex items-center gap-0.5">
                                            @if ($canReverse)
                                                <a href="{{ route('pengurus.jurnal.edit', $entry->id_jurnal) }}" class="btn-icon" title="Koreksi jurnal {{ $entry->id_jurnal }}">
                                                    <x-icon name="pencil" class="h-4 w-4" /><span class="sr-only">Koreksi jurnal</span>
                                                </a>
                                                <button type="button" class="btn-icon hover:bg-rose-50 hover:text-rose-700" title="Batalkan (balik) jurnal {{ $entry->id_jurnal }}"
                                                        @click="target = @js(['id' => $entry->id_jurnal, 'keterangan' => $entry->keterangan]); $dispatch('open-modal', 'reversal')">
                                                    <x-icon name="rotate-ccw" class="h-4 w-4" /><span class="sr-only">Balik jurnal</span>
                                                </button>
                                            @elseif ($canManage && $sourceRoute && ! $entry->is_reversal && $entry->id_referensi)
                                                <a href="{{ route($sourceRoute, ['search' => $entry->id_referensi]) }}" class="btn-icon" title="Koreksi lewat menu {{ $entry->tipe_transaksi }}">
                                                    <x-icon name="external" class="h-4 w-4" /><span class="sr-only">Buka transaksi sumber</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                            @foreach ($entry->details as $line)
                                <tr>
                                    <td></td>
                                    <td>
                                        <span @class(['font-mono text-xs text-slate-500', 'ml-8' => $line->posisi === 'Kredit'])>{{ $line->kode_akun }}</span>
                                        <span class="ml-1.5 text-slate-800">{{ $line->coa->nama_akun ?? 'Akun tidak dikenal' }}</span>
                                    </td>
                                    <td class="col-num">{{ $line->posisi === 'Debit' ? Format::rupiah($line->nominal) : '' }}</td>
                                    <td class="col-num">{{ $line->posisi === 'Kredit' ? Format::rupiah($line->nominal) : '' }}</td>
                                    @if ($canManage)<td class="no-print"></td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5 no-print">{{ $jurnal->links() }}</div>
        @endif

        @if ($canManage)
            <x-modal name="reversal" title="Batalkan jurnal manual" maxWidth="md">
                <form method="POST" :action="target ? @js(route('pengurus.jurnal.reversal', '__ID__')).replace('__ID__', target.id) : '#'" class="space-y-4 px-5 py-4">
                    @csrf
                    <p class="text-sm text-slate-600">
                        Jurnal <span class="font-mono font-medium text-slate-900" x-text="target?.id"></span> akan ditandai sudah dibalik dan sistem membuat jurnal baru dengan posisi debit dan kredit yang ditukar. Data tidak dihapus.
                    </p>
                    <x-field label="Alasan pembalikan" name="alasan" required hint="Tercatat di keterangan jurnal pembalik.">
                        <textarea id="alasan" name="alasan" rows="3" minlength="5" maxlength="200" required class="form-control" placeholder="Contoh: salah input nominal setoran"></textarea>
                    </x-field>
                    <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                        <button type="button" class="btn btn-secondary" @click="$dispatch('close-modal', 'reversal')">Batal</button>
                        <button type="submit" class="btn btn-danger"><x-icon name="rotate-ccw" class="h-4 w-4" /> Balik jurnal</button>
                    </div>
                </form>
            </x-modal>
        @endif
    </x-panel>
</x-layouts.app>
