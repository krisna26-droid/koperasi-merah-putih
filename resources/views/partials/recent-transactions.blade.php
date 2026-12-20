{{-- $rows: koleksi dari DashboardService::recentTransactions() --}}
@if ($rows->isEmpty())
    <x-empty-state icon="receipt" title="Belum ada transaksi" description="Setoran, pencairan, dan angsuran yang dicatat akan muncul di sini." />
@else
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Transaksi</th>
                    <th>Anggota</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td class="whitespace-nowrap text-slate-500">{{ $row['tanggal']?->translatedFormat('d M, H:i') }}</td>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-icon :name="$row['arah'] === 'masuk' ? 'arrow-in' : 'arrow-out'" :class="$row['arah'] === 'masuk' ? 'h-4 w-4 text-emerald-600' : 'h-4 w-4 text-rose-600'" />
                                <div>
                                    <p class="font-medium text-slate-900">{{ $row['jenis'] }}</p>
                                    <p class="col-id">{{ $row['referensi'] }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ $row['anggota'] }}</td>
                        <td class="col-num font-medium {{ $row['arah'] === 'masuk' ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $row['arah'] === 'masuk' ? '+' : '−' }}{{ \App\Support\Format::rupiah($row['nominal']) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
