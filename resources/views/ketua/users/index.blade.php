@php use App\Support\Format; @endphp

<x-layouts.app title="Pengguna" :breadcrumbs="['Administrasi' => null, 'Pengguna' => null]">
    <x-page-header title="Pengguna aplikasi" :description="$totalAktif.' akun aktif · '.$totalNonaktif.' nonaktif. Akun tidak dihapus agar jejak audit transaksi tetap utuh; nonaktifkan akun yang tidak lagi dipakai.'">
        <x-slot:actions>
            <a href="{{ route('ketua.users.create') }}" class="btn btn-primary"><x-icon name="user-plus" class="h-4 w-4" /> Tambah pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <x-panel :padded="false">
        <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
            <x-search-filter placeholder="Nama, username, atau email">
                <select name="peran" class="form-control sm:w-44" aria-label="Peran">
                    <option value="">Semua peran</option>
                    @foreach (\App\Models\User::ROLES as $value => $label)
                        <option value="{{ $value }}" @selected(request('peran') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-search-filter>
        </div>

        @if ($users->isEmpty())
            <x-empty-state icon="users" title="Pengguna tidak ditemukan" />
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Pengguna</th><th>Email</th><th>Peran</th><th>Status</th><th>Dibuat</th><th class="text-right"><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach ($users as $item)
                            @php $isSelf = auth()->user()->is($item); @endphp
                            <tr @class(['opacity-60' => ! $item->is_active])>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">{{ Format::initials($item->name ?? $item->username) }}</span>
                                        <div>
                                            <p class="font-medium text-slate-900">{{ $item->name ?? '-' }} @if ($isSelf)<span class="text-xs font-normal text-slate-500">(Anda)</span>@endif</p>
                                            <p class="col-id">{{ $item->username }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item->email ?: '–' }}</td>
                                <td><span class="badge {{ $item->isKetua() ? 'badge-brand' : 'badge-neutral' }}">{{ $item->roleLabel() }}</span></td>
                                <td><span class="badge {{ $item->is_active ? 'badge-success' : 'badge-danger' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td class="whitespace-nowrap text-slate-500">{{ Format::date($item->created_at) }}</td>
                                <td class="text-right">
                                    <div class="inline-flex gap-1">
                                        <a href="{{ route('ketua.users.edit', $item->username) }}" class="btn btn-ghost btn-sm"><x-icon name="pencil" class="h-4 w-4" /> Ubah</a>
                                        @unless ($isSelf)
                                            <form method="POST" action="{{ route('ketua.users.toggle', $item->username) }}"
                                                  onsubmit="return confirm('{{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun {{ $item->username }}?')">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $item->is_active ? 'btn-danger-outline' : 'btn-secondary' }}">
                                                    <x-icon name="power" class="h-4 w-4" /> {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 px-4 py-3 sm:px-5">{{ $users->links() }}</div>
        @endif
    </x-panel>
</x-layouts.app>
