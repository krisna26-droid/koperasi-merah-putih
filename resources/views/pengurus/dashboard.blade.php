@php
    $jam = now()->hour;
    $salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
    $kasMasukHariIni = $hariIni['simpanan'] + $hariIni['angsuran'];
@endphp

<x-layouts.app title="Dashboard" :breadcrumbs="['Dashboard' => null]">
    <x-page-header :title="$salam.', '.(auth()->user()->name ?? auth()->user()->username)" description="Ringkasan kas dan tindak lanjut operasional hari ini.">
        <x-slot:actions>
            <a href="{{ route('pengurus.simpanan.index') }}#form-setoran" class="btn btn-secondary"><x-icon name="wallet" class="h-4 w-4" /> Catat setoran</a>
            <a href="{{ route('pengurus.angsuran.index') }}#form-angsuran" class="btn btn-secondary"><x-icon name="receipt" class="h-4 w-4" /> Bayar angsuran</a>
            <a href="{{ route('pengurus.pinjaman.index') }}#form-pinjaman" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Ajukan pinjaman</a>
        </x-slot:actions>
    </x-page-header>

    <x-stat-group class="mb-6">
        <x-stat label="Kas masuk hari ini" icon="arrow-in" :value="\App\Support\Format::rupiah($kasMasukHariIni)"
                :hint="$hariIni['transaksi'].' transaksi · simpanan '.\App\Support\Format::rupiah($hariIni['simpanan'])" />
        <x-stat label="Anggota aktif" icon="users" :value="number_format($portfolio['anggota_aktif'], 0, ',', '.')"
                :hint="'+'.$portfolio['anggota_baru_bulan_ini'].' bergabung bulan ini · '.$portfolio['anggota_total'].' terdaftar'"
                :href="route('pengurus.anggota.index')" />
        <x-stat label="Pinjaman berjalan" icon="banknote" :value="$portfolio['pinjaman_berjalan'].' pinjaman'"
                :hint="'Sisa pokok '.\App\Support\Format::rupiah($portfolio['outstanding'])" :href="route('pengurus.pinjaman.index', ['status' => 'Berjalan'])" />
        <x-stat label="Menunggu keputusan Ketua" icon="clock" :value="$portfolio['pengajuan_menunggu'].' pengajuan'"
                :tone="$portfolio['pengajuan_menunggu'] > 0 ? 'warning' : 'default'" hint="Diajukan oleh pengurus"
                :href="route('pengurus.pinjaman.index', ['status' => 'Pengajuan'])" />
    </x-stat-group>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <x-panel title="Arus kas enam bulan" subtitle="Uang masuk dari simpanan dan angsuran dibandingkan pinjaman yang dicairkan." class="xl:col-span-2">
            @include('partials.cashflow-chart', ['cashflow' => $cashflow])
        </x-panel>

        <x-panel title="Perlu ditindaklanjuti" :padded="false">
            <div class="divide-y divide-slate-100">
                <div class="px-4 py-3 sm:px-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-900">Angsuran terlambat</p>
                        <span @class(['badge', 'badge-danger' => $terlambat->isNotEmpty(), 'badge-neutral' => $terlambat->isEmpty()])>{{ $terlambat->count() }}</span>
                    </div>
                    <ul class="mt-2 space-y-2">
                        @forelse ($terlambat->take(4) as $item)
                            <li class="flex items-center justify-between gap-3 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate text-slate-700">{{ $item->anggota?->nama }}</p>
                                    <p class="col-id">{{ $item->id_pinjam }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-medium text-rose-700">{{ (int) $item->jatuh_tempo_berikutnya->diffInDays(today()) }} hari</span>
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Tidak ada angsuran yang lewat jatuh tempo.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="px-4 py-3 sm:px-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-900">Jatuh tempo 7 hari ke depan</p>
                        <span class="badge badge-neutral">{{ $jatuhTempoDekat->count() }}</span>
                    </div>
                    <ul class="mt-2 space-y-2">
                        @forelse ($jatuhTempoDekat->take(4) as $item)
                            <li class="flex items-center justify-between gap-3 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate text-slate-700">{{ $item->anggota?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->jatuh_tempo_berikutnya->translatedFormat('d M Y') }}</p>
                                </div>
                                <x-money :value="$item->monthlyInstallment()" class="shrink-0 text-xs text-slate-600" />
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Tidak ada jatuh tempo dalam seminggu.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="px-4 py-3 sm:px-5">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-900">Pengajuan menunggu Ketua</p>
                        <span @class(['badge', 'badge-warning' => $pengajuanMenunggu->isNotEmpty(), 'badge-neutral' => $pengajuanMenunggu->isEmpty()])>{{ $portfolio['pengajuan_menunggu'] }}</span>
                    </div>
                    <ul class="mt-2 space-y-2">
                        @forelse ($pengajuanMenunggu as $item)
                            <li class="flex items-center justify-between gap-3 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate text-slate-700">{{ $item->anggota?->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->created_at?->diffForHumans() }}</p>
                                </div>
                                <x-money :value="$item->jumlah_pinjam" class="shrink-0 text-xs text-slate-600" />
                            </li>
                        @empty
                            <li class="text-sm text-slate-500">Semua pengajuan sudah diputuskan.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
            <x-slot:footer>
                <a href="{{ route('pengurus.angsuran.index') }}" class="link inline-flex items-center gap-1 text-sm">Buka halaman angsuran <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </x-slot:footer>
        </x-panel>
    </div>

    <x-panel title="Transaksi terbaru" subtitle="Gabungan setoran simpanan, angsuran, dan pencairan pinjaman." :padded="false" class="mt-6">
        @include('partials.recent-transactions', ['rows' => $transaksiTerbaru])
    </x-panel>
</x-layouts.app>
