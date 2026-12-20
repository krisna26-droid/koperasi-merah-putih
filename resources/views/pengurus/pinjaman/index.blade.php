@php
    $defaultRate = (float) $cooperativeSettings->default_loan_interest_rate;
@endphp

<x-layouts.app title="Pinjaman" :breadcrumbs="['Operasional' => null, 'Pinjaman' => null]">
    <x-page-header title="Pinjaman anggota" description="Ajukan pinjaman untuk anggota aktif. Pengajuan diteruskan ke Ketua; dana dicatat cair dan dijurnal saat Ketua menyetujui.">
        <x-slot:actions>
            <x-export-buttons report="pinjaman" :print="false" />
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[340px_minmax(0,1fr)] 2xl:grid-cols-[380px_minmax(0,1fr)]">
        <div class="xl:sticky xl:top-20 xl:self-start">
            <x-panel title="Ajukan pinjaman" subtitle="Bunga flat per bulan dari pokok pinjaman." id="form-pinjaman">
                @if ($anggotaList->isEmpty())
                    <x-empty-state icon="users" title="Tidak ada anggota yang bisa mengajukan" description="Semua anggota aktif sedang memiliki pinjaman berjalan atau pengajuan yang belum diputuskan." class="py-6" />
                @else
                    <form method="POST" action="{{ route('pengurus.pinjaman.store') }}" class="space-y-4"
                          x-data="{
                              jumlah: @js(old('jumlah_pinjam', '')),
                              tenor: @js(old('tenor', 12)),
                              rate: @js(old('bunga_rate', $defaultRate)),
                              loading: false,
                              get pokok() { return this.jumlah > 0 && this.tenor > 0 ? this.jumlah / this.tenor : 0 },
                              get bunga() { return this.jumlah > 0 ? this.jumlah * (this.rate || 0) / 100 : 0 },
                          }" @submit="loading = true">
                        @csrf
                        <x-field label="Anggota" name="id_anggota" required hint="Hanya anggota aktif tanpa pinjaman berjalan atau pengajuan tertunda.">
                            <x-member-select :options="$anggotaList" :selected="old('id_anggota')" />
                        </x-field>

                        <x-field label="Jumlah pinjaman" name="jumlah_pinjam" required hint="Minimal Rp 100.000.">
                            <div class="relative">
                                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">Rp</span>
                                <input id="jumlah_pinjam" name="jumlah_pinjam" type="number" inputmode="numeric" min="100000" step="50000" x-model.number="jumlah" required
                                       class="form-control pl-9 num @error('jumlah_pinjam') is-invalid @enderror" placeholder="0">
                            </div>
                        </x-field>

                        <div class="grid grid-cols-2 gap-3">
                            <x-field label="Tenor" name="tenor" required>
                                <div class="relative">
                                    <input id="tenor" name="tenor" type="number" min="1" max="60" x-model.number="tenor" required class="form-control pr-14 num @error('tenor') is-invalid @enderror">
                                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">bulan</span>
                                </div>
                            </x-field>
                            <x-field label="Bunga" name="bunga_rate" required>
                                <div class="relative">
                                    <input id="bunga_rate" name="bunga_rate" type="number" min="0" max="100" step="0.01" x-model.number="rate" required class="form-control pr-14 num @error('bunga_rate') is-invalid @enderror">
                                    <span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm text-slate-500">%/bln</span>
                                </div>
                            </x-field>
                        </div>
                        <p class="-mt-2 text-xs text-slate-500">Bunga default {{ \App\Support\Format::percent($defaultRate) }} per bulan, diatur di Pengaturan Sistem.</p>

                        <dl class="space-y-1.5 rounded-md border border-slate-200 bg-slate-50 px-3 py-3 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Pokok per bulan</dt><dd class="num" x-text="rupiah(pokok)"></dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Bunga per bulan</dt><dd class="num" x-text="rupiah(bunga)"></dd></div>
                            <div class="flex justify-between border-t border-slate-200 pt-1.5 font-semibold text-slate-900"><dt>Angsuran per bulan</dt><dd class="num" x-text="rupiah(pokok + bunga)"></dd></div>
                            <div class="flex justify-between text-xs text-slate-500"><dt>Total bunga selama tenor</dt><dd class="num" x-text="rupiah(bunga * (tenor || 0))"></dd></div>
                        </dl>

                        <button type="submit" class="btn btn-primary w-full" :disabled="loading">
                            <x-icon name="arrow-right" class="h-4 w-4" />
                            <span x-text="loading ? 'Mengirim…' : 'Kirim ke Ketua'">Kirim ke Ketua</span>
                        </button>
                    </form>
                @endif
            </x-panel>
        </div>

        <x-panel :padded="false" x-data="{ target: null }">
            <div class="border-b border-slate-200 pt-1">
                @include('partials.status-tabs', [
                    'statuses' => ['Pengajuan' => 'Menunggu', 'Berjalan' => 'Berjalan', 'Lunas' => 'Lunas', 'Ditolak' => 'Ditolak', 'Dibatalkan' => 'Dibatalkan'],
                    'counts' => $jumlahPerStatus,
                ])
            </div>
            <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
                <x-search-filter placeholder="No. pinjaman, ID atau nama anggota">
                    @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
                </x-search-filter>
            </div>

            @if ($pinjaman->isEmpty())
                <x-empty-state icon="banknote" title="Tidak ada pinjaman" description="Belum ada pinjaman yang cocok dengan filter ini." />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No. pinjaman</th>
                                <th>Anggota</th>
                                <th class="text-right">Pokok · angsuran/bln</th>
                                <th class="text-right">Sisa pokok</th>
                                <th>Status</th>
                                <th class="text-right"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pinjaman as $item)
                                <tr>
                                    <td>
                                        <p class="col-id">{{ $item->id_pinjam }}</p>
                                        <p class="text-xs text-slate-500">{{ $item->created_at?->translatedFormat('d M Y') }}</p>
                                    </td>
                                    <td class="min-w-[11rem]">
                                        <p class="font-medium text-slate-900">{{ $item->anggota->nama ?? '-' }}</p>
                                        <p class="col-id">{{ $item->id_anggota }}</p>
                                    </td>
                                    <td class="col-num">
                                        <x-money :value="$item->jumlah_pinjam" class="font-medium text-slate-900" />
                                        <p class="text-xs text-slate-500">{{ \App\Support\Format::rupiah($item->monthlyInstallment()) }}/bln · {{ $item->tenor }} bln · {{ \App\Support\Format::percent($item->bunga_rate) }}</p>
                                    </td>
                                    <td class="col-num"><x-money :value="$item->status === 'Berjalan' ? $item->sisa_tagihan : 0" muted /></td>
                                    <td>
                                        @if ($item->trashed())
                                            <span class="badge badge-danger">Dibatalkan</span>
                                            @include('partials.voided-note', ['item' => $item])
                                        @else
                                            <x-status-badge :status="$item->status" />
                                            @if ($item->approver && in_array($item->status, ['Berjalan', 'Lunas', 'Ditolak'], true))
                                                <p class="mt-1 text-xs text-slate-500">oleh {{ $item->approver->name }}</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="text-right">
                                        <div class="inline-flex items-center gap-0.5">
                                            <a href="{{ route('pengurus.pinjaman.receipt', $item->id_pinjam) }}" target="_blank" rel="noopener" class="btn-icon" title="Cetak bukti {{ $item->id_pinjam }}">
                                                <x-icon name="printer" class="h-4 w-4" /><span class="sr-only">Cetak bukti</span>
                                            </a>
                                            @if (! $item->trashed() && $item->status === 'Pengajuan')
                                                <a href="{{ route('pengurus.pinjaman.edit', $item->id_pinjam) }}" class="btn-icon" title="Ubah pengajuan {{ $item->id_pinjam }}">
                                                    <x-icon name="pencil" class="h-4 w-4" /><span class="sr-only">Ubah</span>
                                                </a>
                                                <button type="button" class="btn-icon hover:bg-rose-50 hover:text-rose-700" title="Batalkan pengajuan {{ $item->id_pinjam }}"
                                                        @click="target = @js(['id' => $item->id_pinjam, 'label' => $item->id_pinjam.' · '.($item->anggota->nama ?? '').' · '.\App\Support\Format::rupiah($item->jumlah_pinjam)]); $dispatch('open-modal', 'batal-pinjaman')">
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
                <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $pinjaman->links() }}</div>
            @endif

            <p class="border-t border-slate-200 px-4 py-3 text-xs text-slate-500 sm:px-5">
                Pengajuan yang belum diputuskan dapat diubah atau dibatalkan di sini. Pinjaman yang sudah dicairkan dikoreksi oleh Ketua (batalkan pencairan) selama belum ada angsuran; angsuran yang salah dibatalkan dari halaman Angsuran.
            </p>

            <x-reason-modal name="batal-pinjaman" title="Batalkan pengajuan" :action="route('pengurus.pinjaman.destroy', '__ID__')" confirm="Batalkan pengajuan">
                <p>Pengajuan <span class="font-medium text-slate-900" x-text="target?.label"></span> akan dibatalkan dan hilang dari antrean persetujuan Ketua.</p>
            </x-reason-modal>
        </x-panel>
    </div>
</x-layouts.app>
