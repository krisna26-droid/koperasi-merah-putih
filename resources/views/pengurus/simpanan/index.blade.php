<x-layouts.app title="Simpanan" :breadcrumbs="['Operasional' => null, 'Simpanan' => null]">
    <x-page-header title="Simpanan anggota" description="Catat setoran simpanan pokok, wajib, dan sukarela. Setiap setoran langsung dijurnal: Kas (101) di debit dan akun simpanan di kredit.">
        <x-slot:actions>
            <x-export-buttons report="simpanan" :print="false" />
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[340px_minmax(0,1fr)] 2xl:grid-cols-[380px_minmax(0,1fr)]">
        <div class="space-y-4 xl:sticky xl:top-20 xl:self-start">
            <x-panel title="Catat setoran" subtitle="Hanya anggota berstatus Aktif yang dapat menyetor." id="form-setoran">
                <form method="POST" action="{{ route('pengurus.simpanan.store') }}" class="space-y-4" x-data="{ nominal: @js(old('nominal', '')), jenis: @js(old('jenis_simpanan', 'Wajib')), loading: false }" @submit="loading = true">
                    @csrf
                    <x-field label="Anggota" name="id_anggota" required>
                        <x-member-select :options="$anggotaList" :selected="old('id_anggota')" />
                    </x-field>

                    <fieldset>
                        <legend class="form-label">Jenis simpanan <span class="text-rose-600">*</span></legend>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (\App\Services\SavingsService::ACCOUNTS as $jenis => $akun)
                                <label class="cursor-pointer">
                                    <input type="radio" name="jenis_simpanan" value="{{ $jenis }}" x-model="jenis" class="peer sr-only">
                                    <span class="flex flex-col items-center rounded-md border border-slate-300 px-2 py-2 text-sm text-slate-700 transition peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-800 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500">
                                        <span class="font-medium">{{ $jenis }}</span>
                                        <span class="font-mono text-2xs text-slate-500">Akun {{ $akun }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('jenis_simpanan') <p class="form-error">{{ $message }}</p> @enderror
                    </fieldset>

                    <x-field label="Nominal setoran" name="nominal" required hint="Minimal Rp 1.000.">
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">Rp</span>
                            <input id="nominal" name="nominal" type="number" inputmode="numeric" min="1000" step="500" x-model="nominal" required
                                   class="form-control pl-9 num @error('nominal') is-invalid @enderror" placeholder="0">
                        </div>
                    </x-field>

                    <div class="rounded-md bg-slate-50 px-3 py-2.5 text-sm" x-show="nominal > 0" x-cloak>
                        <p class="text-slate-500">Jurnal yang akan dibuat</p>
                        <div class="mt-1 flex justify-between"><span>Kas (101)</span><span class="num" x-text="'D ' + rupiah(nominal)"></span></div>
                        <div class="flex justify-between"><span x-text="'Simpanan ' + jenis"></span><span class="num" x-text="'K ' + rupiah(nominal)"></span></div>
                    </div>

                    <button type="submit" class="btn btn-primary w-full" :disabled="loading">
                        <x-icon name="check" class="h-4 w-4" />
                        <span x-text="loading ? 'Menyimpan…' : 'Simpan setoran'">Simpan setoran</span>
                    </button>
                </form>
            </x-panel>

            <div class="panel grid grid-cols-2 divide-x divide-slate-200">
                <x-stat label="Setoran hari ini" :value="\App\Support\Format::rupiah($setoranHariIni)" />
                <x-stat label="Transaksi hari ini" :value="$jumlahHariIni" />
            </div>
        </div>

        <x-panel :title="$showVoided ? 'Setoran dibatalkan' : 'Riwayat setoran'" :padded="false" x-data="{ target: null }">
            <x-slot:actions>
                @if ($showVoided)
                    <a href="{{ route('pengurus.simpanan.index') }}" class="link text-sm">Kembali ke setoran aktif</a>
                @elseif ($jumlahDibatalkan > 0)
                    <a href="{{ route('pengurus.simpanan.index', ['tampil' => 'dibatalkan']) }}" class="text-sm text-slate-500 hover:text-slate-800">Lihat yang dibatalkan ({{ $jumlahDibatalkan }})</a>
                @endif
            </x-slot:actions>
            <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
                <x-search-filter placeholder="ID setoran, ID atau nama anggota">
                    @if ($showVoided)<input type="hidden" name="tampil" value="dibatalkan">@endif
                    <select name="jenis" class="form-control sm:w-40" aria-label="Jenis simpanan">
                        <option value="">Semua jenis</option>
                        @foreach (array_keys(\App\Services\SavingsService::ACCOUNTS) as $jenis)
                            <option value="{{ $jenis }}" @selected(request('jenis') === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </x-search-filter>
            </div>

            @if ($simpanan->isEmpty())
                <x-empty-state icon="wallet" title="Belum ada setoran" :description="request()->hasAny(['search', 'jenis']) ? 'Tidak ada setoran yang cocok dengan filter.' : 'Setoran yang dicatat akan tampil di sini.'" />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal / no. setoran</th>
                                <th>Anggota</th>
                                <th>Jenis</th>
                                <th class="text-right">Nominal</th>
                                <th class="text-right"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($simpanan as $item)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <p class="text-slate-700">{{ $item->created_at?->translatedFormat('d M Y, H:i') }}</p>
                                        <p class="col-id">{{ $item->id_simpanan }}</p>
                                    </td>
                                    <td class="min-w-[11rem]">
                                        <p class="font-medium text-slate-900">{{ $item->anggota->nama ?? '-' }}</p>
                                        <p class="col-id">{{ $item->id_anggota }}</p>
                                    </td>
                                    <td>
                                        <x-status-badge :status="$item->jenis_simpanan" />
                                        @if ($showVoided) @include('partials.voided-note', ['item' => $item]) @endif
                                    </td>
                                    <td class="col-num font-medium {{ $showVoided ? 'text-slate-400 line-through' : 'text-slate-900' }}"><x-money :value="$item->nominal" /></td>
                                    <td class="text-right">
                                        <div class="inline-flex items-center gap-0.5">
                                            <a href="{{ route('pengurus.simpanan.receipt', $item->id_simpanan) }}" target="_blank" rel="noopener" class="btn-icon" title="Cetak nota {{ $item->id_simpanan }}">
                                                <x-icon name="printer" class="h-4 w-4" /><span class="sr-only">Cetak nota</span>
                                            </a>
                                            @unless ($showVoided)
                                                <a href="{{ route('pengurus.simpanan.edit', $item->id_simpanan) }}" class="btn-icon" title="Koreksi setoran {{ $item->id_simpanan }}">
                                                    <x-icon name="pencil" class="h-4 w-4" /><span class="sr-only">Koreksi</span>
                                                </a>
                                                <button type="button" class="btn-icon hover:bg-rose-50 hover:text-rose-700" title="Batalkan setoran {{ $item->id_simpanan }}"
                                                        @click="target = @js(['id' => $item->id_simpanan, 'label' => $item->id_simpanan.' · '.($item->anggota->nama ?? '').' · '.\App\Support\Format::rupiah($item->nominal)]); $dispatch('open-modal', 'batal-simpanan')">
                                                    <x-icon name="trash" class="h-4 w-4" /><span class="sr-only">Batalkan</span>
                                                </button>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $simpanan->links() }}</div>
            @endif

            <x-reason-modal name="batal-simpanan" title="Batalkan setoran" :action="route('pengurus.simpanan.destroy', '__ID__')" confirm="Batalkan setoran">
                <p>Setoran <span class="font-medium text-slate-900" x-text="target?.label"></span> akan ditandai dibatalkan dan jurnalnya dibalik otomatis. Data tetap tersimpan sebagai jejak audit.</p>
                <p>Bila hanya nominal, jenis, atau anggotanya yang salah, gunakan tombol koreksi (ikon pensil).</p>
            </x-reason-modal>
        </x-panel>
    </div>
</x-layouts.app>
