@php
    $actions = [
        'created' => ['Menambahkan', 'badge-success'],
        'updated' => ['Mengubah', 'badge-brand'],
        'deleted' => ['Menghapus', 'badge-danger'],
        'voided' => ['Membatalkan', 'badge-danger'],
        'printed' => ['Mencetak', 'badge-neutral'],
        'exported' => ['Mengekspor', 'badge-info'],
    ];
    $subjects = [
        'Anggota' => 'Anggota', 'Simpanan' => 'Simpanan', 'Pinjaman' => 'Pinjaman', 'Angsuran' => 'Angsuran',
        'JurnalUmum' => 'Jurnal', 'JurnalDetail' => 'Baris jurnal', 'User' => 'Pengguna', 'CooperativeSetting' => 'Pengaturan koperasi',
    ];
@endphp

<x-layouts.app title="Log aktivitas" :breadcrumbs="['Laporan' => null, 'Log aktivitas' => null]">
    <x-page-header title="Log aktivitas" description="Jejak audit setiap penambahan, perubahan, pencetakan, dan ekspor data. Log tidak dapat diubah dari aplikasi." />

    <x-panel :padded="false">
        <x-filter-form :active="request()->hasAny(['search', 'start_date', 'end_date'])" class="border-b border-slate-200">
        <div class="grid w-full grid-cols-1 gap-3 px-4 pb-3 sm:grid-cols-2 sm:px-5 lg:grid-cols-[minmax(0,1fr)_170px_170px_auto] lg:items-end lg:pt-3">
            <div>
                <label for="search" class="form-label">Cari</label>
                <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Pengguna, jenis data, atau nomor dokumen" class="form-control">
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
                @if (request()->hasAny(['search', 'start_date', 'end_date']))<a href="{{ url()->current() }}" class="btn btn-ghost">Reset</a>@endif
            </div>
        </div>
        </x-filter-form>

        @if ($logs->isEmpty())
            <x-empty-state icon="history" title="Belum ada aktivitas" description="Aktivitas pengguna akan tercatat otomatis di sini." />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Data</th><th>Kolom</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            @php [$actionLabel, $actionTone] = $actions[$log->action] ?? [$log->action, 'badge-neutral']; @endphp
                            <tr>
                                <td class="whitespace-nowrap text-slate-500">{{ $log->created_at?->translatedFormat('d M Y, H:i:s') }}</td>
                                <td>
                                    <p class="font-medium text-slate-900">{{ $log->actor_name ?: $log->actor_username ?: 'Tidak tercatat' }}</p>
                                    @if ($log->actor_username)<p class="col-id">{{ $log->actor_username }}</p>@endif
                                </td>
                                <td><span class="badge {{ $actionTone }}">{{ $actionLabel }}</span></td>
                                <td>
                                    <p class="text-slate-800">{{ $subjects[$log->subject_type] ?? $log->subject_type }}</p>
                                    <p class="col-id">{{ $log->subject_id }}</p>
                                </td>
                                <td class="max-w-md text-xs text-slate-500">
                                    {{ $log->changed_fields ? collect($log->changed_fields)->map(fn ($value, $key) => is_int($key) ? $value : $key.': '.(is_scalar($value) ? $value : json_encode($value)))->implode(', ') : '–' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $logs->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
