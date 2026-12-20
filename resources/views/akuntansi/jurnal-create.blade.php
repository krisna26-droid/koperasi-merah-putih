@php
    $jurnal ??= null;
    $isEdit = $jurnal !== null;
    $existingRows = $isEdit
        ? $jurnal->details->sortBy(fn ($d) => $d->posisi === 'Debit' ? 0 : 1)->map(fn ($d) => [
            'kode_akun' => $d->kode_akun,
            'debit' => $d->posisi === 'Debit' ? (float) $d->nominal : '',
            'kredit' => $d->posisi === 'Kredit' ? (float) $d->nominal : '',
        ])->values()->all()
        : [['kode_akun' => '', 'debit' => '', 'kredit' => ''], ['kode_akun' => '', 'debit' => '', 'kredit' => '']];
    $initialRows = old('details', $existingRows);
    $title = $isEdit ? 'Koreksi jurnal '.$jurnal->id_jurnal : 'Jurnal manual';
@endphp

<x-layouts.app :title="$title" :breadcrumbs="['Akuntansi' => null, 'Jurnal umum' => route('pengurus.jurnal.index'), $title => null]">
    <x-page-header :title="$title" :back="route('pengurus.jurnal.index')"
                   :description="$isEdit
                       ? 'Saat disimpan, jurnal '.$jurnal->id_jurnal.' dibalik otomatis lalu jurnal pengganti diposting dengan isian di bawah. Jurnal lama tetap terlihat sebagai jejak audit.'
                       : 'Untuk transaksi di luar simpanan, pinjaman, dan angsuran, misalnya beban operasional, setoran ke bank, atau koreksi. Jurnal hanya bisa diposting bila debit dan kredit seimbang.'" />

    <form method="POST" action="{{ $isEdit ? route('pengurus.jurnal.update', $jurnal->id_jurnal) : route('pengurus.jurnal.store') }}" class="max-w-5xl space-y-6"
          x-data="{
              rows: @js(array_values($initialRows)),
              loading: false,
              add() { this.rows.push({ kode_akun: '', debit: '', kredit: '' }) },
              remove(i) { if (this.rows.length > 2) this.rows.splice(i, 1) },
              get debit() { return this.rows.reduce((t, r) => t + (parseFloat(r.debit) || 0), 0) },
              get kredit() { return this.rows.reduce((t, r) => t + (parseFloat(r.kredit) || 0), 0) },
              get balanced() { return this.debit > 0 && Math.abs(this.debit - this.kredit) < 0.005 },
          }" @submit="loading = true">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <x-panel title="Informasi jurnal">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-[180px_200px_minmax(0,1fr)]">
                <x-field label="Tanggal" name="tanggal" required>
                    <input id="tanggal" type="date" name="tanggal" value="{{ old('tanggal', $isEdit ? $jurnal->tanggal?->toDateString() : now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="form-control @error('tanggal') is-invalid @enderror">
                </x-field>
                <x-field label="No. bukti" name="id_referensi" hint="Opsional, nomor kuitansi/nota.">
                    <input id="id_referensi" type="text" name="id_referensi" maxlength="20" value="{{ old('id_referensi', $jurnal?->id_referensi) }}" class="form-control font-mono @error('id_referensi') is-invalid @enderror">
                </x-field>
                <x-field label="Keterangan" name="keterangan" required>
                    <input id="keterangan" type="text" name="keterangan" maxlength="450" value="{{ old('keterangan', $jurnal?->keterangan) }}" required class="form-control @error('keterangan') is-invalid @enderror" placeholder="Contoh: Pembayaran listrik kantor bulan Desember">
                </x-field>
                @if ($isEdit)
                    <x-field label="Alasan koreksi" name="alasan" required class="sm:col-span-3">
                        <input id="alasan" type="text" name="alasan" minlength="5" maxlength="200" required value="{{ old('alasan') }}" class="form-control @error('alasan') is-invalid @enderror" placeholder="Contoh: akun beban salah, seharusnya 501">
                    </x-field>
                @endif
            </div>
        </x-panel>

        <x-panel title="Baris jurnal" subtitle="Isi debit atau kredit pada setiap baris, tidak keduanya." :padded="false">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="w-8">#</th>
                            <th>Akun</th>
                            <th class="w-44 text-right">Debit (Rp)</th>
                            <th class="w-44 text-right">Kredit (Rp)</th>
                            <th class="w-12"><span class="sr-only">Hapus</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, i) in rows" :key="i">
                            <tr>
                                <td class="pt-4 text-slate-400" x-text="i + 1"></td>
                                <td>
                                    <select :name="`details[${i}][kode_akun]`" x-model="row.kode_akun" class="form-control" required :aria-label="`Akun baris ${i + 1}`">
                                        <option value="">Pilih akun…</option>
                                        @foreach ($daftarAkun->groupBy(fn ($a) => \App\Services\AccountingService::accountGroup($a->kode_akun)) as $kelompok => $akunList)
                                            <optgroup label="{{ $kelompok }}">
                                                @foreach ($akunList as $akun)
                                                    <option value="{{ $akun->kode_akun }}">{{ $akun->kode_akun }} · {{ $akun->nama_akun }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" min="0" step="0.01" inputmode="decimal" :name="`details[${i}][debit]`" x-model="row.debit" @input="if (row.debit > 0) row.kredit = ''" class="form-control text-right num" :aria-label="`Debit baris ${i + 1}`"></td>
                                <td><input type="number" min="0" step="0.01" inputmode="decimal" :name="`details[${i}][kredit]`" x-model="row.kredit" @input="if (row.kredit > 0) row.debit = ''" class="form-control text-right num" :aria-label="`Kredit baris ${i + 1}`"></td>
                                <td class="pt-3 text-right">
                                    <button type="button" class="btn-icon" @click="remove(i)" :disabled="rows.length <= 2" :class="rows.length <= 2 && 'opacity-30'" title="Hapus baris">
                                        <x-icon name="trash" class="h-4 w-4" /><span class="sr-only">Hapus baris</span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">
                                <button type="button" class="btn btn-ghost btn-sm" @click="add()" :disabled="rows.length >= 20"><x-icon name="plus" class="h-4 w-4" /> Tambah baris</button>
                            </td>
                            <td class="text-right num" x-text="rupiah(debit)"></td>
                            <td class="text-right num" x-text="rupiah(kredit)"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <x-slot:footer>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="flex items-center gap-2 text-sm" :class="balanced ? 'text-emerald-700' : 'text-amber-700'">
                        <x-icon name="scale" class="h-4 w-4" />
                        <span x-text="balanced ? 'Debit dan kredit seimbang.' : (debit === 0 && kredit === 0 ? 'Isi nominal pada baris jurnal.' : 'Selisih ' + rupiah(Math.abs(debit - kredit)) + '.')"></span>
                    </p>
                    <div class="flex gap-2">
                        <a href="{{ route('pengurus.jurnal.index') }}" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary" :disabled="!balanced || loading">
                            <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Simpan koreksi' : 'Posting jurnal' }}
                        </button>
                    </div>
                </div>
            </x-slot:footer>
        </x-panel>
    </form>
</x-layouts.app>
