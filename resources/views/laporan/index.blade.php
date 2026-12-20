@php
    use App\Support\Format;
    use App\Support\Navigation as Nav;
    $groups = [
        'Operasional' => [
            ['Data anggota', 'Daftar anggota beserta status, total simpanan, dan sisa pinjaman.', 'users', Nav::route('laporan.anggota')],
            ['Simpanan', 'Setoran per periode, dipisah menurut jenis simpanan.', 'wallet', Nav::route('laporan.simpanan')],
            ['Pinjaman', 'Pengajuan, pencairan, dan sisa pokok per periode dan status.', 'banknote', Nav::route('laporan.pinjaman')],
            ['Angsuran', 'Penerimaan pokok, bunga, dan denda per periode.', 'receipt', Nav::route('laporan.angsuran')],
            ['Rekening koran anggota', 'Mutasi simpanan dan pinjaman satu anggota, siap diserahkan.', 'file-spreadsheet', Nav::route('rekening-koran')],
        ],
        'Keuangan' => [
            ['Jurnal umum', 'Seluruh entri jurnal otomatis, manual, dan pembalik.', 'book-open', Nav::route('jurnal')],
            ['Buku besar', 'Mutasi dan saldo berjalan per akun per bulan.', 'book', Nav::route('buku-besar')],
        ],
    ];
    // Fitur opsional (config/koperasi.php): hanya tampil bila diaktifkan.
    if (Nav::enabled('neraca_saldo')) {
        $groups['Keuangan'][] = ['Neraca saldo', 'Saldo seluruh akun per tanggal.', 'scale', Nav::route('neraca-saldo')];
    }
    if (Nav::enabled('laba_rugi')) {
        $groups['Keuangan'][] = ['Laba rugi (SHU)', 'Pendapatan dikurangi beban dalam periode.', 'chart', Nav::route('laba-rugi')];
    }
@endphp

<x-layouts.app title="Pusat laporan" :breadcrumbs="['Laporan' => null]">
    <x-page-header title="Pusat laporan" description="Semua laporan bisa difilter, dicetak, dan diunduh sebagai Excel, CSV, atau PDF." />

    <x-stat-group class="mb-6">
        <x-stat label="Anggota aktif" :value="number_format($portfolio['anggota_aktif'], 0, ',', '.')" :hint="$portfolio['anggota_total'].' anggota terdaftar'" />
        <x-stat label="Saldo simpanan" :value="Format::rupiah($portfolio['saldo_simpanan'])" />
        <x-stat label="Sisa pokok pinjaman" :value="Format::rupiah($portfolio['outstanding'])" :hint="$portfolio['pinjaman_berjalan'].' pinjaman berjalan'" />
        <x-stat label="Pinjaman lunas" :value="number_format($portfolio['pinjaman_lunas'], 0, ',', '.')" />
    </x-stat-group>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach ($groups as $label => $reports)
            <x-panel :title="'Laporan '.strtolower($label)" :padded="false">
                <ul class="divide-y divide-slate-100">
                    @foreach ($reports as [$title, $description, $icon, $url])
                        <li>
                            <a href="{{ $url }}" class="group flex items-center gap-4 px-4 py-3.5 transition-colors hover:bg-slate-50 sm:px-5">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-700"><x-icon :name="$icon" class="h-[18px] w-[18px]" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-medium text-slate-900">{{ $title }}</span>
                                    <span class="block text-sm text-slate-500">{{ $description }}</span>
                                </span>
                                <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-slate-300 group-hover:text-slate-500" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endforeach
    </div>
</x-layouts.app>
