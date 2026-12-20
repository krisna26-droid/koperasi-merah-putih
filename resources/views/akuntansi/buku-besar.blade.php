@php
    use App\Support\Format;
    $periode = \Carbon\Carbon::create($year, $month, 1);
    $account = $ledger['account'] ?? null;
@endphp

<x-layouts.app title="Buku besar" :breadcrumbs="['Akuntansi' => null, 'Buku besar' => null]">
    <x-page-header class="print:hidden" title="Buku besar" description="Mutasi per akun dengan saldo berjalan. Saldo dihitung sesuai saldo normal akun.">
        <x-slot:actions>
            @if ($account)<x-export-buttons report="buku-besar" />@endif
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="panel mb-6 grid grid-cols-1 gap-3 px-4 py-3 sm:grid-cols-[minmax(0,1fr)_160px_120px_auto] sm:items-end sm:px-5 no-print">
        <div>
            <label for="kode_akun" class="form-label">Akun</label>
            <select id="kode_akun" name="kode_akun" class="form-control">
                @foreach ($coaList->groupBy(fn ($a) => \App\Services\AccountingService::accountGroup($a->kode_akun)) as $kelompok => $akunList)
                    <optgroup label="{{ $kelompok }}">
                        @foreach ($akunList as $akun)
                            <option value="{{ $akun->kode_akun }}" @selected($account?->kode_akun === $akun->kode_akun)>{{ $akun->kode_akun }} · {{ $akun->nama_akun }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div>
            <label for="month" class="form-label">Bulan</label>
            <select id="month" name="month" class="form-control">
                @foreach (range(1, 12) as $m)
                    <option value="{{ $m }}" @selected($month === $m)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="year" class="form-label">Tahun</label>
            <input id="year" type="number" name="year" min="2000" max="2100" value="{{ $year }}" class="form-control num">
        </div>
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
    </form>

    @if (! $account)
        <x-panel><x-empty-state icon="layers" title="Belum ada akun" description="Tambahkan akun di Master Akun terlebih dahulu." /></x-panel>
    @else
        <x-cooperative-print-brand :title="'Buku Besar · '.$account->kode_akun.' '.$account->nama_akun" :period="'Periode '.$periode->translatedFormat('F Y')" />

        <x-stat-group class="mb-6">
            <x-stat label="Saldo awal" :value="Format::rupiah($ledger['saldo_awal'])" :hint="'Per 1 '.$periode->translatedFormat('F Y')" />
            <x-stat label="Mutasi debit" :value="Format::rupiah($ledger['total_debit'])" />
            <x-stat label="Mutasi kredit" :value="Format::rupiah($ledger['total_kredit'])" />
            <x-stat label="Saldo akhir" :value="Format::rupiah($ledger['saldo_akhir'])" tone="brand" :hint="'Saldo normal '.$account->saldo_normal" />
        </x-stat-group>

        <x-panel :title="$account->kode_akun.' · '.$account->nama_akun" :subtitle="$periode->translatedFormat('F Y').' · '.count($ledger['entries']).' mutasi'" :padded="false">
            @if ($ledger['entries'] === [])
                <x-empty-state icon="book" title="Tidak ada mutasi" description="Akun ini tidak memiliki transaksi pada periode yang dipilih." />
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Referensi</th>
                                <th>Keterangan</th>
                                <th class="text-right">Debit</th>
                                <th class="text-right">Kredit</th>
                                <th class="text-right">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="bg-slate-50/70">
                                <td colspan="5" class="text-slate-500">Saldo awal</td>
                                <td class="col-num font-medium">{{ Format::rupiah($ledger['saldo_awal']) }}</td>
                            </tr>
                            @foreach ($ledger['entries'] as $row)
                                <tr>
                                    <td class="whitespace-nowrap">{{ Format::date($row['tanggal']) }}</td>
                                    <td>
                                        <p class="col-id">{{ $row['referensi'] }}</p>
                                        @if ($row['referensi'] !== $row['id_jurnal'])<p class="col-id text-slate-400">{{ $row['id_jurnal'] }}</p>@endif
                                    </td>
                                    <td class="min-w-[16rem]">
                                        <p class="text-slate-800">{{ $row['keterangan'] }}</p>
                                        <p class="text-xs text-slate-500">{{ $row['dicatat_oleh'] }}</p>
                                    </td>
                                    <td class="col-num">{{ $row['debit'] > 0 ? Format::rupiah($row['debit']) : '' }}</td>
                                    <td class="col-num">{{ $row['kredit'] > 0 ? Format::rupiah($row['kredit']) : '' }}</td>
                                    <td class="col-num font-medium {{ $row['saldo'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ Format::rupiah($row['saldo']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3">Total mutasi dan saldo akhir</td>
                                <td class="col-num">{{ Format::rupiah($ledger['total_debit']) }}</td>
                                <td class="col-num">{{ Format::rupiah($ledger['total_kredit']) }}</td>
                                <td class="col-num">{{ Format::rupiah($ledger['saldo_akhir']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-panel>
    @endif
</x-layouts.app>
