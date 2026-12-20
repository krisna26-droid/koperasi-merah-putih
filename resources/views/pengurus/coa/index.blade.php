<x-layouts.app title="Master akun" :breadcrumbs="['Akuntansi' => null, 'Master akun' => null]">
    <x-page-header title="Master akun (bagan akun)" description="Kode diawali 1 Aset, 2 Kewajiban, 3 Ekuitas, 4 Pendapatan, 5 Beban. Akun yang sudah dipakai jurnal atau dipakai jurnal otomatis tidak dapat dihapus.">
        <x-slot:actions>
            <button type="button" class="btn btn-primary" @click="$dispatch('open-modal', 'akun-baru')"><x-icon name="plus" class="h-4 w-4" /> Tambah akun</button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2" x-data="{ edit: null }">
        @foreach ($grouped as $kelompok => $accounts)
            <x-panel :title="$kelompok" :subtitle="$accounts->count().' akun'" :padded="false">
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th class="w-20">Kode</th><th>Nama akun</th><th>Normal</th><th class="text-right">Dipakai</th><th class="w-24"><span class="sr-only">Aksi</span></th></tr></thead>
                        <tbody>
                            @foreach ($accounts as $account)
                                @php $isSystem = in_array($account->kode_akun, $systemAccounts, true); @endphp
                                <tr>
                                    <td class="col-id">{{ $account->kode_akun }}</td>
                                    <td>
                                        <p class="text-slate-900">{{ $account->nama_akun }}</p>
                                        @if ($isSystem)<p class="text-xs text-slate-500">Dipakai jurnal otomatis</p>@endif
                                    </td>
                                    <td>{{ $account->saldo_normal }}</td>
                                    <td class="col-num text-slate-500">{{ number_format($account->jurnal_detail_count, 0, ',', '.') }}×</td>
                                    <td class="text-right">
                                        <div class="inline-flex gap-1">
                                            <button type="button" class="btn-icon" title="Ubah akun {{ $account->kode_akun }}"
                                                    @click="edit = @js(['kode' => $account->kode_akun, 'nama' => $account->nama_akun, 'normal' => $account->saldo_normal, 'locked' => $account->jurnal_detail_count > 0]); $dispatch('open-modal', 'akun-ubah')">
                                                <x-icon name="pencil" class="h-4 w-4" /><span class="sr-only">Ubah</span>
                                            </button>
                                            @if (! $isSystem && $account->jurnal_detail_count === 0)
                                                <form method="POST" action="{{ route('pengurus.coa.destroy', $account->kode_akun) }}" onsubmit="return confirm('Hapus akun {{ $account->kode_akun }} {{ addslashes($account->nama_akun) }}?')">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn-icon hover:bg-rose-50 hover:text-rose-700" title="Hapus akun {{ $account->kode_akun }}"><x-icon name="trash" class="h-4 w-4" /><span class="sr-only">Hapus</span></button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        @endforeach

        <x-modal name="akun-ubah" title="Ubah akun" maxWidth="md">
            <form method="POST" :action="edit ? @js(route('pengurus.coa.update', '__KODE__')).replace('__KODE__', encodeURIComponent(edit.kode)) : '#'" class="space-y-4 px-5 py-4">
                @csrf @method('PUT')
                <div>
                    <p class="form-label">Kode akun</p>
                    <p class="font-mono text-sm text-slate-900" x-text="edit?.kode"></p>
                </div>
                <x-field label="Nama akun" name="nama_akun" required>
                    <input id="nama_akun" name="nama_akun" type="text" maxlength="100" required class="form-control" :value="edit?.nama">
                </x-field>
                <x-field label="Saldo normal" name="saldo_normal" required>
                    <template x-if="edit?.locked">
                        <div>
                            <input type="hidden" name="saldo_normal" :value="edit?.normal">
                            <p class="text-sm text-slate-900" x-text="edit?.normal"></p>
                            <p class="form-hint">Tidak dapat diubah karena akun sudah dipakai di jurnal.</p>
                        </div>
                    </template>
                    <template x-if="!edit?.locked">
                        <select name="saldo_normal" class="form-control" x-effect="$el.value = edit?.normal">
                            <option value="Debit">Debit</option>
                            <option value="Kredit">Kredit</option>
                        </select>
                    </template>
                </x-field>
                <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                    <button type="button" class="btn btn-secondary" @click="$dispatch('close-modal', 'akun-ubah')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    </div>

    <x-modal name="akun-baru" title="Tambah akun" maxWidth="md" :show="$errors->createAccount->isNotEmpty()">
        <form method="POST" action="{{ route('pengurus.coa.store') }}" class="space-y-4 px-5 py-4">
            @csrf
            <div class="grid grid-cols-[120px_minmax(0,1fr)] gap-3">
                <div>
                    <label for="kode_akun" class="form-label">Kode <span class="text-rose-600">*</span></label>
                    <input id="kode_akun" name="kode_akun" type="text" maxlength="10" value="{{ old('kode_akun') }}" required class="form-control font-mono">
                </div>
                <div>
                    <label for="nama_akun_baru" class="form-label">Nama akun <span class="text-rose-600">*</span></label>
                    <input id="nama_akun_baru" name="nama_akun" type="text" maxlength="100" value="{{ old('nama_akun') }}" required class="form-control">
                </div>
            </div>
            <div>
                <label for="saldo_normal_baru" class="form-label">Saldo normal <span class="text-rose-600">*</span></label>
                <select id="saldo_normal_baru" name="saldo_normal" class="form-control">
                    <option value="Debit" @selected(old('saldo_normal') === 'Debit')>Debit (aset, beban)</option>
                    <option value="Kredit" @selected(old('saldo_normal') === 'Kredit')>Kredit (kewajiban, ekuitas, pendapatan)</option>
                </select>
            </div>
            @if ($errors->createAccount->any())
                <ul class="space-y-1 text-sm text-rose-700">
                    @foreach ($errors->createAccount->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            @endif
            <div class="flex justify-end gap-2 border-t border-slate-200 pt-4">
                <button type="button" class="btn btn-secondary" @click="$dispatch('close-modal', 'akun-baru')">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah akun</button>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
