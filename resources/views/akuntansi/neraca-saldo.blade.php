@php
    use App\Support\Format;
    $tanggal = \Carbon\Carbon::parse($endDate);
    $rows = collect($data['rows']);
@endphp

<x-layouts.app title="Neraca saldo" :breadcrumbs="['Akuntansi' => null, 'Neraca saldo' => null]">
    <x-page-header class="print:hidden" title="Neraca saldo" description="Saldo seluruh akun per tanggal tertentu. Total debit harus sama dengan total kredit.">
        <x-slot:actions>
            <x-export-buttons report="neraca-saldo" />
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="panel mb-6 flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-end sm:px-5 no-print">
        <div>
            <label for="end_date" class="form-label">Per tanggal</label>
            <input id="end_date" type="date" name="end_date" value="{{ $endDate }}" class="form-control">
        </div>
        <button type="submit" class="btn btn-secondary">Tampilkan</button>
        <p @class(['flex items-center gap-2 text-sm sm:ml-auto', 'text-emerald-700' => $data['is_balanced'], 'text-rose-700' => ! $data['is_balanced']])>
            <x-icon :name="$data['is_balanced'] ? 'check-circle' : 'alert'" class="h-4 w-4" />
            {{ $data['is_balanced'] ? 'Seimbang' : 'Tidak seimbang, selisih '.Format::rupiah(abs($data['total_debit'] - $data['total_kredit'])) }}
        </p>
    </form>

    <article class="panel mx-auto max-w-4xl">
        <header class="border-b border-slate-200 px-5 py-5 text-center sm:px-8">
            <p class="text-sm font-semibold uppercase tracking-wide text-slate-900">{{ $cooperativeSettings->name }}</p>
            <h2 class="mt-1 text-lg font-semibold text-slate-900">Neraca Saldo</h2>
            <p class="text-sm text-slate-500">Per {{ $tanggal->translatedFormat('d F Y') }}</p>
        </header>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="w-24">Kode</th>
                        <th>Nama akun</th>
                        <th class="text-right">Debit</th>
                        <th class="text-right">Kredit</th>
                    </tr>
                </thead>
                @foreach ($rows->groupBy('kelompok') as $kelompok => $items)
                    <tbody>
                        <tr class="hover:bg-transparent">
                            <td colspan="4" class="bg-white pb-1 pt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $kelompok }}</td>
                        </tr>
                        @foreach ($items as $row)
                            <tr>
                                <td class="col-id">{{ $row['kode_akun'] }}</td>
                                <td>{{ $row['nama_akun'] }}</td>
                                <td class="col-num">{!! $row['debit'] > 0 ? e(Format::rupiah($row['debit'])) : '<span class="text-slate-300">–</span>' !!}</td>
                                <td class="col-num">{!! $row['kredit'] > 0 ? e(Format::rupiah($row['kredit'])) : '<span class="text-slate-300">–</span>' !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
                <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="col-num">{{ Format::rupiah($data['total_debit']) }}</td>
                        <td class="col-num">{{ Format::rupiah($data['total_kredit']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </article>
</x-layouts.app>
