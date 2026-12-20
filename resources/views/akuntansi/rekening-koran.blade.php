@php
    use App\Support\Format;
    $anggota = $statement['anggota'] ?? null;
@endphp

<x-layouts.app title="Rekening koran" :breadcrumbs="['Laporan' => null, 'Rekening koran' => null]">
    <x-page-header class="print:hidden" title="Rekening koran anggota" description="Mutasi simpanan dengan saldo berjalan, ditambah ringkasan pinjaman dan angsuran seorang anggota. Siap dicetak untuk diserahkan ke anggota.">
        <x-slot:actions>
            @if ($anggota)
                <button type="button" onclick="window.print()" class="btn btn-secondary"><x-icon name="printer" class="h-4 w-4" /> Cetak</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="panel mb-6 grid grid-cols-1 gap-3 px-4 py-3 sm:grid-cols-2 sm:px-5 lg:grid-cols-[minmax(0,1fr)_170px_170px_auto] lg:items-end no-print">
        <div class="sm:col-span-2 lg:col-span-1">
            <label for="id_anggota" class="form-label">Anggota</label>
            <x-member-select :options="$anggotaList" :selected="request('id_anggota')" :required="true" />
        </div>
        <div>
            <label for="start_date" class="form-label">Dari</label>
            <input id="start_date" type="date" name="start_date" value="{{ $startDate }}" class="form-control">
        </div>
        <div>
            <label for="end_date" class="form-label">Sampai</label>
            <input id="end_date" type="date" name="end_date" value="{{ $endDate }}" class="form-control">
        </div>
        <button type="submit" class="btn btn-primary">Tampilkan</button>
    </form>

    @if (! $anggota)
        <x-panel>
            <x-empty-state icon="file-spreadsheet" title="Pilih anggota" description="Pilih anggota dan periode untuk menampilkan rekening koran." />
        </x-panel>
    @else
        <x-cooperative-print-brand title="Rekening Koran Anggota" :period="Format::date($startDate, 'd F Y').' sampai '.Format::date($endDate, 'd F Y')" />

        <x-panel class="mb-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-50 text-sm font-semibold text-brand-700 no-print">{{ Format::initials($anggota->nama) }}</span>
                    <div>
                        <p class="text-base font-semibold text-slate-900">{{ $anggota->nama }}</p>
                        <p class="text-sm text-slate-500"><span class="font-mono">{{ $anggota->id_anggota }}</span> · {{ $anggota->alamat }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 text-sm">
                    <x-status-badge :status="$anggota->status" />
                    <span class="text-slate-500">Periode {{ Format::date($startDate) }} – {{ Format::date($endDate) }}</span>
                </div>
            </div>
        </x-panel>

        <x-stat-group class="mb-6">
            <x-stat label="Saldo simpanan awal" :value="Format::rupiah($statement['saldo_awal'])" />
            <x-stat label="Setoran dalam periode" :value="Format::rupiah($statement['total_setoran'])" :hint="$statement['mutasi']->count().' transaksi'" />
            <x-stat label="Saldo simpanan akhir" :value="Format::rupiah($statement['saldo_akhir'])" tone="brand"
                    :hint="collect($statement['saldo_per_jenis'])->map(fn ($v, $k) => $k.' '.Format::rupiah($v))->implode(' · ') ?: 'Belum ada simpanan'" />
            <x-stat label="Angsuran dibayar dalam periode" :value="Format::rupiah($statement['total_angsuran'])" :hint="$statement['angsuran']->count().' pembayaran'" />
        </x-stat-group>

        <x-panel title="Mutasi simpanan" :padded="false" class="mb-6">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Tanggal</th><th>Referensi</th><th>Keterangan</th><th class="text-right">Setoran</th><th class="text-right">Saldo</th></tr>
                    </thead>
                    <tbody>
                        <tr class="bg-slate-50/70"><td colspan="4" class="text-slate-500">Saldo awal per {{ Format::date($startDate) }}</td><td class="col-num font-medium">{{ Format::rupiah($statement['saldo_awal']) }}</td></tr>
                        @forelse ($statement['mutasi'] as $row)
                            <tr>
                                <td class="whitespace-nowrap">{{ Format::date($row['tanggal']) }}</td>
                                <td class="col-id">{{ $row['referensi'] }}</td>
                                <td>{{ $row['keterangan'] }}</td>
                                <td class="col-num text-emerald-700">+{{ Format::rupiah($row['nominal']) }}</td>
                                <td class="col-num font-medium text-slate-900">{{ Format::rupiah($row['saldo']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada setoran pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3">Saldo akhir per {{ Format::date($endDate) }}</td><td class="col-num">{{ Format::rupiah($statement['total_setoran']) }}</td><td class="col-num">{{ Format::rupiah($statement['saldo_akhir']) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </x-panel>

        <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
            <x-panel title="Pinjaman" subtitle="Seluruh riwayat pinjaman anggota." :padded="false">
                @if ($statement['pinjaman']->isEmpty())
                    <x-empty-state icon="banknote" title="Tidak ada pinjaman" class="py-8" />
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>No. pinjaman</th><th class="text-right">Pokok</th><th class="text-right">Sisa</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach ($statement['pinjaman'] as $p)
                                    <tr>
                                        <td><p class="col-id">{{ $p->id_pinjam }}</p><p class="text-xs text-slate-500">{{ Format::date($p->created_at) }} · {{ $p->angsuran_count }}/{{ $p->tenor }} angsuran</p></td>
                                        <td class="col-num">{{ Format::rupiah($p->jumlah_pinjam) }}</td>
                                        <td class="col-num">{{ $p->status === 'Berjalan' ? Format::rupiah($p->sisa_tagihan) : '–' }}</td>
                                        <td><x-status-badge :status="$p->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>

            <x-panel title="Angsuran dalam periode" :padded="false">
                @if ($statement['angsuran']->isEmpty())
                    <x-empty-state icon="receipt" title="Tidak ada pembayaran angsuran" class="py-8" />
                @else
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>Tanggal</th><th>Pinjaman</th><th class="text-right">Ke</th><th class="text-right">Dibayar</th></tr></thead>
                            <tbody>
                                @foreach ($statement['angsuran'] as $a)
                                    <tr>
                                        <td class="whitespace-nowrap">{{ Format::date($a->created_at) }}</td>
                                        <td class="col-id">{{ $a->id_pinjam }}</td>
                                        <td class="col-num">{{ $a->angsuran_ke }}</td>
                                        <td class="col-num">{{ Format::rupiah($a->total_bayar) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>
    @endif
</x-layouts.app>
