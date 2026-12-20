@php
    use App\Support\Format;
    $jam = now()->hour;
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $lancar = max(0, $portfolio['pinjaman_berjalan'] - $terlambat->count());
@endphp

<x-layouts.app title="Dashboard" :breadcrumbs="['Dashboard' => null]">
    <x-page-header :title="$salam.', '.(auth()->user()->name ?? auth()->user()->username)" description="Pantau kesehatan simpan pinjam dan putuskan pengajuan pinjaman.">
        <x-slot:actions>
            <a href="{{ route('ketua.laporan.index') }}" class="btn btn-secondary"><x-icon name="file-text" class="h-4 w-4" /> Pusat laporan</a>
        </x-slot:actions>
    </x-page-header>

    @if ($menungguPersetujuan->isNotEmpty())
        <x-panel :title="'Menunggu keputusan Anda ('.$portfolio['pengajuan_menunggu'].')'" subtitle="Diurutkan dari pengajuan paling lama." :padded="false" class="mb-6 border-amber-300 ring-1 ring-amber-200">
            <x-slot:actions>
                <a href="{{ route('ketua.approval.index') }}" class="link text-sm">Lihat semua</a>
            </x-slot:actions>
            <ul class="divide-y divide-slate-100">
                @foreach ($menungguPersetujuan as $item)
                    <li class="flex flex-col gap-3 px-4 py-3 sm:px-5 lg:flex-row lg:items-center">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-slate-900">{{ $item->anggota->nama ?? $item->id_anggota }}
                                <span class="ml-1 font-mono text-xs font-normal text-slate-500">{{ $item->id_pinjam }}</span></p>
                            <p class="text-sm text-slate-500">Diajukan {{ $item->created_at?->diffForHumans() }}</p>
                        </div>
                        <dl class="grid grid-cols-3 gap-4 text-sm lg:w-[26rem]">
                            <div><dt class="text-xs text-slate-500">Pokok</dt><dd class="num font-medium text-slate-900">{{ Format::rupiah($item->jumlah_pinjam) }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Tenor · bunga</dt><dd class="num">{{ $item->tenor }} bln · {{ Format::percent($item->bunga_rate) }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Angsuran/bln</dt><dd class="num">{{ Format::rupiah($item->monthlyInstallment()) }}</dd></div>
                        </dl>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('ketua.pinjaman.show', $item->id_pinjam) }}" class="btn btn-ghost btn-sm">Detail</a>
                            @include('partials.approval-actions', ['pinjaman' => $item, 'size' => 'sm'])
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @else
        <div class="mb-6 flex items-center gap-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="check-circle" class="h-4 w-4 text-emerald-600" /> Tidak ada pengajuan pinjaman yang menunggu keputusan.
        </div>
    @endif

    <x-stat-group class="mb-6">
        <x-stat label="Saldo simpanan anggota" icon="wallet" :value="Format::rupiah($portfolio['saldo_simpanan'])" :href="route('ketua.simpanan.index')" />
        <x-stat label="Sisa pokok pinjaman" icon="banknote" :value="Format::rupiah($portfolio['outstanding'])" :hint="$portfolio['pinjaman_berjalan'].' pinjaman berjalan'" :href="route('ketua.pinjaman.index', ['status' => 'Berjalan'])" />
        @if ($shu)
            <x-stat label="SHU tahun berjalan" icon="chart" :value="Format::rupiah($shu['shu_bersih'])" :tone="$shu['shu_bersih'] < 0 ? 'danger' : 'brand'"
                    :hint="'Pendapatan '.Format::rupiah($shu['total_pendapatan']).' · beban '.Format::rupiah($shu['total_beban'])" :href="route('ketua.laba-rugi')" />
        @else
            <x-stat label="Angsuran diterima bulan ini" icon="receipt" :value="Format::rupiah($angsuranBulanIni)"
                    :hint="$jumlahAngsuranBulanIni.' pembayaran · '.now()->translatedFormat('F Y')" :href="route('ketua.angsuran.index')" />
        @endif
        <x-stat label="Anggota aktif" icon="users" :value="number_format($portfolio['anggota_aktif'], 0, ',', '.')" :hint="'+'.$portfolio['anggota_baru_bulan_ini'].' bulan ini · '.$portfolio['anggota_total'].' terdaftar'" :href="route('ketua.anggota.index')" />
    </x-stat-group>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-panel title="Arus kas enam bulan" class="xl:col-span-2">
            @include('partials.cashflow-chart', ['cashflow' => $cashflow])
        </x-panel>

        <x-panel title="Kualitas pinjaman" subtitle="Status pinjaman berjalan terhadap jadwal angsuran." :padded="false">
            <div class="px-4 py-4 sm:px-5">
                @php $total = max(1, $portfolio['pinjaman_berjalan']); @endphp
                <div class="flex h-2.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="{{ $lancar }} lancar, {{ $terlambat->count() }} terlambat">
                    <div class="bg-brand-600" style="width: {{ round($lancar / $total * 100, 1) }}%"></div>
                    <div class="bg-rose-500" style="width: {{ round($terlambat->count() / $total * 100, 1) }}%"></div>
                </div>
                <dl class="mt-4 grid grid-cols-3 gap-3 text-sm">
                    <div><dt class="flex items-center gap-1.5 text-xs text-slate-500"><span class="h-2 w-2 rounded-full bg-brand-600"></span>Lancar</dt><dd class="mt-0.5 text-lg font-semibold num">{{ $lancar }}</dd></div>
                    <div><dt class="flex items-center gap-1.5 text-xs text-slate-500"><span class="h-2 w-2 rounded-full bg-rose-500"></span>Terlambat</dt><dd class="mt-0.5 text-lg font-semibold num text-rose-700">{{ $terlambat->count() }}</dd></div>
                    <div><dt class="flex items-center gap-1.5 text-xs text-slate-500"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Lunas</dt><dd class="mt-0.5 text-lg font-semibold num">{{ $portfolio['pinjaman_lunas'] }}</dd></div>
                </dl>
            </div>
            <div class="border-t border-slate-100 px-4 py-3 sm:px-5">
                <p class="text-sm font-medium text-slate-900">Angsuran terlambat</p>
                <ul class="mt-2 space-y-2">
                    @forelse ($terlambat->take(5) as $item)
                        <li class="flex items-center justify-between gap-3 text-sm">
                            <a href="{{ route('ketua.pinjaman.show', $item->id_pinjam) }}" class="min-w-0 hover:underline">
                                <p class="truncate text-slate-700">{{ $item->anggota?->nama }}</p>
                                <p class="col-id">{{ $item->id_pinjam }}</p>
                            </a>
                            <span class="shrink-0 text-xs font-medium text-rose-700">{{ (int) $item->jatuh_tempo_berikutnya->diffInDays(today()) }} hari</span>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">Semua pinjaman berjalan sesuai jadwal.</li>
                    @endforelse
                </ul>
            </div>
        </x-panel>
    </div>

    <div class="mt-6 grid grid-cols-1 items-start gap-6 xl:grid-cols-3">
        <x-panel title="Transaksi terbaru" :padded="false" class="xl:col-span-2">
            @include('partials.recent-transactions', ['rows' => $transaksiTerbaru])
        </x-panel>

        <x-panel title="Koreksi transaksi" :subtitle="$jumlahKoreksi30Hari.' koreksi dalam 30 hari terakhir'" :padded="false">
            <ul class="divide-y divide-slate-100">
                @forelse ($koreksiTerbaru as $item)
                    <li class="px-4 py-3 sm:px-5">
                        <p class="text-sm text-slate-800">{{ \Illuminate\Support\Str::limit($item->keterangan, 110) }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $item->creator->name ?? $item->created_by ?? 'sistem' }} · {{ $item->created_at?->translatedFormat('d M Y H:i') }}</p>
                    </li>
                @empty
                    <li class="px-4 py-3 text-sm text-slate-500 sm:px-5">Belum ada koreksi atau pembatalan transaksi.</li>
                @endforelse
            </ul>
            <x-slot:footer>
                <a href="{{ route('ketua.laporan.jurnal', ['tipe' => 'Reversal']) }}" class="link inline-flex items-center gap-1 text-sm">Semua jurnal pembalik <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </x-slot:footer>
        </x-panel>
    </div>
</x-layouts.app>
